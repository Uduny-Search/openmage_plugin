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
     * @param array $data
     * @param int $statusCode
     * @return void
     */
    private function sendJson(array $data, int $statusCode = 200): void
    {
        $this->getResponse()
            ->setHttpResponseCode($statusCode)
            ->setHeader('Content-Type', 'application/json; charset=UTF-8', true)
            ->setBody(json_encode($data));
    }
}
