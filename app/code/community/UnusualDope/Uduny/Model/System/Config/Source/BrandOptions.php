<?php
/**
 * Brand / Manufacturer Option Source for Searchable Multiselect Picker
 */

class UnusualDope_Uduny_Model_System_Config_Source_BrandOptions
{
    /**
     * @var array|null
     */
    private ?array $options = null;

    /**
     * Return sorted brand/manufacturer options: [['value' => '...', 'label' => '...'], ...]
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $options = [];
        $seen = [];
        /** @var Mage_Eav_Model_Config $eavConfig */
        $eavConfig = Mage::getSingleton('eav/config');

        foreach (['manufacturer', 'brand'] as $code) {
            try {
                $attribute = $eavConfig->getAttribute(Mage_Catalog_Model_Product::ENTITY, $code);
                if (!$attribute || !$attribute->getId() || !$attribute->usesSource()) {
                    continue;
                }

                $allOptions = $attribute->getSource()->getAllOptions(false);
                foreach ($allOptions as $option) {
                    $value = isset($option['value']) ? trim((string) $option['value']) : '';
                    $label = isset($option['label']) ? trim((string) $option['label']) : '';
                    if ($value === '' || $label === '' || isset($seen[$value])) {
                        continue;
                    }
                    $seen[$value] = true;
                    $options[] = [
                        'value' => $value,
                        'label' => $label,
                    ];
                }
            } catch (Exception $e) {
                continue;
            }
        }

        usort(
            $options,
            static function (array $a, array $b): int {
                return strcasecmp($a['label'], $b['label']);
            }
        );

        $this->options = $options;
        return $this->options;
    }
}
