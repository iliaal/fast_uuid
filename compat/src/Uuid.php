<?php

declare(strict_types=1);

namespace FastUuid\Compat;

use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Type\Integer as IntegerObject;
use FastUuid\Exception\UnsupportedOperationException;

/**
 * Static facade mirroring Ramsey\Uuid\Uuid. Delegates to a swappable
 * UuidFactory; constants mirror the C core's RFC 9562 values so existing
 * `Ramsey\Uuid\Uuid::NAMESPACE_DNS`-style call sites port with a `use` swap.
 */
final class Uuid extends Internal\PrototypeCache
{
    public const NIL  = '00000000-0000-0000-0000-000000000000';
    public const MAX  = 'ffffffff-ffff-ffff-ffff-ffffffffffff';
    public const NAMESPACE_DNS  = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';
    public const NAMESPACE_URL  = '6ba7b811-9dad-11d1-80b4-00c04fd430c8';
    public const NAMESPACE_OID  = '6ba7b812-9dad-11d1-80b4-00c04fd430c8';
    public const NAMESPACE_X500 = '6ba7b814-9dad-11d1-80b4-00c04fd430c8';

    public const DCE_DOMAIN_PERSON = 0;
    public const DCE_DOMAIN_GROUP  = 1;
    public const DCE_DOMAIN_ORG    = 2;

    public const DCE_DOMAIN_NAMES = [
        self::DCE_DOMAIN_PERSON => 'person',
        self::DCE_DOMAIN_GROUP  => 'group',
        self::DCE_DOMAIN_ORG    => 'org',
    ];

    // Variant constants (ramsey parity; values match getVariant()).
    public const RESERVED_NCS       = 0;
    public const RFC_4122           = 2;
    public const RFC_9562           = 2; // RFC 9562 obsoletes 4122; same variant value
    public const RESERVED_MICROSOFT = 6;
    public const RESERVED_FUTURE    = 7;

    // Version/type constants (ramsey parity; values match getVersion()).
    public const UUID_TYPE_TIME           = 1;
    public const UUID_TYPE_DCE_SECURITY   = 2;
    public const UUID_TYPE_HASH_MD5       = 3;
    public const UUID_TYPE_RANDOM         = 4;
    public const UUID_TYPE_HASH_SHA1      = 5;
    public const UUID_TYPE_REORDERED_TIME = 6;
    public const UUID_TYPE_UNIX_TIME      = 7;
    public const UUID_TYPE_CUSTOM         = 8;
    public const UUID_TYPE_IDENTIFIER = 2; // @deprecated alias of UUID_TYPE_DCE_SECURITY
    public const UUID_TYPE_PEABODY    = 6; // @deprecated alias of UUID_TYPE_REORDERED_TIME

    public const VALID_PATTERN = '^[0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12}$';

    // Default calls bypass factory instantiation while self::$factory is null.
    // Only getFactory() and setFactory() fill it: once it is set, the methods
    // below that generate, import or validate go through the factory.
    private static ?UuidFactoryInterface $factory = null;

    public static function getFactory(): UuidFactoryInterface
    {
        return self::$factory ??= new UuidFactory();
    }

    public static function setFactory(UuidFactoryInterface $factory): void
    {
        self::$factory = $factory;
    }

    /**
     * The factory in use, or null while the defaults apply. Unlike getFactory(),
     * it creates nothing, so default calls stay on the direct path.
     *
     * @internal
     */
    public static function installedFactory(): ?UuidFactoryInterface
    {
        return self::$factory;
    }

