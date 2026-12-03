<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Provider\ApplePay\EventListener;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\PaymentHandler\PaymentHandlerInterface;
use PayonePayment\Payone\Client\PayoneClientInterface;
use PayonePayment\Provider\ApplePay\Certificate\ApplePayCertificateService;
use PayonePayment\Provider\ApplePay\EventListener\CheckoutConfirmApplePayEventListener;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionRequestEnricher;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionService;
use PayonePayment\Provider\ApplePay\PaymentMethod\StandardPaymentMethod;
use PayonePayment\RequestParameter\RequestParameterEnricherChain;
use PayonePayment\Struct\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Payment\PaymentMethodCollection;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPage;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(CheckoutConfirmApplePayEventListener::class)]
class CheckoutConfirmApplePayEventListenerTest extends TestCase
{
    private const SALES_CHANNEL_ID = '0196a0d1a0a7728b8d1f5f8e3f0c1a2b';

    private const OTHER_PAYMENT_METHOD_ID = '0196a0d1a0a7728b8d1f5f8e3f0c1a2c';

    private const SAFARI_USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';

    private const INTERNET_EXPLORER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; WOW64; Trident/7.0; rv:11.0) like Gecko';

    /**
     * @return iterable<string, array{array<string, mixed>, bool, string, bool}>
     */
    public static function visibilityProvider(): iterable
    {
        $cardTypes = [ 'applePaySupportedCardTypes' => [ 'visa', 'masterCard' ] ];

        yield 'certificate and card types' => [ $cardTypes, true, self::SAFARI_USER_AGENT, true ];
        yield 'mass enablement and card types' => [ $cardTypes + [ 'applePayMassEnablement' => true ], false, self::SAFARI_USER_AGENT, true ];
        yield 'no card types' => [ [], true, self::SAFARI_USER_AGENT, false ];
        yield 'empty card types' => [ [ 'applePaySupportedCardTypes' => [] ], true, self::SAFARI_USER_AGENT, false ];
        yield 'card types with empty entries only' => [ [ 'applePaySupportedCardTypes' => [ '' ] ], true, self::SAFARI_USER_AGENT, false ];
        yield 'no card types with mass enablement' => [ [ 'applePayMassEnablement' => true ], false, self::SAFARI_USER_AGENT, false ];
        yield 'no certificate' => [ $cardTypes, false, self::SAFARI_USER_AGENT, false ];
        yield 'unsupported browser' => [ $cardTypes, true, self::INTERNET_EXPLORER_USER_AGENT, false ];
    }

    /**
     * @param array<string, mixed> $configuration
     */
    #[DataProvider('visibilityProvider')]
    public function testApplePayVisibility(
        array $configuration,
        bool $certificateConfigured,
        string $userAgent,
        bool $expectedVisible,
    ): void {
        $configReader = $this->createStub(ConfigReaderInterface::class);
        $configReader->method('read')->willReturn(new Configuration($configuration));

        $certificateService = $this->createStub(ApplePayCertificateService::class);
        $certificateService->method('isConfigured')->willReturn($certificateConfigured);

        $listener = new CheckoutConfirmApplePayEventListener(
            $certificateService,
            new ApplePaySessionService(
                $configReader,
                new ApplePaySessionRequestEnricher(),
                new RequestParameterEnricherChain([]),
                $this->createStub(PayoneClientInterface::class),
                $this->createStub(PaymentHandlerInterface::class),
            ),
            $configReader,
        );

        $page = new CheckoutConfirmPage();
        $page->setPaymentMethods(new PaymentMethodCollection([
            $this->createPaymentMethod(StandardPaymentMethod::UUID),
            $this->createPaymentMethod(self::OTHER_PAYMENT_METHOD_ID),
        ]));

        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(self::SALES_CHANNEL_ID);

        $request = new Request(server: [ 'HTTP_USER_AGENT' => $userAgent ]);

        $listener->hideApplePayForUnsupportedBrowsers(new CheckoutConfirmPageLoadedEvent($page, $context, $request));

        static::assertSame($expectedVisible, $page->getPaymentMethods()->has(StandardPaymentMethod::UUID));
        static::assertTrue($page->getPaymentMethods()->has(self::OTHER_PAYMENT_METHOD_ID), 'Other payment methods must stay.');
    }

    private function createPaymentMethod(string $id): PaymentMethodEntity
    {
        $paymentMethod = new PaymentMethodEntity();
        $paymentMethod->setId($id);
        $paymentMethod->setUniqueIdentifier($id);

        return $paymentMethod;
    }
}
