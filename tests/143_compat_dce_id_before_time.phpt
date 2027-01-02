--TEST--
Rejected compat UUIDv2 identifiers do not invoke the custom time generator
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Provider\TimeGeneratorInterface;
use FastUuid\Compat\Type\Integer;
use FastUuid\Compat\Uuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidArgumentException;

final class StatefulTime implements TimeGeneratorInterface
{
    public int $calls = 0;
    public string $mode = 'normal';

    public function generate(int|string|null $node = null, ?int $clockSeq = null): string
    {
        ++$this->calls;
        if ($this->mode === 'throw') {
            throw new LogicException('generator reached');
        }
        if ($this->mode === 'short') {
            return 'short';
        }
        return "\x00\x01\x02\x03\x04" . chr($this->calls) . "\x06\x07\x08\x09\x0a\x0b\x0c\x0d\x0e\x0f";
    }
}

function errorMessage(callable $call): string
{
    try {
        $call();
        return 'unexpected success';
    } catch (Throwable $e) {
        return $e::class . ': ' . $e->getMessage();
    }
}

$invalid = [
    [2, null, 'localIdentifier is required for DCE domains other than PERSON (0) and GROUP (1)'],
    [255, null, 'localIdentifier is required for DCE domains other than PERSON (0) and GROUP (1)'],
    [0, -1, 'localIdentifier out of range (0..4294967295)'],
    [1, '', 'localIdentifier string must be a canonical decimal number'],
    [2, '01', 'localIdentifier string must be a canonical decimal number'],
    [2, '-1', 'localIdentifier string must be a canonical decimal number'],
    [2, '1e2', 'localIdentifier string must be a canonical decimal number'],
    [2, "1\0", 'localIdentifier string must be a canonical decimal number'],
    [2, '4294967296', 'localIdentifier out of range (0..4294967295)'],
    [2, '10000000000', 'localIdentifier out of range (0..4294967295)'],
    [2, new Integer(-1), 'localIdentifier string must be a canonical decimal number'],
    [2, new Integer('4294967296'), 'localIdentifier out of range (0..4294967295)'],
];
if (PHP_INT_SIZE >= 8) {
    $invalid[] = [2, (int) '4294967296', 'localIdentifier out of range (0..4294967295)'];
}
if (PHP_OS_FAMILY === 'Windows') {
    foreach ([0, 1] as $domain) {
        $invalid[] = [$domain, null, 'localIdentifier is required on Windows (no process uid/gid to fall back to)'];
    }
}

foreach ([false, true] as $facade) {
    $generator = new StatefulTime();
    $factory = new UuidFactory();
    $factory->setTimeGenerator($generator);
    Uuid::setFactory($factory);
    $create = $facade ? [Uuid::class, 'uuid2'] : [$factory, 'uuid2'];
    $ok = true;
    foreach (['normal', 'throw', 'short'] as $mode) {
        $generator->mode = $mode;
        foreach ($invalid as [$domain, $id, $message]) {
            $error = errorMessage(fn() => $create($domain, $id, 'aabbccddeeff', 7));
            $ok = $ok && $error === InvalidArgumentException::class . ': ' . $message;
        }
    }
    var_dump($ok);
    var_dump($generator->calls === 0);

    // A rejected call must not advance the generator's sequence. Valid
    // identifiers, including normalized Integer objects, consume one call each.
    $generator->mode = 'normal';
    foreach ([[0, 0, '00000000'], [1, '4294967295', 'ffffffff'],
              [2, new Integer('0007'), '00000007'], [255, '1', '00000001']] as $i => [$domain, $id, $hex]) {
        $uuid = $create($domain, $id, 'aabbccddeeff', 7);
        $expected = $hex . '04' . sprintf('%02x', $i + 1) . '260788' . sprintf('%02x', $domain) . '0a0b0c0d0e0f';
        var_dump(bin2hex($uuid->getBytes()) === $expected);
    }
    var_dump($generator->calls === 4);
    // Callback failures on valid arguments must still propagate.
    $generator->mode = 'throw';
    var_dump(errorMessage(fn() => $create(2, 7)) === 'LogicException: generator reached');
    $generator->mode = 'short';
    var_dump(errorMessage(fn() => $create(2, 7)) === InvalidArgumentException::class . ': Time generator must return exactly 16 bytes, got 5');
    var_dump($generator->calls === 6);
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
