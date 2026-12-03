<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\EventListener;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\EventListener\RemovesPaymentMethod;
use PayonePayment\Provider\ApplePay\Certificate\ApplePayCertificateService;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionService;
use PayonePayment\Provider\ApplePay\PaymentMethod\StandardPaymentMethod;
use Shopware\Storefront\Page\Account\Order\AccountEditOrderPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use UAParser\Parser;

class CheckoutConfirmApplePayEventListener implements EventSubscriberInterface
{
    use RemovesPaymentMethod;

    final public const SUPPORTED_CARD_TYPES_CONFIG_KEY = 'applePaySupportedCardTypes';

    public function __construct(
        private readonly ApplePayCertificateService $certificateService,
        private readonly ApplePaySessionService $sessionService,
        private readonly ConfigReaderInterface $configReader,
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

        $salesChannelId = $event->getSalesChannelContext()->getSalesChannelId();

        if (
            $this->isBrowserSupported($userAgent)
            && $this->hasSupportedCardTypes($salesChannelId)
            && (
                $this->sessionService->isEnabled($salesChannelId)
                || $this->certificateService->isConfigured($salesChannelId)
            )
        ) {
            return;
        }

        $paymentMethods = $this->removePaymentMethod($paymentMethods, StandardPaymentMethod::UUID);

        $event->getPage()->setPaymentMethods($paymentMethods);
    }

    /**
     * Without supported networks Apple Pay reports the payment method as not available on the device.
     */
    private function hasSupportedCardTypes(string $salesChannelId): bool
    {
        $cardTypes = $this->configReader->read($salesChannelId)->get(self::SUPPORTED_CARD_TYPES_CONFIG_KEY, []);

        if (!\is_array($cardTypes)) {
            return false;
        }

        return [] !== \array_filter($cardTypes, static fn (mixed $cardType): bool => \is_string($cardType) && '' !== $cardType);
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