    public static function uuid1(int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface
    {
        if (self::$factory === null) {
            return Internal\Minter::mintV1($node instanceof Hexadecimal ? $node->toString() : $node, $clockSeq);
        }
        return self::$factory->uuid1($node, $clockSeq);
    }

    public static function uuid2(
        int $localDomain,
        int|string|IntegerObject|null $localIdentifier = null,
        int|string|Hexadecimal|null $node = null,
        ?int $clockSeq = null,
    ): UuidInterface {
        if (self::$factory === null) {
            return Internal\Minter::mintV2(
                $localDomain,
                $localIdentifier instanceof IntegerObject ? $localIdentifier->toString() : $localIdentifier,
                $node instanceof Hexadecimal ? $node->toString() : $node,
                $clockSeq,
            );
        }
        return self::$factory->uuid2($localDomain, $localIdentifier, $node, $clockSeq);
    }

    public static function uuid3(UuidInterface|string $ns, string $name): UuidInterface
    {
        if (self::$factory === null) {
            if (\is_string($ns)) {
                try {
                    return Internal\Minter::mintV3($ns, $name);
                } catch (\FastUuid\Exception\InvalidArgumentException $e) {
                    if (!\uuid_is_valid($ns)) {
                        throw new \FastUuid\Exception\InvalidUuidStringException(
                            \sprintf('Invalid UUID string (len=%d)', \strlen($ns)),
                            0,
                            $e,
                        );
                    }
                    throw $e;
                }
            }
            return Internal\Minter::mintV3(Internal\WrapperClass::coreFrom($ns), $name);
        }
        return self::$factory->uuid3($ns, $name);
    }

    public static function uuid4(): UuidInterface
    {
        return self::$factory === null ? Internal\Minter::mintV4() : self::$factory->uuid4();
    }

    public static function uuid5(UuidInterface|string $ns, string $name): UuidInterface
    {
        if (self::$factory === null) {
            if (\is_string($ns)) {
                try {
                    return Internal\Minter::mintV5($ns, $name);
                } catch (\FastUuid\Exception\InvalidArgumentException $e) {
                    if (!\uuid_is_valid($ns)) {
                        throw new \FastUuid\Exception\InvalidUuidStringException(
                            \sprintf('Invalid UUID string (len=%d)', \strlen($ns)),
                            0,
                            $e,
                        );
                    }
                    throw $e;
                }
            }
            return Internal\Minter::mintV5(Internal\WrapperClass::coreFrom($ns), $name);
        }
        return self::$factory->uuid5($ns, $name);
    }

    public static function uuid6(int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface
    {
        if (self::$factory === null) {
            return Internal\Minter::mintV6($node instanceof Hexadecimal ? $node->toString() : $node, $clockSeq);
        }
        return self::$factory->uuid6($node, $clockSeq);
    }

    public static function uuid7(int|\DateTimeInterface|null $dateTime = null): UuidInterface
    {
        if (self::$factory === null) {
            return Internal\Minter::mintV7($dateTime);
        }
        if (self::$factory instanceof UuidFactory
            || (\method_exists(self::$factory, 'uuid7') && \is_callable([self::$factory, 'uuid7']))) {
            return self::$factory->uuid7($dateTime);
        }
        throw new UnsupportedOperationException('The provided factory does not support the uuid7() method');
    }

    public static function uuid8(string $bytes): UuidInterface
    {
        if (self::$factory === null) {
            return Internal\Minter::mintV8($bytes);
        }
        if (self::$factory instanceof UuidFactory
            || (\method_exists(self::$factory, 'uuid8') && \is_callable([self::$factory, 'uuid8']))) {
            return self::$factory->uuid8($bytes);
        }
        throw new UnsupportedOperationException('The provided factory does not support the uuid8() method');
    }

    // fromString(), fromBytes(), fromInteger() and fromHexadecimal() repeat the
    // clone from Minter::wrapCore(), since that call is what they save. Key 0
    // (nil, max, non-RFC variant) is never set.
    public static function fromString(string $uuid): UuidInterface
    {
        if (self::$factory !== null) {
            return self::$factory->fromString($uuid);
        }
        $core = \FastUuid\Uuid::fromString($uuid);
        $proto = self::$prototypes[$core->getVersion() ?? 0] ?? null;
        if ($proto === null) {
            return Internal\Minter::wrapUncached($core);
        }
        $obj = clone $proto;
        $obj->core = $core;
        return $obj;
    }

    public static function fromBytes(string $bytes): UuidInterface
    {
        if (self::$factory !== null) {
            return self::$factory->fromBytes($bytes);
        }
        $core = \FastUuid\Uuid::fromBytes($bytes);
        $proto = self::$prototypes[$core->getVersion() ?? 0] ?? null;
        if ($proto === null) {
            return Internal\Minter::wrapUncached($core);
        }
        $obj = clone $proto;
        $obj->core = $core;
        return $obj;
    }

    public static function fromInteger(string $integer): UuidInterface
    {
        if (self::$factory !== null) {
            return self::$factory->fromInteger($integer);
        }
        $core = \FastUuid\Uuid::fromInteger($integer);
        $proto = self::$prototypes[$core->getVersion() ?? 0] ?? null;
        if ($proto === null) {
            return Internal\Minter::wrapUncached($core);
        }
        $obj = clone $proto;
        $obj->core = $core;
        return $obj;
    }

    public static function fromHexadecimal(Hexadecimal|string $hex): UuidInterface
    {
        $factory = self::$factory;
        if ($factory === null) {
            $core = \FastUuid\Uuid::fromHexadecimal($hex);
            $proto = self::$prototypes[$core->getVersion() ?? 0] ?? null;
            if ($proto === null) {
                return Internal\Minter::wrapUncached($core);
            }
            $obj = clone $proto;
            $obj->core = $core;
            return $obj;
        }
        if ($factory instanceof UuidFactory
            || (\method_exists($factory, 'fromHexadecimal') && \is_callable([$factory, 'fromHexadecimal']))) {
            return $factory->fromHexadecimal($hex);
        }
        throw new UnsupportedOperationException('The provided factory does not support the fromHexadecimal() method');
    }

    public static function fromDateTime(
        \DateTimeInterface $dateTime,
        int|string|Hexadecimal|null $node = null,
        ?int $clockSeq = null,
    ): UuidInterface {
        if (self::$factory === null) {
            return Internal\Minter::mintFromDateTime(
                $dateTime,
                $node instanceof Hexadecimal ? $node->toString() : $node,
                $clockSeq,
            );
        }
        return self::$factory->fromDateTime($dateTime, $node, $clockSeq);
    }

    /**
     * Validates through the factory's validator. The default GenericValidator
     * accepts the forms ramsey/uuid 4.10 accepts, of any version and variant;
     * Rfc4122\Validator also checks them. The core \FastUuid\Uuid::isValid()
     * accepts more forms, such as 32 hex digits without hyphens.
     */
    public static function isValid(string $uuid): bool
    {
        return self::$factory === null
            ? \uuid_is_valid($uuid, true)
            : self::$factory->getValidator()->validate($uuid);
    }
}
