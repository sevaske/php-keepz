<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Bank card providers. DEFAULT pre-selects the card payment and lets Keepz pick the configured bank.
 */
final class CardProvider
{
    public const BOG = 'BOG';
    public const TBC = 'TBC';
    public const CREDO = 'CREDO';
    public const DEFAULT = 'DEFAULT';
}
