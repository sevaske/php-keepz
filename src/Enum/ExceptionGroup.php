<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Groups of eCommerce and subscription errors ("exceptionGroup").
 */
final class ExceptionGroup
{
    public const VALIDATION = 1;
    public const BUSINESS_LOGIC = 2;
    public const AUTH = 3;
    public const EXTERNAL_REST = 4;
    public const RESOURCE_NOT_FOUND = 5;
    public const GENERAL = 6;
    public const INTERNAL_REST = 7;
}
