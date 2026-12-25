--TEST--
getDateTime(): dates across the v1 and v7 ranges match createFromFormat("U.u"), and getLastErrors() is left alone
--EXTENSIONS--
fast_uuid
--INI--
date.timezone=America/Toronto
--FILE--
<?php
use FastUuid\Uuid;

function check(string $text, DateTimeImmutable $got): void {
    $native = DateTimeImmutable::createFromFormat('U.u', $got->format('U.u'));
    if ($got->format('Y-m-d H:i:s.u P') !== "$text +00:00") {
        echo "date: $text read as ", $got->format('Y-m-d H:i:s.u P'), "\n";
    }
    if (serialize($got) !== serialize($native) || $got != $native) {
        echo "native: $text differs from createFromFormat()\n";
    }
}

// Leap days, century ends, 400-year ends, both sides of the epoch, and the first and last second a version holds.
$v1 = [
    '1582-10-15 00:00:00.000000', '1600-02-28 23:59:59.999999', '1600-02-29 00:00:00.000000',
    '1600-02-29 23:59:59.999999', '1600-03-01 00:00:00.000000', '1699-12-31 23:59:59.999999',
    '1700-02-28 23:59:59.999999', '1700-03-01 00:00:00.000000', '1900-02-28 12:34:56.000001',
    '1900-03-01 00:00:00.000000', '1969-12-31 00:00:00.000000', '1969-12-31 23:59:59.999999',
    '1970-01-01 00:00:00.000000', '1970-01-01 23:59:59.000000', '1972-02-29 01:02:03.000004',
    '2000-02-29 23:59:59.999999', '2000-03-01 00:00:00.000000', '2000-12-31 23:59:59.999999',
    '2001-01-01 00:00:00.000000', '2100-02-28 23:59:59.999999', '2100-03-01 00:00:00.000000',
    '5236-03-31 21:21:00.684697',
];
$v7 = [
    '1970-01-01 00:00:00.000000', '2000-02-29 23:59:59.999000', '2399-12-31 23:59:59.999000',
    '2400-02-29 00:00:00.000000', '2400-03-01 00:00:00.000000', '9999-12-31 23:59:59.999000',
    '10000-01-01 00:00:00.000000', '10889-08-02 05:31:50.655000',
];
// The day before and the first day of each month in one 400-year cycle, so every month length and leap rule.
$utc = new DateTimeZone('UTC');
$day = new DateTimeImmutable('1590-01-01 13:14:15.161718', $utc);
for ($i = 0; $i < 4800; $i++) {
    $v1[] = $day->modify("+$i months")->format('Y-m-d H:i:s.u');
    $v1[] = $day->modify("+$i months")->modify('-1 day')->format('Y-m-d H:i:s.u');
}
foreach ($v1 as $text) {
    check($text, Uuid::fromDateTime(new DateTimeImmutable($text, $utc))->getDateTime());
}
foreach ($v7 as $text) {
    [$y, $rest] = explode('-', $text, 2);
    $when = new DateTimeImmutable("2000-$rest", $utc);
    $when = $when->setDate((int) $y, (int) $when->format('n'), (int) $when->format('j'));
    $got = Uuid::uuid7($when)->getDateTime();
    // Before anything else reads $got: uuid7() takes its stored seconds, also past 2038 on 32-bit PHP.
    $again = Uuid::uuid7($got)->getDateTime();
    check($text, $got);
    if ($again != $got) {
        echo "round trip: $text\n";
    }
}
echo count($v1) + count($v7), " dates checked\n";

// The result is an ordinary DateTimeImmutable.
$u = Uuid::fromString('019a2c8d-8a07-7000-8000-000000000000');
$d = $u->getDateTime();
$copy = clone $d;
echo $d->setTimezone(new DateTimeZone('America/Toronto'))->format('c T'), "\n";
echo $d->modify('last day of next month')->format('Y-m-d H:i:s.u P'), "\n";
echo $d->diff(new DateTimeImmutable('2026-01-01', new DateTimeZone('Asia/Tokyo')))->format('%R%m %d %h %i %s %f %a'), "\n";
echo $d->getTimezone()->getName(), ' ', $d->getOffset(), ' ', json_encode($d), "\n";
unset($d);
var_dump($copy == $u->getDateTime(), $copy === $u->getDateTime());

// Reading a UUID parses nothing, so it keeps the errors of the caller's own last parse.
date_create_immutable('not a date');
$errors = DateTimeImmutable::getLastErrors();
$u->getDateTime();
Uuid::uuid1()->getDateTime();
var_dump($errors['error_count'] > 0, DateTimeImmutable::getLastErrors() === $errors);
?>
--EXPECT--
9630 dates checked
2025-10-28T16:41:04-04:00 EDT
2025-11-30 20:41:04.775000 +00:00
+2 2 18 18 55 225000 63
+00:00 0 {"date":"2025-10-28 20:41:04.775000","timezone_type":1,"timezone":"+00:00"}
bool(true)
bool(false)
bool(true)
bool(true)
