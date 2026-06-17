<?php /** @noinspection PhpUnhandledExceptionInspection */

/** @var Mage_Core_Model_Resource_Setup $installer */
$installer = $this;
$installer->startSetup();

$tableName = $installer->getTable('b3it_revocation/revocation');

if (!$installer->tableExists($tableName)) {
    $keys = [
        ['increment_id'],
        ['order_id'],
        ['customer_email'],
        ['status'],
        ['ip_address', 'created_at'],
    ];

    $table = $installer->getConnection()
        ->newTable($installer->getTable($tableName))
        ->addColumn('revocation_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
            'identity' => true,
            'unsigned' => true,
            'nullable' => false,
            'primary' => true,
        ])
        ->addColumn('increment_id', Varien_Db_Ddl_Table::TYPE_TEXT, 50, [
            'nullable' => false,
        ])
        ->addColumn('order_id', Varien_Db_Ddl_Table::TYPE_INTEGER, 10, [
            'unsigned' => true,
            'nullable' => true,
        ])
        ->addColumn('customer_name', Varien_Db_Ddl_Table::TYPE_TEXT, 255, [
            'nullable' => true,
        ])
        ->addColumn('customer_email', Varien_Db_Ddl_Table::TYPE_TEXT, 255, [
            'nullable' => false,
        ])
        ->addColumn('customer_zip', Varien_Db_Ddl_Table::TYPE_TEXT, 10, [
            'nullable' => false,
        ])
        ->addColumn('item_ids', Varien_Db_Ddl_Table::TYPE_TEXT, 65536, [
            'nullable' => true,
        ])
        ->addColumn('item_descriptions', Varien_Db_Ddl_Table::TYPE_TEXT, 16777216, [
            'nullable' => true,
        ])
        ->addColumn('status', Varien_Db_Ddl_Table::TYPE_TEXT, 20, [
            'nullable' => false,
            'default' => 'new',
        ])
        ->addColumn('ip_address', Varien_Db_Ddl_Table::TYPE_TEXT, 45, [
            'nullable' => false,
        ])
        ->addColumn('store_id', Varien_Db_Ddl_Table::TYPE_INTEGER, 5, [
            'unsigned' => true,
            'nullable' => true,
        ])
        ->addColumn('created_at', Varien_Db_Ddl_Table::TYPE_DATETIME, null, [
            'nullable' => false,
        ])
        ->addColumn('updated_at', Varien_Db_Ddl_Table::TYPE_DATETIME, null, [
            'nullable' => false,
        ])
        ->addColumn('confirmation_sent_at', Varien_Db_Ddl_Table::TYPE_DATETIME, null, [
            'nullable' => true,
        ])
        ->addColumn('notification_sent_at', Varien_Db_Ddl_Table::TYPE_DATETIME, null, [
            'nullable' => true,
        ])
    ;

    foreach ($keys as $key) {
        $table->addIndex($installer->getIdxName($tableName, $key), $key);
    }

    $installer->getConnection()->createTable($table);
}

$installer->endSetup();
