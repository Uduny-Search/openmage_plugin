<?php
/**
 * Export List Resource Model
 */

class UnusualDope_Uduny_Model_Resource_Exportlist extends Mage_Core_Model_Resource_Db_Abstract
{
    protected function _construct()
    {
        $this->_init('uduny/exportlist', 'entity_id');
    }

    /**
     * Check if a slug already exists (optionally excluding an entity ID)
     *
     * @param string $slug
     * @param int|null $excludeId
     * @return bool
     */
    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), ['entity_id'])
            ->where('slug = ?', $slug);

        if ($excludeId !== null && $excludeId > 0) {
            $select->where('entity_id != ?', $excludeId);
        }

        return (bool) $adapter->fetchOne($select);
    }
}
