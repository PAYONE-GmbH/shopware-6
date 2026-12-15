<?php

declare(strict_types=1);

namespace PayonePayment\Service;

use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionStates;
use Shopware\Core\Checkout\Payment\Cart\PaymentTransactionStruct;
use Shopware\Core\Checkout\Payment\PaymentException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Symfony\Contracts\Translation\TranslatorInterface;

readonly class PaymentStateHandlerService
{
    public function __construct(
        private TranslatorInterface $translator,
        private EntityRepository $transactionRepository,
    ) {
    }

    /**
     * Shopware moves the transaction to "failed" for an interrupted and to "cancelled" for a canceled
     * payment. A PAYONE "failed" notification usually arrives before the customer returns and may
     * already have moved the transaction to one of these states. In that case the exception matching
     * the current state is thrown, so Shopware's transition is a no-op instead of an illegal
     * transition (e.g. "fail" from "cancelled"), which would end in an error response for the customer.
     */
    public function handleStateResponse(
        PaymentTransactionStruct $transaction,
        string|null $state,
        Context|null $context = null,
    ): void {
        if (empty($state) || 'error' === $state) {
            if ($this->isInState($transaction, OrderTransactionStates::STATE_CANCELLED, $context)) {
                throw PaymentException::customerCanceled($transaction->getOrderTransactionId(), '');
            }

            throw $this->createAsyncFinalizeInterruptedException($transaction);
        }

        if ('cancel' === $state) {
            if ($this->isInState($transaction, OrderTransactionStates::STATE_FAILED, $context)) {
                throw $this->createAsyncFinalizeInterruptedException($transaction);
            }

            throw PaymentException::customerCanceled($transaction->getOrderTransactionId(), '');
        }
    }

    private function createAsyncFinalizeInterruptedException(PaymentTransactionStruct $transaction): PaymentException
    {
        return PaymentException::asyncFinalizeInterrupted(
            $transaction->getOrderTransactionId(),
            $this->translator->trans('PayonePayment.errorMessages.genericError'),
        );
    }

    private function isInState(PaymentTransactionStruct $transaction, string $state, Context|null $context): bool
    {
        $criteria = new Criteria([ $transaction->getOrderTransactionId() ]);
        $criteria->addAssociation('stateMachineState');

        /** @var OrderTransactionEntity|null $orderTransaction */
        $orderTransaction = $this->transactionRepository
            ->search($criteria, $context ?? Context::createCLIContext())
            ->first();

        return $state === $orderTransaction?->getStateMachineState()?->getTechnicalName();
    }
}
