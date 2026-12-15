<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Service;

use PayonePayment\Service\PaymentStateHandlerService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionDefinition;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionStates;
use Shopware\Core\Checkout\Payment\Cart\PaymentTransactionStruct;
use Shopware\Core\Checkout\Payment\PaymentException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateEntity;
use Symfony\Contracts\Translation\TranslatorInterface;

#[CoversClass(PaymentStateHandlerService::class)]
class PaymentStateHandlerServiceTest extends TestCase
{
    private const TRANSACTION_ID = 'order-transaction-id';

    /**
     * @return iterable<string, array{string|null, string, string}>
     */
    public static function stateProvider(): iterable
    {
        yield 'error return, transaction still open' => [ 'error', OrderTransactionStates::STATE_OPEN, PaymentException::PAYMENT_ASYNC_FINALIZE_INTERRUPTED ];
        yield 'error return, already failed by notification' => [ 'error', OrderTransactionStates::STATE_FAILED, PaymentException::PAYMENT_ASYNC_FINALIZE_INTERRUPTED ];
        yield 'error return, already cancelled by notification' => [ 'error', OrderTransactionStates::STATE_CANCELLED, PaymentException::PAYMENT_CUSTOMER_CANCELED_EXTERNAL ];
        yield 'missing state, already cancelled by notification' => [ null, OrderTransactionStates::STATE_CANCELLED, PaymentException::PAYMENT_CUSTOMER_CANCELED_EXTERNAL ];
        yield 'cancel return, transaction still open' => [ 'cancel', OrderTransactionStates::STATE_OPEN, PaymentException::PAYMENT_CUSTOMER_CANCELED_EXTERNAL ];
        yield 'cancel return, already cancelled by notification' => [ 'cancel', OrderTransactionStates::STATE_CANCELLED, PaymentException::PAYMENT_CUSTOMER_CANCELED_EXTERNAL ];
        yield 'cancel return, already failed by notification' => [ 'cancel', OrderTransactionStates::STATE_FAILED, PaymentException::PAYMENT_ASYNC_FINALIZE_INTERRUPTED ];
    }

    #[DataProvider('stateProvider')]
    public function testThrowsExceptionMatchingTheCurrentTransactionState(
        string|null $state,
        string $currentTransactionState,
        string $expectedErrorCode,
    ): void {
        $service = $this->createService($currentTransactionState);

        try {
            $service->handleStateResponse($this->createPaymentTransaction(), $state, Context::createDefaultContext());
            static::fail('Expected a PaymentException');
        } catch (PaymentException $exception) {
            static::assertSame($expectedErrorCode, $exception->getErrorCode());
        }
    }

    public function testSuccessfulReturnDoesNotThrowOrLoadTheTransaction(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(static::never())->method('search');

        $service = new PaymentStateHandlerService($this->createStub(TranslatorInterface::class), $repository);
        $service->handleStateResponse($this->createPaymentTransaction(), 'success', Context::createDefaultContext());
    }

    private function createService(string $currentTransactionState): PaymentStateHandlerService
    {
        $stateMachineState = new StateMachineStateEntity();
        $stateMachineState->setId('state-' . $currentTransactionState);
        $stateMachineState->setTechnicalName($currentTransactionState);

        $orderTransaction = new OrderTransactionEntity();
        $orderTransaction->setId(self::TRANSACTION_ID);
        $orderTransaction->setStateMachineState($stateMachineState);

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('search')->willReturn(new EntitySearchResult(
            OrderTransactionDefinition::ENTITY_NAME,
            1,
            new OrderTransactionCollection([ $orderTransaction ]),
            null,
            new Criteria([ self::TRANSACTION_ID ]),
            Context::createDefaultContext(),
        ));

        return new PaymentStateHandlerService($this->createStub(TranslatorInterface::class), $repository);
    }

    private function createPaymentTransaction(): PaymentTransactionStruct
    {
        return new PaymentTransactionStruct(self::TRANSACTION_ID);
    }
}
