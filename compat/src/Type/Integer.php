<?php

declare(strict_types=1);

namespace FastUuid\Compat\Type;

use FastUuid\Exception\InvalidArgumentException;

/** Mirrors Ramsey\Uuid\Type\Integer (arbitrary-precision decimal string). */
final class Integer implements NumberInterface
{
    private string $value;

    public function __construct(string|int|float|\Stringable $value)
    {
        if (\is_int($value)) {
            $this->value = (string) $value;
            return;
        }
        // A canonical decimal string, as getInteger() passes, is already normalized. The digit checks use
        // ltrim() before PHP 8.4 for the reason Hexadecimal gives.
        if (\is_string($value) && $value !== '' && ($value[0] !== '0' || $value === '0')
            && (\PHP_VERSION_ID < 80400
                ? \ltrim($value, '0..9') === ''
                : \strspn($value, '0123456789') === \strlen($value))) {
            $this->value = $value;
            return;
        }
        if (\is_float($value)) {
            if (!\is_finite($value) || \floor($value) !== $value) {
                throw new InvalidArgumentException('Value must be a signed integer or a string containing only digits');
            }
            $v = \sprintf('%.0f', $value);
        } else {
            $v = (string) $value;
        }
        $neg = false;
        if ($v !== '' && ($v[0] === '+' || $v[0] === '-')) {
            $neg = $v[0] === '-';
            $v = \substr($v, 1);
        }
        if ($v === '' || (\PHP_VERSION_ID < 80400
            ? \ltrim($v, '0..9') !== ''
            : \strspn($v, '0123456789') !== \strlen($v))) {
            throw new InvalidArgumentException('Value must be a signed integer or a string containing only digits');
        }
        $digits = ltrim($v, '0');
        $this->value = $digits === '' ? '0' : ($neg ? '-' : '') . $digits;
    }

    public function isNegative(): bool { return str_starts_with($this->value, '-'); }
    public function toString(): string { return $this->value; }
    public function __toString(): string { return $this->value; }
    public function jsonSerialize(): string { return $this->value; }
    public function serialize(): string { return $this->value; }
    public function unserialize(string $data): void { $this->__construct($data); }
    public function __serialize(): array { return ['string' => $this->value]; }
    public function __unserialize(array $data): void
    {
        if (!isset($data['string'])) {
            throw new \ValueError(\sprintf('%s(): Argument #1 ($data) is invalid', __METHOD__));
        }
        $this->unserialize($data['string']);
    }
}
