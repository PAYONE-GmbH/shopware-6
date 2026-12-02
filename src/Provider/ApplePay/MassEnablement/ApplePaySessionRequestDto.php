<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\MassEnablement;

use PayonePayment\PaymentHandler\PaymentHandlerInterface;
use PayonePayment\RequestParameter\AbstractRequestDto;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

readonly class ApplePaySessionRequestDto extends AbstractRequestDto
{
    public function __construct(
        SalesChannelContext $salesChannelContext,
        PaymentHandlerInterface $paymentHandler,
        public string $domainName,
    ) {
        parent::__construct($salesChannelContext, $paymentHandler);
    }

    public function getSalesChannelContext(): SalesChannelContext
    {
        if (null === $this->salesChannelContext) {
            throw new \RuntimeException('missing sales channel context');
        }

        return $this->salesChannelContext;
    }
}
