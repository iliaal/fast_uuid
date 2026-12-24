--TEST--
compat: ordered-time binary codec preserves whole field byte order
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\GuidStringCodec;
use FastUuid\Compat\Codec\OrderedTimeCodec;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidArgumentException;
use FastUuid\Exception\UnsupportedOperationException;

$codec = new OrderedTimeCodec();
$factory = new UuidFactory();
$factory->setCodec($codec);

foreach ([
    '0123abcd-4567-189a-bdef-001122334455' => '189a45670123abcdbdef001122334455',
    'ff007f80-00fe-1011-80ff-ffeeddccbbaa' => '101100feff007f8080ffffeeddccbbaa',
] as $text => $ordered) {
    $bytes = hex2bin($ordered);
    var_dump(bin2hex($codec->encodeBinary(Uuid::fromString($text))) === $ordered);
    var_dump($codec->decodeBytes($bytes)->toString() === $text);
    var_dump($factory->fromBytes($bytes)->getBytes() === $bytes);
}

try {
    $codec->encodeBinary(Uuid::fromString('0123abcd-4567-489a-bdef-001122334455'));
} catch (InvalidArgumentException $e) {
    var_dump($e->getMessage());
}
try {
    $codec->decodeBytes(str_repeat("\x00", 15));
} catch (InvalidArgumentException $e) {
    var_dump($e->getMessage());
}
try {
    $codec->decodeBytes(hex2bin('489a45670123abcdbdef001122334455'));
} catch (UnsupportedOperationException $e) {
    var_dump($e->getMessage());
}

$guid = new GuidStringCodec();
$uuid = Uuid::fromString('0123abcd-4567-189a-bdef-001122334455');
var_dump(bin2hex($guid->encodeBinary($uuid)) === 'cdab230167459a18bdef001122334455');
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
string(38) "Expected a version 1 (time-based) UUID"
string(17) "Expected 16 bytes"
string(65) "Attempting to decode a non-time-based UUID using OrderedTimeCodec"
bool(true)
