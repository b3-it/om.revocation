<?php /** @noinspection PhpUnused */

class B3it_Revocation_Block_Adminhtml_Revocation_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('b3itRevocationGrid');
        $this->setDefaultSort('created_at');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    protected function _prepareCollection(): self
    {
        /** @var B3it_Revocation_Model_Resource_Revocation_Collection $collection */
        $collection = Mage::getModel('b3it_revocation/revocation')->getCollection();
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    /**
     * @throws Exception
     */
    protected function _prepareColumns(): self
    {
        $helper = Mage::helper('b3it_revocation');

        $this->addColumn('revocation_id', [
            'header' => $helper->__('ID'),
            'index'  => 'revocation_id',
            'width'  => '50px',
        ]);
        $this->addColumn('increment_id', [
            'header' => $helper->__('Order Number'),
            'index'  => 'increment_id',
        ]);
        $this->addColumn('customer_email', [
            'header' => $helper->__('Email'),
            'index'  => 'customer_email',
        ]);
        $this->addColumn('customer_zip', [
            'header' => $helper->__('ZIP Code'),
            'index'  => 'customer_zip',
            'width'  => '80px',
        ]);
        $this->addColumn('status', [
            'header'  => $helper->__('Status'),
            'index'   => 'status',
            'type'    => 'options',
            'options' => B3it_Revocation_Model_Revocation::getStatuses(),
        ]);
        $this->addColumn('created_at', [
            'header' => $helper->__('Received at'),
            'index'  => 'created_at',
            'type'   => 'datetime',
        ]);

        return parent::_prepareColumns();
    }

    public function getRowUrl($row): string
    {
        return $this->getUrl('*/*/view', ['id' => $row->getId()]);
    }
}
