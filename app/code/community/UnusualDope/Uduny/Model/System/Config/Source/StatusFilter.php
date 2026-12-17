<?php
/**
 * Product Status Filter Source Model
 */

class UnusualDope_Uduny_Model_System_Config_Source_StatusFilter
{
    /**
     * @return array
     */
    public function toOptionHash(): array
    {
        $helper = Mage::helper('uduny');
        return [
            UnusualDope_Uduny_Model_Exportlist::STATUS_ALL => $helper->__('All Products'),
            UnusualDope_Uduny_Model_Exportlist::STATUS_ENABLED => $helper->__('Enabled Only'),
            UnusualDope_Uduny_Model_Exportlist::STATUS_DISABLED => $helper->__('Disabled Only'),
        ];
    }

    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        $result = [];
        foreach ($this->toOptionHash() as $value => $label) {
            $result[] = ['value' => $value, 'label' => $label];
        }
        return $result;
    }
}
