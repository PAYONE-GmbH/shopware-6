<?php

declare(strict_types=1);

namespace PayonePayment\Components\Hydrator\LineItemHydrator;

use PayonePayment\Service\CurrencyPrecisionService;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\Delivery\Struct\Delivery;
use Shopware\Core\Checkout\Cart\Delivery\Struct\DeliveryCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\Struct\CartPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTax;
use Shopware\Core\Checkout\Order\Aggregate\OrderDelivery\OrderDeliveryCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderDelivery\OrderDeliveryEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Promotion\Cart\PromotionProcessor;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\Currency\CurrencyEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Swag\CustomizedProducts\Core\Checkout\CustomizedProductsCartDataCollector;

class LineItemHydrator implements LineItemHydratorInterface
{
    /**
     * @see https://docs.payone.com/display/public/PLATFORM/it%5Bn%5D+-+definition
     */
    final public const TYPE_GOODS = 'goods';

    final public const TYPE_VOUCHER = 'voucher';

    final public const TYPE_SHIPMENT = 'shipment';

    final public const TYPE_HANDLING = 'handling';

    final public const PAYONE_ARRAY_KEY_TYPE = 'it';

    final public const PAYONE_ARRAY_KEY_NUMBER = 'id';

    final public const PAYONE_ARRAY_KEY_PRICE = 'pr';

    final public const PAYONE_ARRAY_KEY_QTY = 'no';

    final public const PAYONE_ARRAY_KEY_NAME = 'de';

    final public const PAYONE_ARRAY_KEY_TAX_RATE = 'va';

    public function __construct(
        private readonly CurrencyPrecisionService $currencyPrecision,
        private readonly EntityRepository $shipmentRepository,
    ) {
    }

    #[\Override]
    public function mapPayoneOrderLinesByRequest(
        CurrencyEntity $currency,
        OrderEntity $order,
        array $requestLines,
        bool $includeShippingCosts,
    ): array {
        $orderLineItems = $order->getLineItems();

        if (null === $orderLineItems) {
            return [];
        }

        $requestLineItems = [];

        foreach ($requestLines as $orderLine) {
            if (!\array_key_exists('id', $orderLine)) {
                continue;
            }

            $lineItem = $orderLineItems->get($orderLine['id']);

            if (null === $lineItem) {
                continue;
            }

            if ($this->isCustomizedProduct($lineItem)) {
                continue;
            }

            if (empty($orderLine['quantity'])) {
                continue;
            }

            $requestLineItems[] = $this->getLineItemRequest(
                $lineItem,
                $orderLine['quantity'],
                taxState: $order->getTaxStatus(),
            );

        }

        if ($includeShippingCosts && $deliveries = $order->getDeliveries()) {
            $requestLineItems = array_merge(
                $requestLineItems,
                $this->getShippingItems($deliveries, $order->getLanguageId(), taxState: $order->getTaxStatus()),
            );
        }

        return $this->convertItemListToPayoneArray($requestLineItems, $currency);
    }

    #[\Override]
    public function mapCartLines(Cart $cart, SalesChannelContext $salesChannelContext): array
    {
        $context          = $salesChannelContext->getContext();
        $requestLineItems = [];

        foreach ($cart->getLineItems() as $lineItem) {
            $requestLineItems[] = $this->getLineItemRequest(
                $lineItem,
                $lineItem->getQuantity(),
                taxState: $salesChannelContext->getTaxState(),
            );
        }

        $deliveries = $cart->getDeliveries();

        if (0 < $deliveries->count()) {
            $requestLineItems = \array_merge(
                $requestLineItems,
                $this->getShippingItems($deliveries, $context->getLanguageId(), $context, $context->getTaxState()),
            );
        }

        return $this->convertItemListToPayoneArray($requestLineItems, $salesChannelContext->getCurrency());
    }

