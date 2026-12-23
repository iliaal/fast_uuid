--TEST--
Foreign UUID resolution is codec-independent and ignores incompatible getCore arity
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\StringCodec;
use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\Guid\Guid;
use FastUuid\Compat\Rfc4122\Fields;
use FastUuid\Compat\Rfc4122\FieldsInterface;
use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Type\Integer as IntegerObject;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Compat\UuidInterface;

class ForeignCanonicalUuid implements UuidInterface
{
    public function __construct(protected string $canonical) {}
    public function toString(): string { return $this->canonical; }
    public function __toString(): string { return $this->canonical; }
    public function jsonSerialize(): string { return $this->canonical; }
    public function getBytes(): string
    {
        return (string) hex2bin(str_replace('-', '', $this->canonical));
    }
    public function getHex(): Hexadecimal { return new Hexadecimal(str_replace('-', '', $this->canonical)); }
    public function getFields(): FieldsInterface { return new Fields($this->getBytes()); }
    public function getInteger(): IntegerObject { return Uuid::fromString($this->canonical)->getInteger(); }
    public function getUrn(): string { return 'urn:uuid:' . $this->canonical; }
    public function getVariant(): int { return Uuid::fromString($this->canonical)->getVariant(); }
    public function getVersion(): ?int { return Uuid::fromString($this->canonical)->getVersion(); }
    public function getDateTime(): DateTimeInterface { return Uuid::fromString($this->canonical)->getDateTime(); }
    public function equals(mixed $other): bool { return Uuid::fromString($this->canonical)->equals($other); }
    public function compareTo(mixed $other): int { return Uuid::fromString($this->canonical)->compareTo($other); }
    public function serialize(): string { return $this->canonical; }
    public function unserialize(string $data): void { $this->canonical = $data; }
    public function __serialize(): array { return ['canonical' => $this->canonical]; }
    public function __unserialize(array $data): void { $this->canonical = $data['canonical']; }
}
final class ForeignRequiredCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(string $reason): FastUuid\Uuid
    {
        return FastUuid\Uuid::fromString($this->canonical);
    }
}
final class ForeignZeroCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): FastUuid\Uuid
    {
        return FastUuid\Uuid::fromString($this->canonical);
    }
}

final class ForeignStringCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): string
    {
        throw new LogicException('unrelated getCore method must not run');
    }
}

final class ForeignObjectCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): stdClass
    {
        throw new LogicException('unrelated class return must not run');
    }
}

final class ForeignCallableCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): callable
    {
        throw new LogicException('callable getCore method must not run');
    }
}


final class ForeignStringableCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): Stringable
    {
        return FastUuid\Uuid::fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8');
    }
}

final class ForeignInterfaceCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): FastUuid\UuidInterface
    {
        return FastUuid\Uuid::fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8');
    }
}

final class ForeignImpossibleIntersectionCoreUuid extends ForeignCanonicalUuid
{
    public function getCore(): Stringable&Countable
    {
        return FastUuid\Uuid::fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8');
    }
}

$dns = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';
$name = 'www.example.com';
$expected3 = '5df41881-3aed-3515-88a7-2f4a814cf09e';
$expected5 = '2ed6657d-e927-568b-95e1-2665a8aea6a2';
$canonicalWrapper = Uuid::fromString($dns);
$foreign = [new ForeignCanonicalUuid($dns), new ForeignRequiredCoreUuid($dns), new ForeignZeroCoreUuid($dns), new ForeignStringCoreUuid($dns), new ForeignObjectCoreUuid($dns), new ForeignImpossibleIntersectionCoreUuid($dns), new ForeignCallableCoreUuid($dns)];

foreach ($foreign as $namespace) {
    var_dump($canonicalWrapper->equals($namespace));
    var_dump($canonicalWrapper->compareTo($namespace) === 0);
    var_dump((new StringCodec())->encodeBinary($namespace) === hex2bin(str_replace('-', '', $dns)));
    var_dump((new Guid($namespace))->getBytes() === (string) hex2bin('10b8a76bad9dd11180b400c04fd430c8'));
}

$combFactory = new UuidFactory();
$combFactory->setCodec(new TimestampFirstCombCodec());
foreach ($foreign as $namespace) {
    var_dump($combFactory->uuid3($namespace, $name)->getCore()->toString() === $expected3);
    var_dump($combFactory->uuid5($namespace, $name)->getCore()->toString() === $expected5);
}

// Presentation text represents a different canonical namespace, not an alias.
$codecText = (new TimestampFirstCombCodec())->encode($canonicalWrapper);
var_dump($combFactory->uuid3($codecText, $name)->getCore()->toString() === 'e00d3003-ab86-3481-a522-eae05990f449');
var_dump($combFactory->uuid5($codecText, $name)->getCore()->toString() === 'aa048f40-e6ad-5059-887d-7db3edb58ec8');

// The process-global facade delegates to the same safe factory path.
Uuid::setFactory($combFactory);
var_dump(Uuid::uuid3($foreign[1], $name)->getCore()->toString() === $expected3);

