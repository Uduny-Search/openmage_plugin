<?php
/**
 * Hierarchical Category Tree Source for Admin Category Tree Picker
 */

class UnusualDope_Uduny_Model_System_Config_Source_CategoryTree
{
    /**
     * @var array|null
     */
    private ?array $tree = null;

    /**
     * Return nested category tree array:
     * [['value' => '2', 'label' => 'Default Category', 'is_active' => '1', 'children' => [...]], ...]
     *
     * @return array
     */
    public function getTree(): array
    {
        if ($this->tree !== null) {
            return $this->tree;
        }

        $rootId = (int) Mage_Catalog_Model_Category::TREE_ROOT_ID;

        /** @var Mage_Catalog_Model_Resource_Category_Collection $collection */
        $collection = Mage::getResourceModel('catalog/category_collection');
        $collection->addAttributeToSelect(['name', 'is_active', 'parent_id', 'position']);
        $collection->addAttributeToFilter('entity_id', ['neq' => $rootId]);
        $collection->addOrderField('position');

        $nodes = [
            $rootId => [
                'value' => (string) $rootId,
                'children' => [],
            ],
        ];

        foreach ($collection as $category) {
            $id = (int) $category->getId();
            $parentId = (int) $category->getParentId();

            foreach ([$id, $parentId] as $nodeId) {
                if (!isset($nodes[$nodeId])) {
                    $nodes[$nodeId] = [
                        'value' => (string) $nodeId,
                        'label' => '',
                        'is_active' => '1',
                        'children' => [],
                    ];
                }
            }

            $nodes[$id]['label'] = (string) $category->getName();
            $nodes[$id]['is_active'] = (string) $category->getIsActive();
            $nodes[$parentId]['children'][] = &$nodes[$id];
        }

        $this->tree = $nodes[$rootId]['children'] ?? [];
        return $this->tree;
    }
}
