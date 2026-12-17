<?php
/**
 * Custom Admin Form Renderer: Expandable, Searchable Category Tree with Checkboxes & Chips
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist_Edit_Renderer_CategoryTree
    extends Mage_Adminhtml_Block_Template
    implements Varien_Data_Form_Element_Renderer_Interface
{
    /**
     * @var Varien_Data_Form_Element_Abstract|null
     */
    private ?Varien_Data_Form_Element_Abstract $element = null;

    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('uduny/widget/category_tree.phtml');
    }

    /**
     * @param Varien_Data_Form_Element_Abstract $element
     * @return string
     */
    public function render(Varien_Data_Form_Element_Abstract $element): string
    {
        $this->element = $element;
        return $this->toHtml();
    }

    /**
     * @return Varien_Data_Form_Element_Abstract|null
     */
    public function getElement(): ?Varien_Data_Form_Element_Abstract
    {
        return $this->element;
    }

    /**
     * @return array
     */
    public function getCategoryTree(): array
    {
        /** @var UnusualDope_Uduny_Model_System_Config_Source_CategoryTree $source */
        $source = Mage::getSingleton('uduny/system_config_source_categoryTree');
        return $source->getTree();
    }

    /**
     * @return string[]
     */
    public function getSelectedIds(): array
    {
        if (!$this->element) {
            return [];
        }

        $raw = $this->element->getValue();
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $items = is_array($raw) ? $raw : explode(',', (string) $raw);
        return array_values(array_unique(array_filter(array_map('trim', array_map('strval', $items)), 'strlen')));
    }
}
