<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\MassEnablement;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\PaymentHandler\PaymentHandlerInterface;
use PayonePayment\Payone\Client\PayoneClientInterface;
use PayonePayment\RequestParameter\RequestParameterEnricherChain;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * Apple Pay without own Apple developer account ("mass enablement"). PAYONE is registered with
 * Apple for the merchant, so no merchant identity certificate is needed: the Apple Pay payment
 * session is requested from PAYONE (genericpayment, add_paydata[action]=init_applepay_session).
 */
readonly class ApplePaySessionService
{
    final public const CONFIG_KEY = 'applePayMassEnablement';

    public function __construct(
        private ConfigReaderInterface $configReader,
        private ApplePaySessionRequestEnricher $requestEnricher,
        private RequestParameterEnricherChain $enricherChain,
        private PayoneClientInterface $payoneClient,
        private PaymentHandlerInterface $paymentHandler,
    ) {
    }

    public function isEnabled(string $salesChannelId): bool
    {
        return true === \filter_var(
            $this->configReader->read($salesChannelId)->get(self::CONFIG_KEY, false),
            \FILTER_VALIDATE_BOOLEAN,
        );
    }

    /**
     * Returns the Apple Pay merchant session as JSON string, to be passed to completeMerchantValidation().
     *
     * @throws \RuntimeException if PAYONE does not return a usable session
     */
    public function createMerchantSession(SalesChannelContext $salesChannelContext, string $domainName): string
    {
        $request = $this->requestEnricher->enrich(
            new ApplePaySessionRequestDto($salesChannelContext, $this->paymentHandler, $domainName),
            $this->enricherChain,
        );

        $response = $this->payoneClient->request($request->all());

        return self::decodeSession($response);
    }

    /**
     * @param array<string, mixed> $response
     */
    public static function decodeSession(array $response): string
    {
        $encoded = $response['addpaydata']['applepay_payment_session']
            ?? $response['add_paydata']['applepay_payment_session']
            ?? $response['add_paydata[applepay_payment_session]']
            ?? null;

        if (!\is_string($encoded) || '' === $encoded) {
            throw new \RuntimeException('PAYONE did not return an Apple Pay payment session.');
        }

        $decoded = \base64_decode($encoded, true);

        if (false === $decoded || !\is_array(\json_decode($decoded, true))) {
            throw new \RuntimeException('The Apple Pay payment session returned by PAYONE is not valid.');
        }

        return $decoded;
    }
}
