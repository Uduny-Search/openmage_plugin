<?php
/**
 * Product Exporter Service (OpenMage)
 *
 * Exports OpenMage products in the Uduny JSON feed format:
 *   - Standard single-currency feed (Option 1: omits `prices`)
 *   - Price-list feed with 1+ locations/currencies (Option 2 & multi-currency/multi-store)
 *   - Configurable products with child `variants`, `combinations`, and per-variant `prices`
 */

class UnusualDope_Uduny_Model_ProductExporter
{
    const EXCLUDED_ATTRIBUTES = [
        'manufacturer',
        'brand',
        'price',
        'special_price',
        'cost',
        'tier_price',
        'msrp',
        'weight',
        'tax_class_id',
        'status',
        'visibility',
        'quantity_and_stock_status',
    ];

    /**
     * Default number of products per page, matching the PrestaShop integration.
     */
    const DEFAULT_LIMIT = 100;

    /**
     * Hard upper bound for the number of products returned in a single request.
     * Pagination is always enforced: even without a querystring, or with an
     * oversized `limit`, the feed never returns the whole catalog at once.
     */
    const MAX_LIMIT = 1000;

    /**
     * Export products for the given ExportList model.
     *
     * Pagination follows the PrestaShop integration contract:
     *   - `limit`  products per page (default 100, capped at MAX_LIMIT)
     *   - `offset` starting offset (default 0)
     *
     * @param UnusualDope_Uduny_Model_Exportlist $exportList
     * @param int $limit
     * @param int $offset
     * @return array<int, array<string, mixed>>
     */
    public function export(UnusualDope_Uduny_Model_Exportlist $exportList, int $limit = self::DEFAULT_LIMIT, int $offset = 0): array
    {
        // Always enforce pagination: never allow an unbounded page size.
        if ($limit <= 0) {
            $limit = self::DEFAULT_LIMIT;
        }
        if ($limit > self::MAX_LIMIT) {
            $limit = self::MAX_LIMIT;
        }
        if ($offset < 0) {
            $offset = 0;
        }

        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');
        /** @var UnusualDope_Uduny_Model_PriceContextResolver $priceResolver */
        $priceResolver = Mage::getSingleton('uduny/priceContextResolver');

        $logger->debug('Starting export for: ' . (string) $exportList->getData('name'));

        $storeId = (int) ($exportList->getData('store_id') ?: Mage::app()->getStore()->getId());

        // Emulate target store context so URLs, labels, and media base URLs match the selected store view
        /** @var Mage_Core_Model_App_Emulation $appEmulation */
        $appEmulation = Mage::getSingleton('core/app_emulation');
        $emulatedInfo = $appEmulation->startEnvironmentEmulation($storeId, Mage_Core_Model_App_Area::AREA_FRONTEND);

        try {
            $contexts = $priceResolver->getContexts($storeId);
            $primaryContext = $priceResolver->getPrimaryContext($storeId, $contexts);
            $includePrices = $priceResolver->shouldIncludePrices($storeId, $contexts);

            $exportableAttributes = $this->loadExportableAttributeCodes();

            /** @var Mage_Catalog_Model_Resource_Product_Collection $collection */
            $collection = $this->buildCollection($exportList, $storeId);

            // Pagination (PrestaShop-compatible: limit/offset). A deterministic sort
            // is required so consecutive pages don't overlap or skip products.
            $collection->setOrder('entity_id', 'ASC');
            if ($limit > 0) {
                $collection->setPageSize($limit);
                $page = (int) floor(max(0, $offset) / $limit) + 1;
                $collection->setCurPage($page);
            }

            $logger->debug('Collection size: ' . $collection->getSize());

            $parentProducts = [];
            $childrenByParentId = [];
            $allProductIds = [];
            $allCategoryIds = [];

            /** @var Mage_Catalog_Model_Product $product */
            foreach ($collection as $product) {
                $parentId = (int) $product->getId();
                $parentProducts[$parentId] = $product;
                $allProductIds[] = $parentId;

                foreach ((array) $product->getCategoryIds() as $catId) {
                    $allCategoryIds[] = (int) $catId;
                }

                if ($product->getTypeId() === Mage_Catalog_Model_Product_Type_Configurable::TYPE_CODE) {
                    $children = $this->getConfigurableChildren($product, $storeId, $exportList);
                    $childrenByParentId[$parentId] = $children;
                    foreach ($children as $child) {
                        $allProductIds[] = (int) $child->getId();
                    }
                }
            }

            $indexedPrices = $priceResolver->loadIndexedPrices($allProductIds);
            $productWebsiteIdsMap = $priceResolver->loadProductWebsiteIds($allProductIds);
            $stockMap = $this->loadStockMap($allProductIds);
            $categoryNamesMap = $this->loadCategoryNamesMap($allCategoryIds, $storeId);
            $mediaBaseUrl = (string) Mage::app()->getStore($storeId)->getBaseUrl(Mage_Core_Model_Store::URL_TYPE_MEDIA);

            $items = [];
            foreach ($parentProducts as $parentId => $product) {
                $children = $childrenByParentId[$parentId] ?? [];
                $items[] = $this->formatProduct(
                    $product,
                    $children,
                    $storeId,
                    (string) $exportList->getData('stock_filter'),
                    $mediaBaseUrl,
                    $contexts,
                    $primaryContext,
                    $includePrices,
                    $indexedPrices,
                    $productWebsiteIdsMap,
                    $stockMap,
                    $categoryNamesMap,
                    $exportableAttributes,
                    $priceResolver
                );
            }

            return $items;
        } finally {
            $appEmulation->stopEnvironmentEmulation($emulatedInfo);
        }
    }

