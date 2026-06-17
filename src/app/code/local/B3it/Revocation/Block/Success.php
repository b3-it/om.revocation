<?php /** @noinspection PhpUnused */

class B3it_Revocation_Block_Success extends Mage_Core_Block_Template
{
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('b3it/revocation/success.phtml');
    }
}