    #[\Override]
    public function mapOrderLines(CurrencyEntity $currency, OrderEntity $order, Context $context): array
    {
        $lineItemCollection = $order->getLineItems();
        $requestLineItems   = [];

        if (null === $lineItemCollection) {
            return [];
        }

        foreach ($lineItemCollection as $lineItem) {
            if ($this->isCustomizedProduct($lineItem)) {
                continue;
            }

            $requestLineItems[] = $this->getLineItemRequest(
                $lineItem,
                $lineItem->getQuantity(),
                taxState: $order->getTaxStatus(),
            );
        }

        if ($deliveries = $order->getDeliveries()) {
            $requestLineItems = \array_merge(
                $requestLineItems,
                $this->getShippingItems($deliveries, $order->getLanguageId(), taxState: $order->getTaxStatus()),
            );
        }

        return $this->convertItemListToPayoneArray($requestLineItems, $currency);
    }

    protected function mapItemType(string|null $itemType): string
    {
        if (LineItem::CREDIT_LINE_ITEM_TYPE === $itemType) {
            return self::TYPE_VOUCHER;
        }

        if (PromotionProcessor::LINE_ITEM_TYPE === $itemType) {
            return self::TYPE_VOUCHER;
        }

        return self::TYPE_GOODS;
    }

    private function isCustomizedProduct(OrderLineItemEntity $lineItemEntity): bool
    {
        try {
            $lineItemType = $lineItemEntity->getType();
            if (
                \class_exists(CustomizedProductsCartDataCollector::class)
                && CustomizedProductsCartDataCollector::CUSTOMIZED_PRODUCTS_TEMPLATE_LINE_ITEM_TYPE === $lineItemType
                && null === $lineItemEntity->getParentId()
            ) {
                return true;
            }
        } catch (\Exception) {
            // Catch class not found if SwagCustomizedProducts plugin is not installed
        }

        return false;
    }

    private function getLineItemRequest(
        LineItem|OrderLineItemEntity $lineItemEntity,
        int $quantity,
        string|null $taxState = null
    ): array {
        $taxState      = $taxState ?? CartPrice::TAX_STATE_NET;
        $productNumber = \is_array($lineItemEntity->getPayload()) && \array_key_exists('productNumber', $lineItemEntity->getPayload())
            ? $lineItemEntity->getPayload()['productNumber']
            : null
        ;

        if (!$productNumber) {
            if ($lineItemEntity instanceof LineItem) {
                $productNumber = $lineItemEntity->getId();
            } elseif ($lineItemEntity instanceof OrderLineItemEntity) {
                $productNumber = $lineItemEntity->getIdentifier();
            }
        }

        $taxes = $lineItemEntity->getPrice()?->getCalculatedTaxes();

        $taxRate = null === $taxes || null === $taxes->first()
            ? 0.0
            : $taxes->first()->getTaxRate()
        ;

        $grossPrice = .0;
        foreach ($lineItemEntity->getPrice()->getCalculatedTaxes() as $calculatedTax) {
            $grossPrice += $this->getGrossPrice($calculatedTax, $taxState);
        }

        return $this->getRequestItem(
            $this->mapItemType($lineItemEntity->getType()),
            $productNumber,
            $lineItemEntity->getLabel() ?? '',
            $grossPrice / $quantity,
            $quantity,
            $taxRate,
        );
    }

