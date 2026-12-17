<?php
/**
 * Price List Export Mode Source Model
 */

class UnusualDope_Uduny_Model_System_Config_Source_PricelistMode
{
    const MODE_AUTO = 'auto';
    const MODE_ALWAYS = 'always';
    const MODE_NEVER = 'never';

    /**
     * Options for System Configuration dropdown
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        $helper = Mage::helper('uduny');
        return [
            [
                'value' => self::MODE_AUTO,
                'label' => $helper->__('Auto-detect (include prices array only when multi-currency or multi-store)'),
            ],
            [
                'value' => self::MODE_ALWAYS,
                'label' => $helper->__('Always include prices array (even for 1 currency / 1 location)'),
            ],
            [
                'value' => self::MODE_NEVER,
                'label' => $helper->__('Disabled (standard single-currency feed without prices array)'),
            ],
        ];
    }
}
