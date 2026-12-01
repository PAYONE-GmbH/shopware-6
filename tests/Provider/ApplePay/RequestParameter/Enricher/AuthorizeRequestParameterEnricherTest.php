<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Provider\ApplePay\RequestParameter\Enricher;

use PayonePayment\PaymentHandler\Enum\PayoneClearingEnum;
use PayonePayment\PaymentHandler\PaymentHandlerInterface;
use PayonePayment\Payone\Dto\PaymentTransactionDto;
use PayonePayment\Payone\Request\RequestActionEnum;
use PayonePayment\Provider\ApplePay\RequestParameter\Enricher\AuthorizeRequestParameterEnricher;
use PayonePayment\Provider\ApplePay\RequestParameter\Enricher\PreAuthorizeRequestParameterEnricher;
use PayonePayment\Provider\ApplePay\Storefront\Controller\CheckoutController;
use PayonePayment\RequestParameter\PaymentRequestDto;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

#[CoversClass(AuthorizeRequestParameterEnricher::class)]
#[CoversClass(PreAuthorizeRequestParameterEnricher::class)]
class AuthorizeRequestParameterEnricherTest extends TestCase
{
    public function testWalletAndTokenDataAreAdded(): void
    {
        $parameters = (new AuthorizeRequestParameterEnricher())->enrich(
            $this->createArguments($this->createOrder(true), RequestActionEnum::AUTHORIZE->value, self::encodedToken()),
        );

        static::assertSame([
            'request'                                            => RequestActionEnum::AUTHORIZE->value,
            'clearingtype'                                       => PayoneClearingEnum::WALLET->value,
            'wallettype'                                         => 'APL',
            'cardtype'                                           => 'V',
            'add_paydata[paymentdata_token_version]'             => 'EC_v1',
            'add_paydata[paymentdata_token_data]'                => 'encrypted-data',
            'add_paydata[paymentdata_token_signature]'           => 'signature',
            'add_paydata[paymentdata_token_ephemeral_publickey]' => 'ephemeral-key',
            'add_paydata[paymentdata_token_publickey_hash]'      => 'key-hash',
            'add_paydata[paymentdata_token_transaction_id]'      => 'transaction-id',
            'firstname'                                          => 'Jane',
            'lastname'                                           => 'Doe',
            'country'                                            => 'DE',
        ], $parameters);
    }

    public function testBillingAddressIsTakenFromTheAddressCollectionAsFallback(): void
    {
        $parameters = (new AuthorizeRequestParameterEnricher())->enrich(
            $this->createArguments($this->createOrder(false), RequestActionEnum::AUTHORIZE->value, self::encodedToken()),
        );

        static::assertSame('Jane', $parameters['firstname']);
        static::assertSame('DE', $parameters['country']);
    }

    public function testPreAuthorizationUsesItsOwnAction(): void
    {
        $arguments = $this->createArguments(
            $this->createOrder(true),
            RequestActionEnum::PREAUTHORIZE->value,
            self::encodedToken(),
        );

        $parameters = (new PreAuthorizeRequestParameterEnricher())->enrich($arguments);

        static::assertSame(RequestActionEnum::PREAUTHORIZE->value, $parameters['request']);
        static::assertSame([], (new AuthorizeRequestParameterEnricher())->enrich($arguments));
    }

    public function testInvalidTokenDoesNotBreakTheRequest(): void
    {
        $parameters = (new AuthorizeRequestParameterEnricher())->enrich(
            $this->createArguments($this->createOrder(true), RequestActionEnum::AUTHORIZE->value, 'not json'),
        );

        static::assertSame('?', $parameters['cardtype']);
        static::assertSame('', $parameters['add_paydata[paymentdata_token_data]']);
    }

    private static function encodedToken(): string
    {
        return (string) \json_encode([
            'paymentData' => [
                'version'   => 'EC_v1',
                'data'      => 'encrypted-data',
                'signature' => 'signature',
                'header'    => [
                    'ephemeralPublicKey' => 'ephemeral-key',
                    'publicKeyHash'      => 'key-hash',
                    'transactionId'      => 'transaction-id',
                ],
            ],
            'paymentMethod' => [
                'displayName' => 'Visa 1234',
                'network'     => 'visa',
                'type'        => 'debit',
            ],
            'transactionIdentifier' => 'transaction-id',
        ]);
    }

    private function createOrder(bool $withBillingAddressAssociation): OrderEntity
    {
        $country = new CountryEntity();
        $country->setId('country-id');
        $country->setIso('DE');

        $address = new OrderAddressEntity();
        $address->setId('billing-address-id');
        $address->setFirstName('Jane');
        $address->setLastName('Doe');
        $address->setCountry($country);

        $order = new OrderEntity();
        $order->setId('order-id');
        $order->setBillingAddressId('billing-address-id');

        if ($withBillingAddressAssociation) {
            $order->setBillingAddress($address);
        } else {
            $order->setAddresses(new OrderAddressCollection([ $address ]));
        }

        return $order;
    }

    private function createArguments(OrderEntity $order, string $action, string $token): PaymentRequestDto
    {
        return new PaymentRequestDto(
            new PaymentTransactionDto(new OrderTransactionEntity(), $order, []),
            new RequestDataBag([ CheckoutController::TOKEN_FIELD => $token ]),
            $this->createStub(SalesChannelContext::class),
            new Cart('cart-token'),
            $this->createStub(PaymentHandlerInterface::class),
            $action,
        );
    }
}
