<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\Storefront\Controller;

use PayonePayment\Provider\ApplePay\PaymentMethod\StandardPaymentMethod;
use PayonePayment\Provider\ApplePay\StoreApi\Route\AbstractApplePayRoute;
use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Cart\CartException;
use Shopware\Core\Checkout\Cart\Exception\InvalidCartException;
use Shopware\Core\Checkout\Order\Exception\EmptyCartException;
use Shopware\Core\Checkout\Order\SalesChannel\AbstractSetPaymentOrderRoute;
use Shopware\Core\Checkout\Order\SalesChannel\OrderService;
use Shopware\Core\Checkout\Payment\PaymentProcessor;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\Framework\Validation\Exception\ConstraintViolationException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Apple Pay checkout: the order is created first, the payment is authorized afterwards
 * with the real order. If the order cannot be created, no money is authorized.
 */
#[Route(
    path: '/payone/apple-pay/',
    options: [ 'seo' => false ],
    defaults: [
        'XmlHttpRequest'           => true,
        '_routeScope'              => [ 'storefront' ],
        '_loginRequired'           => true,
        '_loginRequiredAllowGuest' => true,
    ],
)]
class CheckoutController extends StorefrontController
{
    final public const TOKEN_FIELD = 'applePayToken';

    final public const STAGE_ORDER = 'order';

    final public const STAGE_PAYMENT = 'payment';

    public function __construct(
        private readonly AbstractApplePayRoute $route,
        private readonly OrderService $orderService,
        private readonly AbstractSetPaymentOrderRoute $setPaymentOrderRoute,
        private readonly PaymentProcessor $paymentProcessor,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route(
        path: 'validate-merchant',
        name: 'frontend.payone.apple-pay.validate-merchant',
        methods: [ 'POST' ],
    )]
    public function validateMerchant(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        return $this->route->validateMerchant($request, $salesChannelContext);
    }

    /**
     * Expects the fields of the confirm form (tos, hash, customer comment, ...) plus the Apple Pay token.
     * On the "edit order" page the existing order id is sent instead of creating a new order.
     */
    #[Route(
        path: 'place-order',
        name: 'frontend.payone.apple-pay.place-order',
        methods: [ 'POST' ],
    )]
    public function placeOrder(Request $request, RequestDataBag $data, SalesChannelContext $context): JsonResponse
    {
        $token = $data->get(self::TOKEN_FIELD);

        if (!\is_string($token) || !\is_array(\json_decode($token, true))) {
            return $this->createErrorResponse(self::STAGE_ORDER, 'invalid-token', Response::HTTP_BAD_REQUEST);
        }

        $existingOrderId = $data->getAlnum('orderId');

        if ('' !== $existingOrderId) {
            return $this->payExistingOrder($existingOrderId, $request, $context);
        }

        if (StandardPaymentMethod::UUID !== $context->getPaymentMethod()->getId()) {
            return $this->createErrorResponse(self::STAGE_ORDER, 'invalid-payment-method', Response::HTTP_BAD_REQUEST);
        }

        try {
            $orderId = $this->orderService->createOrder($data, $context);
        } catch (ConstraintViolationException $exception) {
            $this->addFlash(self::DANGER, $this->trans('PayonePayment.errorMessages.genericError'));

            return $this->createErrorResponse(self::STAGE_ORDER, 'validation', Response::HTTP_BAD_REQUEST, $exception);
        } catch (InvalidCartException|EmptyCartException $exception) {
            // The confirm page shows the cart errors after the reload.
            return $this->createErrorResponse(self::STAGE_ORDER, 'cart', Response::HTTP_CONFLICT, $exception);
        } catch (CartException $exception) {
            $this->addFlash(self::DANGER, $this->trans('error.' . $exception->getErrorCode(), $exception->getParameters()));

            return $this->createErrorResponse(self::STAGE_ORDER, $exception->getErrorCode(), Response::HTTP_CONFLICT, $exception);
        } catch (\Throwable $exception) {
            $this->logger->error('Apple Pay: the order could not be created.', [ 'message' => $exception->getMessage() ]);
            $this->addFlash(self::DANGER, $this->trans('PayonePayment.errorMessages.genericError'));

            return $this->createErrorResponse(self::STAGE_ORDER, 'order', Response::HTTP_INTERNAL_SERVER_ERROR, $exception);
        }

        return $this->pay($orderId, false, $request, $context);
    }

    private function payExistingOrder(string $orderId, Request $request, SalesChannelContext $context): JsonResponse
    {
        if (!Uuid::isValid($orderId)) {
            return $this->createErrorResponse(self::STAGE_ORDER, 'invalid-order', Response::HTTP_BAD_REQUEST);
        }

        $setPaymentRequest = new Request([], [
            'orderId'         => $orderId,
            'paymentMethodId' => StandardPaymentMethod::UUID,
        ]);

        try {
            // Checks that the order belongs to the customer and that its payment may still be changed.
            $this->setPaymentOrderRoute->setPayment($setPaymentRequest, $context);
        } catch (\Throwable $exception) {
            $this->logger->error('Apple Pay: the payment method of the order could not be changed.', [
                'orderId' => $orderId,
                'message' => $exception->getMessage(),
            ]);

            return $this->createErrorResponse(self::STAGE_ORDER, 'order', Response::HTTP_CONFLICT, $exception);
        }

        return $this->pay($orderId, true, $request, $context);
    }

    private function pay(string $orderId, bool $changedPayment, Request $request, SalesChannelContext $context): JsonResponse
    {
        $finishUrl = $this->generateUrl('frontend.checkout.finish.page', [
            'orderId'        => $orderId,
            'changedPayment' => $changedPayment,
        ]);

        try {
            $response = $this->paymentProcessor->pay($orderId, $request, $context, $finishUrl);
        } catch (\Throwable $exception) {
            // The payment processor already logged the error and set the transaction to "failed".
            return new JsonResponse([
                'success'     => false,
                'stage'       => self::STAGE_PAYMENT,
                'error'       => 'payment',
                'redirectUrl' => $this->generateUrl('frontend.checkout.finish.page', [
                    'orderId'        => $orderId,
                    'changedPayment' => $changedPayment,
                    'paymentFailed'  => true,
                ]),
            ], Response::HTTP_PAYMENT_REQUIRED);
        }

        return new JsonResponse([
            'success'     => true,
            'redirectUrl' => $response instanceof RedirectResponse ? $response->getTargetUrl() : $finishUrl,
        ]);
    }

    private function createErrorResponse(
        string $stage,
        string $error,
        int $statusCode,
        \Throwable|null $exception = null,
    ): JsonResponse {
        if (null !== $exception) {
            $this->logger->warning('Apple Pay: checkout aborted before payment.', [
                'error'   => $error,
                'message' => $exception->getMessage(),
            ]);
        }

        return new JsonResponse([
            'success' => false,
            'stage'   => $stage,
            'error'   => $error,
        ], $statusCode);
    }
}
