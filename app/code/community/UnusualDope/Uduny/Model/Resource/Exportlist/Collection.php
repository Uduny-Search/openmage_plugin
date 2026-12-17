<?php
/**
 * Export List Resource Collection
 */

class UnusualDope_Uduny_Model_Resource_Exportlist_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    protected function _construct()
    {
        $this->_init('uduny/exportlist');
    }
}