    private function getShippingItems(
        DeliveryCollection|OrderDeliveryCollection $deliveryCollection,
        string $languageId,
        Context|null $context = null,
        string|null $taxState = null
    ): array {
        $taxState = $taxState ?? CartPrice::TAX_STATE_NET;
        if (null === $context) {
            $context = Context::createCLIContext();
        }

        /** @var Delivery|OrderDeliveryEntity|null $deliveryEntity */
        $deliveryEntity = $deliveryCollection->first();

        if (null === $deliveryEntity) {
            return [];
        }

        // Shopware adds shipping discounts (promotions with scope "delivery") as an additional delivery with
        // negative shipping costs. Therefore all deliveries have to be summed up per tax rate, otherwise the
        // sum of the line items does not match the order amount (e.g. Klarna declines such orders).
        $shippingAmounts = [];
        foreach ($deliveryCollection as $delivery) {
            /** @var Delivery|OrderDeliveryEntity $delivery */
            foreach ($delivery->getShippingCosts()->getCalculatedTaxes() as $calculatedTax) {
                /** @var CalculatedTax $calculatedTax */
                $rateKey = (string) $calculatedTax->getTaxRate();

                $shippingAmounts[$rateKey] ??= [ 'taxRate' => $calculatedTax->getTaxRate(), 'amount' => 0.0 ];
                $shippingAmounts[$rateKey]['amount'] += $this->getGrossPrice($calculatedTax, $taxState);
            }
        }

        // drop positions which have been fully discounted (float precision)
        $shippingAmounts = \array_filter(
            $shippingAmounts,
            static fn (array $position): bool => \abs($position['amount']) >= 0.0001,
        );

        $totalShippingAmount = \array_sum(\array_column($shippingAmounts, 'amount'));

        // with mixed tax rates, a full discount may leave rounding differences per tax rate (e.g. +0.01 / -0.01)
        // which sum up to (almost) zero, so no shipping item must be sent in this case either
        if ([] === $shippingAmounts || $totalShippingAmount < 0.0001) {
            return [];
        }

        $languages = $context->getLanguageIdChain();

        if (!\in_array($languageId, $languages, true)) {
            \array_splice($languages, 0, 0, $languageId);

            $context->assign([ 'languageIdChain' => $languages ]);
        }

        $shippingMethod = null;
        if ($deliveryEntity instanceof OrderDeliveryEntity) {
            $shippingMethod = $this->shipmentRepository->search(
                new Criteria([ $deliveryEntity->getShippingMethodId() ]),
                $context,
            )->first();
        } elseif ($deliveryEntity instanceof Delivery) {
            $shippingMethod = $deliveryEntity->getShippingMethod();
        }

        /** @var ShippingMethodEntity|null $shippingMethod */
        if (null === $shippingMethod) {
            return [];
        }

        $items = [];
        foreach ($shippingAmounts as $shipmentPosition) {
            $items[] = $this->getRequestItem(
                self::TYPE_SHIPMENT,
                '', // got be filled by `addShippingItemsToItemList`
                $shippingMethod->getTranslation('name') ?? '',
                $shipmentPosition['amount'],
                1,
                $shipmentPosition['taxRate'],
            );
        }

        return $items;
    }

    private function getGrossPrice(CalculatedTax $calculatedTax, string $taxState): float
    {
        if (CartPrice::TAX_STATE_NET !== $taxState) {
            return $calculatedTax->getPrice();
        }

        return $calculatedTax->getTax() + $calculatedTax->getPrice();
    }

    /**
     * converts the item-list (based on `addRequestItem`) to the payone item list parameter
     */
    private function convertItemListToPayoneArray(array $items, CurrencyEntity $currency): array
    {
        $payoneList = [];

        foreach ($items as $index => $item) {
            ++$index; // index needs to be greater than 0.

            if (self::TYPE_SHIPMENT === $item['it'] && empty($item['id'])) {
                // add product number for shipping (just the index of the item in the list)
                $item['id'] = $index;
            }

            // round/format price and tax amount
            $item['pr'] = $this->currencyPrecision->getRoundedItemAmount($item['pr'], $currency);
            $item['va'] = $this->currencyPrecision->getRoundedItemAmount($item['va'], $currency);

            foreach ($item as $key => $value) {
                $payoneList[sprintf('%s[%d]', $key, $index)] = $value;
            }
        }

        return $payoneList;
    }

    private function getRequestItem(
        string $itemType,
        string $itemNumber,
        string $itemName,
        float $itemPrice,
        int $itemQty,
        float $itemTaxRate,
    ): array {
        return [
            self::PAYONE_ARRAY_KEY_TYPE     => $itemType,
            self::PAYONE_ARRAY_KEY_NUMBER   => $itemNumber,
            self::PAYONE_ARRAY_KEY_PRICE    => $itemPrice,
            self::PAYONE_ARRAY_KEY_QTY      => $itemQty,
            self::PAYONE_ARRAY_KEY_NAME     => $itemName,
            self::PAYONE_ARRAY_KEY_TAX_RATE => $itemTaxRate,
        ];
    }
}
