--TEST--
UUID decimal conversion at the 10^19 split boundaries
--EXTENSIONS--
fast_uuid
--FILE--
<?php
use FastUuid\Uuid;

// Values sit on the edges of the split in fu_to_decimal(): below and at
// 2^64, a quotient by 10^19 below and at 10^19, the largest values, and
// zero runs inside the 19-digit groups.
$cases = [
    ['00000000000000000000000000000000', '0'],
    ['00000000000000000000000000000001', '1'],
    ['00000000000000000000000000000009', '9'],
    ['0000000000000000000000000000000a', '10'],
    ['00000000000000000000000000000063', '99'],
    ['00000000000000000000000000000064', '100'],
    ['00000000000000000000000000000065', '101'],
    ['0000000000000000000000000000044b', '1099'],
    ['00000000000000000000000000002711', '10001'],
    ['00000000000000000de0b6b3a7640000', '1000000000000000000'],
    ['00000000000000008ac7230489e80003', '10000000000000000003'],
    ['0000000000000035ab028ac154b80007', '990000000000000000007'],
    ['000000000000003635c9adc5dea00007', '1000000000000000000007'],
    ['0000000000000036c090d0ca68880007', '1010000000000000000007'],
    ['00000000000000008ac7230489e7ffff', '9999999999999999999'],
    ['00000000000000008ac7230489e80000', '10000000000000000000'],
    ['00000000000000008ac7230489e80001', '10000000000000000001'],
    ['0000000000000000ffffffffffffffff', '18446744073709551615'],
    ['00000000000000010000000000000000', '18446744073709551616'],
    ['00000000000000010000000000000001', '18446744073709551617'],
    ['00000000204fce5e3e25026110000001', '10000000000000000000000000001'],
    ['4b3b4ca85a86c47a098a223fffffffff', '99999999999999999999999999999999999999'],
    ['4b3b4ca85a86c47a098a224000000000', '100000000000000000000000000000000000000'],
    ['4b3b4ca85a86c47a098a224000000001', '100000000000000000000000000000000000001'],
    ['4b3b4ca85a86c47a9451454489e80000', '100000000000000000010000000000000000000'],
    ['8ac7230489e7ffffffffffffffffffff', '184467440737095516159999999999999999999'],
    ['8ac7230489e800000000000000000000', '184467440737095516160000000000000000000'],
    ['8ac7230489e800000000000000000001', '184467440737095516160000000000000000001'],
    ['e1b1e5f90f944d6ea76589c489e7ffff', '300000000000000000009999999999999999999'],
    ['ffffffffffffffffffffffffffffffff', '340282366920938463463374607431768211455'],
    ['80000000000000000000000000000000', '170141183460469231731687303715884105728'],
    ['8ac7230489e7ffff0000000000000000', '184467440737095516141553255926290448384'],
    ['0785ee10d5da46d900f436a000000000', '10000000000000000000000000000000000000'],
    ['4b3b4ca85a86c47a098a22403b9aca00', '100000000000000000000000000001000000000'],
    ['4b3b4ca85a86c47a4eedb3c244f40000', '100000000000000000005000000000000000000'],
];
foreach ($cases as [$hex, $decimal]) {
    $bytes = hex2bin($hex);
    $got = Uuid::fromBytes($bytes)->getInteger();
    if ($got !== $decimal || Uuid::fromInteger($decimal)->getBytes() !== $bytes) {
        echo "Incorrect conversion for {$hex}: {$got}\n";
    }
}

// Reference: long division of the hex digits by 10^7 in native ints.
function ref_decimal(string $hex): string
{
    $digits = array_map('hexdec', str_split($hex));
    $out = '';
    while ($digits) {
        $rem = 0;
        $next = [];
        foreach ($digits as $d) {
            $cur = $rem * 16 + $d;
            $q = intdiv($cur, 10000000);
            $rem = $cur - $q * 10000000;
            if ($next || $q) {
                $next[] = $q;
            }
        }
        $digits = $next;
        $out = ($digits ? str_pad((string) $rem, 7, '0', STR_PAD_LEFT) : (string) $rem) . $out;
    }
    return $out;
}

mt_srand(126);
$bad = 0;
for ($i = 0; $i < 3000; $i++) {
    $bytes = '';
    for ($j = 0; $j < 16; $j++) {
        $bytes .= chr($i % 3 === 0 && mt_rand(0, 2) === 0 ? 0 : mt_rand(0, 255));
    }
    $bytes = str_repeat("\0", $i % 17) . substr($bytes, $i % 17);
    $want = ref_decimal(bin2hex($bytes));
    if (Uuid::fromBytes($bytes)->getInteger() !== $want || Uuid::fromInteger($want)->getBytes() !== $bytes) {
        $bad++;
    }
}
echo "cases: ", count($cases), ", random mismatches: {$bad}\n";
?>
--EXPECT--
cases: 35, random mismatches: 0
