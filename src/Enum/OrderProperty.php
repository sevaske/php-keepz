<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Keys of the additional order properties (TREASURY, TRAFFIC_FINE and DEFAULT order types).
 */
final class OrderProperty
{
    public const PERSONAL_NUMBER = 'PERSONAL_NUMBER';
    public const PAYER_NAME = 'PAYER_NAME';
    public const PURPOSE = 'PURPOSE';
    public const PERSONAL_NUMBER_OR_PASSPORT = 'PERSONAL_NUMBER_OR_PASSPORT';
    public const IS_FOREIGN = 'IS_FOREIGN';
    public const SERVICE_PROVIDER_CODE = 'SERVICE_PROVIDER_CODE';
    public const SERVICE_CODE = 'SERVICE_CODE';
    public const ENTITY_IDENTIFIER = 'ENTITY_IDENTIFIER';
    public const CAR_IDENTIFIER = 'CAR_IDENTIFIER';
    public const INVOICE_NUMBER_LABEL = 'INVOICE_NUMBER_LABEL';
    public const DESCRIPTION = 'DESCRIPTION';
    public const INTEGRATOR_PRODUCT_NAME = 'INTEGRATOR_PRODUCT_NAME';
    public const ABONENT_CODE = 'ABONENT_CODE';
}