    /**
     * Get the total number of products matching the export list filters,
     * ignoring pagination. Used for the PrestaShop-compatible `total` field.
     *
     * @param UnusualDope_Uduny_Model_Exportlist $exportList
     * @return int
     */
    public function getTotal(UnusualDope_Uduny_Model_Exportlist $exportList): int
    {
        $storeId = (int) ($exportList->getData('store_id') ?: Mage::app()->getStore()->getId());

        /** @var Mage_Core_Model_App_Emulation $appEmulation */
        $appEmulation = Mage::getSingleton('core/app_emulation');
        $emulatedInfo = $appEmulation->startEnvironmentEmulation($storeId, Mage_Core_Model_App_Area::AREA_FRONTEND);

        try {
            return (int) $this->buildCollection($exportList, $storeId)->getSize();
        } finally {
            $appEmulation->stopEnvironmentEmulation($emulatedInfo);
        }
    }

    /**
     * Build the base product collection with all export list filters applied
     * (no pagination).
     *
     * @param UnusualDope_Uduny_Model_Exportlist $exportList
     * @param int $storeId
     * @return Mage_Catalog_Model_Resource_Product_Collection
     */
    private function buildCollection(UnusualDope_Uduny_Model_Exportlist $exportList, int $storeId)
    {
        /** @var Mage_Catalog_Model_Resource_Product_Collection $collection */
        $collection = Mage::getResourceModel('catalog/product_collection');
        $collection->setStoreId($storeId);
        $collection->addStoreFilter($storeId);
        $collection->addAttributeToSelect('*');
        $collection->addUrlRewrite();

        $this->applyStatusFilter($collection, (string) $exportList->getData('status_filter'));
        $this->applyStockFilter($collection, (string) $exportList->getData('stock_filter'));

        $categoryIds = $exportList->getCategoryIdsArray();
        if (!empty($categoryIds)) {
            $this->applyIncludeCategoryFilter($collection, $categoryIds);
        }

        $excludeCategoryIds = $exportList->getExcludeCategoryIdsArray();
        if (!empty($excludeCategoryIds)) {
            $this->applyExcludeCategoryFilter($collection, $excludeCategoryIds);
        }

        $brandIds = $exportList->getBrandIdsArray();
        if (!empty($brandIds)) {
            $collection->addAttributeToFilter('manufacturer', ['in' => $brandIds]);
        }

        $collection->addAttributeToFilter(
            'visibility',
            ['in' => [
                Mage_Catalog_Model_Product_Visibility::VISIBILITY_IN_CATALOG,
                Mage_Catalog_Model_Product_Visibility::VISIBILITY_IN_SEARCH,
                Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH,
            ]]
        );

        return $collection;
    }

