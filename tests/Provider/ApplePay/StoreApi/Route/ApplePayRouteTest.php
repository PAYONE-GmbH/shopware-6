<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Provider\ApplePay\StoreApi\Route;

use PayonePayment\Provider\ApplePay\StoreApi\Route\ApplePayRoute;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApplePayRoute::class)]
class ApplePayRouteTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function validUrlProvider(): iterable
    {
        yield 'global gateway' => [ 'https://apple-pay-gateway.apple.com/paymentservices/startSession' ];
        yield 'regional gateway' => [ 'https://apple-pay-gateway-nc-pod5.apple.com/paymentservices/startSession' ];
        yield 'china gateway' => [ 'https://cn-apple-pay-gateway.apple.com/paymentservices/paymentSession' ];
        yield 'sandbox gateway' => [ 'https://apple-pay-gateway-cert.apple.com/paymentservices/startSession' ];
        yield 'uppercase host' => [ 'https://APPLE-PAY-GATEWAY.apple.com/paymentservices/startSession' ];
    }

    #[DataProvider('validUrlProvider')]
    public function testAppleGatewayUrlsAreAccepted(string $url): void
    {
        static::assertTrue(ApplePayRoute::isAppleValidationUrl($url));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidUrlProvider(): iterable
    {
        yield 'empty' => [ '' ];
        yield 'http' => [ 'http://apple-pay-gateway.apple.com/paymentservices/startSession' ];
        yield 'other host' => [ 'https://example.com/paymentservices/startSession' ];
        yield 'apple domain as subdomain' => [ 'https://apple-pay-gateway.apple.com.example.com/' ];
        yield 'other apple host' => [ 'https://www.apple.com/' ];
        yield 'internal host' => [ 'https://127.0.0.1/' ];
        yield 'user info' => [ 'https://user:pass@apple-pay-gateway.apple.com/' ];
        yield 'port' => [ 'https://apple-pay-gateway.apple.com:8443/' ];
        yield 'file scheme' => [ 'file:///etc/passwd' ];
    }

    #[DataProvider('invalidUrlProvider')]
    public function testOtherUrlsAreRejected(string $url): void
    {
        static::assertFalse(ApplePayRoute::isAppleValidationUrl($url));
    }
}
