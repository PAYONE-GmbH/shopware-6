<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\MassEnablement;

use PayonePayment\RequestParameter\AbstractRequestParameterEnricher;
use PayonePayment\RequestParameter\RequestEnricherTrait;

/**
 * @extends AbstractRequestParameterEnricher<ApplePaySessionRequestDto>
 */
readonly class ApplePaySessionRequestEnricher extends AbstractRequestParameterEnricher
{
    /**
     * @use RequestEnricherTrait<ApplePaySessionRequestDto>
     */
    use RequestEnricherTrait;
}
