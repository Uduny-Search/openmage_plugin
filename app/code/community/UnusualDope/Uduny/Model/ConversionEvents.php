<?php
/**
 * Conversion event queue (OpenMage)
 *
 * Owns the session-scoped queue of add_to_cart / purchase events that the
 * storefront tracker pulls and delivers to Uduny. Mirrors the Magento 2
 * UnusualDope\Uduny\Model\ConversionEvents contract.
 */

class UnusualDope_Uduny_Model_ConversionEvents
{
    const SESSION_KEY_SEARCH = 'uduny_search_session';
    const SESSION_KEY_EVENTS = 'uduny_conversion_events';
    const SESSION_KEY_PURCHASE = 'uduny_last_purchase';

    /**
     * Magento 1/Uduny search session tokens are 40 hex chars.
     */
    const SEARCH_SESSION_PATTERN = '/\A[a-zA-Z0-9]{40}\z/';

    /**
     * @return Mage_Core_Model_Session
     */
    private function getSession()
    {
        return Mage::getSingleton('core/session');
    }

    /**
     * Bind the storefront's Uduny search session to this PHP session.
     *
     * @param mixed $searchSession
     * @return void
     */
    public function bind($searchSession): void
    {
        if (is_string($searchSession) && preg_match(self::SEARCH_SESSION_PATTERN, $searchSession)) {
            $this->getSession()->setData(self::SESSION_KEY_SEARCH, $searchSession);
        }
    }

    /**
     * Queue an event for delivery. No-op when no search session is bound,
     * matching the Magento 2 behaviour.
     *
     * @param array $event
     * @return void
     */
    public function enqueue(array $event): void
    {
        $session = $this->getSession();
        $searchSession = $session->getData(self::SESSION_KEY_SEARCH);
        if (!$searchSession) {
            return;
        }

        if (isset($event['event']) && $event['event'] === 'purchase') {
            if ($session->getData(self::SESSION_KEY_PURCHASE) === $event['order_id']) {
                return;
            }
            $session->setData(self::SESSION_KEY_PURCHASE, $event['order_id']);
        }

        $events = $this->pending();
        $event['user_session'] = $searchSession;
        $events[uniqid('event_', true)] = $event;
        $session->setData(self::SESSION_KEY_EVENTS, $events);
    }

    /**
     * @return array<string, array>
     */
    public function pending(): array
    {
        $events = $this->getSession()->getData(self::SESSION_KEY_EVENTS);

        return is_array($events) ? $events : [];
    }

    /**
     * @param string $id
     * @return void
     */
    public function acknowledge(string $id): void
    {
        $events = $this->pending();
        if (isset($events[$id])) {
            unset($events[$id]);
            $this->getSession()->setData(self::SESSION_KEY_EVENTS, $events);
        }
    }
}
