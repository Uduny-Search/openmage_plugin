<?php
/**
 * Adminhtml Export Lists Grid Container
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'uduny';
        $this->_controller = 'adminhtml_exportlist';
        $this->_headerText = Mage::helper('uduny')->__('Uduny Export Lists');
        $this->_addButtonLabel = Mage::helper('uduny')->__('Add New Export List');
        parent::__construct();
    }
}
