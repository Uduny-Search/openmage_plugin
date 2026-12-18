<?php
/**
 * Adminhtml Export Lists Grid
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('udunyExportlistGrid');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(true);
    }

    protected function _prepareCollection()
    {
        $collection = Mage::getModel('uduny/exportlist')->getCollection();
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    protected function _prepareColumns()
    {
        $helper = Mage::helper('uduny');

        $this->addColumn('entity_id', [
            'header' => $helper->__('ID'),
            'align' => 'right',
            'width' => '60px',
            'index' => 'entity_id',
            'type' => 'number',
        ]);

        $this->addColumn('name', [
            'header' => $helper->__('Name'),
            'index' => 'name',
        ]);

        $this->addColumn('slug', [
            'header' => $helper->__('URL Slug'),
            'index' => 'slug',
        ]);

        $this->addColumn('export_url', [
            'header' => $helper->__('External URL'),
            'index' => 'slug',
            'renderer' => 'uduny/adminhtml_exportlist_grid_renderer_exportUrl',
            'filter' => false,
            'sortable' => false,
            'width' => '340px',
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $this->addColumn('store_id', [
                'header' => $helper->__('Store View'),
                'index' => 'store_id',
                'type' => 'store',
                'store_all' => true,
                'store_view' => true,
                'sortable' => false,
            ]);
        }

        $this->addColumn('status_filter', [
            'header' => $helper->__('Product Status'),
            'index' => 'status_filter',
            'type' => 'options',
            'options' => Mage::getSingleton('uduny/system_config_source_statusFilter')->toOptionHash(),
        ]);

        $this->addColumn('stock_filter', [
            'header' => $helper->__('Stock Filter'),
            'index' => 'stock_filter',
            'type' => 'options',
            'options' => Mage::getSingleton('uduny/system_config_source_stockFilter')->toOptionHash(),
        ]);

        $this->addColumn('is_active', [
            'header' => $helper->__('Active'),
            'index' => 'is_active',
            'type' => 'options',
            'width' => '80px',
            'options' => [
                1 => $helper->__('Yes'),
                0 => $helper->__('No'),
            ],
        ]);

        $this->addColumn('created_at', [
            'header' => $helper->__('Created At'),
            'index' => 'created_at',
            'type' => 'datetime',
            'width' => '160px',
        ]);

        $this->addColumn('action', [
            'header' => $helper->__('Action'),
            'width' => '80px',
            'type' => 'action',
            'getter' => 'getId',
            'actions' => [
                [
                    'caption' => $helper->__('Edit'),
                    'url' => ['base' => '*/*/edit'],
                    'field' => 'id',
                ],
            ],
            'filter' => false,
            'sortable' => false,
            'is_system' => true,
        ]);

        return parent::_prepareColumns();
    }

    protected function _prepareMassaction()
    {
        $helper = Mage::helper('uduny');
        $this->setMassactionIdField('entity_id');
        $this->getMassactionBlock()->setFormFieldName('exportlist_ids');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => $helper->__('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => $helper->__('Are you sure you want to delete the selected export lists?'),
        ]);

        $this->getMassactionBlock()->addItem('status', [
            'label' => $helper->__('Change Status'),
            'url' => $this->getUrl('*/*/massStatus'),
            'additional' => [
                'visibility' => [
                    'name' => 'status',
                    'type' => 'select',
                    'class' => 'required-entry',
                    'label' => $helper->__('Active'),
                    'values' => [
                        1 => $helper->__('Enable'),
                        0 => $helper->__('Disable'),
                    ],
                ],
            ],
        ]);

        return $this;
    }

    public function getGridUrl(): string
    {
        return (string) $this->getUrl('*/*/grid', ['_current' => true]);
    }

    public function getRowUrl($row): string
    {
        return (string) $this->getUrl('*/*/edit', ['id' => $row->getId()]);
    }
}
