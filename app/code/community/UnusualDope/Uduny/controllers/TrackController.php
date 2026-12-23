<?php
/**
 * Session Tracking Controller: POST /uduny/track/session
 */

class UnusualDope_Uduny_TrackController extends Mage_Core_Controller_Front_Action
{
    public function sessionAction(): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        if (!$this->getRequest()->isPost()) {
            $this->sendJson(['success' => false, 'error' => 'POST required'], 405);
            return;
        }

        try {
            if (!$helper->isEnabled()) {
                $this->sendJson(['success' => false, 'error' => 'Module is disabled']);
                return;
            }

            /** @var Mage_Core_Model_Session $coreSession */
            $coreSession = Mage::getSingleton('core/session');
            $sessionId = (string) $coreSession->getEncryptedSessionId();
            if ($sessionId === '') {
                $sessionId = (string) session_id();
            }

            if ($sessionId === '') {
                $this->sendJson(['success' => false, 'error' => 'No session ID']);
                return;
            }

            /** @var Mage_Customer_Model_Session $customerSession */
            $customerSession = Mage::getSingleton('customer/session');
            $isLoggedIn = (bool) $customerSession->isLoggedIn();
            $customerId = $isLoggedIn ? (int) $customerSession->getCustomerId() : null;
            $storeId = (int) Mage::app()->getStore()->getId();

            /** @var UnusualDope_Uduny_Model_Sessiontracking $tracking */
            $tracking = Mage::getModel('uduny/sessiontracking')->getOrCreate($sessionId, $storeId, $customerId);
            $token = (string) $tracking->getData('uduny_token');

            $logger->debug('Session tracked', [
                'session_id' => $sessionId,
                'customer_id' => $customerId,
                'uduny_token' => $token,
            ]);

            $this->sendJson([
                'success' => true,
                'token' => $token,
                'is_logged_in' => $isLoggedIn,
            ]);
        } catch (Exception $e) {
            $logger->error('Session tracking error: ' . $e->getMessage());
            $this->sendJson(['success' => false, 'error' => 'Internal error'], 500);
        }
    }

    /**
     * Conversion event queue: POST /uduny/track/event
     *
     * Params:
     *   user_session  optional, stores this Uduny search session against the
     *                 PHP session so later commerce hooks can attribute
     *   ack           optional, event id to acknowledge as delivered
     *
     * Returns the pending queue as a JSON object keyed by event id.
     * Mirrors UnusualDope\Uduny\Controller\Track\Event on Magento 2.
     *
     * @return void
     */
    public function eventAction(): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        if (!$this->getRequest()->isPost()) {
            $this->sendJson(['success' => false, 'error' => 'POST required'], 405);
            return;
        }

        try {
            if (!$helper->isEnabled()) {
                $this->sendJson(['success' => false, 'error' => 'Module is disabled'], 503);
                return;
            }

            /** @var UnusualDope_Uduny_Model_ConversionEvents $events */
            $events = Mage::getSingleton('uduny/conversionEvents');

            // The storefront tracker announces the widget's Uduny search session
            // here, which persists it against this PHP session (the WordPress
            // plugin's udsi_store_session_id). Every later commerce hook then
            // attributes itself by that stored mapping.
            $events->bind($this->getRequest()->getParam('user_session'));

            $ack = $this->getRequest()->getParam('ack');
            if (is_string($ack) && $ack !== '') {
                $events->acknowledge($ack);
            }

            $this->getResponse()->setHeader('Cache-Control', 'no-store', true);
            $this->sendJson((object) $events->pending());
        } catch (Exception $e) {
            $logger->error('Event queue error: ' . $e->getMessage());
            $this->sendJson(['error' => 'Internal error'], 500);
        }
    }

    /**
     * @param array $data
     * @param int $statusCode
     * @return void
     */
    private function sendJson($data, int $statusCode = 200): void
    {
        $this->getResponse()
            ->setHttpResponseCode($statusCode)
            ->setHeader('Content-Type', 'application/json; charset=UTF-8', true)
            ->setBody(json_encode($data));
    }
}
