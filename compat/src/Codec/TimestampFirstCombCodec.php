<?php

declare(strict_types=1);

namespace FastUuid\Compat\Codec;

use FastUuid\Compat\Internal\Minter;
use FastUuid\Compat\Internal\WrapperClass;
use FastUuid\Compat\UuidInterface;
use FastUuid\Exception\InvalidArgumentException;

/**
 * COMB codec that moves the trailing 48-bit timestamp to the front so the
 * stored/sorted value is time-ordered. Mirrors
 * Ramsey\Uuid\Codec\TimestampFirstCombCodec.
 */
final class TimestampFirstCombCodec extends StringCodec
{
    public function encodeBinary(UuidInterface $uuid): string
    {
        // ramsey's swapBytes(): exchange the first 6 and last 6 bytes,
        // bytes 6-9 stay in place. The swap is its own inverse.
        $b = WrapperClass::coreBytes($uuid);

        return \substr($b, 10, 6) . \substr($b, 6, 4) . \substr($b, 0, 6);
    }

    public function decodeBytes(string $bytes): UuidInterface
    {
        if (\strlen($bytes) !== 16) {
            throw new InvalidArgumentException('Expected 16 bytes');
        }

        return Minter::wrapCore(
            \FastUuid\Uuid::fromBytes(\substr($bytes, 10, 6) . \substr($bytes, 6, 4) . \substr($bytes, 0, 6)),
            $this,
        );
    }

    public function encode(UuidInterface $uuid): string
    {
        return self::bytesToString($this->encodeBinary($uuid));
    }

    public function decode(string $encoded): UuidInterface
    {
        return $this->decodeBytes(self::stringToBytes($encoded));
    }
}
