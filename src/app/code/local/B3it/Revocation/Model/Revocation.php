<?php

/**
 * @method string      getIncrementId()
 * @method int         getOrderId()
 * @method string|null getCustomerName()
 * @method string      getCustomerEmail()
 * @method string      getCustomerZip()
 * @method string      getItemIds()
 * @method string      getItemDescriptions()
 * @method string      getStatus()
 * @method string      getIpAddress()
 * @method int         getStoreId()
 * @method string      getCreatedAt()
 * @method string      getUpdatedAt()
 * @method string|null getConfirmationSentAt()
 * @method string|null getNotificationSentAt()
 * @method $this       setIncrementId(string $v)
 * @method $this       setOrderId(int $v)
 * @method $this       setCustomerName(?string $v)
 * @method $this       setCustomerEmail(string $v)
 * @method $this       setCustomerZip(string $v)
 * @method $this       setItemIds(string $v)
 * @method $this       setItemDescriptions(string $v)
 * @method $this       setStatus(string $v)
 * @method $this       setIpAddress(string $v)
 * @method $this       setStoreId(int $v)
 * @method $this       setCreatedAt(string $v)
 * @method $this       setUpdatedAt(string $v)
 * @method $this       setConfirmationSentAt(string $v)
 * @method $this       setNotificationSentAt(string $v)
 *
 * @method B3it_Revocation_Model_Resource_Revocation _getResource()
 * @method B3it_Revocation_Model_Resource_Revocation getResource()
 * @method B3it_Revocation_Model_Resource_Revocation_Collection getCollection()
 */
class B3it_Revocation_Model_Revocation extends Mage_Core_Model_Abstract
{
    const STATUS_NEW        = 'new';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETE   = 'complete';

    protected function _construct(): void
    {
        $this->_init('b3it_revocation/revocation');
    }

    protected function _beforeSave(): self
    {
        parent::_beforeSave();
        $now = Mage::getSingleton('core/date')->gmtDate();
        if ($this->isObjectNew()) {
            $this->setCreatedAt($now);
        }
        $this->setUpdatedAt($now);
        return $this;
    }

    public static function getStatuses(): array
    {
        return [
            self::STATUS_NEW        => Mage::helper('b3it_revocation')->__('New'),
            self::STATUS_PROCESSING => Mage::helper('b3it_revocation')->__('Processing'),
            self::STATUS_COMPLETE   => Mage::helper('b3it_revocation')->__('Complete'),
        ];
    }

    public function saveColumn(string $column, string $value): void
    {
        $this->setData($column, $value);
        $conn = Mage::getSingleton('core/resource')->getConnection('core_write');
        $conn->update(
            $this->getResource()->getMainTable(),
            [$column => $value],
            ['revocation_id = ?' => (int) $this->getId()]
        );
    }

    /**
     * Return item IDs as array.
     * @noinspection PhpUnused
     */
    public function getItemIdsArray(): array
    {
        $raw = $this->getItemIds();
        if (empty($raw)) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $raw)));
    }
}