    /**
     * @param Mage_Catalog_Model_Resource_Product_Collection $collection
     * @param string $statusFilter
     * @return void
     */
    private function applyStatusFilter(Mage_Catalog_Model_Resource_Product_Collection $collection, string $statusFilter): void
    {
        switch ($statusFilter) {
            case UnusualDope_Uduny_Model_Exportlist::STATUS_ENABLED:
                $collection->addAttributeToFilter('status', Mage_Catalog_Model_Product_Status::STATUS_ENABLED);
                break;
            case UnusualDope_Uduny_Model_Exportlist::STATUS_DISABLED:
                $collection->addAttributeToFilter('status', Mage_Catalog_Model_Product_Status::STATUS_DISABLED);
                break;
            case UnusualDope_Uduny_Model_Exportlist::STATUS_ALL:
            default:
                break;
        }
    }

    /**
     * @param Mage_Catalog_Model_Resource_Product_Collection $collection
     * @param string $stockFilter
     * @return void
     */
    private function applyStockFilter(Mage_Catalog_Model_Resource_Product_Collection $collection, string $stockFilter): void
    {
        switch ($stockFilter) {
            case UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK:
                $collection->joinField(
                    'is_in_stock',
                    'cataloginventory/stock_item',
                    'is_in_stock',
                    'product_id=entity_id',
                    '{{table}}.stock_id=1',
                    'left'
                );
                $collection->addFieldToFilter('is_in_stock', 1);
                break;

            case UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK_BACKORDER:
                $collection->joinField(
                    'is_in_stock',
                    'cataloginventory/stock_item',
                    'is_in_stock',
                    'product_id=entity_id',
                    '{{table}}.stock_id=1',
                    'left'
                );
                $collection->joinField(
                    'backorders',
                    'cataloginventory/stock_item',
                    'backorders',
                    'product_id=entity_id',
                    '{{table}}.stock_id=1',
                    'left'
                );
                $collection->addFieldToFilter(
                    [
                        ['attribute' => 'is_in_stock', 'eq' => 1],
                        ['attribute' => 'backorders', 'gt' => 0],
                    ]
                );
                break;

            case UnusualDope_Uduny_Model_Exportlist::STOCK_ALL:
            default:
                break;
        }
    }

    /**
     * Include products belonging to ANY of the selected category IDs.
     *
     * @param Mage_Catalog_Model_Resource_Product_Collection $collection
     * @param int[] $categoryIds
     * @return void
     */
    private function applyIncludeCategoryFilter(Mage_Catalog_Model_Resource_Product_Collection $collection, array $categoryIds): void
    {
        if (empty($categoryIds)) {
            return;
        }

        $connection = $collection->getConnection();
        $categoryProductTable = $collection->getTable('catalog/category_product');

        $subSelect = $connection->select()
            ->from($categoryProductTable, ['product_id'])
            ->where('category_id IN (?)', $categoryIds);

        $collection->getSelect()->where('e.entity_id IN (?)', $subSelect);
    }

    /**
     * Exclude products belonging to ANY of the excluded category IDs.
     *
     * @param Mage_Catalog_Model_Resource_Product_Collection $collection
     * @param int[] $excludeCategoryIds
     * @return void
     */
    private function applyExcludeCategoryFilter(Mage_Catalog_Model_Resource_Product_Collection $collection, array $excludeCategoryIds): void
    {
        if (empty($excludeCategoryIds)) {
            return;
        }

        $connection = $collection->getConnection();
        $categoryProductTable = $collection->getTable('catalog/category_product');

        $subSelect = $connection->select()
            ->from($categoryProductTable, ['product_id'])
            ->where('category_id IN (?)', $excludeCategoryIds);

        $collection->getSelect()->where('e.entity_id NOT IN (?)', $subSelect);
    }

