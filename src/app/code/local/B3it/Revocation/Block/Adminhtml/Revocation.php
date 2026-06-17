<?php /** @noinspection PhpUnused */

class B3it_Revocation_Block_Adminhtml_Revocation extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_revocation';
        $this->_blockGroup = 'b3it_revocation';
        $this->_headerText = Mage::helper('b3it_revocation')->__('Revocations');
        parent::__construct();
        $this->_removeButton('add');
    }
}
