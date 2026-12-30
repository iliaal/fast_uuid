<?php

declare(strict_types=1);

namespace FastUuid\Compat\Internal;

use FastUuid\Compat\AbstractUuid;

/**
 * Wrapper prototypes shared by Minter, which fills them, and the Uuid facade,
 * whose import methods clone them without a call into Minter. Kept off
 * WrapperState, whose members every user subclass of AbstractUuid inherits.
 *
 * @internal
 */
abstract class PrototypeCache extends WrapperState
{
    /**
     * Keyed by version for UuidV1 to UuidV8, by class name for the rest.
     *
     * @var array<int|string, AbstractUuid>
     */
    protected static array $prototypes = [];
}
