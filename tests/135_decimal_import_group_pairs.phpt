--TEST--
UUID decimal import preserves digit-pair boundaries and rejects overflow or malformed bytes
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';
use FastUuid\Uuid;
use FastUuid\Compat\Uuid as CompatUuid;
use FastUuid\Exception\InvalidArgumentException;

// Big-endian multiplication one digit at a time, without native wide integers.
function reference(string $decimal): string {
    $bytes = array_fill(0, 16, 0);
    foreach (str_split($decimal) as $digit) {
        $carry = (int)$digit;
        for ($i = 15; $i >= 0; --$i) {
            $carry += $bytes[$i] * 10;
            $bytes[$i] = $carry & 255;
            $carry >>= 8;
        }
        if ($carry !== 0) throw new RuntimeException('Reference overflow');
    }
    return pack('C*', ...$bytes);
}

$valid = ['0', '340282366920938463463374607431768211455'];
for ($len = 1; $len <= 39; ++$len) {
    $valid[] = '1' . str_repeat('0', $len - 1);
    $valid[] = '2' . substr(str_repeat('9876543210', 4), 0, $len - 1);
}
foreach ($valid as $decimal) {
    $hex = bin2hex(reference($decimal));
    if (bin2hex(Uuid::fromInteger($decimal)->getBytes()) !== $hex ||
        (string)CompatUuid::fromInteger($decimal)->getHex() !== $hex) {
        throw new RuntimeException("Incorrect input: $decimal");
    }
}

$bad = ['', '00', '01', '340282366920938463463374607431768211456',
    str_repeat('9', 39), '1' . str_repeat('0', 39)];
for ($len = 1; $len <= 39; ++$len) {
    $decimal = '1' . str_repeat('2', $len - 1);
    for ($i = 0; $i < $len; ++$i) {
        foreach (["/", ":", "\0", "\xff"] as $byte) {
            $bad[] = substr_replace($decimal, $byte, $i, 1);
        }
    }
}
foreach ($bad as $decimal) {
    foreach ([Uuid::class, CompatUuid::class] as $class) {
        try {
            $class::fromInteger($decimal);
            throw new RuntimeException("Accepted invalid decimal " . bin2hex($decimal));
        } catch (InvalidArgumentException $e) {
            if ($e::class !== InvalidArgumentException::class || $e->getMessage() !== 'Invalid integer') throw $e;
        }
    }
}
echo "OK\n";
?>
--EXPECT--
OK
