<?php
/**
 * Storefront Tracking & UdSearch Widget Block (OpenMage)
 *
 * Renders:
 *   1. window.UdunyStoreContext ({ country, currency }) synced with the JSON export pricelist
 *   2. window.UdunySearch ({ url, lang, trigger_elements }) + deferred search.js
 *   3. Vanilla JS session tracker (POST /uduny/track/session)
 */

class UnusualDope_Uduny_Block_Tracking extends Mage_Core_Block_Template
{
    /**
     * Check if module is enabled
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return Mage::helper('uduny')->isEnabled($this->getCurrentStoreId());
    }

    /**
     * Check if production mode is enabled
     *
     * @return bool
     */
    public function isProductionMode(): bool
    {
        return Mage::helper('uduny')->isProductionMode($this->getCurrentStoreId());
    }

    /**
     * Whether to render widget & tracking on this page
     *
     * @return bool
     */
    public function shouldTrack(): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        if ($this->isProductionMode()) {
            return true;
        }

        return (bool) $this->getRequest()->getParam('uduny_test');
    }

    /**
     * Get configured UdSearch script URL
     *
     * @return string
     */
    public function getScriptUrl(): string
    {
        return Mage::helper('uduny')->getScriptUrl($this->getCurrentStoreId());
    }

    /**
     * Whether window.UdunyStoreContext should be emitted (mirrors JSON export pricelist mode)
     *
     * @return bool
     */
    public function shouldOutputStoreContext(): bool
    {
        $storeId = $this->getCurrentStoreId();
        /** @var UnusualDope_Uduny_Model_PriceContextResolver $resolver */
        $resolver = Mage::getSingleton('uduny/priceContextResolver');
        $contexts = $resolver->getContexts($storeId);

        return $resolver->shouldIncludePrices($storeId, $contexts);
    }

    /**
     * Get visitor's { country, currency } matching the JSON feed
     *
     * @return array{country: string, currency: string}
     */
    public function getStoreContext(): array
    {
        $store = Mage::app()->getStore();
        $storeId = (int) $store->getId();
        $currentCurrency = (string) $store->getCurrentCurrencyCode();

        /** @var UnusualDope_Uduny_Model_PriceContextResolver $resolver */
        $resolver = Mage::getSingleton('uduny/priceContextResolver');
        return $resolver->resolveVisitorContext($storeId, $currentCurrency);
    }

    /**
     * @return string
     */
    public function getStoreContextJson(): string
    {
        return (string) json_encode($this->getStoreContext());
    }

    /**
     * @return string
     */
    public function getSearchConfigJson(): string
    {
        $storeId = $this->getCurrentStoreId();
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');

        $config = [
            'url' => $helper->getSearchUrl($storeId),
            'lang' => $this->getStoreLanguageCode(),
            'trigger_elements' => [
                'clicked' => $helper->getTriggerClickedSelectors($storeId),
                'typing' => $helper->getTriggerTypingSelectors($storeId),
            ],
        ];

        return (string) json_encode($config);
    }

    /**
     * Build Method 2 direct embed / custom iframe URL (?lang=...&cid=...&currency=...)
     *
     * @return string
     */
    public function getDirectEmbedUrl(): string
    {
        $baseUrl = Mage::helper('uduny')->getSearchUrl($this->getCurrentStoreId());
        if ($baseUrl === '') {
            return '';
        }

        $params = ['lang' => $this->getStoreLanguageCode()];
        if ($this->shouldOutputStoreContext()) {
            $ctx = $this->getStoreContext();
            $params['cid'] = $ctx['country'];
            $params['currency'] = $ctx['currency'];
        }

        return $baseUrl . '/?' . http_build_query($params);
    }

    /**
     * @return string
     */
    public function getTrackSessionUrl(): string
    {
        return (string) $this->getUrl('uduny/track/session', ['_secure' => $this->getRequest()->isSecure()]);
    }

    /**
     * Cart add + session registration endpoints for the storefront widget.
     *
     * @return string
     */
    public function getCartAddConfigJson(): string
    {
        return (string) json_encode([
            'cartAddUrl' => $this->getUrl('uduny/cart/add'),
            'eventUrl' => $this->getUrl('uduny/track/event'),
        ]);
    }

    /**
     * @return string
     */
    public function getTrackerConfigJson(): string
    {
        return (string) json_encode([
            'enabled' => $this->isEnabled(),
            'productionMode' => $this->isProductionMode(),
            'forceRefresh' => false,
            'trackUrl' => $this->getTrackSessionUrl(),
        ]);
    }

    /**
     * @return string
     */
    private function getStoreLanguageCode(): string
    {
        $locale = (string) Mage::app()->getLocale()->getLocaleCode();
        $parts = explode('_', $locale);
        $lang = strtolower(trim($parts[0] ?? 'en'));
        return $lang !== '' ? $lang : 'en';
    }

    /**
     * @return int
     */
    private function getCurrentStoreId(): int
    {
        return (int) Mage::app()->getStore()->getId();
    }
}
