--TEST--
compat: codecs read a built-in wrapper's core without its accessors, default fromBytes() skips the codec, and overrides are still called
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\AbstractUuid;
use FastUuid\Compat\Codec\CodecInterface;
use FastUuid\Compat\Codec\GuidStringCodec;
use FastUuid\Compat\Codec\OrderedTimeCodec;
use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\Guid\Guid;
use FastUuid\Compat\Internal\WrapperClass;
use FastUuid\Compat\Rfc4122\UuidV1;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;

$codecs = [new StringCodec(), new OrderedTimeCodec(), new TimestampFirstCombCodec(), new GuidStringCodec()];
$short = static fn (string|object $c): string => \substr(\strrchr(\is_string($c) ? $c : $c::class, '\\'), 1);

// A wrapper without a core makes the first core read throw, so the trace names
// every accessor and lookup on the way there.
echo "calls before the core read\n";
foreach ($codecs as $codec) {
    foreach (['encode', 'encodeBinary'] as $method) {
        $bare = (new ReflectionClass(UuidV1::class))->newInstanceWithoutConstructor();
        try {
            $codec->$method($bare);
            echo "no error\n";
        } catch (Error $e) {
            $calls = \array_column($e->getTrace(), 'function');
            echo $short($codec), " $method: ",
                \implode(',', \array_intersect($calls, ['coreFrom', 'getCore', 'getVersion'])) ?: 'none', "\n";
        }
    }
}

// An open subclass may override both accessors.
final class CountingUuid extends AbstractUuid
{
    public array $calls = [];
    public function __construct(\FastUuid\Uuid $core) { $this->core = $core; }
    public function getCore(): \FastUuid\Uuid { $this->calls[] = 'getCore'; return parent::getCore(); }
    public function getVersion(): ?int { $this->calls[] = 'getVersion'; return parent::getVersion(); }
}

echo "overrides called\n";
$v1 = '00112233-4455-1677-8899-aabbccddeeff';
foreach ($codecs as $codec) {
    $open = new CountingUuid(\FastUuid\Uuid::fromString($v1));
    echo $short($codec), ' ', \bin2hex($codec->encodeBinary($open)), ' ', \implode(',', $open->calls), "\n";
}

echo "layouts\n";
$inputs = [
    Uuid::NIL, Uuid::MAX,
    '00112233-4455-0677-8899-aabbccddeeff', '00112233-4455-9677-8899-aabbccddeeff',
    '00112233-4455-1677-0899-aabbccddeeff', '00112233-4455-4677-c899-aabbccddeeff',
];
for ($v = 1; $v <= 8; $v++) {
    $inputs[] = "00112233-4455-{$v}677-8899-aabbccddeeff";
}
$classes = [];
$same = true;
foreach ($inputs as $string) {
    $uuid = Uuid::fromString($string);
    $classes[$uuid::class] = true;
    $h = \str_replace('-', '', $string);
    $p = \str_split($h, 2);
    $comb = \substr($h, 20, 12) . \substr($h, 12, 8) . \substr($h, 0, 12);
    $guid = $p[3] . $p[2] . $p[1] . $p[0] . $p[5] . $p[4] . $p[7] . $p[6] . \substr($h, 16);
    $same = $same
        && \bin2hex($codecs[0]->encodeBinary($uuid)) === $h
        && $codecs[0]->encode($uuid) === $string
        && \bin2hex($codecs[2]->encodeBinary($uuid)) === $comb
        && \str_replace('-', '', $codecs[2]->encode($uuid)) === $comb
        && \bin2hex($codecs[3]->encodeBinary($uuid)) === $guid
        && \bin2hex((new Guid($uuid))->getBytes()) === $guid
        && \bin2hex($codecs[3]->encodeBinary(new Guid($uuid))) === $guid
        && $codecs[3]->decodeBytes(\hex2bin($guid))->toString() === $string
        && \bin2hex($codecs[2]->decodeBytes(\hex2bin($comb))->getBytes()) === $comb
        && $codecs[2]->decodeBytes(\hex2bin($comb))->getCore()->toString() === $string;
    $layout = \substr($h, 12, 4) . \substr($h, 8, 4) . \substr($h, 0, 8) . \substr($h, 16);
    try {
        $ordered = \bin2hex($codecs[1]->encodeBinary($uuid));
    } catch (\FastUuid\Exception\InvalidArgumentException $e) {
        $ordered = $e->getMessage();
    }
    $same = $same && $ordered === ($uuid instanceof UuidV1
        ? $layout
        : 'Expected a version 1 (time-based) UUID');
    try {
        $back = $codecs[1]->decodeBytes(\hex2bin($layout));
        $decoded = $back->getCore()->toString() . ' ' . \bin2hex($back->getBytes());
    } catch (\FastUuid\Exception\UnsupportedOperationException $e) {
        $decoded = $e->getMessage();
    }
    $same = $same && $decoded === ($uuid instanceof UuidV1
        ? "$string $layout"
        : 'Attempting to decode a non-time-based UUID using OrderedTimeCodec');
}
var_dump($same);
var_dump(\array_diff_key(WrapperClass::FINAL_WRAPPERS, $classes));

