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
        if (\is_string($value) && $value !== '' && \strspn($value, '0123456789abcdef') === \strlen($value)) {
            $this->hex = $value;
            return;
        }
        $v = (string) $value;
        if (\strlen($v) >= 2 && $v[0] === '0' && ($v[1] === 'x' || $v[1] === 'X')) {
            $v = \substr($v, 2);
        }
        if ($v === '' || \strspn($v, '0123456789abcdefABCDEF') !== \strlen($v)) {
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
