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

            /** @var UnusualDope_Uduny_Model_ConversionEvents $events */
            $events = Mage::getSingleton('uduny/conversionEvents');

            // Attribution is a session lookup, exactly like the WordPress
            // plugin's addToCartWC: report the add only when this PHP session
            // has a Uduny search session. The cart request itself carries no
            // token, so a widget add and a shop add are the same single event
            // and cannot both be sent.
            if (!$events->searchSessionForCurrentSession()) {
                return;
            }

            $events->send([
                'event' => 'add_to_cart',
                'product_id' => (int) $product->getId(),
                'product_name' => (string) $product->getName(),
                'quantity' => $qty,
                'price' => (float) $product->getFinalPrice(),
            ]);

            $logger->debug('Add to cart sent', ['product_id' => (int) $product->getId()]);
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

            // Same session lookup as add-to-cart, mirroring the WordPress
            // plugin's orderProcessedWC. A purchase on a session with no Uduny
            // search session is not a Uduny conversion.
            if (!$events->searchSessionForCurrentSession()) {
                $logger->debug('Purchase not attributed to Uduny (no search session)', [
                    'order_id' => (string) $order->getIncrementId(),
                ]);
                return;
            }

            $events->send([
                'event' => 'purchase',
                'order_id' => (string) $order->getIncrementId(),
                'total_amount' => (float) $order->getGrandTotal(),
                'total_quantity' => $totalQty,
                'data' => $products,
            ]);

            $logger->debug('Purchase sent', ['order_id' => (string) $order->getIncrementId()]);
        } catch (Exception $e) {
            $logger->error('Order tracking error: ' . $e->getMessage());
        }
    }
}
