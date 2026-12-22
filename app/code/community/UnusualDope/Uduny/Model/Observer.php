<?php
/**
 * Frontend Event Observer (Add to Cart & Order Place tracking)
 */

class UnusualDope_Uduny_Model_Observer
{
    /**
     * Listen to checkout_cart_add_product_complete
     *
     * @param Varien_Event_Observer $observer
     * @return void
     */
    public function onAddToCart(Varien_Event_Observer $observer): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        try {
            $product = $observer->getEvent()->getProduct();
            if (!$product || !$product->getId()) {
                return;
            }

            if (!$helper->isEnabled((int) $product->getStoreId())) {
                return;
            }

            $request = $observer->getEvent()->getRequest();
            $qty = (float) ($request ? ($request->getParam('qty') ?: 1) : 1);

            // The search session is normally bound by /uduny/cart/add; a plain
            // storefront add-to-cart may still carry it in the request.
            /** @var UnusualDope_Uduny_Model_ConversionEvents $events */
            $events = Mage::getSingleton('uduny/conversionEvents');
            if ($request) {
                $events->bind($request->getParam('user_session'));
            }

            $events->enqueue([
                'event' => 'add_to_cart',
                'product_id' => (int) $product->getId(),
                'product_name' => (string) $product->getName(),
                'quantity' => $qty,
                'price' => (float) $product->getFinalPrice(),
            ]);

            $logger->debug('Add to cart queued', ['product_id' => (int) $product->getId()]);
        } catch (Exception $e) {
            $logger->error('Add to cart tracking error: ' . $e->getMessage());
        }
    }

    /**
     * Listen to checkout_onepage_controller_success_action
     *
     * @param Varien_Event_Observer $observer
     * @return void
     */
    public function onOrderPlace(Varien_Event_Observer $observer): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        try {
            $orderIds = $observer->getEvent()->getOrderIds();
            $orderId = is_array($orderIds) && !empty($orderIds)
                ? (int) reset($orderIds)
                : (int) Mage::getSingleton('checkout/session')->getLastOrderId();

            if ($orderId <= 0) {
                return;
            }

            if (!$helper->isEnabled()) {
                return;
            }

            /** @var Mage_Sales_Model_Order $order */
            $order = Mage::getModel('sales/order')->load($orderId);
            if (!$order->getId()) {
                return;
            }

            $products = [];
            $totalQty = 0.0;
            foreach ($order->getAllVisibleItems() as $item) {
                $qtyOrdered = (float) $item->getQtyOrdered();
                $products[] = [
                    'product_id' => (int) $item->getProductId(),
                    'product_name' => (string) $item->getName(),
                    'quantity' => $qtyOrdered,
                    'price' => (float) $item->getPrice(),
                ];
                $totalQty += $qtyOrdered;
            }

            /** @var UnusualDope_Uduny_Model_ConversionEvents $events */
            $events = Mage::getSingleton('uduny/conversionEvents');
            $events->enqueue([
                'event' => 'purchase',
                'order_id' => (string) $order->getIncrementId(),
                'total_amount' => (float) $order->getGrandTotal(),
                'total_quantity' => $totalQty,
                'data' => $products,
            ]);

            $logger->debug('Purchase queued', ['order_id' => (string) $order->getIncrementId()]);
        } catch (Exception $e) {
            $logger->error('Order tracking error: ' . $e->getMessage());
        }
    }
}
