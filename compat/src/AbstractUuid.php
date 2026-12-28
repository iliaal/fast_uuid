<?php

declare(strict_types=1);

namespace FastUuid\Compat;

use FastUuid\Compat\Codec\CodecInterface;
use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Internal\ConstructionToken;
use FastUuid\Compat\Internal\WrapperClass;
use FastUuid\Compat\Internal\WrapperState;
use FastUuid\Compat\Nonstandard\Fields as NonstandardFields;
use FastUuid\Compat\Nonstandard\Uuid as NonstandardUuid;
use FastUuid\Compat\Rfc4122\Fields;
use FastUuid\Compat\Rfc4122\FieldsInterface;
use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Type\Integer as IntegerObject;

/**
 * Wraps a \FastUuid\Uuid (the C extension handle). Hot operations use the C
 * core directly for the default codec; custom representations route through
 * their codec. The cold ergonomics (Fields/Type objects) are assembled here.
 */
abstract class AbstractUuid extends WrapperState implements UuidInterface
{
    public function __construct(
        \FastUuid\Uuid $core,
        ?CodecInterface $codec = null,
        ?ConstructionToken $token = null,
    )
    {
        // The public token remains for call-site compatibility, not authorization.
        unset($token);
        // Skips the full re-derivation only for the in-tree class the core's
        // version maps to, looked up by class name so a user subclass cannot
        // opt in; nil, max and nonstandard always run it.
        if ((WrapperClass::CLASS_VERSIONS[static::class] ?? -1) !== $core->getVersion()) {
            $this->assertCoreMatches($core);
        }
        $this->core = $core;
        $this->codec = $codec !== null && \get_class($codec) !== StringCodec::class
            ? $codec
            : null;
    }

    public function getCore(): \FastUuid\Uuid { return $this->core; }

    public function getBytes(): string
    {
        return $this->codec === null
            ? $this->core->getBytes()
            : $this->codec->encodeBinary($this);
    }
    public function toString(): string
    {
        return $this->codec === null
            ? $this->core->toString()
            : $this->codec->encode($this);
    }
    public function __toString(): string { return $this->toString(); }
    public function getUrn(): string
    {
        return $this->codec === null
            ? $this->core->getUrn()
            : 'urn:uuid:' . $this->toString();
    }
    public function getVersion(): ?int { return $this->core->getVersion(); }
    public function getVariant(): int { return $this->core->getVariant(); }
    public function jsonSerialize(): string { return $this->toString(); }

    /**
     * Byte-order comparison over the core handles, independent of any
     * presentation codec. Only UuidInterface and \FastUuid\Uuid are accepted;
     * anything else (strings, scalars, null) throws InvalidArgumentException
     * so the outcome never depends on codec state.
     */
    public function compareTo(mixed $other): int
    {
        if ($other instanceof self) {
            if (isset(WrapperClass::FINAL_WRAPPERS[$other::class])) {
                return $this->core->compareTo($other->core);
            }
            if ($this->codec === null && $other->codec === null) {
                return $this->core->compareTo($other->getCore());
            }
        }
        if ($other instanceof UuidInterface) {
            return $this->core->compareTo(self::coreOf($other));
        }
        if ($other instanceof \FastUuid\Uuid) {
            return $this->core->compareTo($other);
        }
        throw new \FastUuid\Exception\InvalidArgumentException(
            'Not comparable: expected UuidInterface or FastUuid\\Uuid'
        );
    }

    /**
     * Never throws on scalars: only UUID values resolving to the same 128
     * bits compare true. Strings and Stringables delegate to the core's
     * tolerant parser (unparseable input is false, not a throw).
     */
    public function equals(mixed $other): bool
    {
        if ($other instanceof self) {
            // A final in-tree wrapper cannot override getCore(), so its core is
            // read directly. An open subclass's getCore() is trusted only when
            // neither side has a codec; otherwise it resolves like a foreign UUID.
            if (isset(WrapperClass::FINAL_WRAPPERS[$other::class])) {
                return $this->core->equals($other->core);
            }
            if ($this->codec === null && $other->codec === null) {
                return $this->core->equals($other->getCore());
            }
        }
        if ($other instanceof UuidInterface) {
            try {
                return $this->core->equals(self::coreOf($other));
            } catch (\FastUuid\Exception\InvalidArgumentException) {
                return false;
            }
        }
        if ($other instanceof \FastUuid\Uuid || \is_string($other) || $other instanceof \Stringable) {
            return $this->core->equals($other);
        }
        return false;
    }

    private static function coreOf(UuidInterface $other): \FastUuid\Uuid
    {
        try {
            return WrapperClass::coreFrom($other);
        } catch (\FastUuid\Exception\InvalidArgumentException $e) {
            throw new \FastUuid\Exception\InvalidArgumentException(
                'Not comparable: UUID string form is unparseable',
                0,
                $e,
            );
        }
    }

    public function getHex(): Hexadecimal
    {
        return new Hexadecimal($this->codec === null
            ? $this->core->getHex()
            : \str_replace('-', '', $this->toString()));
    }
    /**
     * Always the RFC 128-bit network-order value from the core bytes.
     * Deriving from getHex() would read presentation-permuted text under
     * byte-reordering codecs (Guid/COMB) and silently break
     * fromInteger(getInteger()) round-trips.
     */
    public function getInteger(): IntegerObject
    {
        return new IntegerObject($this->core->getInteger());
    }
    public function getFields(): FieldsInterface
    {
        return static::class === NonstandardUuid::class
            ? new NonstandardFields($this->core->getBytes())
            : new Fields($this->core->getBytes());
    }
    public function getDateTime(): \DateTimeInterface { return $this->core->getDateTime(); }

    // Always persist RFC network-order bytes so restore is independent of the
    // process-global factory codec (Guid/COMB presentation text is not portable).
    public function serialize(): string { return $this->core->getBytes(); }

    public function unserialize(string $data): void
    {
        // The factory codec may reorder bytes and corrupt the stored identity.
        $core = \strlen($data) === 16
            ? \FastUuid\Uuid::fromBytes($data)
            : \FastUuid\Uuid::fromString($data);
        // Same shortcut as the constructor.
        if ((WrapperClass::CLASS_VERSIONS[static::class] ?? -1) !== $core->getVersion()) {
            $this->assertCoreMatches($core);
        }
        // Resolve the overridable factory codec before committing either field.
        $codec = self::factoryCodec();
        $this->core = $core;
        // Preserve the active factory's byte and string presentation on restore.
        $this->codec = $codec;
    }

    public function __serialize(): array { return ['bytes' => $this->serialize()]; }
    public function __unserialize(array $data): void
    {
        if (!isset($data['bytes'])) {
            throw new \ValueError(\sprintf('%s(): Argument #1 ($data) is invalid', __METHOD__));
        }
        $this->unserialize($data['bytes']);
    }

    private static function factoryCodec(): ?CodecInterface
    {
        $factory = Uuid::installedFactory();
        if (!$factory instanceof UuidFactory) {
            return null;
        }
        $codec = $factory->getCodec();

        return \get_class($codec) === StringCodec::class ? null : $codec;
    }

    private function assertCoreMatches(\FastUuid\Uuid $core): void
    {
        $expected = WrapperClass::for($core);
        if ($expected !== static::class) {
            throw new \FastUuid\Exception\InvalidArgumentException(\sprintf(
                '%s cannot wrap bytes that resolve to %s',
                static::class,
                $expected,
            ));
        }
    }
}
