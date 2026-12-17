<?php
/**
 * Custom Admin Form Renderer: Searchable Brand / Manufacturer Multiselect with Chips
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist_Edit_Renderer_BrandSearch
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
        $this->setTemplate('uduny/widget/brand_select.phtml');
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
    public function getBrandOptions(): array
    {
        /** @var UnusualDope_Uduny_Model_System_Config_Source_BrandOptions $source */
        $source = Mage::getSingleton('uduny/system_config_source_brandOptions');
        return $source->toOptionArray();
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
