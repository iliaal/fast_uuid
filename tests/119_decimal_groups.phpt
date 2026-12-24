--TEST--
UUID decimal conversion preserves carry boundaries and zero-padded inner groups
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Uuid as CompatUuid;
use FastUuid\Exception\InvalidArgumentException;
use FastUuid\Uuid;

$cases = [
    ['00000000000000000000000000000000', '0'],
    ['00000000000000000000000000000001', '1'],
    ['0000000000000000000000003b9ac9ff', '999999999'],
    ['0000000000000000000000003b9aca00', '1000000000'],
    ['0000000000000000000000003b9aca01', '1000000001'],
    ['0000000000000000000000003b9aca0a', '1000000010'],
    ['000000000000000000000000ffffffff', '4294967295'],
    ['00000000000000000000000100000000', '4294967296'],
    ['00000000000000000000000100000001', '4294967297'],
    ['00000000000000000de0b6b3a763ffff', '999999999999999999'],
    ['00000000000000000de0b6b3a7640000', '1000000000000000000'],
    ['00000000000000000de0b6b3a7640001', '1000000000000000001'],
    ['0000000000000000ffffffffffffffff', '18446744073709551615'],
    ['00000000000000010000000000000000', '18446744073709551616'],
    ['00000000000000010000000000000001', '18446744073709551617'],
    ['00000000033b2e3c9fd0803ce7ffffff', '999999999999999999999999999'],
    ['00000000033b2e3c9fd0803ce8000000', '1000000000000000000000000000'],
    ['00000000033b2e3c9fd0803ce8000001', '1000000000000000000000000001'],
    ['00000000ffffffffffffffffffffffff', '79228162514264337593543950335'],
    ['00000001000000000000000000000000', '79228162514264337593543950336'],
    ['00000001000000000000000000000001', '79228162514264337593543950337'],
    ['00c097ce7bc90715b34b9f0fffffffff', '999999999999999999999999999999999999'],
    ['00c097ce7bc90715b34b9f1000000000', '1000000000000000000000000000000000000'],
    ['00c097ce7bc90715b34b9f1000000001', '1000000000000000000000000000000000001'],
    ['ffffffffffffffffffffffffffffffff', '340282366920938463463374607431768211455'],
];
foreach ($cases as [$hex, $decimal]) {
    $bytes = hex2bin($hex);
    if (Uuid::fromBytes($bytes)->getInteger() !== $decimal
        || Uuid::fromInteger($decimal)->getBytes() !== $bytes
        || (string) CompatUuid::fromInteger($decimal)->getHex() !== $hex) {
        throw new RuntimeException("Incorrect conversion for {$hex}");
    }
}
$sample = '100000000000000000000000000000000000000';
$invalid = ['', '00', '01', '+1', str_repeat('9', 40), '340282366920938463463374607431768211456'];
foreach ([0, 2, 3, 11, 12, 38] as $offset) {
    $invalid[] = substr_replace($sample, ':', $offset, 1);
    $invalid[] = substr_replace($sample, '/', $offset, 1);
    $invalid[] = substr_replace($sample, "\0", $offset, 1);
}
foreach ($invalid as $decimal) {
    foreach ([Uuid::class, CompatUuid::class] as $class) {
        try {
            $class::fromInteger($decimal);
            throw new RuntimeException("Accepted invalid decimal " . bin2hex($decimal));
        } catch (InvalidArgumentException $e) {
            if ($e::class !== InvalidArgumentException::class || $e->getMessage() !== 'Invalid integer') {
                throw $e;
            }
        }
    }
}
echo "OK\n";
?>
--EXPECT--
OK
