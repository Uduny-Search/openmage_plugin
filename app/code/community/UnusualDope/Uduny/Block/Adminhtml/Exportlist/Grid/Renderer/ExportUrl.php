<?php
/**
 * Adminhtml Export Lists Grid: External URL column with Copy button
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist_Grid_Renderer_ExportUrl
    extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Render the external export URL with a "Copy" button.
     *
     * @param Varien_Object $row
     * @return string
     */
    public function render(Varien_Object $row): string
    {
        $slug = (string) $row->getData('slug');
        if ($slug === '') {
            return '';
        }

        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        $url = $helper->getExportUrl($slug, $row->getData('store_id'));

        // Unique id per row so each copy button targets its own input.
        $inputId = 'uduny_export_url_' . (int) $row->getId();

        return sprintf(
            '<div class="uduny-export-url-wrap" onclick="event.stopPropagation();">'
            . '<input type="text" readonly="readonly" id="%1$s" class="uduny-export-url-input" value="%2$s" onclick="event.stopPropagation(); this.select();" />'
            . '<button type="button" class="scalable uduny-copy-btn" title="%3$s" '
            . 'onclick="event.stopPropagation(); udunyCopyExportUrl(\'%1$s\', this); return false;">%3$s</button>'
            . '</div>',
            $inputId,
            $this->escapeHtml($url),
            $this->__('Copy')
        );
    }
}
