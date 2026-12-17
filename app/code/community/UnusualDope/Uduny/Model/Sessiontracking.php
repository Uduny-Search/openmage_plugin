<?php
/**
 * Session Tracking Model
 */

class UnusualDope_Uduny_Model_Sessiontracking extends Mage_Core_Model_Abstract
{
    protected function _construct()
    {
        $this->_init('uduny/sessiontracking');
    }

    /**
     * Load by Magento/OpenMage PHP session ID
     *
     * @param string $sessionId
     * @return $this
     */
    public function loadBySessionId(string $sessionId): self
    {
        return $this->load($sessionId, 'session_id');
    }

    /**
     * Load by Uduny token
     *
     * @param string $token
     * @return $this
     */
    public function loadByUdunyToken(string $token): self
    {
        return $this->load($token, 'uduny_token');
    }

    /**
     * Get or create a session tracking record
     *
     * @param string $sessionId
     * @param int $storeId
     * @param int|null $customerId
     * @return UnusualDope_Uduny_Model_Sessiontracking
     */
    public function getOrCreate(string $sessionId, int $storeId, ?int $customerId = null): self
    {
        /** @var UnusualDope_Uduny_Model_Sessiontracking $record */
        $record = Mage::getModel('uduny/sessiontracking')->loadBySessionId($sessionId);
        if ($record->getId()) {
            if ($customerId !== null && (int) $record->getData('customer_id') !== $customerId) {
                $record->setData('customer_id', $customerId);
                $record->save();
            }
            return $record;
        }

        $record = Mage::getModel('uduny/sessiontracking');
        $record->setData('session_id', $sessionId);
        $record->setData('store_id', $storeId);
        $record->setData('customer_id', $customerId);
        $record->setData('uduny_token', $this->generateUdunyToken());
        $record->save();

        return $record;
    }

    /**
     * Generate unique Uduny tracking token
     *
     * @return string
     */
    private function generateUdunyToken(): string
    {
        try {
            $rand = bin2hex(random_bytes(4));
        } catch (Exception $e) {
            $rand = substr(md5((string) mt_rand()), 0, 8);
        }

        return 'uduny_' . time() . '_' . $rand;
    }
}