    /**
     * Load child simple products for a configurable parent.
     *
     * @param Mage_Catalog_Model_Product $parent
     * @param int $storeId
     * @param UnusualDope_Uduny_Model_Exportlist $exportList
     * @return Mage_Catalog_Model_Product[]
     */
    private function getConfigurableChildren(
        Mage_Catalog_Model_Product $parent,
        int $storeId,
        UnusualDope_Uduny_Model_Exportlist $exportList
    ): array {
        /** @var Mage_Catalog_Model_Product_Type_Configurable $typeInstance */
        $typeInstance = $parent->getTypeInstance(true);
        $typeInstance->setStoreFilter($storeId, $parent);

        $usedProducts = $typeInstance->getUsedProducts(null, $parent);
        $statusFilter = (string) $exportList->getData('status_filter');

        $children = [];
        foreach ($usedProducts as $child) {
            if ($statusFilter === UnusualDope_Uduny_Model_Exportlist::STATUS_ENABLED
                && (int) $child->getStatus() !== Mage_Catalog_Model_Product_Status::STATUS_ENABLED
            ) {
                continue;
            }
            if ($statusFilter === UnusualDope_Uduny_Model_Exportlist::STATUS_DISABLED
                && (int) $child->getStatus() !== Mage_Catalog_Model_Product_Status::STATUS_DISABLED
            ) {
                continue;
            }
            $children[] = $child;
        }

        return $children;
    }

    /**
     * Format a single product item in the Uduny JSON feed format.
     *
     * @param Mage_Catalog_Model_Product $product
     * @param Mage_Catalog_Model_Product[] $children
     * @param int $storeId
     * @param string $stockFilter
     * @param string $mediaBaseUrl
     * @param array<int, array<string, mixed>> $contexts
     * @param array<string, mixed> $primaryContext
     * @param bool $includePrices
     * @param array<int, array<int, array{price: float, final_price: float}>> $indexedPrices
     * @param array<int, int[]> $productWebsiteIdsMap
     * @param array<int, array{qty: float, is_in_stock: bool, backorders: int}> $stockMap
     * @param array<int, string> $categoryNamesMap
     * @param string[] $exportableAttributes
     * @param UnusualDope_Uduny_Model_PriceContextResolver $priceResolver
     * @return array<string, mixed>
     */
    private function formatProduct(
        Mage_Catalog_Model_Product $product,
        array $children,
        int $storeId,
        string $stockFilter,
        string $mediaBaseUrl,
        array $contexts,
        array $primaryContext,
        bool $includePrices,
        array $indexedPrices,
        array $productWebsiteIdsMap,
        array $stockMap,
        array $categoryNamesMap,
        array $exportableAttributes,
        UnusualDope_Uduny_Model_PriceContextResolver $priceResolver
    ): array {
        $productId = (int) $product->getId();
        $productUrl = (string) $product->getProductUrl();
        $imageUrl = $this->getProductImageUrl($product, $mediaBaseUrl);

        $rawDescription = (string) ($product->getData('description') ?: $product->getData('short_description') ?: '');
        $description = trim(preg_replace('/\s+/', ' ', strip_tags($rawDescription)) ?? '');

        // Categories as name strings
        $categories = [];
        foreach ((array) $product->getCategoryIds() as $catId) {
            $catIdInt = (int) $catId;
            if (isset($categoryNamesMap[$catIdInt])) {
                $categories[] = $categoryNamesMap[$catIdInt];
            }
        }
        $categories = array_values(array_unique($categories));

        $brands = $this->extractBrands($product);

        // Configurable super attributes
        $superAttributes = [];
        $superAttributeCodes = [];
        if ($product->getTypeId() === Mage_Catalog_Model_Product_Type_Configurable::TYPE_CODE) {
            /** @var Mage_Catalog_Model_Product_Type_Configurable $typeInstance */
            $typeInstance = $product->getTypeInstance(true);
            foreach ($typeInstance->getConfigurableAttributes($product) as $configurableAttr) {
                $attr = $configurableAttr->getProductAttribute();
                if ($attr) {
                    $code = (string) $attr->getAttributeCode();
                    $label = (string) ($configurableAttr->getLabel() ?: $attr->getStoreLabel($storeId) ?: $attr->getFrontendLabel() ?: ucfirst($code));
                    $superAttributes[$code] = $label;
                    $superAttributeCodes[] = $code;
                }
            }
        }

        $attributes = $this->extractAttributes($product, $exportableAttributes, $superAttributeCodes);

        // Build variants for configurable products
        $variants = [];
        if ($product->getTypeId() === Mage_Catalog_Model_Product_Type_Configurable::TYPE_CODE && !empty($children)) {
            $variants = $this->buildVariants(
                $children,
                $superAttributes,
                $stockFilter,
                $productUrl,
                $imageUrl,
                $mediaBaseUrl,
                $contexts,
                $primaryContext,
                $includePrices,
                $indexedPrices,
                $productWebsiteIdsMap,
                $stockMap,
                $priceResolver
            );
        }

        // Resolve parent prices and quantity
        if (!empty($variants)) {
            $quantity = $this->normalizeQuantity((float) array_sum(array_column($variants, 'quantity')));
            $primaryPrice = $this->resolveLowestVariantPrice($variants);
            $prices = $includePrices ? $this->aggregateParentPricesFromVariants($variants) : [];
        } else {
            $quantity = $this->normalizeQuantity($stockMap[$productId]['qty'] ?? 0.0);
            $primaryPrice = $priceResolver->resolvePriceForContext($product, $primaryContext, $indexedPrices);
            $prices = $includePrices
                ? $priceResolver->buildPricesArray($product, $contexts, $indexedPrices, $productWebsiteIdsMap)
                : [];
        }

        $item = [
            'id' => (string) $productId,
            'reference' => (string) $product->getSku(),
            'name' => (string) $product->getName(),
            'url' => $productUrl,
            'image' => $imageUrl,
            'description' => $description,
            'date_created' => (string) $product->getCreatedAt(),
            'price' => $primaryPrice['price'],
            'sale_price' => $primaryPrice['sale'],
            'quantity' => $quantity,
            'categories' => $categories,
            'brands' => $brands,
        ];

        if (!empty($attributes)) {
            $item['attributes'] = $attributes;
        }

        if ($includePrices) {
            // Guaranteed indexed JSON array: [{ location, currency, price, sale }, ...]
            $item['prices'] = array_values($prices);
        }

        if (!empty($variants)) {
            $item['variants'] = array_values($variants);
        }

        return $item;
    }

