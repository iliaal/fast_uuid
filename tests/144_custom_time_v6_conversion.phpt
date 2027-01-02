--TEST--
Compat custom time UUIDv6 reorders the provider bytes without modifying its buffer or codec
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);

require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\GuidStringCodec;
use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\Provider\TimeGeneratorInterface;
use FastUuid\Compat\Rfc4122\UuidV6;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidArgumentException;

final class BufferedTimeV6 implements TimeGeneratorInterface
{
    public string $bytes;
    public array $calls = [];
    public ?Closure $hook = null;

    public function generate(int|string|null $node = null, ?int $clockSeq = null): string
    {
        $this->calls[] = [$node, $clockSeq];
        if ($this->hook !== null) {
            ($this->hook)();
        }
        return $this->bytes;
    }
}

// Independent bit-order oracle: unpack each timestamp bit, remove the v1
// version nibble, and place the v6 version nibble between the 48 high bits
// and 12 low bits. Preserve the clock sequence and node, stamp the RFC variant.
function expectedV6(string $bytes): string
{
    $bits = '';
    for ($i = 0; $i < 8; ++$i) {
        $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $timestamp = substr($bits, 52, 12) . substr($bits, 32, 16) . substr($bits, 0, 32);
    $layout = substr($timestamp, 0, 48) . '0110' . substr($timestamp, 48);
    $out = '';
    for ($i = 0; $i < 64; $i += 8) {
        $out .= chr(bindec(substr($layout, $i, 8)));
    }
    return $out . chr((ord($bytes[8]) & 0x3f) | 0x80) . substr($bytes, 9);
}

$provider = new BufferedTimeV6();
$factory = new UuidFactory();
$factory->setTimeGenerator($provider);
Uuid::setFactory($factory);
// Capture the post-provider codec before autoload of the v6 wrapper,
// just as the intermediate v1 wrapper used to do.
$provider->bytes = hex2bin('89abcdef45671abc9abc112233445566');
$autoload = static function (string $class) use ($factory): void {
    if ($class === UuidV6::class) {
        $factory->setCodec(new GuidStringCodec());
    }
};
spl_autoload_register($autoload, true, true);
$first = $factory->uuid6();
spl_autoload_unregister($autoload);
var_dump($first->getBytes() === expectedV6($provider->bytes));
$provider->calls = [];
$ok = true;
$cases = 0;
foreach ([new StringCodec(), new GuidStringCodec(), new TimestampFirstCombCodec()] as $codec) {
    $factory->setCodec($codec);
    for ($i = 0; $i < 256; ++$i) {
        // Cover all byte values in each position, including every source
        // version and variant. Carry distinct timestamp and node bytes.
        $bytes = '';
        for ($j = 0; $j < 16; ++$j) {
            $bytes .= chr(($i + 31 * $j) & 255);
        }
        $provider->bytes = $bytes;
        $expected = expectedV6($bytes);
        $uuid = Uuid::uuid6('001122334455', 7);
        $v1 = $factory->uuid1('001122334455', 7);
        $converted = UuidV6::fromUuidV1($v1);
        $ok = $ok && $uuid instanceof UuidV6
            && $uuid->getCore()->getBytes() === $expected
            && $uuid->getVersion() === 6 && $uuid->getVariant() === 2
            && $uuid->getCore()->getFields() === $converted->getCore()->getFields()
            && $uuid->getBytes() === $codec->encodeBinary($converted)
            && $uuid->toString() === $codec->encode($converted)
            && $uuid->toUuidV1()->getCore()->getBytes() === $v1->getCore()->getBytes()
            && $provider->bytes === $bytes;
        ++$cases;
    }
}
var_dump($ok && $cases === 768);
var_dump(count($provider->calls) === 1536 && $provider->calls[0] === ['001122334455', 7]);

// Provider may reconfigure the factory during the call. The resulting UUID
// still uses the codec installed when the generator returns.
$factory->setCodec(new StringCodec());
$codec = new GuidStringCodec();
$provider->hook = static fn() => $factory->setCodec($codec);
$uuid = $factory->uuid6();
var_dump($uuid->getCore()->getBytes() === expectedV6($provider->bytes)
    && $uuid->getBytes() === $codec->encodeBinary($uuid));
$provider->hook = null;

foreach ([0, 15, 17] as $length) {
    $provider->bytes = str_repeat('x', $length);
    try {
        $factory->uuid6();
        var_dump(false);
    } catch (InvalidArgumentException $e) {
        var_dump($e->getMessage() === "Time generator must return exactly 16 bytes, got $length");
    }
}
$provider->hook = static fn() => throw new DomainException('provider failed');
try {
    $factory->uuid6();
    var_dump(false);
} catch (DomainException $e) {
    var_dump($e->getMessage() === 'provider failed');
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
