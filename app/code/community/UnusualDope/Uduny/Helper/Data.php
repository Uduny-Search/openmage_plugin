<?php
/**
 * UnusualDope_Uduny Helper / Configuration Service
 */

class UnusualDope_Uduny_Helper_Data extends Mage_Core_Helper_Abstract
{
    const XML_PATH_ENABLED = 'uduny/general/enabled';
    const XML_PATH_MASTER_TOKEN = 'uduny/general/master_token';
    const XML_PATH_SERVER_WHITELIST = 'uduny/general/server_whitelist';
    const XML_PATH_PRODUCTION_MODE = 'uduny/general/production_mode';
    const XML_PATH_DEBUG_MODE = 'uduny/general/debug_mode';

    const XML_PATH_SCRIPT_URL = 'uduny/frontend/script_url';
    const XML_PATH_SEARCH_URL = 'uduny/frontend/search_url';
    const XML_PATH_TRIGGER_CLICKED = 'uduny/frontend/trigger_clicked';
    const XML_PATH_TRIGGER_TYPING = 'uduny/frontend/trigger_typing';
    const XML_PATH_IMAGE_WIDTH = 'uduny/frontend/image_width';
    const XML_PATH_IMAGE_HEIGHT = 'uduny/frontend/image_height';

    const XML_PATH_PRICELIST_MODE = 'uduny/export/pricelist_mode';
    const XML_PATH_CURRENCY_LOCATION_MAP = 'uduny/export/currency_location_map';

    /**
     * Check if module is enabled
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return bool
     */
    public function isEnabled($store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED, $store);
    }

    /**
     * Get master authentication token
     *
     * @return string
     */
    public function getMasterToken(): string
    {
        return trim((string) Mage::getStoreConfig(self::XML_PATH_MASTER_TOKEN));
    }

    /**
     * Get IP whitelist as array
     *
     * @return string[]
     */
    public function getServerWhitelist(): array
    {
        $raw = (string) Mage::getStoreConfig(self::XML_PATH_SERVER_WHITELIST);
        if (trim($raw) === '') {
            return [];
        }

        $ips = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        return array_values(array_filter(array_map('trim', $ips), 'strlen'));
    }

    /**
     * Check if client IP is allowed
     *
     * @param string $ip
     * @return bool
     */
    public function isIpAllowed(string $ip): bool
    {
        $whitelist = $this->getServerWhitelist();
        if (empty($whitelist)) {
            return true;
        }

        return in_array($ip, $whitelist, true);
    }

    /**
     * Check if production mode is enabled
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return bool
     */
    public function isProductionMode($store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_PRODUCTION_MODE, $store);
    }

    /**
     * Check if debug logging is enabled
     *
     * @return bool
     */
    public function isDebugMode(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_DEBUG_MODE);
    }

    /**
     * Get UdSearch script URL
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return string
     */
    public function getScriptUrl($store = null): string
    {
        return trim((string) Mage::getStoreConfig(self::XML_PATH_SCRIPT_URL, $store));
    }

    /**
     * Get UdSearch base URL (auto-derived from script_url origin when empty)
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return string
     */
    public function getSearchUrl($store = null): string
    {
        $searchUrl = trim((string) Mage::getStoreConfig(self::XML_PATH_SEARCH_URL, $store));
        if ($searchUrl !== '') {
            return rtrim($searchUrl, '/');
        }

        $scriptUrl = $this->getScriptUrl($store);
        if ($scriptUrl === '') {
            return '';
        }

        $parts = parse_url($scriptUrl);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }

        return $origin;
    }

    /**
     * Get click trigger CSS selectors
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return string[]
     */
    public function getTriggerClickedSelectors($store = null): array
    {
        return $this->parseCsvSelectors((string) Mage::getStoreConfig(self::XML_PATH_TRIGGER_CLICKED, $store));
    }

    /**
     * Get typing trigger CSS selectors
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return string[]
     */
    public function getTriggerTypingSelectors($store = null): array
    {
        $selectors = $this->parseCsvSelectors((string) Mage::getStoreConfig(self::XML_PATH_TRIGGER_TYPING, $store));
        return !empty($selectors) ? $selectors : ['#search'];
    }

    /**
     * Get export image width
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return int
     */
    public function getImageWidth($store = null): int
    {
        $val = (int) Mage::getStoreConfig(self::XML_PATH_IMAGE_WIDTH, $store);
        return $val > 0 ? $val : 300;
    }

    /**
     * Get export image height
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return int
     */
    public function getImageHeight($store = null): int
    {
        $val = (int) Mage::getStoreConfig(self::XML_PATH_IMAGE_HEIGHT, $store);
        return $val > 0 ? $val : 300;
    }

    /**
     * Get pricelist export mode ('auto', 'always', or 'never')
     *
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return string
     */
    public function getPricelistMode($store = null): string
    {
        $mode = trim((string) Mage::getStoreConfig(self::XML_PATH_PRICELIST_MODE, $store));
        return in_array($mode, ['auto', 'always', 'never'], true) ? $mode : 'auto';
    }

    /**
     * Get custom currency => ISO country overrides
     *
     * @return array<string, string>
     */
    public function getCurrencyLocationMap(): array
    {
        $raw = (string) Mage::getStoreConfig(self::XML_PATH_CURRENCY_LOCATION_MAP);
        if (trim($raw) === '') {
            return [];
        }

        $map = [];
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '=') === false) {
                continue;
            }
            $parts = explode('=', $line, 2);
            $currency = strtoupper(trim($parts[0]));
            $country = strtoupper(trim($parts[1]));
            if ($currency !== '' && $country !== '') {
                $map[$currency] = $country;
            }
        }

        return $map;
    }

    /**
     * Build the public (external) export feed URL for a given slug and store.
     *
     * Produces the clean frontend URL (`/uduny/export/{slug}`) resolved against
     * the store's base URL, so it can be copied and consumed by the Uduny indexer.
     *
     * @param string $slug
     * @param int|string|Mage_Core_Model_Store|null $store
     * @return string
     */
    public function getExportUrl(string $slug, $store = null): string
    {
        if ($slug === '') {
            return '';
        }

        $baseUrl = Mage::app()->getStore($store)->getBaseUrl(Mage_Core_Model_Store::URL_TYPE_LINK);

        return rtrim($baseUrl, '/') . '/uduny/export/' . rawurlencode($slug);
    }

    /**
     * Parse comma-separated CSS selectors
     *
     * @param string $raw
     * @return string[]
     */
    private function parseCsvSelectors(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw)), 'strlen'));
    }
}
