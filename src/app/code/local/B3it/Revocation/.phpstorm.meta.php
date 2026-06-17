<?php

namespace PHPSTORM_META {
    override(\Mage::helper(''), map([
        'b3it_revocation' => \B3it_Revocation_Helper_Data::class,
    ]));
    override(\Mage::getModel(''), map([
        'b3it_revocation/revocation' => \B3it_Revocation_Model_Revocation::class,
        'b3it_revocation/system_config_source_status' => \B3it_Revocation_Model_System_Config_Source_Status::class,
    ]));
}