<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\RequestParameter\Enricher;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\PaymentHandler\Enum\PayoneClearingEnum;
use PayonePayment\Payone\Request\RequestActionEnum;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionRequestDto;
use PayonePayment\RequestParameter\AbstractRequestDto;
use PayonePayment\RequestParameter\RequestParameterEnricherInterface;

/**
 * Apple Pay without own Apple developer account ("mass enablement"): PAYONE creates the Apple Pay
 * payment session for the merchant.
 *
 * @implements RequestParameterEnricherInterface<ApplePaySessionRequestDto>
 */
readonly class InitSessionRequestParameterEnricher implements RequestParameterEnricherInterface
{
    final public const ACTION = 'init_applepay_session';

    public function __construct(
        private ConfigReaderInterface $configReader,
    ) {
    }

    #[\Override]
    public function enrich(AbstractRequestDto $arguments): array
    {
        if (!$arguments instanceof ApplePaySessionRequestDto) {
            return [];
        }

        $salesChannelContext = $arguments->getSalesChannelContext();
        $displayName         = (string) $this->configReader
            ->read($salesChannelContext->getSalesChannelId())
            ->get('applePayDisplayName')
        ;

        if ('' === \trim($displayName)) {
            $displayName = (string) $salesChannelContext->getSalesChannel()->getTranslation('name');
        }

        return [
            'request'                   => RequestActionEnum::GENERIC_PAYMENT->value,
            'clearingtype'              => PayoneClearingEnum::WALLET->value,
            'wallettype'                => 'APL',
            'currency'                  => $salesChannelContext->getCurrency()->getIsoCode(),
            'add_paydata[action]'       => self::ACTION,
            'add_paydata[display_name]' => $displayName,
            'add_paydata[domain_name]'  => $arguments->domainName,
        ];
    }
}
