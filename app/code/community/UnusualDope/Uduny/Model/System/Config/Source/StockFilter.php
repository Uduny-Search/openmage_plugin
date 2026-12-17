<?php
/**
 * Stock Availability Filter Source Model
 */

class UnusualDope_Uduny_Model_System_Config_Source_StockFilter
{
    /**
     * @return array
     */
    public function toOptionHash(): array
    {
        $helper = Mage::helper('uduny');
        return [
            UnusualDope_Uduny_Model_Exportlist::STOCK_ALL => $helper->__('All Products'),
            UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK => $helper->__('In Stock Only'),
            UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK_BACKORDER => $helper->__('In Stock + Backorders'),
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
