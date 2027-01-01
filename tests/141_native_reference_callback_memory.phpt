--TEST--
Native UUID callback return ownership stays bounded across repeated calls
--EXTENSIONS--
fast_uuid
--INI--
memory_limit=8M
--FILE--
<?php
declare(strict_types=1);

use FastUuid\Uuid;

class ValueDate extends DateTimeImmutable
{
    public function getTimestamp(): int { return 1700000000; }
    public function format(string $format): string { return (string)654321; }
}

class LocalRefDate extends DateTimeImmutable
{
    public function &getTimestamp(): int
    {
        $local = 1700000000;
        return $local;
    }

    public function &format(string $format): string
    {
        // Reenter the native factory after reading the timestamp.
        if ($format !== 'u' || Uuid::uuid7(1234)->getTimestampMillis() !== 1234) {
            throw new LogicException('unexpected nested UUID');
        }
        $local = (string)654321;
        return $local;
    }
}

final class ThrowingRefDate extends LocalRefDate
{
    public function &format(string $format): string
    {
        throw new DomainException('format');
    }
}

final class LocalRefCore
{
    public function &getCore(): Uuid
    {
        $local = Uuid::fromString(Uuid::NAMESPACE_DNS);
        return $local;
    }

    public function __toString(): string { return Uuid::NAMESPACE_DNS; }
}

/* Each reference to a local creates a fresh container; unlike references
 * to a persistent property, a leaked return grows the live heap per call.
 * Warm up before sampling, then measure two successive 100k-call batches.
 * The tight process limit is also a control against retaining allocations. */
function bounded(callable $call, mixed $expected): bool
{
    for ($i = 0; $i < 100; ++$i) {
        if ($call() !== $expected) return false;
    }

    $start = memory_get_usage();
    for ($batch = 0; $batch < 2; ++$batch) {
        for ($i = 0; $i < 100000; ++$i) {
            if ($call() !== $expected) return false;
        }
        if (memory_get_usage() - $start > 131072) return false;
    }
    return true;
}

$value = new ValueDate('@1');
$reference = new LocalRefDate('@1');
$expected = new DateTimeImmutable('@1700000000.654321');
function prefix(DateTimeInterface $date): string
{
    return substr(Uuid::uuid7($date)->getBytes(), 0, 8);
}
function v1(DateTimeInterface $date): string
{
    return Uuid::fromDateTime($date, '0123456789ab', 5)->toString();
}

foreach (['prefix', 'v1'] as $factory) {
    var_dump(bounded(fn() => $factory($value), $factory($expected)));
    try {
        var_dump(bounded(fn() => $factory($reference), $factory($expected)));
    } catch (Throwable $e) {
        var_dump(false);
    }
}

// The timestamp result must also be released if the next callback throws.
$throwing = new ThrowingRefDate('@1');
foreach (['prefix', 'v1'] as $factory) {
    var_dump(bounded(function () use ($factory, $throwing): bool {
        try {
            $factory($throwing);
        } catch (DomainException $e) {
            return $e->getMessage() === 'format';
        } catch (Throwable $e) {
            return false;
        }
        return false;
    }, true));
}

$uuid = Uuid::fromString(Uuid::NAMESPACE_DNS);
$core = new LocalRefCore();
var_dump(bounded(fn() => $uuid->equals($core), true));
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
