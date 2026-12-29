--TEST--
Custom UUIDv7 random bytes and timestamp boundaries survive factory packing
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\GuidStringCodec;
use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\Provider\RandomGeneratorInterface;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidArgumentException;

$provider = new class implements RandomGeneratorInterface {
    public string $bytes;
    public array $calls = [];
    public function generate(int $length): string {
        $this->calls[] = $length;
        return $this->bytes;
    }
};
$factory = new UuidFactory();
$factory->setRandomGenerator($provider);
Uuid::setFactory($factory);
$dates = [
    ['000000000000', new DateTimeImmutable('@0')],
    ['00000000ffff', new DateTime('@65.535999')],
    ['000000010000', new DateTimeImmutable('@65.536')],
    ['0000ffffffff', new DateTimeImmutable('@4294967.295')],
    ['000100000000', new DateTime('@4294967.296')],
    ['ffffffffffff', new DateTimeImmutable('@281474976710.655999')],
    ['000000000401', new class('@1.025999') extends DateTimeImmutable {}],
];
if (PHP_INT_SIZE >= 8) {
    foreach (['000000000000', '00000000ffff', '000000010000', '0000ffffffff',
              '000100000000', 'ffffffffffff'] as $hex) {
        $dates[] = [$hex, hexdec($hex)];
    }
}

$ok = true;
foreach ([new StringCodec(), new GuidStringCodec(), new TimestampFirstCombCodec()] as $codec) {
    $factory->setCodec($codec);
    foreach ($dates as [$prefix, $date]) {
        for ($i = 0; $i < 256; $i++) {
            $provider->bytes = chr($i) . chr(255 - $i) . chr(($i * 37) & 255)
                . "\x00\xff\x12\x80\x7f" . chr($i) . chr($i ^ 255);
            // First 12 supplied random bits form rand_a; the low six bits
            // of the third byte and remaining seven bytes form rand_b.
            $expected = hex2bin($prefix) . chr(0x70 | ($i >> 4))
                . chr((($i & 15) << 4) | ((255 - $i) >> 4))
                . chr(0x80 | (($i * 37) & 63)) . substr($provider->bytes, 3);
            $u = Uuid::uuid7($date);
            $ok = $ok && $u->getCore()->getBytes() === $expected
                && $u->getVersion() === 7 && $u->getVariant() === 2
                && $codec->decodeBytes($u->getBytes())->getCore()->getBytes() === $expected
                && $codec->decode($u->toString())->getCore()->getBytes() === $expected;
        }
    }
}
var_dump($ok);
var_dump(count($provider->calls) === count($dates) * 256 * 3
    && array_unique($provider->calls) === [10]);

// A provider can return a retained or interned string. Stamping the local
// value must not mutate that buffer or any earlier UUID. Exhaust the first
// two bytes, including the discarded low nibble, and exercise both public
// entry points with all possible third bytes and nonuniform tails.
$factory->setCodec(new StringCodec());
$ok = true;
$previous = null;
for ($i = 0; $i < 65536; $i++) {
    $third = ($i ^ ($i >> 8)) & 255;
    $original = pack('nC', $i, $third) . "\x00\xff\x80\x7f" . pack('nC', $i ^ 65535, $third ^ 255);
    $provider->bytes = $original;
    $expected = "\0\0\0\0\0\0"
        . pack('nC', 0x7000 | ($i >> 4), 0x80 | ($third & 63))
        . substr($original, 3);
    $u = ($i & 1) ? Uuid::uuid7(0) : $factory->uuid7(0);
    $ok = $ok && $u->getBytes() === $expected && $provider->bytes === $original
        && ($previous === null || $previous->getBytes() === $previousBytes);
    $previous = $u;
    $previousBytes = $expected;
}
$provider->bytes = "\xff\x00\xff\x12\x34\x56\x78\x9a\xbc\xde";
$first = $factory->uuid7(0);
$second = Uuid::uuid7(0);
$ok = $ok && $first->getBytes() === $second->getBytes()
    && $provider->bytes === "\xff\x00\xff\x12\x34\x56\x78\x9a\xbc\xde";
var_dump($ok);

foreach ([0, 9, 11] as $length) {
    $provider->bytes = str_repeat("\x00", $length);
    try {
        $factory->uuid7(0);
        var_dump(false);
    } catch (InvalidArgumentException $e) {
        var_dump($e->getMessage() === "Random generator must return exactly 10 bytes for uuid7, got $length");
    }
}
$called = count($provider->calls);
foreach ([-1, new DateTimeImmutable('@281474976710.656000')] as $date) {
    try {
        $factory->uuid7($date);
        var_dump(false);
    } catch (InvalidArgumentException $e) {
        var_dump(count($provider->calls) === $called);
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
