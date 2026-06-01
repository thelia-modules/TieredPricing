<?php

namespace TieredPricing\Hook;

use Propel\Runtime\ActiveQuery\Criteria;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Thelia\Core\Hook\BaseHook;
use TieredPricing\Model\ProductTierDiscountQuery;

class ProductFrontHook extends BaseHook
{

    public function onProductTieredPricing(HookRenderEvent $event): void
    {
        $productId = (int) $event->getArgument('product_id');

        if (!$productId) {
            return;
        }

        $tierDiscounts = ProductTierDiscountQuery::create()
            ->filterByProductId($productId)
            ->filterByProductSaleElementsId(null, Criteria::ISNULL)
            ->orderByTierQuantity(Criteria::ASC)
            ->find();

        if ($tierDiscounts->isEmpty()) {
            $tierDiscounts = ProductTierDiscountQuery::create()
                ->filterByProductId($productId)
                ->orderByTierQuantity(Criteria::ASC)
                ->find();
        }

        if ($tierDiscounts->isEmpty()) {
            return;
        }

        $seen = [];
        $discounts = [];
        foreach ($tierDiscounts as $discount) {
            $qty = $discount->getTierQuantity();
            if (isset($seen[$qty])) {
                continue;
            }
            $seen[$qty] = true;
            $discounts[] = [
                'quantity'         => $qty,
                'discount_percent' => $discount->getDiscountPercent(),
            ];
        }

        $event->add(
            $this->render('tieredPricing/tiered-pricing-table.html', [
                'discounts' => $discounts,
            ])
        );
    }
}
