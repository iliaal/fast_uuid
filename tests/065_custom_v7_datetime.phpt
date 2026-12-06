--TEST--
Custom-random UUIDv7 preserves core DateTime and platform-width timestamp semantics
--EXTENSIONS--
fast_uuid
--FILE--
<?php
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Provider\RandomGeneratorInterface;
use FastUuid\Compat\Uuid as CompatUuid;
use FastUuid\Compat\UuidFactory;
use FastUuid\Exception\InvalidArgumentException;

final class FixedTenBytes implements RandomGeneratorInterface
{
    public function generate(int $length): string
    {
        return str_repeat("\x5a", $length);
    }
}

function rejectsV7(callable $call, ?string $message = null): bool
{
    try {
        $call();
        return false;
    } catch (InvalidArgumentException $exception) {
        return $message === null || $exception->getMessage() === $message;
    } catch (Throwable) {
        return false;
    }
}

$factory = new UuidFactory();
$factory->setRandomGenerator(new FixedTenBytes());
$default = new UuidFactory();
CompatUuid::setFactory($factory);

$badMicroseconds = new class('@1700000000.123456') extends DateTimeImmutable {
    public function format(string $format): string
    {
        return $format === 'u' ? '1000000' : parent::format($format);
    }
};
$badTimestamp = new class('@1700000000.123456') extends DateTimeImmutable {
    public function getTimestamp(): int { return -1; }
};

foreach ([$badMicroseconds, $badTimestamp] as $dateTime) {
    var_dump(rejectsV7(fn() => FastUuid\Uuid::uuid7($dateTime)));
    var_dump(rejectsV7(fn() => $default->uuid7($dateTime)));
    var_dump(rejectsV7(fn() => $factory->uuid7($dateTime)));
    var_dump(rejectsV7(fn() => CompatUuid::uuid7($dateTime)));
}

$nonIntegerTimestamp = new class('@1700000000.123456') extends DateTimeImmutable {
    public mixed $timestamp;

    #[ReturnTypeWillChange]
    public function getTimestamp() { return $this->timestamp; }
};
foreach (['1700000000', 1700000000.5, true, null] as $timestamp) {
    $nonIntegerTimestamp->timestamp = $timestamp;
    $message = 'DateTime getTimestamp() must return an int';
    var_dump(rejectsV7(fn() => FastUuid\Uuid::uuid7($nonIntegerTimestamp), $message));
    var_dump(rejectsV7(fn() => $default->uuid7($nonIntegerTimestamp), $message));
    var_dump(rejectsV7(fn() => $factory->uuid7($nonIntegerTimestamp), $message));
    var_dump(rejectsV7(fn() => CompatUuid::uuid7($nonIntegerTimestamp), $message));
}

$valid = new DateTimeImmutable('@1700000000.123456');
$coreBytes = FastUuid\Uuid::uuid7($valid)->getBytes();
var_dump(substr($factory->uuid7($valid)->getBytes(), 0, 6) === substr($coreBytes, 0, 6));
var_dump(substr(CompatUuid::uuid7($valid)->getBytes(), 0, 6) === substr($coreBytes, 0, 6));

$subclass = new class('@1.123456') extends DateTimeImmutable {};
var_dump(substr($factory->uuid7($subclass)->getBytes(), 0, 6) === substr(FastUuid\Uuid::uuid7($subclass)->getBytes(), 0, 6));

// getDateTime()->format('U') remains a decimal string even on 32-bit PHP.
$before = (new DateTimeImmutable())->format('U');
$current = $factory->uuid7();
$after = (new DateTimeImmutable())->format('U');
$actual = $current->getDateTime()->format('U');
$decimalCompare = static function (string $left, string $right): int {
    return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
};
var_dump($decimalCompare($before, $actual) <= 0);
var_dump($decimalCompare($actual, $after) <= 0);

foreach ([DateTime::class, DateTimeImmutable::class] as $type) {
    $last = new $type('@281474976710.655999');
    $firstInvalid = new $type('@281474976710.656000');
    $beforeEpoch = new $type('@-0.000001');
    var_dump(bin2hex(substr($factory->uuid7($last)->getBytes(), 0, 6)) === 'ffffffffffff');
    var_dump(rejectsV7(fn() => $factory->uuid7($firstInvalid), 'uuid7 timestamp out of range (max ~year 10889)'));
    var_dump(rejectsV7(fn() => $factory->uuid7($beforeEpoch), 'uuid7 does not support dates before 1970-01-01'));
}

if (PHP_INT_SIZE >= 8) {
    $max = 0xffffffffffff;
    var_dump(substr($factory->uuid7($max)->getBytes(), 0, 6) === substr(FastUuid\Uuid::uuid7($max)->getBytes(), 0, 6));
    var_dump(rejectsV7(fn() => $factory->uuid7(-1)));
    var_dump(rejectsV7(fn() => $factory->uuid7($max + 1)));
}
else {
    $future = new DateTimeImmutable('@281474976710.123456');
    $coreFuture = FastUuid\Uuid::uuid7($future)->getBytes();
    $customFuture = $factory->uuid7($future)->getBytes();
    var_dump(substr($customFuture, 0, 6) === substr($coreFuture, 0, 6));
    var_dump($future->format('U') === '281474976710');
    var_dump(PHP_INT_SIZE === 4);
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
