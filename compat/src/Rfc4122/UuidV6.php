<?php

declare(strict_types=1);

namespace FastUuid\Compat\Rfc4122;

use FastUuid\Compat\AbstractUuid;
use FastUuid\Compat\Internal\InlinedToString;

final class UuidV6 extends AbstractUuid
{
    use InlinedToString;

    /**
     * Convert this v6 UUID to its equivalent v1 (gregorian-ordered) form by
     * restoring the v1 timestamp field order. Mirrors ramsey's UuidV6::toUuidV1.
     */
    public function toUuidV1(): UuidV1
    {
        $hex = $this->core->getHex();
        // v6 has the version nibble at offset 12, in the middle of the v1 low field.
        $v1hex = \substr($hex, 7, 5) . \substr($hex, 13, 3)
            . \substr($hex, 3, 4) . '1' . \substr($hex, 0, 3) . \substr($hex, 16);
        return new UuidV1(\FastUuid\Uuid::fromHexadecimal($v1hex), $this->codec);
    }

    /**
     * Build a v6 UUID from a v1 UUID by reordering the timestamp bytes
     * most-significant-first. Mirrors ramsey's UuidV6::fromUuidV1.
     */
    public static function fromUuidV1(UuidV1 $uuid): self
    {
        $hex = $uuid->getCore()->getHex();
        // v1 stores the low and middle fields first, then the version and high bits.
        $v6hex = \substr($hex, 13, 3) . \substr($hex, 8, 4) . \substr($hex, 0, 5)
            . '6' . \substr($hex, 5, 3) . \substr($hex, 16);
        return new self(\FastUuid\Uuid::fromHexadecimal($v6hex), $uuid->codec);
    }
}
