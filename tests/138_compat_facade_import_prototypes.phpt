--TEST--
compat: Uuid's import methods clone a cached wrapper without a call into Minter, and return what Minter::wrapCore() returns
--EXTENSIONS--
fast_uuid
--FILE--
<?php
$wraps = 0;
// Load Minter with a counter at the top of each method that wraps a core.
spl_autoload_register(static function (string $class): void {
    if ($class !== 'FastUuid\Compat\Internal\Minter') {
        return;
    }
    $source = file_get_contents(dirname(__DIR__) . '/compat/src/Internal/Minter.php');
    $source = preg_replace('/function wrap\w+\([^{]*\{/', '$0 ++$GLOBALS["wraps"];', $source, -1, $edits);
    if ($edits === 0) {
        die("no wrap method found\n");
    }
    eval(substr($source, strlen('<?php')));
});
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Codec\TimestampFirstCombCodec;
use FastUuid\Compat\Internal\Minter;
use FastUuid\Compat\Internal\WrapperState;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;

$prototypes = new ReflectionProperty(Minter::class, 'prototypes');
$codecOf = new ReflectionProperty(WrapperState::class, 'codec');
$coreOf = new ReflectionProperty(WrapperState::class, 'core');
$short = static fn (object $o): string => substr(strrchr($o::class, '\\'), 1);

$texts = [Uuid::NIL, Uuid::MAX, '00112233-4455-4677-0899-aabbccddeeff', '00112233-4455-4677-c899-aabbccddeeff'];
foreach (range(0, 15) as $version) {
    $texts[] = sprintf('00112233-4455-%x677-8899-aabbccddeeff', $version);
}

// Calls into Minter for the first and for two later imports of each input.
$counts = [];
foreach ($texts as $text) {
    $core = \FastUuid\Uuid::fromString($text);
    $inputs = [
        'fromString' => $text,
        'fromBytes' => $core->getBytes(),
        'fromInteger' => $core->getInteger(),
        'fromHexadecimal' => $core->getHex(),
    ];
    foreach ($inputs as $method => $input) {
        $prototypes->setValue(null, []);
        $wraps = 0;
        $first = Uuid::$method($input);
        $row = [$wraps];
        $wraps = 0;
        $second = Uuid::$method($input);
        $third = Uuid::$method($input);
        $row[] = $wraps;
        $want = Minter::wrapCore($core);
        foreach ([$first, $second, $third] as $got) {
            if ($got::class !== $want::class || $got->toString() !== $text || $got->getBytes() !== $core->getBytes()
                || $codecOf->getValue($got) !== null) {
                echo "$method $text: got ", $got::class, " $got\n";
            }
        }
        if ($first === $second || $second === $third || $second->getCore() === $third->getCore()) {
            echo "$method $text: imports share an object\n";
        }
        foreach ($prototypes->getValue() as $prototype) {
            if ($coreOf->isInitialized($prototype)) {
                echo "$method $text: wrote to the prototype\n";
            }
        }
        $counts[$short($want) . ' ' . implode('+', $row)][$method] = true;
    }
}
foreach ($counts as $label => $methods) {
    echo $label, ': ', count($methods), " methods\n";
}

echo "after a generated UUID\n";
$prototypes->setValue(null, []);
Uuid::uuid7();
$wraps = 0;
echo $short(Uuid::fromString('00112233-4455-7677-8899-aabbccddeeff')), " $wraps\n";

echo "errors\n";
foreach (['fromString' => 'nope', 'fromBytes' => 'short', 'fromInteger' => '-1', 'fromHexadecimal' => 'xyz'] as $method => $input) {
    $messages = [];
    foreach ([Uuid::class, \FastUuid\Uuid::class] as $class) {
        try {
            $class::$method($input);
            $messages[] = 'no error';
        } catch (\FastUuid\Exception\InvalidArgumentException $e) {
            $messages[] = $e::class . $e->getMessage();
        }
    }
    var_dump($messages[0] !== 'no error' && $messages[0] === $messages[1]);
}

echo "installed factory\n";
$factory = new UuidFactory();
$factory->setCodec($codec = new TimestampFirstCombCodec());
$v4 = '00112233-4455-4677-8899-aabbccddeeff';
Uuid::fromString($v4);
Uuid::setFactory($factory);
$core = \FastUuid\Uuid::fromString($v4);
foreach (['fromString' => $v4, 'fromBytes' => $core->getBytes(), 'fromInteger' => $core->getInteger(),
          'fromHexadecimal' => $core->getHex()] as $method => $input) {
    $got = Uuid::$method($input);
    var_dump($codecOf->getValue($got) === $codec && $got->equals($factory->$method($input)));
}
?>
--EXPECT--
NilUuid 1+2: 4 methods
MaxUuid 1+2: 4 methods
Uuid 1+2: 4 methods
UuidV1 1+0: 4 methods
UuidV2 1+0: 4 methods
UuidV3 1+0: 4 methods
UuidV4 1+0: 4 methods
UuidV5 1+0: 4 methods
UuidV6 1+0: 4 methods
UuidV7 1+0: 4 methods
UuidV8 1+0: 4 methods
after a generated UUID
UuidV7 0
errors
bool(true)
bool(true)
bool(true)
bool(true)
installed factory
bool(true)
bool(true)
bool(true)
bool(true)
