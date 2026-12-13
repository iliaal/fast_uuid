--TEST--
Compat Type\Hexadecimal keeps lowercase hex as given and still normalizes every other accepted form
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Uuid;

$stringable = new class implements Stringable {
    public function __toString(): string { return 'ABcd'; }
};
foreach (['0', 'deadbeef', '0123456789abcdef', 'ABCDEF', 'aB12', '0xab12', '0Xab', '0x0', $stringable, new Hexadecimal('ff')] as $value) {
    echo var_export((string) $value, true), ' => ', var_export((new Hexadecimal($value))->toString(), true), "\n";
}
foreach (['', '0x', "ab\n", 'abg', ' ab', 'x0'] as $value) {
    try {
        new Hexadecimal($value);
        echo var_export($value, true), " => accepted\n";
    } catch (FastUuid\Exception\InvalidArgumentException $e) {
        echo var_export($value, true), ' => ', $e->getMessage(), "\n";
    }
}

$uuid = Uuid::fromString('A1B2C3D4-E5F6-1718-893A-4B5C6D7E8F90');
$fields = $uuid->getFields();
echo $uuid->getHex(), ' ', $fields->getTimeLow(), ' ', $fields->getTimeMid(), ' ', $fields->getTimeHiAndVersion(), ' ',
    $fields->getClockSeqHiAndReserved(), ' ', $fields->getClockSeqLow(), ' ', $fields->getClockSeq(), ' ',
    $fields->getNode(), ' ', $fields->getTimestamp(), "\n";
?>
--EXPECT--
'0' => '0'
'deadbeef' => 'deadbeef'
'0123456789abcdef' => '0123456789abcdef'
'ABCDEF' => 'abcdef'
'aB12' => 'ab12'
'0xab12' => 'ab12'
'0Xab' => 'ab'
'0x0' => '0'
'ABcd' => 'abcd'
'ff' => 'ff'
'' => Value must be a hexadecimal number
'0x' => Value must be a hexadecimal number
'ab
' => Value must be a hexadecimal number
'abg' => Value must be a hexadecimal number
' ab' => Value must be a hexadecimal number
'x0' => Value must be a hexadecimal number
a1b2c3d4e5f61718893a4b5c6d7e8f90 a1b2c3d4 e5f6 1718 89 3a 093a 4b5c6d7e8f90 718e5f6a1b2c3d4
