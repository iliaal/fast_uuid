--TEST--
Compat facade rejects inaccessible optional foreign factory methods without changing callable dispatch
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Type\Integer;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Compat\UuidFactoryInterface;
use FastUuid\Compat\UuidInterface;
use FastUuid\Compat\Validator\ValidatorInterface;
use FastUuid\Exception\UnsupportedOperationException;

class ForeignFactory implements UuidFactoryInterface
{
    public function fromBytes(string $bytes): UuidInterface { throw new LogicException('unused'); }
    public function fromDateTime(DateTimeInterface $dateTime, int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface { throw new LogicException('unused'); }
    public function fromInteger(string $integer): UuidInterface { throw new LogicException('unused'); }
    public function fromString(string $uuid): UuidInterface { throw new LogicException('unused'); }
    public function getValidator(): ValidatorInterface { throw new LogicException('unused'); }
    public function uuid1(int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface { throw new LogicException('unused'); }
    public function uuid2(int $localDomain, int|string|Integer|null $localIdentifier = null, int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface { throw new LogicException('unused'); }
    public function uuid3(UuidInterface|string $ns, string $name): UuidInterface { throw new LogicException('unused'); }
    public function uuid4(): UuidInterface { throw new LogicException('unused'); }
    public function uuid5(UuidInterface|string $ns, string $name): UuidInterface { throw new LogicException('unused'); }
    public function uuid6(int|string|Hexadecimal|null $node = null, ?int $clockSeq = null): UuidInterface { throw new LogicException('unused'); }
}

trait OptionalMethods
{
    public static array $seen = [];
    public static UuidInterface $answer;
    public function UUID7(int|DateTimeInterface|null $dateTime = null): UuidInterface
    {
        self::$seen[] = ['uuid7', [$dateTime]];
        return self::$answer;
    }
    public function uuid8(string $bytes): UuidInterface
    {
        self::$seen[] = ['uuid8', [$bytes]];
        return self::$answer;
    }
    public function fromHexadecimal(string|Hexadecimal $hex): UuidInterface
    {
        self::$seen[] = ['fromHexadecimal', [$hex]];
        return self::$answer;
    }
}

class PublicFactory extends ForeignFactory { use OptionalMethods; }
class StaticFactory extends ForeignFactory
{
    public static array $seen = [];
    public static UuidInterface $answer;
    public static function uuid7(int|DateTimeInterface|null $dateTime = null): UuidInterface
    {
        self::$seen[] = ['uuid7', [$dateTime]];
        return self::$answer;
    }
    public static function uuid8(string $bytes): UuidInterface
    {
        self::$seen[] = ['uuid8', [$bytes]];
        return self::$answer;
    }
    public static function fromHexadecimal(Hexadecimal|string $hex): UuidInterface
    {
        self::$seen[] = ['fromHexadecimal', [$hex]];
        return self::$answer;
    }
}
class PrivateFactory extends ForeignFactory
{
    use OptionalMethods { UUID7 as private; uuid8 as private; fromHexadecimal as private; }
}
class ProtectedFactory extends ForeignFactory
{
    use OptionalMethods { UUID7 as protected; uuid8 as protected; fromHexadecimal as protected; }
}
class MagicFactory extends ForeignFactory
{
    public array $magicSeen = [];
    public UuidInterface $magicAnswer;
    public function __call(string $method, array $args): mixed
    {
        $this->magicSeen[] = [$method, $args];
        return $this->magicAnswer;
    }
}
class PrivateMagicFactory extends MagicFactory
{
    use OptionalMethods {
        UUID7 as private;
        uuid8 as private;
        fromHexadecimal as private;
    }
}
class InheritedPrivateFactory extends PrivateFactory {}
class InheritedPrivateMagicFactory extends PrivateMagicFactory {}
class ProtectedMagicFactory extends MagicFactory
{
    use OptionalMethods { UUID7 as protected; uuid8 as protected; fromHexadecimal as protected; }
}

$answer = (new UuidFactory())->fromString('00112233-4455-4677-8899-aabbccddeeff');
$day = new DateTimeImmutable('@1700000000');
$hex = new Hexadecimal('00112233445546778899aabbccddeeff');
$inputs = [
    ['uuid7', [], [null]],
    ['uuid7', [123], [123]],
    ['uuid7', [$day], [$day]],
    ['uuid8', [str_repeat("\x01", 16)], [str_repeat("\x01", 16)]],
    ['fromHexadecimal', ['00112233445546778899aabbccddeeff'], ['00112233445546778899aabbccddeeff']],
    ['fromHexadecimal', [$hex], [$hex]],
];

foreach ([new ForeignFactory(), new PrivateFactory(), new ProtectedFactory(), new InheritedPrivateFactory(), new MagicFactory()] as $factory) {
    Uuid::setFactory($factory);
    foreach ($inputs as [$method, $args]) {
        try {
            Uuid::$method(...$args);
            echo "unexpected success: ", $factory::class, " ", $method, "\n";
        } catch (Throwable $e) {
            if ($e::class !== UnsupportedOperationException::class
                || $e->getMessage() !== "The provided factory does not support the $method() method") {
                echo "unexpected exception: ", $factory::class, " ", $method, " ", $e::class, "\n";
            }
        }
    }
    if ($factory instanceof MagicFactory && $factory->magicSeen !== []) {
        echo "magic without a declared method was called\n";
    }
}

foreach ([new PublicFactory(), new StaticFactory(), new PrivateMagicFactory(), new InheritedPrivateMagicFactory(), new ProtectedMagicFactory()] as $factory) {
    $factory::$answer = $answer;
    $factory::$seen = [];
    if ($factory instanceof MagicFactory) {
        $factory->magicAnswer = $answer;
    }
    Uuid::setFactory($factory);
    foreach ($inputs as [$method, $args]) {
        if (Uuid::$method(...$args) !== $answer) {
            echo "changed returned object: ", $factory::class, " ", $method, "\n";
        }
    }
    $expected = array_map(static fn(array $input) => [$input[0], $input[2]], $inputs);
    $seen = $factory instanceof MagicFactory ? $factory->magicSeen : $factory::$seen;
    if ($seen !== $expected) {
        echo "changed arguments: ", $factory::class, "\n";
    }
}

$throwing = new class extends ForeignFactory {
    public function uuid7(int|DateTimeInterface|null $dateTime = null): UuidInterface { throw new Error('user callback'); }
    public function uuid8(string $bytes): UuidInterface { throw new Error('user callback'); }
    public function fromHexadecimal(Hexadecimal|string $hex): UuidInterface { throw new Error('user callback'); }
};
Uuid::setFactory($throwing);
foreach ($inputs as [$method, $args]) {
    try {
        Uuid::$method(...$args);
        echo "unexpected success for throwing callback\n";
    } catch (Throwable $e) {
        if ($e::class !== Error::class || $e->getMessage() !== 'user callback') {
            echo "changed callback exception\n";
        }
    }
}

echo "done\n";
?>
--EXPECT--
done