echo "factory fromBytes()\n";
$slot = new ReflectionProperty(UuidFactory::class, 'codec');
$bytes = \hex2bin('00112233445546778899aabbccddeeff');

$factory = new UuidFactory();
$uuid = $factory->fromBytes($bytes);
echo $short($uuid), ' ', \bin2hex($uuid->getBytes()), ' codec ', $slot->getValue($factory) === null ? 'not built' : 'built', "\n";
foreach (['', \substr($bytes, 1), $bytes . 'x'] as $bad) {
    $messages = [];
    foreach ([static fn () => $factory->fromBytes($bad), static fn () => (new StringCodec())->decodeBytes($bad)] as $call) {
        try {
            $call();
            $messages[] = 'no error';
        } catch (Throwable $e) {
            $messages[] = $e::class . ': ' . $e->getMessage();
        }
    }
    echo \strlen($bad), ' bytes: ', $messages[0] === $messages[1] ? $messages[0] : \implode(' / ', $messages), "\n";
}

$factory->setCodec(new GuidStringCodec());
echo 'custom codec: ', \bin2hex($factory->fromBytes($bytes)->getCore()->getBytes()), "\n";
$factory->setCodec(new StringCodec());
echo 'default codec again: ', \bin2hex($factory->fromBytes($bytes)->getCore()->getBytes()), "\n";

final class CodecSubclassFactory extends UuidFactory
{
    public function getCodec(): CodecInterface { return new GuidStringCodec(); }
}
echo 'getCodec() override: ', \bin2hex((new CodecSubclassFactory())->fromBytes($bytes)->getCore()->getBytes()), "\n";
?>
--EXPECT--
calls before the core read
StringCodec encode: coreFrom
StringCodec encodeBinary: none
OrderedTimeCodec encode: coreFrom
OrderedTimeCodec encodeBinary: none
TimestampFirstCombCodec encode: none
TimestampFirstCombCodec encodeBinary: none
GuidStringCodec encode: coreFrom
GuidStringCodec encodeBinary: none
overrides called
StringCodec 00112233445516778899aabbccddeeff getCore
OrderedTimeCodec 16774455001122338899aabbccddeeff getVersion,getCore
TimestampFirstCombCodec aabbccddeeff16778899001122334455 getCore
GuidStringCodec 33221100554477168899aabbccddeeff getCore
layouts
bool(true)
array(0) {
}
factory fromBytes()
UuidV4 00112233445546778899aabbccddeeff codec not built
0 bytes: FastUuid\Exception\InvalidArgumentException: UUID bytes must be 16 long
15 bytes: FastUuid\Exception\InvalidArgumentException: UUID bytes must be 16 long
17 bytes: FastUuid\Exception\InvalidArgumentException: UUID bytes must be 16 long
custom codec: 33221100554477468899aabbccddeeff
default codec again: 00112233445546778899aabbccddeeff
getCodec() override: 33221100554477468899aabbccddeeff
