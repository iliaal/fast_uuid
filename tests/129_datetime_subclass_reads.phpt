--TEST--
uuid7() and fromDateTime() read a DateTime subclass's time directly unless it overrides getTimestamp() or format()
--EXTENSIONS--
fast_uuid
--FILE--
<?php
use FastUuid\Uuid;

class PlainDate extends DateTime {}
class PlainImmutable extends DateTimeImmutable {}
class PlainChild extends PlainImmutable {}

trait CountsCalls
{
    public static array $calls = [];
}

class OwnFormat extends DateTimeImmutable
{
    use CountsCalls;
    public function format(string $format): string
    {
        self::$calls[] = "format($format)";
        return $format === 'u' ? '654321' : parent::format($format);
    }
}

class OwnFormatChild extends OwnFormat {}

class OwnTimestamp extends DateTimeImmutable
{
    use CountsCalls;
    public function getTimestamp(): int
    {
        self::$calls[] = 'getTimestamp()';
        return parent::getTimestamp() + 100;
    }
}

class Throwing extends DateTimeImmutable
{
    public string $in = '';
    public function getTimestamp(): int
    {
        return $this->in === 'getTimestamp' ? throw new DomainException('ts') : parent::getTimestamp();
    }
    public function format(string $format): string
    {
        return $this->in === 'format' ? throw new DomainException('format') : parent::format($format);
    }
}

class Uninitialized extends DateTimeImmutable
{
    public function __construct() {}
}

// The timestamp fields only: the rest of a v7 is random, and v1 gets a fixed node and clock sequence.
function v7(DateTimeInterface $d): string { return bin2hex(substr(Uuid::uuid7($d)->getBytes(), 0, 8)); }
function v1(DateTimeInterface $d): string { return Uuid::fromDateTime($d, '0123456789ab', 5)->toString(); }
function outcome(callable $call, DateTimeInterface $d): string
{
    try {
        return $call($d);
    } catch (Throwable $e) {
        return get_class($e) . ': ' . $e->getMessage();
    }
}

echo "same result as the built-in class:\n";
$times = [
    '@0', '@0.000001', '@-0.000001', '@-1.5', '@1700000000.123456', '@1700000000.999999',
    '@-12219292800', '@-12219292800.000001', '@281474976710.655999', '@281474976710.656000',
    '2026-11-01 01:30:00.25 America/New_York', '2026-07-01 12:00:00.5 +05:45',
];
$same = $rows = 0;
foreach ($times as $time) {
    foreach (['PlainDate' => 'DateTime', 'PlainImmutable' => 'DateTimeImmutable', 'PlainChild' => 'DateTimeImmutable'] as $sub => $base) {
        foreach (['v7', 'v1'] as $call) {
            $rows++;
            $want = outcome($call, new $base($time));
            $got = outcome($call, new $sub($time));
            if ($got === $want) $same++; else echo "$sub $call $time: $got, expected $want\n";
        }
    }
}
echo "$same of $rows\n";

echo "overrides are called and used:\n";
$plain = new DateTimeImmutable('@1700000000.654321');
var_dump(v7(new OwnFormat('@1700000000.000001')) === v7($plain), OwnFormat::$calls);
OwnFormat::$calls = [];
var_dump(v1(new OwnFormatChild('@1700000000.000001')) === v1($plain), OwnFormat::$calls);
var_dump(v7(new OwnTimestamp('@1699999900.654321')) === v7($plain), OwnTimestamp::$calls);

echo "exceptions:\n";
foreach (['getTimestamp', 'format'] as $method) {
    $d = new Throwing('@1700000000');
    $d->in = $method;
    echo outcome('v7', $d), "\n", outcome('v1', $d), "\n";
}
try {
    Uuid::uuid7(new Uninitialized());
    echo "accepted\n";
} catch (Error $e) {
    echo "Error for a skipped parent constructor\n";
}

// format() builds its result in a heap buffer larger than a UUID object, so a call shows up in the peak.
function peakGrowth(DateTimeInterface $d): int
{
    Uuid::uuid7($d);
    $fill = [];
    while (memory_get_usage() < memory_get_peak_usage()) $fill[] = str_repeat('x', 200);
    $before = memory_get_peak_usage();
    Uuid::uuid7($d);
    return memory_get_peak_usage() - $before;
}
$forwarding = new class('@1700000000.123456') extends DateTimeImmutable {
    public function getTimestamp(): int { return parent::getTimestamp(); }
};
echo "format() calls:\n";
$builtin = peakGrowth(new DateTimeImmutable('@1700000000.123456'));
var_dump(peakGrowth(new PlainImmutable('@1700000000.123456')) === $builtin);
var_dump(peakGrowth(new PlainDate('@1700000000.123456')) === $builtin);
var_dump(getenv('USE_ZEND_ALLOC') === '0' || peakGrowth($forwarding) > $builtin);
?>
--EXPECT--
same result as the built-in class:
72 of 72
overrides are called and used:
bool(true)
array(1) {
  [0]=>
  string(9) "format(u)"
}
bool(true)
array(1) {
  [0]=>
  string(9) "format(u)"
}
bool(true)
array(1) {
  [0]=>
  string(14) "getTimestamp()"
}
exceptions:
DomainException: ts
DomainException: ts
DomainException: format
DomainException: format
Error for a skipped parent constructor
format() calls:
bool(true)
bool(true)
bool(true)
