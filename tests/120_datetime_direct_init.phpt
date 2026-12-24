--TEST--
getDateTime(): DateTimeImmutable in UTC with exact microseconds for v1/v2/v6/v7, including just before the epoch
--EXTENSIONS--
fast_uuid
--INI--
date.timezone=America/Toronto
--FILE--
<?php
use FastUuid\Uuid;

foreach ([
    '13814009-1dd2-11b2-8000-010203040506', // v1, .000001
    '138140a0-1dd2-11b2-8000-010203040506', // v1, .000016
    '13813ffa-1dd2-11b2-8000-010203040506', // v1, 0.6 us before the epoch
    'c232ab00-9414-11ec-b3c8-9f6bdeced846', // v1
    '00000000-9414-21ec-b3c8-9f6bdeced846', // v2
    '1ec9414c-232a-6b00-b3c8-9f6bdeced846', // v6
    '00000000-0000-7000-8000-000000000000', // v7, ms 0
    '00000000-03e7-7000-8000-000000000000', // v7, ms 999
    '019a2c8d-8a07-7000-8000-000000000000', // v7
] as $s) {
    $d = Uuid::fromString($s)->getDateTime();
    echo get_class($d), ' ', $d->format('Y-m-d H:i:s.u P U'), "\n";
}
?>
--EXPECT--
DateTimeImmutable 1970-01-01 00:00:00.000001 +00:00 0
DateTimeImmutable 1970-01-01 00:00:00.000016 +00:00 0
DateTimeImmutable 1969-12-31 23:59:59.999999 +00:00 -1
DateTimeImmutable 2022-02-22 19:22:22.000000 +00:00 1645557742
DateTimeImmutable 2022-02-22 19:16:56.189952 +00:00 1645557416
DateTimeImmutable 2022-02-22 19:22:22.000000 +00:00 1645557742
DateTimeImmutable 1970-01-01 00:00:00.000000 +00:00 0
DateTimeImmutable 1970-01-01 00:00:00.999000 +00:00 0
DateTimeImmutable 2025-10-28 20:41:04.775000 +00:00 1761684064
