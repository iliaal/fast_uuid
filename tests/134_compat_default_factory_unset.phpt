--TEST--
compat: unserialize() and the facade's import calls leave the default factory uncreated, and still use an installed one
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\Guid\Guid;
use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Type\Integer as IntegerObject;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Compat\UuidInterface;

$slot = new ReflectionProperty(Uuid::class, 'factory');
$reference = new UuidFactory();

function outcome(callable $call): string
{
    try {
        $uuid = $call();
        // v2 keeps the clock's high 28 bits, so compare the parts the arguments set.
        return $uuid::class . ' ' . ($uuid->getVersion() === 2
            ? \substr($uuid->toString(), 0, 8) . \substr($uuid->toString(), 18)
            : $uuid->toString());
    } catch (\Throwable $e) {
        return $e::class . ': ' . $e->getMessage();
    }
}

$when = new DateTimeImmutable('2024-02-03 04:05:06.789012 UTC');
$node = '0a0b0c0d0e0f';
$calls = [
    'uuid2 int' => ['uuid2', 0, 501, $node, 9],
    'uuid2 objects' => ['uuid2', 1, new IntegerObject('4294967295'), new Hexadecimal($node), 9],
    'uuid2 domain -1' => ['uuid2', -1, 501, $node, 9],
    'uuid2 domain 255' => ['uuid2', 255, 501, $node, 9],
    'uuid2 domain 256' => ['uuid2', 256, 501, $node, 9],
    'uuid2 bad id' => ['uuid2', 0, new IntegerObject('4294967296'), $node, 9],
    'uuid2 bad node' => ['uuid2', 0, 501, 'xyz', 9],
    'fromInteger' => ['fromInteger', '340282366920938463463374607431768211455'],
    'fromInteger v1' => ['fromInteger', (string) $reference->fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8')->getInteger()],
    'fromInteger 2^128' => ['fromInteger', '340282366920938463463374607431768211456'],
    'fromInteger empty' => ['fromInteger', ''],
    'fromHexadecimal string' => ['fromHexadecimal', '6BA7B8109DAD11D180B400C04FD430C8'],
    'fromHexadecimal object' => ['fromHexadecimal', new Hexadecimal('6ba7b8109dadf1d180b400c04fd430c8')],
    'fromHexadecimal short' => ['fromHexadecimal', 'ff'],
    'fromDateTime' => ['fromDateTime', $when, $node, 9],
    'fromDateTime object' => ['fromDateTime', $when, new Hexadecimal($node), 9],
    'fromDateTime too early' => ['fromDateTime', new DateTimeImmutable('1500-01-01 UTC'), $node, 9],
];
foreach ($calls as $label => $args) {
    $method = \array_shift($args);
    $got = outcome(static fn() => Uuid::$method(...$args));
    $want = outcome(static fn() => $reference->$method(...$args));
    if ($got !== $want) {
        echo "$label: got $got, want $want\n";
    }
    if ($slot->getValue() !== null) {
        echo "$label: created the default factory\n";
        $slot->setValue(null, null);
    }
}

$texts = [Uuid::NIL, Uuid::MAX, '6ba7b810-9dad-11d1-c0b4-00c04fd430c8'];
for ($version = 1; $version <= 9; $version++) {
    $texts[] = "00112233-4455-{$version}677-8899-aabbccddeeff";
}
foreach ($texts as $text) {
    $uuid = $reference->fromString($text);
    foreach ([$uuid, new Guid($uuid)] as $value) {
        $copy = \unserialize(\serialize($value));
        if ($copy::class !== $value::class || $copy->toString() !== $text || $copy->getBytes() !== $value->getBytes()) {
            echo "$text: ", $value::class, " did not survive unserialize()\n";
        }
        if ($slot->getValue() !== null) {
            echo "$text: unserialize() of ", $value::class, " created the default factory\n";
            $slot->setValue(null, null);
        }
    }
}

// A payload that belongs to another class is still refused, version or not.
$v4 = '00112233-4455-4677-8899-aabbccddeeff';
foreach (['00112233-4455-1677-8899-aabbccddeeff' => $v4, Uuid::NIL => Uuid::MAX, Uuid::MAX => $v4] as $text => $payload) {
    try {
        $reference->fromString($text)->unserialize($payload);
        echo "accepted\n";
    } catch (\FastUuid\Exception\InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }
}

// getFactory() creates the default once, and it stays installed.
$default = Uuid::getFactory();
var_dump($slot->getValue() === $default && Uuid::getFactory() === $default);

// Once a factory is installed, every one of these calls goes through it.
final class RecordingFactory extends UuidFactory
{
    /** @var list<string> */
    public array $calls = [];
    public function uuid2(int $localDomain, int|string|IntegerObject|null $localIdentifier = null, int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface
    {
        $this->calls[] = 'uuid2';
        return parent::uuid2($localDomain, $localIdentifier, $node, $clockSeq);
    }
    public function fromInteger(string $integer): UuidInterface
    {
        $this->calls[] = 'fromInteger';
        return parent::fromInteger($integer);
    }
    public function fromHexadecimal(Hexadecimal|string $hex): UuidInterface
    {
        $this->calls[] = 'fromHexadecimal';
        return parent::fromHexadecimal($hex);
    }
    public function fromDateTime(\DateTimeInterface $dateTime, int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface
    {
        $this->calls[] = 'fromDateTime';
        return parent::fromDateTime($dateTime, $node, $clockSeq);
    }
}
$recording = new RecordingFactory();
$comb = new TimestampFirstCombCodec();
$recording->setCodec($comb);
Uuid::setFactory($recording);
Uuid::uuid2(0, 501);
Uuid::fromInteger('5');
Uuid::fromHexadecimal('6ba7b8109dad11d180b400c04fd430c8');
Uuid::fromDateTime($when);
echo \implode(' ', $recording->calls), "\n";

$uuid = $reference->fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8');
var_dump(\unserialize(\serialize($uuid))->toString() === $comb->encode($uuid));
var_dump(\unserialize(\serialize(new Guid($uuid)))->toString() === $comb->encode($uuid));
?>
--EXPECT--
FastUuid\Compat\Rfc4122\UuidV1 cannot wrap bytes that resolve to FastUuid\Compat\Rfc4122\UuidV4
FastUuid\Compat\Rfc4122\NilUuid cannot wrap bytes that resolve to FastUuid\Compat\Rfc4122\MaxUuid
FastUuid\Compat\Rfc4122\MaxUuid cannot wrap bytes that resolve to FastUuid\Compat\Rfc4122\UuidV4
bool(true)
uuid2 fromInteger fromHexadecimal fromDateTime
bool(true)
bool(true)
