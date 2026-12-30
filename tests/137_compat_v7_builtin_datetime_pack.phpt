--TEST--
Compat custom UUIDv7 generator: exact DateTime milliseconds, range and subclass contracts
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Provider\RandomGeneratorInterface;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidArgumentException;

$provider = new class implements RandomGeneratorInterface {
    public int $calls = 0;
    public string $bytes = "\xff\x00\xff\x12\x34\x56\x78\x9a\xbc\xde";
    public function generate(int $length): string {
        $this->calls++;
        return $this->bytes;
    }
};
$factory = new UuidFactory();
$factory->setRandomGenerator($provider);
Uuid::setFactory($factory);

$cases = [
    ['@0.000999', '000000000000'],
    ['@0.001000', '000000000001'],
    ['@0.999999', '0000000003e7'],
    ['@1.000000', '0000000003e8'],
    ['@65.535999', '00000000ffff'],
    ['@65.536000', '000000010000'],
    ['@4294967.295999', '0000ffffffff'],
    ['@4294967.296000', '000100000000'],
    ['@2147483648.000999', '01f400000000'],
    ['@281474976710.655999', 'ffffffffffff'],
];
$ok = true;
foreach ([DateTime::class, DateTimeImmutable::class] as $class) {
    foreach ($cases as [$stamp, $prefix]) {
        foreach (['UTC', 'America/Toronto', 'Asia/Kolkata'] as $zone) {
            $date = (new $class($stamp))->setTimezone(new DateTimeZone($zone));
            $expected = $prefix . '7ff0bf123456789abcde';
            $ok = $ok && bin2hex($factory->uuid7($date)->getCore()->getBytes()) === $expected
                && bin2hex(Uuid::uuid7($date)->getCore()->getBytes()) === $expected;
        }
    }
}
var_dump($ok);
var_dump($provider->calls === count($cases) * 2 * 3 * 2
    && $provider->bytes === "\xff\x00\xff\x12\x34\x56\x78\x9a\xbc\xde");

$before = $provider->calls;
foreach (['@-0.000001', '@-1.000000', '@281474976710.656000', '@281474976711',
          '@9223372036854775807'] as $stamp) {
    try {
        Uuid::uuid7(new DateTimeImmutable($stamp));
        var_dump(false);
    } catch (InvalidArgumentException $e) {
        var_dump($e->getMessage() === ($stamp[1] === '-'
            ? 'uuid7 does not support dates before 1970-01-01'
            : 'uuid7 timestamp out of range (max ~year 10889)'));
    }
}
var_dump($provider->calls === $before);

// A subclass owns both accessor contracts; calling format('Uv') would
// bypass getTimestamp() and the six-digit fraction it supplies.
class V7OverrideDate extends DateTimeImmutable {
    public function getTimestamp(): int { return 1; }
    public function format(string $format): string {
        if ($format === 'u') return '234999';
        throw new LogicException('Unexpected format: ' . $format);
    }
}
class V7BadFraction extends DateTime {
    public function getTimestamp(): int { return 1; }
    public function format(string $format): string { return 'bad'; }
}
$date = new V7OverrideDate('@1000');
var_dump(bin2hex(Uuid::uuid7($date)->getCore()->getBytes()) === '0000000004d27ff0bf123456789abcde');
$before = $provider->calls;
try {
    $factory->uuid7(new V7BadFraction('@1000'));
    var_dump(false);
} catch (InvalidArgumentException $e) {
    var_dump($e->getMessage() === 'DateTime format("u") must return six decimal digits'
        && $provider->calls === $before);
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