    /**
     * Build variants array for configurable product children.
     *
     * @param Mage_Catalog_Model_Product[] $children
     * @param array<string, string> $superAttributes
     * @param string $stockFilter
     * @param string $parentUrl
     * @param string|null $parentImageUrl
     * @param string $mediaBaseUrl
     * @param array<int, array<string, mixed>> $contexts
     * @param array<string, mixed> $primaryContext
     * @param bool $includePrices
     * @param array<int, array<int, array{price: float, final_price: float}>> $indexedPrices
     * @param array<int, int[]> $productWebsiteIdsMap
     * @param array<int, array{qty: float, is_in_stock: bool, backorders: int}> $stockMap
     * @param UnusualDope_Uduny_Model_PriceContextResolver $priceResolver
     * @return array<int, array<string, mixed>>
     */
    private function buildVariants(
        array $children,
        array $superAttributes,
        string $stockFilter,
        string $parentUrl,
        ?string $parentImageUrl,
        string $mediaBaseUrl,
        array $contexts,
        array $primaryContext,
        bool $includePrices,
        array $indexedPrices,
        array $productWebsiteIdsMap,
        array $stockMap,
        UnusualDope_Uduny_Model_PriceContextResolver $priceResolver
    ): array {
        $variants = [];

        foreach ($children as $child) {
            $childId = (int) $child->getId();
            $childStock = $stockMap[$childId] ?? ['qty' => 0.0, 'is_in_stock' => true, 'backorders' => 0];
            if ($stockFilter === UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK && !$childStock['is_in_stock']) {
                continue;
            }
            if ($stockFilter === UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK_BACKORDER
                && !$childStock['is_in_stock']
                && $childStock['backorders'] <= 0
            ) {
                continue;
            }

            $childPrice = $priceResolver->resolvePriceForContext($child, $primaryContext, $indexedPrices);
            $childQty = $this->normalizeQuantity($childStock['qty']);
            $childImage = $this->getProductImageUrl($child, $mediaBaseUrl) ?: $parentImageUrl;

            $combinations = [];
            $queryParams = [];
            foreach ($superAttributes as $code => $groupLabel) {
                $val = $this->getAttributeDisplayValue($child, $code);
                if ($val !== null && $val !== '') {
                    $combinations[] = [
                        'group' => $groupLabel,
                        'value' => $val,
                    ];
                    $queryParams[$code] = $val;
                }
            }

            $variantUrl = $parentUrl;
            if (!empty($queryParams)) {
                $separator = strpos($parentUrl, '?') === false ? '?' : '&';
                $variantUrl = $parentUrl . $separator . http_build_query($queryParams);
            }

            $variant = [
                'variant_id' => (string) $childId,
                'name' => (string) $child->getName(),
                'price' => $childPrice['price'],
                'sale' => $childPrice['sale'],
                'quantity' => $childQty,
                'image' => $childImage,
                'url' => $variantUrl,
                'combinations' => $combinations,
            ];

            if ($includePrices) {
                $variant['prices'] = array_values(
                    $priceResolver->buildPricesArray($child, $contexts, $indexedPrices, $productWebsiteIdsMap)
                );
            }

            $variants[] = $variant;
        }

        return $variants;
    }

