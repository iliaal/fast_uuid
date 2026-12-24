--TEST--
Compat clock sequences mask variant bits and retain four hexadecimal digits
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Nonstandard\Fields as NonstandardFields;
use FastUuid\Compat\Rfc4122\Fields;
use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Uuid;

$prefix = hex2bin('0123456789ab1cde');
$node = hex2bin('001122334455');
$rfc = $nonstandard = true;
for ($bits = 0; $bits <= 0xffff; $bits++) {
    $bytes = $prefix . pack('n', $bits) . $node;
    $expect = sprintf('%04x', $bits & 0x3fff);
    $field = (new NonstandardFields($bytes))->getClockSeq();
    $nonstandard = $nonstandard && $field instanceof Hexadecimal && (string) $field === $expect;
    if (($bits & 0xc000) === 0x8000) {
        $field = (new Fields($bytes))->getClockSeq();
        $rfc = $rfc && $field instanceof Hexadecimal && (string) $field === $expect;
    }
}
var_dump($rfc, $nonstandard);
var_dump((string) Uuid::fromString('01234567-89ab-1cde-800f-001122334455')->getFields()->getClockSeq());
var_dump((string) Uuid::fromString('01234567-89ab-1cde-ff01-001122334455')->getFields()->getClockSeq());
var_dump((string) (new Fields(str_repeat("\0", 16)))->getClockSeq());
var_dump((string) (new Fields(str_repeat("\xff", 16)))->getClockSeq());
var_dump((string) (new NonstandardFields(str_repeat("\xff", 16)))->getClockSeq());
?>
--EXPECT--
bool(true)
bool(true)
string(4) "000f"
string(4) "3f01"
string(4) "0000"
string(4) "ffff"
string(4) "3fff"
