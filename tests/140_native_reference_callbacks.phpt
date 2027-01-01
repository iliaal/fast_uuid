--TEST--
Native UUID callbacks consume reference returns without consuming the referenced values
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);

require __DIR__ . '/_autoload.inc';

use FastUuid\Uuid;
use FastUuid\Compat\Uuid as CompatUuid;
use FastUuid\Exception\InvalidArgumentException;

final class RefCore
{
    public int $calls = 0;
    public function __construct(public Uuid $value) {}
    public function &getCore(): Uuid { ++$this->calls; return $this->value; }
}

final class RefString
{
    public int $calls = 0;
    public int $strings = 0;
    public function __construct(public mixed $value, private string $text) {}
    public function &getCore(): mixed { ++$this->calls; return $this->value; }
    public function __toString(): string { ++$this->strings; return $this->text; }
}

final class LocalRefCore
{
    public int $calls = 0;
    public function &getCore(): Uuid
    {
        ++$this->calls;
        $local = Uuid::fromString(Uuid::NAMESPACE_DNS);
        return $local;
    }
}

final class ThrowingRefCore
{
    public int $calls = 0;
    public function &getCore(): Uuid { ++$this->calls; throw new DomainException('core'); }
    public function __toString(): string { throw new LogicException('unexpected fallback'); }
}

$core = Uuid::fromString(Uuid::NAMESPACE_DNS);
$other = Uuid::fromString('00112233-4455-4677-8899-aabbccddeeff');
$ops = [
    fn($v) => $core->equals($v),
    fn($v) => $core->compareTo($v),
    fn($v) => Uuid::uuid3($v, 'www.example.com')->toString(),
    fn($v) => Uuid::uuid5($v, 'www.example.com')->toString(),
];
foreach ([new RefCore($core), new RefString($core, $other->toString())] as $wrapper) {
    foreach ($ops as $i => $op) {
        try {
            var_dump($op($wrapper) === $op($core) && $wrapper->calls === $i + 1
                && $wrapper->value === $core && ($wrapper->strings ?? 0) === 0);
        } catch (Throwable $e) {
            var_dump(false);
        }
    }
}
$local = new LocalRefCore();
foreach ($ops as $i => $op) {
    try {
        var_dump($op($local) === $op($core) && $local->calls === $i + 1);
    } catch (Throwable $e) {
        var_dump(false);
    }
}
foreach ([null, 42, new stdClass()] as $wrong) {
    $wrapper = new RefString($wrong, $core->toString());
    foreach ($ops as $i => $op) {
        var_dump($op($wrapper) === $op($core) && $wrapper->calls === $i + 1
            && $wrapper->strings === $i + 1 && $wrapper->value === $wrong);
    }
}
foreach ($ops as $op) {
    $wrapper = new ThrowingRefCore();
    try {
        $op($wrapper);
        var_dump(false);
    } catch (DomainException $e) {
        var_dump($e->getMessage() === 'core' && $wrapper->calls === 1);
    }
}

class RefTimestamp extends DateTimeImmutable
{
    public int $value = 1700000000;
    public int $calls = 0;
    public function &getTimestamp(): int { ++$this->calls; return $this->value; }
}
class RefFormat extends DateTime
{
    public string $value = '654321';
    public int $calls = 0;
    public function &format(string $format): string
    {
        if ($format !== 'u') throw new LogicException('unexpected format');
        ++$this->calls;
        return $this->value;
    }
}
final class BadRefTimestamp extends DateTimeImmutable
{
    public mixed $value;
    public int $calls = 0;
    #[ReturnTypeWillChange]
    public function &getTimestamp() { ++$this->calls; return $this->value; }
    public function format(string $format): string { throw new LogicException('unexpected format'); }
}
final class ThrowingRefTimestamp extends DateTimeImmutable
{
    public int $calls = 0;
    public function &getTimestamp(): int { ++$this->calls; throw new DomainException('timestamp'); }
    public function format(string $format): string { throw new LogicException('unexpected format'); }
}
final class RefBoth extends RefTimestamp
{
    public string $micro = '654321';
    public int $formats = 0;
    public bool $throw = false;
    public function &format(string $format): string
    {
        ++$this->formats;
        if ($this->throw) throw new DomainException('format');
        // Modify the referenced timestamp after it was read: use its original value.
        $this->value += 1;
        return $this->micro;
    }
}
function dateV7(DateTimeInterface $d): string { return substr(Uuid::uuid7($d)->getBytes(), 0, 8); }
function dateV1(DateTimeInterface $d): string { return Uuid::fromDateTime($d, '0123456789ab', 5)->toString(); }
function compatV7(DateTimeInterface $d): string { return substr(CompatUuid::uuid7($d)->getBytes(), 0, 8); }
function compatV1(DateTimeInterface $d): string { return CompatUuid::fromDateTime($d, '0123456789ab', 5)->toString(); }
$want = new DateTimeImmutable('@1700000000.654321');
foreach (['dateV7', 'dateV1', 'compatV7', 'compatV1'] as $call) {
    foreach ([new RefTimestamp('@1.654321'), new RefFormat('@1700000000.000001'), new RefBoth('@1')] as $date) {
        try {
            var_dump($call($date) === $call($want) && $date->calls === 1
                && ($date instanceof RefBoth ? $date->formats === 1 && $date->value === 1700000001
                    && $date->micro === '654321' : $date->value === ($date instanceof RefTimestamp ? 1700000000 : '654321')));
        } catch (Throwable $e) {
            var_dump(false);
        }
    }
    foreach (['12345', '12345x'] as $invalid) {
        $date = new RefFormat('@1700000000');
        $date->value = $invalid;
        try {
            $call($date);
            var_dump(false);
        } catch (InvalidArgumentException $e) {
            var_dump($e->getMessage() === 'DateTime format("u") must return six decimal digits'
                && $date->calls === 1 && $date->value === $invalid);
        }
    }
    foreach ([null, '1700000000'] as $invalid) {
        $date = new BadRefTimestamp('@1');
        $date->value = $invalid;
        try {
            $call($date);
            var_dump(false);
        } catch (InvalidArgumentException $e) {
            var_dump($e->getMessage() === 'DateTime getTimestamp() must return an int'
                && $date->calls === 1 && $date->value === $invalid);
        }
    }
    $date = new ThrowingRefTimestamp('@1');
    try {
        $call($date);
        var_dump(false);
    } catch (DomainException $e) {
        var_dump($e->getMessage() === 'timestamp' && $date->calls === 1);
    }
    $date = new RefBoth('@1');
    $date->throw = true;
    try {
        $call($date);
        var_dump(false);
    } catch (DomainException $e) {
        var_dump($e->getMessage() === 'format' && $date->calls === 1 && $date->formats === 1
            && $date->value === 1700000000 && $date->micro === '654321');
    } catch (Throwable $e) {
        var_dump(false);
    }
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
