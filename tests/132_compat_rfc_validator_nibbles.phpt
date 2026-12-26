--TEST--
compat RFC validator checks the version and variant nibbles after validating the complete UUID
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Rfc4122\Validator;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;

$v = new Validator();
$factory = new UuidFactory();
$factory->setValidator($v);
Uuid::setFactory($factory);

$canonical = '00112233-4455-1677-8899-aabbccddeeff';
$prefixes = ['', 'urn:', 'UUID:', 'UrN:Uuid:'];
$check = static function (string $input, bool $expected) use ($v): void {
    if ($v->validate($input) !== $expected || Uuid::isValid($input) !== $expected) {
        throw new RuntimeException('Unexpected validation result for ' . bin2hex($input));
    }
};

foreach (str_split('0123456789abcdefABCDEF') as $version) {
    foreach (str_split('0123456789abcdefABCDEF') as $variant) {
        $input = $canonical;
        $input[14] = $version;
        $input[19] = $variant;
        $expected = in_array($version, str_split('12345678'), true)
            && in_array($variant, str_split('89abAB'), true);
        foreach ($prefixes as $prefix) {
            $check($prefix . $input, $expected);
            $check($prefix . '{' . $input . '}', $expected);
        }
    }
}
foreach ($prefixes as $prefix) {
    foreach ([Uuid::NIL, Uuid::MAX, strtoupper(Uuid::MAX)] as $special) {
        $check($prefix . $special, true);
        $check($prefix . '{' . $special . '}', true);
    }
    for ($offset = 0; $offset < 36; ++$offset) {
        foreach (["\0", "\xff", "\n", 'g', '/'] as $bad) {
            $input = $canonical;
            $input[$offset] = $bad;
            $check($prefix . $input, false);
            $check($prefix . '{' . $input . '}', false);
        }
    }
}
foreach (['', substr($canonical, 1), $canonical . '}', '{' . $canonical, '{{' . $canonical . '}}',
    'urn:uuid:urn:' . $canonical, 'urn:uuid:{' . substr($canonical, 1) . '}',
    substr_replace(Uuid::NIL, '1', 35, 1), substr_replace(Uuid::MAX, 'e', 35, 1)] as $input) {
    $check($input, false);
}
var_dump(true);
?>
--EXPECT--
bool(true)
