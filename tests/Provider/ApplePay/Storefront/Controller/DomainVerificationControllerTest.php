<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Provider\ApplePay\Storefront\Controller;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\Provider\ApplePay\Storefront\Controller\DomainVerificationController;
use PayonePayment\Struct\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

#[CoversClass(DomainVerificationController::class)]
class DomainVerificationControllerTest extends TestCase
{
    private const SALES_CHANNEL_ID = '0196a0d1a0a7728b8d1f5f8e3f0c1a2b';

    public function testConfiguredContentOfTheSalesChannelIsServedAsPlainText(): void
    {
        $response = $this->createController([
            self::SALES_CHANNEL_ID => "  7B227073704964223A2246394634\r\n",
        ])->domainAssociation($this->createContext());

        static::assertSame(200, $response->getStatusCode());
        static::assertSame('7B227073704964223A2246394634', $response->getContent());
        static::assertSame('text/plain; charset=utf-8', $response->headers->get('Content-Type'));
        static::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function testMissingContentReturnsNotFound(): void
    {
        $response = $this->createController([])->domainAssociation($this->createContext());

        static::assertSame(404, $response->getStatusCode());
        static::assertSame('', $response->getContent());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function unusableValueProvider(): iterable
    {
        yield 'null' => [ null ];
        yield 'not a string' => [ [ 'value' ] ];
        yield 'only whitespace' => [ " \n " ];
        yield 'binary data' => [ "abc\x00def" ];
        yield 'too long' => [ \str_repeat('A', 65537) ];
    }

    #[DataProvider('unusableValueProvider')]
    public function testUnusableValuesAreNotServed(mixed $value): void
    {
        static::assertNull(DomainVerificationController::normalize($value));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function createController(array $values): DomainVerificationController
    {
        $configReader = $this->createMock(ConfigReaderInterface::class);
        $configReader
            ->expects(static::once())
            ->method('read')
            ->with(self::SALES_CHANNEL_ID)
            ->willReturn(new Configuration(
                isset($values[self::SALES_CHANNEL_ID])
                    ? [ DomainVerificationController::CONFIG_KEY => $values[self::SALES_CHANNEL_ID] ]
                    : [],
            ))
        ;

        return new DomainVerificationController($configReader);
    }

    private function createContext(): SalesChannelContext
    {
        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(self::SALES_CHANNEL_ID);

        return $context;
    }
}
