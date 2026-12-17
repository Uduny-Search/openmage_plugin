<?php
/**
 * UnusualDope_Uduny OpenMage SQL Install Script (v1.2.0)
 *
 * Creates:
 *   1. uduny_export_list
 *   2. uduny_session_tracking
 */

/** @var Mage_Core_Model_Resource_Setup $installer */
$installer = $this;
$installer->startSetup();

$connection = $installer->getConnection();

// 1. uduny_export_list
$exportListTable = $installer->getTable('uduny/exportlist');
if (!$connection->isTableExists($exportListTable)) {
    $table = $connection->newTable($exportListTable)
        ->addColumn(
            'entity_id',
            Varien_Db_Ddl_Table::TYPE_INTEGER,
            null,
            [
                'identity' => true,
                'unsigned' => true,
                'nullable' => false,
                'primary' => true,
            ],
            'Entity ID'
        )
        ->addColumn(
            'slug',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            255,
            ['nullable' => false],
            'URL Slug'
        )
        ->addColumn(
            'name',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            255,
            ['nullable' => false],
            'Export List Name'
        )
        ->addColumn(
            'status_filter',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            50,
            ['nullable' => false, 'default' => 'enabled'],
            'Product Status Filter (all/enabled/disabled)'
        )
        ->addColumn(
            'stock_filter',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            50,
            ['nullable' => false, 'default' => 'in_stock'],
            'Stock Filter (all/in_stock/in_stock_backorder)'
        )
        ->addColumn(
            'brand_ids',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            '64k',
            ['nullable' => true],
            'Brand IDs (comma-separated)'
        )
        ->addColumn(
            'category_ids',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            '64k',
            ['nullable' => true],
            'Include Category IDs (comma-separated)'
        )
        ->addColumn(
            'exclude_category_ids',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            '64k',
            ['nullable' => true],
            'Exclude Category IDs (comma-separated)'
        )
        ->addColumn(
            'store_id',
            Varien_Db_Ddl_Table::TYPE_SMALLINT,
            null,
            ['unsigned' => true, 'nullable' => false, 'default' => 0],
            'Store ID'
        )
        ->addColumn(
            'is_active',
            Varien_Db_Ddl_Table::TYPE_SMALLINT,
            null,
            ['unsigned' => true, 'nullable' => false, 'default' => 1],
            'Is Active'
        )
        ->addColumn(
            'created_at',
            Varien_Db_Ddl_Table::TYPE_TIMESTAMP,
            null,
            ['nullable' => false, 'default' => Varien_Db_Ddl_Table::TIMESTAMP_INIT],
            'Created At'
        )
        ->addColumn(
            'updated_at',
            Varien_Db_Ddl_Table::TYPE_TIMESTAMP,
            null,
            ['nullable' => false, 'default' => Varien_Db_Ddl_Table::TIMESTAMP_INIT_UPDATE],
            'Updated At'
        )
        ->addIndex(
            $installer->getIdxName('uduny/exportlist', ['slug'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
            ['slug'],
            ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE]
        )
        ->addIndex(
            $installer->getIdxName('uduny/exportlist', ['store_id']),
            ['store_id']
        )
        ->addIndex(
            $installer->getIdxName('uduny/exportlist', ['is_active']),
            ['is_active']
        )
        ->setComment('Uduny Export Lists');

    $connection->createTable($table);
}

// 2. uduny_session_tracking
$sessionTable = $installer->getTable('uduny/sessiontracking');
if (!$connection->isTableExists($sessionTable)) {
    $table = $connection->newTable($sessionTable)
        ->addColumn(
            'entity_id',
            Varien_Db_Ddl_Table::TYPE_INTEGER,
            null,
            [
                'identity' => true,
                'unsigned' => true,
                'nullable' => false,
                'primary' => true,
            ],
            'Entity ID'
        )
        ->addColumn(
            'session_id',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            255,
            ['nullable' => false],
            'OpenMage Session ID'
        )
        ->addColumn(
            'customer_id',
            Varien_Db_Ddl_Table::TYPE_INTEGER,
            null,
            ['unsigned' => true, 'nullable' => true],
            'Customer ID (null if guest)'
        )
        ->addColumn(
            'uduny_token',
            Varien_Db_Ddl_Table::TYPE_TEXT,
            255,
            ['nullable' => true],
            'Uduny Session Token'
        )
        ->addColumn(
            'store_id',
            Varien_Db_Ddl_Table::TYPE_SMALLINT,
            null,
            ['unsigned' => true, 'nullable' => false, 'default' => 0],
            'Store ID'
        )
        ->addColumn(
            'created_at',
            Varien_Db_Ddl_Table::TYPE_TIMESTAMP,
            null,
            ['nullable' => false, 'default' => Varien_Db_Ddl_Table::TIMESTAMP_INIT],
            'Session Created At'
        )
        ->addColumn(
            'updated_at',
            Varien_Db_Ddl_Table::TYPE_TIMESTAMP,
            null,
            ['nullable' => false, 'default' => Varien_Db_Ddl_Table::TIMESTAMP_INIT_UPDATE],
            'Last Activity'
        )
        ->addIndex(
            $installer->getIdxName('uduny/sessiontracking', ['session_id'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
            ['session_id'],
            ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE]
        )
        ->addIndex(
            $installer->getIdxName('uduny/sessiontracking', ['customer_id']),
            ['customer_id']
        )
        ->addIndex(
            $installer->getIdxName('uduny/sessiontracking', ['uduny_token']),
            ['uduny_token']
        )
        ->setComment('Uduny Session Tracking');

    $connection->createTable($table);
}

$installer->endSetup();
