<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\EventListener;

use PayonePayment\EventListener\RemovesPaymentMethod;
use PayonePayment\Provider\ApplePay\Certificate\ApplePayCertificateService;
use PayonePayment\Provider\ApplePay\PaymentMethod\StandardPaymentMethod;
use Shopware\Storefront\Page\Account\Order\AccountEditOrderPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use UAParser\Parser;

class CheckoutConfirmApplePayEventListener implements EventSubscriberInterface
{
    use RemovesPaymentMethod;

    public function __construct(
        private readonly ApplePayCertificateService $certificateService,
    ) {
    }

    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutConfirmPageLoadedEvent::class  => 'hideApplePayForUnsupportedBrowsers',
            AccountEditOrderPageLoadedEvent::class => 'hideApplePayForUnsupportedBrowsers',
        ];
    }

    public function hideApplePayForUnsupportedBrowsers(
        CheckoutConfirmPageLoadedEvent|AccountEditOrderPageLoadedEvent $event,
    ): void {
        $paymentMethods = $event->getPage()->getPaymentMethods();

        $request   = $event->getRequest();
        $userAgent = (string) $request->server->get('HTTP_USER_AGENT', '');

        if (
            $this->isBrowserSupported($userAgent)
            && $this->certificateService->isConfigured($event->getSalesChannelContext()->getSalesChannelId())
        ) {
            return;
        }

        $paymentMethods = $this->removePaymentMethod($paymentMethods, StandardPaymentMethod::UUID);

        $event->getPage()->setPaymentMethods($paymentMethods);
    }

    private function isBrowserSupported(string $userAgent): bool
    {
        $browserFamily = \strtolower((Parser::create())->parse($userAgent)->ua->family);

        return
            'safari' === $browserFamily
            || 'mobile safari' === $browserFamily
            || 'chrome' === $browserFamily
            || 'chrome mobile' === $browserFamily
            || 'firefox' === $browserFamily
            || 'firefox mobile' === $browserFamily
        ;
    }
}
