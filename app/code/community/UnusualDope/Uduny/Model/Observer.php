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
        if (!$helper->isEnabled()) {
            return;
        }

        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        try {
            $product = $observer->getEvent()->getProduct();
            if (!$product || !$product->getId()) {
                return;
            }

            $request = $observer->getEvent()->getRequest();
            $qty = $request ? (float) ($request->getParam('qty') ?: 1) : 1.0;

            $eventData = [
                'event' => 'add_to_cart',
                'product_id' => (int) $product->getId(),
                'product_name' => (string) $product->getName(),
                'quantity' => $qty,
                'price' => (float) $product->getFinalPrice(),
                'user_session' => $this->getUdunyToken(),
            ];

            $logger->info('Add to cart event', $eventData);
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
        if (!$helper->isEnabled()) {
            return;
        }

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

            $eventData = [
                'event' => 'purchase',
                'order_id' => (string) $order->getIncrementId(),
                'total_amount' => (float) $order->getGrandTotal(),
                'total_quantity' => $totalQty,
                'data' => $products,
                'user_session' => $this->getUdunyToken(),
            ];

            $logger->info('Purchase event', $eventData);
        } catch (Exception $e) {
            $logger->error('Order tracking error: ' . $e->getMessage());
        }
    }

    /**
     * Lookup current session's Uduny token
     *
     * @return string|null
     */
    private function getUdunyToken(): ?string
    {
        $sessionId = (string) Mage::getSingleton('core/session')->getEncryptedSessionId();
        if ($sessionId === '') {
            $sessionId = (string) session_id();
        }
        if ($sessionId === '') {
            return null;
        }

        /** @var UnusualDope_Uduny_Model_Sessiontracking $record */
        $record = Mage::getModel('uduny/sessiontracking')->loadBySessionId($sessionId);
        return $record->getId() ? (string) $record->getData('uduny_token') : null;
    }
}
