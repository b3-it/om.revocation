<?php

class B3it_Revocation_Model_Resource_Revocation extends Mage_Core_Model_Resource_Db_Abstract
{
    protected function _construct(): void
    {
        $this->_init('b3it_revocation/revocation', 'revocation_id');
    }
}