// Supertype declarations are legal core contracts: each accessor must run and
// expose its different network-order identity instead of the misleading text.
foreach ([new ForeignStringableCoreUuid('00112233-4455-4677-8899-aabbccddeeff'), new ForeignInterfaceCoreUuid('00112233-4455-4677-8899-aabbccddeeff')] as $namespace) {
    var_dump($canonicalWrapper->equals($namespace));
    var_dump($canonicalWrapper->compareTo($namespace) === 0);
    var_dump((new StringCodec())->encodeBinary($namespace) === (string) hex2bin('6ba7b8109dad11d180b400c04fd430c8'));
    var_dump((new Guid($namespace))->getBytes() === (string) hex2bin('10b8a76bad9dd11180b400c04fd430c8'));
    var_dump($combFactory->uuid3($namespace, $name)->getCore()->toString() === $expected3);
    var_dump($combFactory->uuid5($namespace, $name)->getCore()->toString() === $expected5);
}

// Explicit factory parsers may produce foreign implementations, including
// unrelated getCore() methods, with or without delegating to a custom codec.
final class ForeignNamespaceCodec extends StringCodec
{
    public function __construct(private UuidInterface $namespace) {}
    public function decode(string $encoded): UuidInterface { return $this->namespace; }
}
final class ForeignNamespaceFactory extends UuidFactory
{
    public function __construct(private UuidInterface $namespace) {}
    public function fromString(string $uuid): UuidInterface { return $this->namespace; }
}
final class CodecNamespaceFactory extends UuidFactory
{
    public function fromString(string $uuid): UuidInterface { return parent::fromString($uuid); }
}

foreach ($foreign as $namespace) {
    $codecFactory = new CodecNamespaceFactory();
    $codecFactory->setCodec(new ForeignNamespaceCodec($namespace));
    foreach ([$codecFactory, new ForeignNamespaceFactory($namespace)] as $factory) {
        var_dump($factory->uuid3('custom-namespace', $name)->getCore()->toString() === $expected3);
        var_dump($factory->uuid5('custom-namespace', $name)->getCore()->toString() === $expected5);
    }
}

$invalidFactory = new CodecNamespaceFactory();
$invalidFactory->setCodec(new ForeignNamespaceCodec(new ForeignCanonicalUuid('invalid')));
foreach (['uuid3', 'uuid5'] as $method) {
    try {
        $invalidFactory->$method('custom-namespace', $name);
        var_dump(false);
    } catch (\FastUuid\Exception\InvalidUuidStringException) {
        var_dump(true);
    }
}
// Canonical text encoding uses the same resolver as binary encoding, even
// when a valid accessor exposes an identity different from toString().
$canonicalEncoding = true;
foreach (array_merge($foreign, [
    new ForeignStringableCoreUuid('00112233-4455-4677-8899-aabbccddeeff'),
    new ForeignInterfaceCoreUuid('00112233-4455-4677-8899-aabbccddeeff'),
]) as $namespace) {
    $canonicalEncoding = $canonicalEncoding && (new StringCodec())->encode($namespace) === $dns;
}
var_dump($canonicalEncoding);

// Cache the method contract, not an object's returned UUID or its success.
final class ForeignMutableCoreUuid extends ForeignCanonicalUuid
{
    public int $calls = 0;
    public mixed $result = null;
    public function getCore(): mixed
    {
        $this->calls++;
        if ($this->result instanceof RuntimeException) {
            throw $this->result;
        }
        return $this->result;
    }
}
$textOnly = '00112233-4455-4677-8899-aabbccddeeff';
$codec = new StringCodec();
$first = new ForeignMutableCoreUuid($textOnly);
$second = new ForeignMutableCoreUuid($dns);
$first->result = FastUuid\Uuid::fromString($dns);
var_dump($codec->encode($first) === $dns);
$first->result = null;
var_dump($codec->encode($first) === $textOnly);
$first->result = new stdClass();
var_dump($codec->encodeBinary($first) === hex2bin(str_replace('-', '', $textOnly)));
$second->result = FastUuid\Uuid::fromString($textOnly);
var_dump($codec->encode($second) === $textOnly);
$first->result = FastUuid\Uuid::fromString($dns);
var_dump((new Guid($first))->getCore()->toString() === $dns);
$first->result = new RuntimeException('adapter failure');
try {
    $codec->encode($first);
    var_dump(false);
} catch (RuntimeException $e) {
    var_dump($e === $first->result);
}
var_dump($first->calls === 5 && $second->calls === 1);
// Eligibility cannot spill across class names after a compatible method is cached.
var_dump($codec->encode(new ForeignStringCoreUuid($textOnly)) === $textOnly);

// PHP 8.3+ permits class_alias() on internal interfaces. A negative
// return-type test must not hide a compatible alias declared later.
if (PHP_VERSION_ID >= 80300) {
    final class ForeignLateCoreUuid extends ForeignCanonicalUuid
    {
        public int $calls = 0;
        public function getCore(): LateCoreInterface
        {
            $this->calls++;
            return FastUuid\Uuid::fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8');
        }
    }
    $late = new ForeignLateCoreUuid($textOnly);
    var_dump($codec->encode($late) === $textOnly && $late->calls === 0);
    class_alias(FastUuid\UuidInterface::class, LateCoreInterface::class);
    var_dump($codec->encode($late) === $dns && $late->calls === 1);
} else {
    var_dump(true, true); // Internal-interface aliases are unavailable.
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
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
