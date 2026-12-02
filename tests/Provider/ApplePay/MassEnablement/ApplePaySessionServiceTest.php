<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Provider\ApplePay\MassEnablement;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\PaymentHandler\PaymentHandlerInterface;
use PayonePayment\Payone\Client\PayoneClientInterface;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionRequestDto;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionRequestEnricher;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionService;
use PayonePayment\Provider\ApplePay\RequestParameter\Enricher\InitSessionRequestParameterEnricher;
use PayonePayment\RequestParameter\AbstractRequestDto;
use PayonePayment\RequestParameter\RequestParameterEnricherChain;
use PayonePayment\RequestParameter\RequestParameterEnricherInterface;
use PayonePayment\Struct\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\System\Currency\CurrencyEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

#[CoversClass(ApplePaySessionService::class)]
#[CoversClass(ApplePaySessionRequestDto::class)]
#[CoversClass(ApplePaySessionRequestEnricher::class)]
#[CoversClass(InitSessionRequestParameterEnricher::class)]
class ApplePaySessionServiceTest extends TestCase
{
    private const SALES_CHANNEL_ID = '0196a0d1a0a7728b8d1f5f8e3f0c1a2b';

    private const MERCHANT_SESSION = '{"epochTimestamp":1796200000000,"merchantSessionIdentifier":"SSH123","signature":"abc"}';

    public function testSessionIsRequestedFromPayoneAndDecoded(): void
    {
        $sentParameters = null;

        $client = $this->createMock(PayoneClientInterface::class);
        $client
            ->expects(static::once())
            ->method('request')
            ->willReturnCallback(static function (array $parameters) use (&$sentParameters): array {
                $sentParameters = $parameters;

                return [
                    'status'      => 'OK',
                    'workorderid' => 'PP2AADH3T16XW53W',
                    'addpaydata'  => [ 'applepay_payment_session' => \base64_encode(self::MERCHANT_SESSION) ],
                ];
            })
        ;

        $session = $this->createService([ 'applePayDisplayName' => 'Example Shop' ], $client)
            ->createMerchantSession($this->createContext(), 'shop.example.com')
        ;

        static::assertSame(self::MERCHANT_SESSION, $session);
        static::assertIsArray($sentParameters);
        static::assertSame('genericpayment', $sentParameters['request']);
        static::assertSame('wlt', $sentParameters['clearingtype']);
        static::assertSame('APL', $sentParameters['wallettype']);
        static::assertSame('EUR', $sentParameters['currency']);
        static::assertSame('init_applepay_session', $sentParameters['add_paydata[action]']);
        static::assertSame('Example Shop', $sentParameters['add_paydata[display_name]']);
        static::assertSame('shop.example.com', $sentParameters['add_paydata[domain_name]']);
        static::assertSame('12345', $sentParameters['mid'], 'The general system parameters must be part of the request.');
        static::assertSame(\hash('sha384', 'secret'), $sentParameters['key'], 'The key must be sent hashed.');
    }

    public function testSalesChannelNameIsUsedWithoutDisplayName(): void
    {
        $parameters = (new InitSessionRequestParameterEnricher($this->createConfigReader([])))->enrich(
            new ApplePaySessionRequestDto(
                $this->createContext(),
                $this->createStub(PaymentHandlerInterface::class),
                'shop.example.com',
            ),
        );

        static::assertSame('Storefront', $parameters['add_paydata[display_name]']);
    }

    public function testIsEnabledReadsTheSalesChannelConfiguration(): void
    {
        static::assertTrue(
            $this->createService([ ApplePaySessionService::CONFIG_KEY => true ])->isEnabled(self::SALES_CHANNEL_ID),
        );
        static::assertFalse($this->createService([])->isEnabled(self::SALES_CHANNEL_ID));
        static::assertFalse(
            $this->createService([ ApplePaySessionService::CONFIG_KEY => 'false' ])->isEnabled(self::SALES_CHANNEL_ID),
            'A string "false" (e.g. set via system:config:set) must not enable mass enablement.',
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidResponseProvider(): iterable
    {
        yield 'no session' => [ [ 'status' => 'OK' ] ];
        yield 'empty session' => [ [ 'addpaydata' => [ 'applepay_payment_session' => '' ] ] ];
        yield 'not base64' => [ [ 'addpaydata' => [ 'applepay_payment_session' => '%%%' ] ] ];
        yield 'not json' => [ [ 'addpaydata' => [ 'applepay_payment_session' => \base64_encode('no json') ] ] ];
    }

    /**
     * @param array<string, mixed> $response
     */
    #[DataProvider('invalidResponseProvider')]
    public function testInvalidResponsesAreRejected(array $response): void
    {
        $this->expectException(\RuntimeException::class);

        ApplePaySessionService::decodeSession($response);
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function createService(array $configuration, PayoneClientInterface|null $client = null): ApplePaySessionService
    {
        $configReader = $this->createConfigReader($configuration);

        $systemEnricher = new class implements RequestParameterEnricherInterface {
            public function enrich(AbstractRequestDto $arguments): array
            {
                return [ 'mid' => '12345', 'aid' => '12346', 'portalid' => '1234567', 'key' => 'secret', 'mode' => 'live' ];
            }
        };

        return new ApplePaySessionService(
            $configReader,
            new ApplePaySessionRequestEnricher(),
            new RequestParameterEnricherChain([
                $systemEnricher,
                new InitSessionRequestParameterEnricher($configReader),
            ]),
            $client ?? $this->createStub(PayoneClientInterface::class),
            $this->createStub(PaymentHandlerInterface::class),
        );
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function createConfigReader(array $configuration): ConfigReaderInterface
    {
        $configReader = $this->createStub(ConfigReaderInterface::class);
        $configReader->method('read')->willReturn(new Configuration($configuration));

        return $configReader;
    }

    private function createContext(): SalesChannelContext
    {
        $currency = new CurrencyEntity();
        $currency->setId('currency-id');
        $currency->setIsoCode('EUR');

        $salesChannel = new SalesChannelEntity();
        $salesChannel->setId(self::SALES_CHANNEL_ID);
        $salesChannel->setName('Storefront');
        $salesChannel->setTranslated([ 'name' => 'Storefront' ]);

        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(self::SALES_CHANNEL_ID);
        $context->method('getSalesChannel')->willReturn($salesChannel);
        $context->method('getCurrency')->willReturn($currency);

        return $context;
    }
}