    /**
     * @param array<int, array<string, mixed>> $variants
     * @return array{price: float, sale: float}
     */
    private function resolveLowestVariantPrice(array $variants): array
    {
        $best = null;
        $bestEffective = null;

        foreach ($variants as $variant) {
            $price = (float) $variant['price'];
            $sale = (float) $variant['sale'];
            $effective = ($sale > 0.0 && $sale < $price) ? $sale : $price;

            if ($bestEffective === null || $effective < $bestEffective) {
                $bestEffective = $effective;
                $best = ['price' => $price, 'sale' => $sale];
            }
        }

        return $best ?? ['price' => 0.0, 'sale' => 0.0];
    }

    /**
     * @param array<int, array<string, mixed>> $variants
     * @return array<int, array{location: string, currency: string, price: float, sale: float}>
     */
    private function aggregateParentPricesFromVariants(array $variants): array
    {
        $byKey = [];

        foreach ($variants as $variant) {
            foreach ((array) ($variant['prices'] ?? []) as $entry) {
                $key = $entry['location'] . ':' . $entry['currency'];
                $price = (float) $entry['price'];
                $sale = (float) $entry['sale'];
                $effective = ($sale > 0.0 && $sale < $price) ? $sale : $price;

                if (!isset($byKey[$key]) || $effective < $byKey[$key]['_effective']) {
                    $byKey[$key] = [
                        'location' => (string) $entry['location'],
                        'currency' => (string) $entry['currency'],
                        'price' => $price,
                        'sale' => $sale,
                        '_effective' => $effective,
                    ];
                }
            }
        }

        $result = [];
        foreach ($byKey as $row) {
            unset($row['_effective']);
            $result[] = $row;
        }

        return array_values($result);
    }

    /**
     * @param Mage_Catalog_Model_Product $product
     * @return string[]
     */
    private function extractBrands(Mage_Catalog_Model_Product $product): array
    {
        $brands = [];
        foreach (['manufacturer', 'brand'] as $code) {
            $val = $this->getAttributeDisplayValue($product, $code);
            if ($val !== null && $val !== '') {
                $brands[] = $val;
            }
        }

        return array_values(array_unique($brands));
    }

    /**
     * @param Mage_Catalog_Model_Product $product
     * @param string[] $exportableCodes
     * @param string[] $excludeCodes
     * @return array<string, string>
     */
    private function extractAttributes(
        Mage_Catalog_Model_Product $product,
        array $exportableCodes,
        array $excludeCodes
    ): array {
        $attributes = [];
        foreach ($exportableCodes as $code) {
            if (in_array($code, $excludeCodes, true)) {
                continue;
            }
            $val = $this->getAttributeDisplayValue($product, $code);
            if ($val !== null && $val !== '') {
                $attributes[$code] = $val;
            }
        }

        return $attributes;
    }

