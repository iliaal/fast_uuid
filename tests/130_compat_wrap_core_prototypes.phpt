--TEST--
compat: Minter::wrapCore() clones a cached prototype by version, and caches one per class on the first wrap
--EXTENSIONS--
fast_uuid
--FILE--
<?php
$loaded = [];
spl_autoload_register(static function (string $class) use (&$loaded): void {
    $loaded[] = $class;
});
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\GuidStringCodec;
use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Internal\Minter;
use FastUuid\Compat\Internal\WrapperClass;
use FastUuid\Compat\Nonstandard\Uuid as NonstandardUuid;
use FastUuid\Compat\Rfc4122\NilUuid;
use FastUuid\Compat\Rfc4122\UuidV4;
use FastUuid\Compat\Rfc4122\UuidV7;

$prototypes = new ReflectionProperty(Minter::class, 'prototypes');
$codecOf = new ReflectionProperty(FastUuid\Compat\Internal\WrapperState::class, 'codec');
$coreOf = new ReflectionProperty(FastUuid\Compat\Internal\WrapperState::class, 'core');

// A cached version is wrapped without the class lookup, so the class that
// holds the lookup tables is not even loaded.
Minter::mintV4();
Minter::mintV7();
$v4 = \FastUuid\Uuid::fromString('00112233-4455-4677-8899-aabbccddeeff');
$v7 = \FastUuid\Uuid::fromString('00112233-4455-7677-8899-aabbccddeeff');
var_dump(get_class(Minter::wrapCore($v4)) === UuidV4::class);
var_dump(get_class(Minter::wrapCore($v7)) === UuidV7::class);
var_dump(in_array('FastUuid\Compat\Internal\WrapperClass', $loaded, true));

// The first wrap and a repeat wrap agree: null, default and other codec.
$guid = new GuidStringCodec();
$ok = true;
foreach (range(1, 8) as $version) {
    $core = \FastUuid\Uuid::fromString("00112233-4455-{$version}677-8899-aabbccddeeff");
    foreach ([[null, null], [new StringCodec(), null], [$guid, $guid]] as [$codec, $stored]) {
        $prototypes->setValue(null, []);
        $a = Minter::wrapCore($core, $codec);
        $b = Minter::wrapCore($core, $codec);
        foreach ([$a, $b] as $wrapper) {
            $ok = $ok && get_class($wrapper) === WrapperClass::VERSION_CLASSES[$version]
                && $wrapper->getCore() === $core
                && $codecOf->getValue($wrapper) === $stored;
        }
        $ok = $ok && $a !== $b;
    }
}
var_dump($ok);

$prototypes->setValue(null, []);
foreach (range(1, 8) as $version) {
    $core = \FastUuid\Uuid::fromString("00112233-4455-{$version}677-8899-aabbccddeeff");
    $ok = $ok && Minter::wrapCore($core, $guid) !== Minter::wrapCore($core, $guid);
}

// Versions 1 to 8 are cached under their number, the rest under a class name.
foreach (['00000000-0000-0000-0000-000000000000', '00112233-4455-0677-8899-aabbccddeeff',
          '00112233-4455-9677-8899-aabbccddeeff', '00112233-4455-4677-0899-aabbccddeeff'] as $text) {
    for ($i = 0; $i < 2; $i++) {
        echo get_class(Minter::wrapCore(\FastUuid\Uuid::fromString($text))), "\n";
    }
}
$keys = array_keys($prototypes->getValue());
sort($keys, SORT_STRING);
var_dump($keys === [1, 2, 3, 4, 5, 6, 7, 8, NonstandardUuid::class, NilUuid::class]);

// Wrapping never writes to the prototype itself.
foreach ($prototypes->getValue() as $prototype) {
    $ok = $ok && !$coreOf->isInitialized($prototype) && $codecOf->getValue($prototype) === null;
}
var_dump($ok);
?>
--EXPECT--
bool(true)
bool(true)
bool(false)
bool(true)
FastUuid\Compat\Rfc4122\NilUuid
FastUuid\Compat\Rfc4122\NilUuid
FastUuid\Compat\Nonstandard\Uuid
FastUuid\Compat\Nonstandard\Uuid
FastUuid\Compat\Nonstandard\Uuid
FastUuid\Compat\Nonstandard\Uuid
FastUuid\Compat\Nonstandard\Uuid
FastUuid\Compat\Nonstandard\Uuid
bool(true)
bool(true)
