<?php /** @noinspection PhpUnused */

class B3it_Revocation_Block_Adminhtml_Revocation_View extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_revocation';
        $this->_blockGroup = 'b3it_revocation';
        $this->_mode       = 'view';
        parent::__construct();
        $this->_removeButton('reset');
        $this->_removeButton('delete');
    }


    public function getHeaderText(): string
    {
        /** @var B3it_Revocation_Model_Revocation $revocation */
        $revocation = Mage::registry('current_revocation');
        return Mage::helper('b3it_revocation')->__(
            'Revocation #%s',
            $this->escapeHtml($revocation->getIncrementId())
        );
    }
}
