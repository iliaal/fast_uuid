<?php

declare(strict_types=1);

namespace FastUuid\Compat\Type;

use FastUuid\Exception\InvalidArgumentException;

/** Mirrors Ramsey\Uuid\Type\Hexadecimal. */
final class Hexadecimal implements TypeInterface
{
    private string $hex;

    public function __construct(string|\Stringable $value)
    {
        // Lowercase hex, which Fields and getHex() under the built-in codecs pass, is already normalized.
        // Before PHP 8.4, strspn() compares each byte with each allowed byte in turn; ltrim() with a range
        // mask looks each byte up in a table, which strspn() itself does from PHP 8.4 on.
        if (\is_string($value) && $value !== '' && (\PHP_VERSION_ID < 80400
            ? \ltrim($value, '0..9a..f') === ''
            : \strspn($value, '0123456789abcdef') === \strlen($value))) {
            $this->hex = $value;
            return;
        }
        $v = (string) $value;
        if (\strlen($v) >= 2 && $v[0] === '0' && ($v[1] === 'x' || $v[1] === 'X')) {
            $v = \substr($v, 2);
        }
        if ($v === '' || (\PHP_VERSION_ID < 80400
            ? \ltrim($v, '0..9a..fA..F') !== ''
            : \strspn($v, '0123456789abcdefABCDEF') !== \strlen($v))) {
            throw new InvalidArgumentException('Value must be a hexadecimal number');
        }
        $this->hex = strtolower($v);
    }

    public function toString(): string { return $this->hex; }
    public function __toString(): string { return $this->hex; }
    public function jsonSerialize(): string { return $this->hex; }
    public function serialize(): string { return $this->hex; }
    public function unserialize(string $data): void { $this->__construct($data); }
    public function __serialize(): array { return ['string' => $this->hex]; }
    public function __unserialize(array $data): void
    {
        if (!isset($data['string'])) {
            throw new \ValueError(\sprintf('%s(): Argument #1 ($data) is invalid', __METHOD__));
        }
        $this->unserialize($data['string']);
    }
}
