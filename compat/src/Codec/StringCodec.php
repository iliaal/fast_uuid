<?php

declare(strict_types=1);

namespace FastUuid\Compat\Codec;

use FastUuid\Compat\Internal\WrapperClass;
use FastUuid\Compat\UuidInterface;
use FastUuid\Exception\InvalidArgumentException;
use FastUuid\Exception\InvalidUuidStringException;

/** Canonical 8-4-4-4-12 string / raw-bytes codec. */
class StringCodec implements CodecInterface
{
    public function encode(UuidInterface $uuid): string
    {
        return WrapperClass::coreFrom($uuid)->toString();
    }

    public function encodeBinary(UuidInterface $uuid): string
    {
        return WrapperClass::coreBytes($uuid);
    }

    public function decode(string $encoded): UuidInterface
    {
        return \FastUuid\Compat\Internal\Minter::wrapCore(
            \FastUuid\Uuid::fromString($encoded),
            static::class === self::class ? null : $this,
        );
    }

    public function decodeBytes(string $bytes): UuidInterface
    {
        return \FastUuid\Compat\Internal\Minter::wrapCore(
            \FastUuid\Uuid::fromBytes($bytes),
            static::class === self::class ? null : $this,
        );
    }

    final protected function uuidFromBytes(string $bytes): UuidInterface
    {
        return \FastUuid\Compat\Internal\Minter::wrapCore(
            \FastUuid\Uuid::fromBytes($bytes),
            static::class === self::class ? null : $this,
        );
    }

    final protected function uuidFromString(string $uuid): UuidInterface
    {
        return \FastUuid\Compat\Internal\Minter::wrapCore(
            \FastUuid\Uuid::fromString($uuid),
            static::class === self::class ? null : $this,
        );
    }

    final protected static function bytesToString(string $b): string
    {
        if (\strlen($b) !== 16) {
            throw new InvalidArgumentException('Expected 16 bytes');
        }
        return \uuid_from_bin($b);
    }

    /** Parses with the same rules as \FastUuid\Uuid::fromString(), which StringCodec::decode() uses. */
    final protected static function stringToBytes(string $s): string
    {
        try {
            return \uuid_to_bin($s);
        } catch (InvalidUuidStringException) {
            throw new InvalidUuidStringException('Invalid UUID string');
        }
    }
}
