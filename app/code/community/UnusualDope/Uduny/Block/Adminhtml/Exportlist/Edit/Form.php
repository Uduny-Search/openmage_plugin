<?php
/**
 * Adminhtml Export List Form
 *
 * Uses custom interactive Category Tree pickers for Include/Exclude Categories
 * and a searchable Brand/Manufacturer multiselect picker.
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    protected function _prepareForm()
    {
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Exportlist $model */
        $model = Mage::registry('uduny_exportlist') ?: Mage::getModel('uduny/exportlist');

        $form = new Varien_Data_Form([
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save', ['id' => $this->getRequest()->getParam('id')]),
            'method' => 'post',
        ]);
        $form->setUseContainer(true);
        $this->setForm($form);

        // General Information
        $general = $form->addFieldset('general_fieldset', [
            'legend' => $helper->__('General Information'),
        ]);

        if ($model->getId()) {
            $general->addField('entity_id', 'hidden', [
                'name' => 'entity_id',
            ]);
        }

        $general->addField('name', 'text', [
            'name' => 'name',
            'label' => $helper->__('Name'),
            'title' => $helper->__('Name'),
            'required' => true,
            'note' => $helper->__('Internal name for reference'),
        ]);

        $general->addField('slug', 'text', [
            'name' => 'slug',
            'label' => $helper->__('URL Slug'),
            'title' => $helper->__('URL Slug'),
            'required' => true,
            'class' => 'validate-identifier',
            'note' => $helper->__('Used in export URL: /uduny/export/{slug}'),
        ]);

        $general->addField('is_active', 'select', [
            'name' => 'is_active',
            'label' => $helper->__('Active'),
            'title' => $helper->__('Active'),
            'values' => [
                ['value' => 1, 'label' => $helper->__('Yes')],
                ['value' => 0, 'label' => $helper->__('No')],
            ],
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $general->addField('store_id', 'select', [
                'name' => 'store_id',
                'label' => $helper->__('Store View'),
                'title' => $helper->__('Store View'),
                'values' => Mage::getSingleton('adminhtml/system_store')->getStoreValuesForForm(false, true),
                'note' => $helper->__('Select store view for this export (All Store Views = default store)'),
            ]);
        } else {
            $general->addField('store_id', 'hidden', [
                'name' => 'store_id',
                'value' => Mage::app()->getStore(true)->getId(),
            ]);
            $model->setData('store_id', Mage::app()->getStore(true)->getId());
        }

        // Product Filters
        $filters = $form->addFieldset('filters_fieldset', [
            'legend' => $helper->__('Product Filters'),
        ]);

        $filters->addField('status_filter', 'select', [
            'name' => 'status_filter',
            'label' => $helper->__('Product Status'),
            'title' => $helper->__('Product Status'),
            'values' => Mage::getSingleton('uduny/system_config_source_statusFilter')->toOptionArray(),
            'note' => $helper->__('Filter products by enabled/disabled status'),
        ]);

        $filters->addField('stock_filter', 'select', [
            'name' => 'stock_filter',
            'label' => $helper->__('Stock Availability'),
            'title' => $helper->__('Stock Availability'),
            'values' => Mage::getSingleton('uduny/system_config_source_stockFilter')->toOptionArray(),
            'note' => $helper->__('Filter products by stock status'),
        ]);

        $includeCategoriesField = $filters->addField('category_ids', 'text', [
            'name' => 'category_ids',
            'label' => $helper->__('Include Categories'),
            'title' => $helper->__('Include Categories'),
            'note' => $helper->__('Select categories to include in the export (leave empty for all categories)'),
        ]);
        $includeCategoriesField->setRenderer(
            $this->getLayout()->createBlock('uduny/adminhtml_exportlist_edit_renderer_categoryTree')
        );

        $excludeCategoriesField = $filters->addField('exclude_category_ids', 'text', [
            'name' => 'exclude_category_ids',
            'label' => $helper->__('Exclude Categories'),
            'title' => $helper->__('Exclude Categories'),
            'note' => $helper->__('Select categories to exclude (products in ANY selected category will be excluded)'),
        ]);
        $excludeCategoriesField->setRenderer(
            $this->getLayout()->createBlock('uduny/adminhtml_exportlist_edit_renderer_categoryTree')
        );

        $brandsField = $filters->addField('brand_ids', 'text', [
            'name' => 'brand_ids',
            'label' => $helper->__('Brands / Manufacturers'),
            'title' => $helper->__('Brands / Manufacturers'),
            'note' => $helper->__('Search and select brands to include (leave empty for all brands)'),
        ]);
        $brandsField->setRenderer(
            $this->getLayout()->createBlock('uduny/adminhtml_exportlist_edit_renderer_brandSearch')
        );

        // Set default values for new records
        $values = $model->getData();
        if (!$model->getId()) {
            $values = array_merge([
                'is_active' => 1,
                'status_filter' => UnusualDope_Uduny_Model_Exportlist::STATUS_ENABLED,
                'stock_filter' => UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK,
                'store_id' => 0,
            ], $values);
        }

        $form->setValues($values);

        return parent::_prepareForm();
    }
}
