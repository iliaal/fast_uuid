--TEST--
Compat Type\Integer keeps canonical decimal strings as given and still normalizes every other accepted form
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Type\Integer;
use FastUuid\Compat\Uuid;

$stringable = new class implements Stringable {
    public function __toString(): string { return '0042'; }
};
foreach (['0', '7', '42', '340282366920938463463374607431768211455', '007', '00', '+42', '-0', '-007', '+0',
          $stringable, new Integer('99'), 42, -42, 1.0E+3] as $value) {
    echo var_export(is_object($value) ? (string) $value : $value, true), ' => ',
        var_export((new Integer($value))->toString(), true), "\n";
}
foreach (['', '-', '+', "42\n", ' 42', '4 2', '42a', '0x2a', '1e3', '٣'] as $value) {
    try {
        new Integer($value);
        echo var_export($value, true), " => accepted\n";
    } catch (FastUuid\Exception\InvalidArgumentException $e) {
        echo var_export($value, true), ' => ', $e->getMessage(), "\n";
    }
}

$uuid = Uuid::fromString('a1b2c3d4-e5f6-4718-893a-4b5c6d7e8f90');
$integer = $uuid->getInteger();
echo $integer, ' ', var_export($integer->isNegative(), true), ' ', json_encode($integer), "\n";
echo Uuid::fromString('00000000-0000-0000-0000-000000000001')->getInteger(), ' ',
    Uuid::fromString('00000000-0000-0000-0000-000000000000')->getInteger(), ' ',
    Uuid::fromString('ffffffff-ffff-ffff-ffff-ffffffffffff')->getInteger(), "\n";
echo Uuid::fromInteger((string) $integer)->toString(), "\n";
echo Uuid::uuid2(Uuid::DCE_DOMAIN_PERSON, 1234, null, 0)->getLocalIdentifier(), ' ',
    Uuid::uuid2(Uuid::DCE_DOMAIN_PERSON, 0, null, 0)->getLocalIdentifier(), "\n";
?>
--EXPECT--
'0' => '0'
'7' => '7'
'42' => '42'
'340282366920938463463374607431768211455' => '340282366920938463463374607431768211455'
'007' => '7'
'00' => '0'
'+42' => '42'
'-0' => '0'
'-007' => '-7'
'+0' => '0'
'0042' => '42'
'99' => '99'
42 => '42'
-42 => '-42'
1000.0 => '1000'
'' => Value must be a signed integer or a string containing only digits
'-' => Value must be a signed integer or a string containing only digits
'+' => Value must be a signed integer or a string containing only digits
'42
' => Value must be a signed integer or a string containing only digits
' 42' => Value must be a signed integer or a string containing only digits
'4 2' => Value must be a signed integer or a string containing only digits
'42a' => Value must be a signed integer or a string containing only digits
'0x2a' => Value must be a signed integer or a string containing only digits
'1e3' => Value must be a signed integer or a string containing only digits
'٣' => Value must be a signed integer or a string containing only digits
214933908099603618696507264418038321040 false "214933908099603618696507264418038321040"
1 0 340282366920938463463374607431768211455
a1b2c3d4-e5f6-4718-893a-4b5c6d7e8f90
1234 0
