<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Components\Hydrator\LineItemHydrator;

use PayonePayment\Components\Hydrator\LineItemHydrator\LineItemHydrator;
use PayonePayment\Service\CurrencyPrecisionService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\CartPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTax;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderDelivery\OrderDeliveryCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderDelivery\OrderDeliveryEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemCollection;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Pricing\CashRoundingConfig;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Currency\CurrencyEntity;

#[CoversClass(LineItemHydrator::class)]
class LineItemHydratorTest extends TestCase
{
    public function testShippingCostsAreSentWithoutDiscount(): void
    {
        $result = $this->mapOrderLines([ 4.90 ]);

        static::assertSame('shipment', $result['it[1]']);
        static::assertSame(490, $result['pr[1]']);
        static::assertSame(1900, $result['va[1]']);
        static::assertArrayNotHasKey('it[2]', $result);
    }

    public function testFullShippingDiscountRemovesShippingItem(): void
    {
        // Shopware adds a promotion with scope "delivery" as additional delivery with negative shipping costs
        $result = $this->mapOrderLines([ 4.90, -4.90 ]);

        static::assertSame([], $result);
    }

    public function testPartialShippingDiscountIsDeductedFromShippingItem(): void
    {
        $result = $this->mapOrderLines([ 4.90, -2.00 ]);

        static::assertSame('shipment', $result['it[1]']);
        static::assertSame(290, $result['pr[1]']);
        static::assertArrayNotHasKey('it[2]', $result);
    }

    public function testFreeShippingMethodIsNotSent(): void
    {
        $result = $this->mapOrderLines([ 0.0 ]);

        static::assertSame([], $result);
    }

    public function testDiscountDeliveryBeforeShippingDeliveryIsDeducted(): void
    {
        // the order of the deliveries of an order is not guaranteed
        $result = $this->mapOrderLines([ -2.00, 4.90 ]);

        static::assertSame('shipment', $result['it[1]']);
        static::assertSame(290, $result['pr[1]']);
        static::assertArrayNotHasKey('it[2]', $result);
    }

    public function testFullShippingDiscountWithMixedTaxRatesRemovesShippingItem(): void
    {
        // the discount is split per tax rate and rounded separately, which may leave -0.01 / +0.01 per tax rate,
        // and these values do not sum up to exactly 0.0 as float
        $result = $this->mapOrderLines([
            [ [ 1.00, 19.0 ], [ 2.02, 7.0 ] ],
            [ [ -1.01, 19.0 ], [ -2.01, 7.0 ] ],
        ]);

        static::assertSame([], $result);
    }

    public function testPartialShippingDiscountWithMixedTaxRatesIsDeductedPerTaxRate(): void
    {
        $result = $this->mapOrderLines([
            [ [ 3.27, 19.0 ], [ 1.63, 7.0 ] ],
            [ [ -1.00, 19.0 ], [ -0.50, 7.0 ] ],
        ]);

        static::assertSame('shipment', $result['it[1]']);
        static::assertSame(227, $result['pr[1]']);
        static::assertSame(1900, $result['va[1]']);
        static::assertSame('shipment', $result['it[2]']);
        static::assertSame(113, $result['pr[2]']);
        static::assertSame(700, $result['va[2]']);
        static::assertArrayNotHasKey('it[3]', $result);
    }

    /**
     * Each delivery is either a gross price with 19 % tax or a list of [ gross price, tax rate ] positions.
     *
     * @param list<float|list<array{0: float, 1: float}>> $deliveryGrossPrices
     */
    private function mapOrderLines(array $deliveryGrossPrices): array
    {
        $shippingMethod = new ShippingMethodEntity();
        $shippingMethod->setId(Uuid::randomHex());
        $shippingMethod->setTranslated([ 'name' => 'Standard' ]);

        $searchResult = $this->createMock(EntitySearchResult::class);
        $searchResult->method('first')->willReturn($shippingMethod);

        $shipmentRepository = $this->createMock(EntityRepository::class);
        $shipmentRepository->method('search')->willReturn($searchResult);

        $deliveries = new OrderDeliveryCollection();
        foreach ($deliveryGrossPrices as $deliveryPositions) {
            if (!\is_array($deliveryPositions)) {
                $deliveryPositions = [ [ $deliveryPositions, 19.0 ] ];
            }

            $calculatedTaxes = new CalculatedTaxCollection();
            foreach ($deliveryPositions as [ $grossPrice, $taxRate ]) {
                $tax = \round($grossPrice - $grossPrice / (1 + $taxRate / 100), 2);

                $calculatedTaxes->add(new CalculatedTax($tax, $taxRate, $grossPrice));
            }

            $totalPrice = \array_sum(\array_column($deliveryPositions, 0));

            $delivery = new OrderDeliveryEntity();
            $delivery->setId(Uuid::randomHex());
            $delivery->setShippingMethodId($shippingMethod->getId());
            $delivery->setShippingCosts(new CalculatedPrice(
                $totalPrice,
                $totalPrice,
                $calculatedTaxes,
                new TaxRuleCollection(),
            ));

            $deliveries->add($delivery);
        }

        $order = new OrderEntity();
        $order->setId(Uuid::randomHex());
        $order->setLanguageId(Uuid::randomHex());
        $order->setTaxStatus(CartPrice::TAX_STATE_GROSS);
        $order->setLineItems(new OrderLineItemCollection());
        $order->setDeliveries($deliveries);

        $currency = new CurrencyEntity();
        $currency->setItemRounding(new CashRoundingConfig(2, 0.01, true));
        $currency->setTotalRounding(new CashRoundingConfig(2, 0.01, true));

        $hydrator = new LineItemHydrator(new CurrencyPrecisionService(), $shipmentRepository);

        return $hydrator->mapOrderLines($currency, $order, Context::createDefaultContext());
    }
}
