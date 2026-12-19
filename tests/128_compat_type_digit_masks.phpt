--TEST--
Compat Type\Hexadecimal and Type\Integer accept each digit range end and reject its outer neighbour, on both paths
--EXTENSIONS--
fast_uuid
--FILE--
<?php
declare(strict_types=1);
require __DIR__ . '/_autoload.inc';

use FastUuid\Compat\Type\Hexadecimal;
use FastUuid\Compat\Type\Integer;

function hexOf(string|\Stringable $v): string
{
    try { return (new Hexadecimal($v))->toString(); } catch (\InvalidArgumentException $e) { return 'E:' . $e->getMessage(); }
}
function intOf(string|\Stringable $v): string
{
    try { return (new Integer($v))->toString(); } catch (\InvalidArgumentException $e) { return 'E:' . $e->getMessage(); }
}
$str = static fn(string $s): \Stringable => new class($s) implements \Stringable {
    public function __construct(private string $s) {}
    public function __toString(): string { return $this->s; }
};

// Bytes on each side of every range: '/' 0 9 ':' '@' A F G '`' a f g, plus NUL and a high byte.
$edges = ['/', '0', '9', ':', '@', 'A', 'F', 'G', '`', 'a', 'f', 'g', "\0", "\xe9"];
foreach ($edges as $c) {
    // A plain string is checked on the fast path first; a Stringable, a sign or "0x" reaches the normalizing path.
    printf("%-4s hex=%s hex0x=%s hexobj=%s int=%s int+=%s intobj=%s\n", bin2hex($c),
        hexOf('1' . $c . '2'), hexOf('0x1' . $c . '2'), hexOf($str('1' . $c . '2')),
        intOf('1' . $c . '2'), intOf('+1' . $c . '2'), intOf($str('1' . $c . '2')));
}
// A bad byte at the start or the end, after a run of good ones.
echo implode("\n", [hexOf(str_repeat('f', 31) . 'g'), hexOf('g' . str_repeat('f', 31)), hexOf(str_repeat('a', 32))]), "\n";
echo implode("\n", [intOf(str_repeat('9', 38) . ':'), intOf('/' . str_repeat('9', 38)), intOf(str_repeat('9', 39))]), "\n";
echo implode("\n", [hexOf(''), hexOf('0x'), intOf(''), intOf('-'), intOf('007'), intOf('-0')]), "\n";
?>
--EXPECT--
2f   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
30   hex=102 hex0x=102 hexobj=102 int=102 int+=102 intobj=102
39   hex=192 hex0x=192 hexobj=192 int=192 int+=192 intobj=192
3a   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
40   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
41   hex=1a2 hex0x=1a2 hexobj=1a2 int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
46   hex=1f2 hex0x=1f2 hexobj=1f2 int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
47   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
60   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
61   hex=1a2 hex0x=1a2 hexobj=1a2 int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
66   hex=1f2 hex0x=1f2 hexobj=1f2 int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
67   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
00   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
e9   hex=E:Value must be a hexadecimal number hex0x=E:Value must be a hexadecimal number hexobj=E:Value must be a hexadecimal number int=E:Value must be a signed integer or a string containing only digits int+=E:Value must be a signed integer or a string containing only digits intobj=E:Value must be a signed integer or a string containing only digits
E:Value must be a hexadecimal number
E:Value must be a hexadecimal number
aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
E:Value must be a signed integer or a string containing only digits
E:Value must be a signed integer or a string containing only digits
999999999999999999999999999999999999999
E:Value must be a hexadecimal number
E:Value must be a hexadecimal number
E:Value must be a signed integer or a string containing only digits
E:Value must be a signed integer or a string containing only digits
7
0
