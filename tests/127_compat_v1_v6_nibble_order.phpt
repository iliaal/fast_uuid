--TEST--
Compat UUIDv1/v6 conversion preserves every timestamp nibble and the suffix
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);

require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Rfc4122\UuidV6;
use FastUuid\Compat\Uuid;

foreach ([
    ['89abcdef-4567-1abc-9abc-112233445566', 'abc45678-9abc-6def-9abc-112233445566'],
    ['00000001-0000-1000-8001-000000000001', '00000000-0000-6001-8001-000000000001'],
    ['ffffffff-ffff-1fff-bfff-ffffffffffff', 'ffffffff-ffff-6fff-bfff-ffffffffffff'],
] as [$v1, $v6]) {
    var_dump(UuidV6::fromUuidV1(Uuid::fromString($v1))->toString() === $v6);
    var_dump(Uuid::fromString($v6)->toUuidV1()->toString() === $v1);
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
