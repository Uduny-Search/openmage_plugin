<?php
/**
 * Conversion event queue (OpenMage)
 *
 * Owns the session-scoped queue of add_to_cart / purchase events that the
 * storefront tracker pulls and delivers to Uduny. Mirrors the Magento 2
 * UnusualDope\Uduny\Model\ConversionEvents contract.
 *
 * Attribution follows the WordPress ud-search-integration plugin: the Uduny
 * search session issued by the widget is persisted against the PHP session id
 * (Udsi_Session::updateOrCreateSession -> udsi_sessions), and every commerce
 * hook looks that row up by session_id (Udsi_Session::checkSessionExistByWPSession).
 * The token is never read from the cart request, which is why a widget add and
 * a shop add cannot both be reported for the same action.
 */

class UnusualDope_Uduny_Model_ConversionEvents
{
    const SESSION_KEY_EVENTS = 'uduny_conversion_events';

    /**
     * Accepted Uduny token shapes.
     *
     * Uduny's own search widget issues 40-char alphanumeric tokens. This plugin
     * also accepts its own `uduny_<unix>_<8 hex>` form (see
     * Sessiontracking::generateUdunyToken). Both must be accepted, or bind()
     * silently drops the session and nothing is ever tracked.
     */
    const SEARCH_SESSION_PATTERN = '/\A(?:uduny_[A-Za-z0-9_]{1,48}|[a-zA-Z0-9]{40})\z/';

    /**
     * Token the plugin generated for itself, as opposed to one Uduny issued.
     */
    const LOCAL_TOKEN_PATTERN = '/\Auduny_[0-9]+_[0-9a-f]{8}\z/';

    /**
     * Uduny search session for the CURRENT request.
     *
     * Resolved once per request from the (session_id, uduny_token) mapping row
     * written by bind(). Null when this visitor never had a Uduny session.
     *
     * @var string|null
     */
    private $searchSession;

    /** @var bool */
    private $searchSessionResolved = false;

    /**
     * @return Mage_Core_Model_Session
     */
    private function getSession()
    {
        return Mage::getSingleton('core/session');
    }

    /**
     * Persist the widget's Uduny search session against this PHP session.
     *
     * Port of Udsi_Session::updateOrCreateSession: upsert (session_id,
     * uduny_token) so any later request on this session can attribute itself
     * without the token having to travel on cart requests.
     *
     * @param mixed $searchSession
     * @return void
     */
    public function bind($searchSession): void
    {
        if (!is_string($searchSession) || !preg_match(self::SEARCH_SESSION_PATTERN, $searchSession)) {
            return;
        }

        $sessionId = (string) $this->getSession()->getSessionId();
        if ($sessionId === '') {
            return;
        }

        /** @var UnusualDope_Uduny_Model_Sessiontracking $tracking */
        $tracking = Mage::getModel('uduny/sessiontracking')->load($sessionId, 'session_id');

        if ($tracking->getId()) {
            if ($tracking->getData('uduny_token') !== $searchSession) {
                $tracking->setData('uduny_token', $searchSession);
                $tracking->save();
            }
        } else {
            $tracking->setData('session_id', $sessionId)
                ->setData('store_id', (int) Mage::app()->getStore()->getId())
                ->setData('uduny_token', $searchSession)
                ->save();
        }

        $this->searchSession = $searchSession;
        $this->searchSessionResolved = true;
    }

    /**
     * The Uduny search session bound to this PHP session, if any.
     *
     * Port of Udsi_Session::checkSessionExistByWPSession: a single lookup on
     * session_id, the only attribution signal the commerce hooks use.
     *
     * @return string|null
     */
    public function searchSessionForCurrentSession()
    {
        if ($this->searchSessionResolved) {
            return $this->searchSession;
        }

        $this->searchSessionResolved = true;

        $sessionId = (string) $this->getSession()->getSessionId();
        if ($sessionId === '') {
            return $this->searchSession = null;
        }

        /** @var UnusualDope_Uduny_Model_Sessiontracking $tracking */
        $tracking = Mage::getModel('uduny/sessiontracking')->load($sessionId, 'session_id');
        $token = $tracking->getData('uduny_token');

        // /uduny/track/session creates the row with a locally generated
        // `uduny_...` token before the widget announces a real one. Only a token
        // Uduny actually issued may be reported back to Uduny.
        if (is_string($token) && $token !== '' && !preg_match(self::LOCAL_TOKEN_PATTERN, $token)) {
            return $this->searchSession = $token;
        }

        return $this->searchSession = null;
    }

    /**
     * Send an event straight to Uduny, server-side.
     *
     * Port of the WordPress plugin's callAPI: the event is POSTed from PHP at
     * the moment the commerce action completes, so delivery never depends on
     * the browser surviving a full page navigation (a shop add-to-cart is a
     * form POST followed by a 302) or on a later page view flushing a queue.
     *
     * Failures are swallowed on purpose: a tracking call must never break the
     * cart or the checkout, exactly as in the WordPress plugin.
     *
     * @param array $event
     * @return bool
     */
    public function send(array $event): bool
    {
        $searchSession = $this->searchSessionForCurrentSession();
        if (!$searchSession) {
            return false;
        }

        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        $base = $helper->getSearchUrl((int) Mage::app()->getStore()->getId());
        if ($base === '') {
            return false;
        }

        $event['user_session'] = $searchSession;
        $url = $base . '/api/store-event-cms';
        $payload = json_encode($event);

        // Raw curl, like the WordPress plugin's callAPI. OpenMage ships no HTTP
        // client class here (Varien_Http_Client / Zend_Http_Client are absent),
        // but ext-curl is available.
        $curl = curl_init($url);
        if ($curl === false) {
            return false;
        }

        try {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_TIMEOUT, 3);
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Origin: ' . $this->currentOrigin(),
            ]);

            $response = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);

            if ($response === false || $error !== '') {
                Mage::getSingleton('uduny/logger')->error('Uduny event delivery failed: ' . $error, [
                    'event' => isset($event['event']) ? $event['event'] : '',
                ]);
                return false;
            }

            if ($status < 200 || $status >= 300) {
                Mage::getSingleton('uduny/logger')->error('Uduny rejected event (HTTP ' . $status . ')', [
                    'event' => isset($event['event']) ? $event['event'] : '',
                    'response' => (string) $response,
                ]);
                return false;
            }

            return true;
        } finally {
            curl_close($curl);
        }
    }

    /**
     * Origin of the current storefront request.
     *
     * Uduny registers shops by domain and rejects events whose Origin does not
     * match, so it must be sent explicitly from PHP (the browser normally
     * supplies it, but a server-side call has to set it).
     *
     * @return string
     */
    private function currentOrigin(): string
    {
        $secure = Mage::app()->getRequest()->isSecure();
        $store = Mage::app()->getStore();
        $base = (string) $store->getBaseUrl(Mage_Core_Model_Store::URL_TYPE_LINK, $secure);

        $parts = parse_url($base);
        if (is_array($parts) && !empty($parts['scheme']) && !empty($parts['host'])) {
            $origin = $parts['scheme'] . '://' . $parts['host'];
            if (!empty($parts['port'])) {
                $origin .= ':' . $parts['port'];
            }
            return $origin;
        }

        return '';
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
