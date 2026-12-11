--TEST--
TimestampFirstCombCodec decodes the urn:/uuid: prefixes and braces that StringCodec and ramsey/uuid accept
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidUuidStringException;

$codec = new TimestampFirstCombCodec();
$text = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';
$hex = str_replace('-', '', $text);
$want = $codec->decode($text)->getBytes();

foreach ([
    "urn:uuid:$text", "urn:$text", "uuid:$text", "URN:UUID:$text", "Urn:Uuid:$text",
    '{' . $text . '}', '{' . $hex . '}', 'urn:uuid:{' . $text . '}', "urn:uuid:$hex", 'uuid:{' . $hex . '}',
] as $s) {
    $got = $codec->decode($s);
    echo $s, ': ', var_export($got->getBytes() === $want && $got->toString() === $text, true), "\n";
}

// Under the factory, fromString() takes the same forms as with the default codec.
$factory = new UuidFactory();
$factory->setCodec($codec);
$uuid = $factory->uuid4();
var_dump($factory->fromString('urn:uuid:' . $uuid->toString())->equals($uuid));
var_dump($factory->fromString('{' . $uuid->toString() . '}')->equals($uuid));
var_dump((new StringCodec())->decode("urn:uuid:$text")->toString() === $text);

// Unbalanced braces, doubled prefixes, and bad digits still fail with the ramsey message.
foreach (['{' . $text, $text . '}', "urn:urn:$text", "uuid:urn:$text", "urn:uuid:{$hex}0", "$text\n", 'urn:uuid:'] as $s) {
    try {
        $codec->decode($s);
        echo "no exception\n";
    } catch (InvalidUuidStringException $e) {
        echo json_encode($s), ': ', $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
urn:uuid:6ba7b810-9dad-11d1-80b4-00c04fd430c8: true
urn:6ba7b810-9dad-11d1-80b4-00c04fd430c8: true
uuid:6ba7b810-9dad-11d1-80b4-00c04fd430c8: true
URN:UUID:6ba7b810-9dad-11d1-80b4-00c04fd430c8: true
Urn:Uuid:6ba7b810-9dad-11d1-80b4-00c04fd430c8: true
{6ba7b810-9dad-11d1-80b4-00c04fd430c8}: true
{6ba7b8109dad11d180b400c04fd430c8}: true
urn:uuid:{6ba7b810-9dad-11d1-80b4-00c04fd430c8}: true
urn:uuid:6ba7b8109dad11d180b400c04fd430c8: true
uuid:{6ba7b8109dad11d180b400c04fd430c8}: true
bool(true)
bool(true)
bool(true)
"{6ba7b810-9dad-11d1-80b4-00c04fd430c8": Invalid UUID string
"6ba7b810-9dad-11d1-80b4-00c04fd430c8}": Invalid UUID string
"urn:urn:6ba7b810-9dad-11d1-80b4-00c04fd430c8": Invalid UUID string
"uuid:urn:6ba7b810-9dad-11d1-80b4-00c04fd430c8": Invalid UUID string
"urn:uuid:6ba7b8109dad11d180b400c04fd430c80": Invalid UUID string
"6ba7b810-9dad-11d1-80b4-00c04fd430c8\n": Invalid UUID string
"urn:uuid:": Invalid UUID string
