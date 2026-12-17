<?php
/**
 * Export List Model
 */

class UnusualDope_Uduny_Model_Exportlist extends Mage_Core_Model_Abstract
{
    const STATUS_ALL = 'all';
    const STATUS_ENABLED = 'enabled';
    const STATUS_DISABLED = 'disabled';

    const STOCK_ALL = 'all';
    const STOCK_IN_STOCK = 'in_stock';
    const STOCK_IN_STOCK_BACKORDER = 'in_stock_backorder';

    protected function _construct()
    {
        $this->_init('uduny/exportlist');
    }

    /**
     * Load export list by URL slug
     *
     * @param string $slug
     * @return $this
     */
    public function loadBySlug(string $slug): self
    {
        return $this->load($slug, 'slug');
    }

    /**
     * Check whether slug already exists
     *
     * @param string $slug
     * @param int|null $excludeId
     * @return bool
     */
    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        return $this->_getResource()->slugExists($slug, $excludeId);
    }

    /**
     * Get included category IDs as int array
     *
     * @return int[]
     */
    public function getCategoryIdsArray(): array
    {
        return $this->parseIntList($this->getData('category_ids'));
    }

    /**
     * Get excluded category IDs as int array
     *
     * @return int[]
     */
    public function getExcludeCategoryIdsArray(): array
    {
        return $this->parseIntList($this->getData('exclude_category_ids'));
    }

    /**
     * Get brand IDs as int array
     *
     * @return int[]
     */
    public function getBrandIdsArray(): array
    {
        return $this->parseIntList($this->getData('brand_ids'));
    }

    /**
     * Parse comma-separated string or array into unique positive int array
     *
     * @param mixed $raw
     * @return int[]
     */
    private function parseIntList($raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $items = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = [];
        foreach ($items as $item) {
            $id = (int) trim((string) $item);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