    /**
     * @param Mage_Catalog_Model_Product $product
     * @param string $code
     * @return string|null
     */
    private function getAttributeDisplayValue(Mage_Catalog_Model_Product $product, string $code): ?string
    {
        $raw = $product->getData($code);
        if ($raw === null || $raw === '' || $raw === false) {
            return null;
        }

        $attribute = $product->getResource()->getAttribute($code);
        if (!$attribute) {
            return is_scalar($raw) ? trim((string) $raw) : null;
        }

        if ($attribute->usesSource()) {
            $text = $product->getAttributeText($code);
            if (is_array($text)) {
                $joined = implode(', ', array_filter(array_map('strval', $text), 'strlen'));
                return $joined !== '' ? $joined : null;
            }
            if ($text !== false && $text !== null && (string) $text !== '') {
                return (string) $text;
            }
            return null;
        }

        if (is_scalar($raw)) {
            $str = trim((string) $raw);
            return $str !== '' ? $str : null;
        }

        return null;
    }

    /**
     * @return string[]
     */
    private function loadExportableAttributeCodes(): array
    {
        /** @var Mage_Catalog_Model_Resource_Product_Attribute_Collection $collection */
        $collection = Mage::getResourceModel('catalog/product_attribute_collection');
        $collection->addFieldToFilter('is_user_defined', 1);
        $collection->addFieldToFilter(
            ['is_visible_on_front', 'is_filterable', 'is_searchable'],
            [
                ['eq' => 1],
                ['gt' => 0],
                ['eq' => 1],
            ]
        );

        $codes = [];
        foreach ($collection as $attr) {
            $code = (string) $attr->getAttributeCode();
            if ($code !== '' && !in_array($code, self::EXCLUDED_ATTRIBUTES, true)) {
                $codes[] = $code;
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param int[] $productIds
     * @return array<int, array{qty: float, is_in_stock: bool, backorders: int}>
     */
    private function loadStockMap(array $productIds): array
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($productIds)) {
            return [];
        }

        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $table = $resource->getTableName('cataloginventory/stock_item');

        $select = $read->select()
            ->from($table, ['product_id', 'qty', 'is_in_stock', 'backorders'])
            ->where('product_id IN (?)', $productIds)
            ->where('stock_id = ?', 1);

        $rows = $read->fetchAll($select);
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['product_id']] = [
                'qty' => (float) $row['qty'],
                'is_in_stock' => (bool) $row['is_in_stock'],
                'backorders' => (int) $row['backorders'],
            ];
        }

        return $map;
    }

    /**
     * @param int[] $categoryIds
     * @param int $storeId
     * @return array<int, string>
     */
    private function loadCategoryNamesMap(array $categoryIds, int $storeId): array
    {
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
        if (empty($categoryIds)) {
            return [];
        }

        /** @var Mage_Catalog_Model_Resource_Category_Collection $collection */
        $collection = Mage::getResourceModel('catalog/category_collection');
        $collection->setStoreId($storeId);
        $collection->addAttributeToSelect('name');
        $collection->addFieldToFilter('entity_id', ['in' => $categoryIds]);
        $collection->addFieldToFilter('level', ['gt' => 1]);

        $map = [];
        foreach ($collection as $category) {
            $name = trim((string) $category->getName());
            if ($name !== '') {
                $map[(int) $category->getId()] = $name;
            }
        }

        return $map;
    }

    /**
     * @param Mage_Catalog_Model_Product $product
     * @param string $mediaBaseUrl
     * @return string|null
     */
    private function getProductImageUrl(Mage_Catalog_Model_Product $product, string $mediaBaseUrl): ?string
    {
        $image = $product->getData('image') ?: $product->getData('small_image') ?: $product->getData('thumbnail');
        if (!$image || $image === 'no_selection') {
            return null;
        }

        return rtrim($mediaBaseUrl, '/') . '/catalog/product/' . ltrim((string) $image, '/');
    }

    /**
     * @param float $qty
     * @return int|float
     */
    private function normalizeQuantity(float $qty)
    {
        $rounded = round($qty, 2);
        return (floor($rounded) === $rounded) ? (int) $rounded : $rounded;
    }
}
