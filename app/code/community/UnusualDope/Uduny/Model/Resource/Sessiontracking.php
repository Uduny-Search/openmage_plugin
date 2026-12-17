<?php
/**
 * Session Tracking Resource Model
 */

class UnusualDope_Uduny_Model_Resource_Sessiontracking extends Mage_Core_Model_Resource_Db_Abstract
{
    protected function _construct()
    {
        $this->_init('uduny/sessiontracking', 'entity_id');
    }
}
