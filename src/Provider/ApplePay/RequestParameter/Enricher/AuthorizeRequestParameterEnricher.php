<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\RequestParameter\Enricher;

use PayonePayment\PaymentHandler\Enum\PayoneClearingEnum;
use PayonePayment\Payone\Request\RequestActionEnum;
use PayonePayment\Provider\ApplePay\Storefront\Controller\CheckoutController;
use PayonePayment\RequestParameter\AbstractRequestDto;
use PayonePayment\RequestParameter\PaymentRequestDto;
use PayonePayment\RequestParameter\RequestParameterEnricherInterface;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\Checkout\Order\OrderEntity;

/**
 * Adds the Apple Pay wallet data. Amount, currency and reference (= order number) are added by
 * the general transaction enricher, because the payment is now authorized with the real order.
 *
 * @implements RequestParameterEnricherInterface<PaymentRequestDto>
 */
readonly class AuthorizeRequestParameterEnricher implements RequestParameterEnricherInterface
{
    #[\Override]
    public function enrich(AbstractRequestDto $arguments): array
    {
        $requestActionEnum = $this->getRequestActionEnum();

        if ($requestActionEnum->value !== $arguments->action) {
            return [];
        }

        $token = $this->decodeToken($arguments->requestData->get(CheckoutController::TOKEN_FIELD));

        $parameters = [
            'request'                                            => $requestActionEnum->value,
            'clearingtype'                                       => PayoneClearingEnum::WALLET->value,
            'wallettype'                                         => 'APL',
            'cardtype'                                           => $this->getCardType($token),
            'add_paydata[paymentdata_token_version]'             => $token['paymentData']['version'] ?? 'EC_v1',
            'add_paydata[paymentdata_token_data]'                => $token['paymentData']['data'] ?? '',
            'add_paydata[paymentdata_token_signature]'           => $token['paymentData']['signature'] ?? '',
            'add_paydata[paymentdata_token_ephemeral_publickey]' => $token['paymentData']['header']['ephemeralPublicKey'] ?? '',
            'add_paydata[paymentdata_token_publickey_hash]'      => $token['paymentData']['header']['publicKeyHash'] ?? '',
            'add_paydata[paymentdata_token_transaction_id]'      => $token['paymentData']['header']['transactionId'] ?? '',
        ];

        $billingAddress = $this->getBillingAddress($arguments->paymentTransaction->order);

        if (null !== $billingAddress) {
            $parameters['firstname'] = $billingAddress->getFirstName();
            $parameters['lastname']  = $billingAddress->getLastName();

            $country = $billingAddress->getCountry();

            if (null !== $country && null !== $country->getIso()) {
                $parameters['country'] = $country->getIso();
            }
        }

        return $parameters;
    }

    protected function getRequestActionEnum(): RequestActionEnum
    {
        return RequestActionEnum::AUTHORIZE;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeToken(mixed $token): array
    {
        if (\is_array($token)) {
            return $token;
        }

        if (!\is_string($token) || '' === $token) {
            return [];
        }

        $decoded = \json_decode($token, true);

        return \is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, mixed> $token
     */
    private function getCardType(array $token): string
    {
        $network = (string) ($token['paymentMethod']['network'] ?? '?');

        return \strtoupper(\substr($network, 0, 1));
    }

    private function getBillingAddress(OrderEntity $order): OrderAddressEntity|null
    {
        $billingAddress = $order->getBillingAddress();

        if (null !== $billingAddress) {
            return $billingAddress;
        }

        return $order->getAddresses()?->get($order->getBillingAddressId());
    }
}
