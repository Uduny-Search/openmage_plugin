<?php
/**
 * Adminhtml Export List Form Container
 */

class UnusualDope_Uduny_Block_Adminhtml_Exportlist_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'uduny';
        $this->_controller = 'adminhtml_exportlist';

        parent::__construct();

        $helper = Mage::helper('uduny');
        $this->_updateButton('save', 'label', $helper->__('Save Export List'));
        $this->_updateButton('delete', 'label', $helper->__('Delete Export List'));

        $this->_addButton('saveandcontinue', [
            'label' => $helper->__('Save and Continue Edit'),
            'onclick' => 'saveAndContinueEdit()',
            'class' => 'save',
        ], -100);

        $this->_formScripts[] = "
            function saveAndContinueEdit() {
                editForm.submit($('edit_form').action + 'back/edit/');
            }
        ";
    }

    public function getHeaderText(): string
    {
        $helper = Mage::helper('uduny');
        $model = Mage::registry('uduny_exportlist');
        if ($model && $model->getId()) {
            return (string) $helper->__("Edit Export List '%s'", $this->escapeHtml($model->getData('name')));
        }
        return (string) $helper->__('New Export List');
    }
}
