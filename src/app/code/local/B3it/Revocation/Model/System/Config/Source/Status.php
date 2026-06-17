<?php

class B3it_Revocation_Model_System_Config_Source_Status
{
    public function toOptionArray(): array
    {
        $options = [];
        foreach (B3it_Revocation_Model_Revocation::getStatuses() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }
        return $options;
    }
}
