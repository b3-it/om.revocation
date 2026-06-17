<?php

class B3it_Revocation_Block_Order_Button extends Mage_Core_Block_Template
{
    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('b3it/revocation/button.phtml');
    }

    public function getOrder(): ?Mage_Sales_Model_Order
    {
        return Mage::registry('current_order');
    }

    public function getRevocationUrl(): string
    {
        $order = $this->getOrder();
        if ($order && $order->getId()) {
            return $this->getUrl('revocation', ['order_id' => $order->getIncrementId()]);
        }
        return $this->getUrl('revocation');
    }

    protected function _toHtml(): string
    {
        if (!Mage::helper('b3it_revocation')->isEnabled()) {
            return '';
        }
        return parent::_toHtml();
    }
}
