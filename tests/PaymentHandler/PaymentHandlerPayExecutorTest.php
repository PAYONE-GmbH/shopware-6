<?php

declare(strict_types=1);

namespace PayonePayment\Tests\PaymentHandler;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\DataHandler\OrderActionLogDataHandler;
use PayonePayment\PaymentHandler\PaymentHandlerInterface;
use PayonePayment\PaymentHandler\PaymentHandlerPayExecutor;
use PayonePayment\Payone\Client\Exception\PayoneRequestException;
use PayonePayment\Payone\Client\PayoneClientInterface;
use PayonePayment\RequestParameter\PaymentRequestEnricher;
use PayonePayment\Service\CustomerDataPersistorService;
use PayonePayment\Service\OrderTransactionLoaderService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextRestorer;
use Symfony\Contracts\Translation\TranslatorInterface;

#[CoversClass(PaymentHandlerPayExecutor::class)]
class PaymentHandlerPayExecutorTest extends TestCase
{
    /**
     * Parameters of a real Apple Pay preauthorization; the sensitive ones must never be logged.
     */
    private const REQUEST = [
        'request'                                            => 'preauthorization',
        'clearingtype'                                       => 'wlt',
        'wallettype'                                         => 'APL',
        'mode'                                               => 'live',
        'mid'                                                => '14648',
        'aid'                                                => '52078',
        'portalid'                                           => '2040559',
        'key'                                                => 'secret-key-hash',
        'amount'                                             => 1999,
        'reference'                                          => '1264801803',
        'firstname'                                          => 'Max',
        'lastname'                                           => 'Mustermann',
        'add_paydata[paymentdata_token_data]'                => 'encrypted-token-data',
        'add_paydata[paymentdata_token_signature]'           => 'token-signature',
        'add_paydata[paymentdata_token_ephemeral_publickey]' => 'ephemeral-key',
    ];

    public function testPayoneErrorIsLoggedWithoutSensitiveData(): void
    {
        $logger    = $this->createLogger();
        $exception = new PayoneRequestException('payone returned an error', self::REQUEST, [
            'status' => 'ERROR',
            'txid'   => '1620808244',
            'error'  => [
                'ErrorCode'       => '-925',
                'ErrorMessage'    => 'live modus nicht verfügbar',
                'CustomerMessage' => 'Bitte PAYONE kontaktieren',
            ],
        ]);

        $this->logPaymentError($this->createExecutor($logger), $exception);

        static::assertCount(1, $logger->records);
        static::assertSame('error', $logger->records[0]['level']);
        static::assertSame('PAYONE payment failed.', $logger->records[0]['message']);

        $context = $logger->records[0]['context'];

        static::assertSame('1264801803', $context['orderNumber']);
        static::assertSame('preauthorization', $context['request']);
        static::assertSame('wlt', $context['clearingtype']);
        static::assertSame('APL', $context['wallettype']);
        static::assertSame('live', $context['mode']);
        static::assertSame('-925', $context['errorCode']);
        static::assertSame('live modus nicht verfügbar', $context['errorMessage']);
        static::assertSame('1620808244', $context['txid']);

        $logged = \json_encode($context, \JSON_THROW_ON_ERROR);

        foreach ([ 'encrypted-token-data', 'token-signature', 'ephemeral-key', 'secret-key-hash', 'Mustermann', '14648' ] as $secret) {
            static::assertStringNotContainsString($secret, $logged);
        }
    }

    public function testOtherExceptionsAreLoggedWithTheirMessage(): void
    {
        $logger = $this->createLogger();

        $this->logPaymentError($this->createExecutor($logger), new \RuntimeException('empty payone response'));

        $context = $logger->records[0]['context'];

        static::assertSame(\RuntimeException::class, $context['exception']);
        static::assertSame('empty payone response', $context['message']);
        static::assertSame('preauthorization', $context['request']);
        static::assertArrayNotHasKey('errorCode', $context);
    }

    public function testNothingIsLoggedWithoutLogger(): void
    {
        $this->expectNotToPerformAssertions();

        $this->logPaymentError($this->createExecutor(null), new \RuntimeException('failed'));
    }

    private function logPaymentError(PaymentHandlerPayExecutor $executor, \Throwable $exception): void
    {
        $order = new OrderEntity();
        $order->setOrderNumber('1264801803');

        (new \ReflectionMethod($executor, 'logPaymentError'))->invoke(
            $executor,
            $exception,
            self::REQUEST,
            $order,
            $this->createMock(PaymentHandlerInterface::class),
        );
    }

    private function createExecutor(LoggerInterface|null $logger): PaymentHandlerPayExecutor
    {
        return new PaymentHandlerPayExecutor(
            $this->createMock(ConfigReaderInterface::class),
            $this->createMock(OrderTransactionLoaderService::class),
            $this->createMock(TranslatorInterface::class),
            $this->createMock(CustomerDataPersistorService::class),
            $this->createMock(EntityRepository::class),
            $this->createMock(PaymentRequestEnricher::class),
            $this->createMock(SalesChannelContextRestorer::class),
            $this->createMock(PayoneClientInterface::class),
            $this->createMock(OrderActionLogDataHandler::class),
            $this->createMock(CartService::class),
            $logger,
        );
    }

    /**
     * @return AbstractLogger&object{records: list<array{level: mixed, message: string, context: array<string, mixed>}>}
     */
    private function createLogger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /**
             * @var list<array{level: mixed, message: string, context: array<string, mixed>}>
             */
            public array $records = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->records[] = [ 'level' => $level, 'message' => (string) $message, 'context' => $context ];
            }
        };
    }
}
