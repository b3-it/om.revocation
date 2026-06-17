<?php /** @noinspection PhpUnused */

class B3it_Revocation_Block_Revocation extends Mage_Core_Block_Template
{
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('b3it/revocation/form.phtml');
    }

    public function getFormActionUrl(): string
    {
        return $this->getUrl('revocation/index/submit');
    }

    /**
     * Returns pre-filled order data when the customer came from order view or is logged in.
     * @throws Exception
     */
    public function getPrefillData(): array
    {
        $data = [];

        $session = Mage::getSingleton('customer/session');
        $request = $this->getRequest();

        // from URL parameter (e.g. from order management link)
        $incrementId = $request->getParam('order_id', '');

        if ($incrementId) {
            $order = Mage::getModel('sales/order')->loadByIncrementId($incrementId);
            // Only pre-fill if the logged-in customer owns this order
            if ($order->getId() && $session->isLoggedIn()) {
                $customer = $session->getCustomer();
                if ((int) $order->getCustomerId() === (int) $customer->getId()) {
                    $address = $order->getBillingAddress();
                    $data['increment_id']    = $order->getIncrementId();
                    $data['customer_email']  = $order->getCustomerEmail();
                    $data['customer_zip']    = $address ? $address->getPostcode() : '';
                    $data['customer_name']   = trim($order->getCustomerFirstname() . ' ' . $order->getCustomerLastname());
                }
            }
        } elseif ($session->isLoggedIn()) {
            $customer = $session->getCustomer();
            $data['customer_email'] = $customer->getEmail();
            $data['customer_name']  = trim($customer->getFirstname() . ' ' . $customer->getLastname());
            $defaultBilling = $customer->getDefaultBillingAddress();
            if ($defaultBilling) {
                $data['customer_zip'] = $defaultBilling->getPostcode();
            }
        }

        return $data;
    }

    /**
     * Returns items for a given order (only for logged-in customers who own the order).
     * @throws Exception
     */
    public function getOrderItems(): array
    {
        $request    = $this->getRequest();
        $session    = Mage::getSingleton('customer/session');
        $incrementId = $request->getParam('order_id', '');
        if (!$incrementId || !$session->isLoggedIn()) {
            return [];
        }

        $order = Mage::getModel('sales/order')->loadByIncrementId($incrementId);
        if (!$order->getId()) {
            return [];
        }
        $customer = $session->getCustomer();
        if ((int) $order->getCustomerId() !== (int) $customer->getId()) {
            return [];
        }

        $items = [];
        /** @var Mage_Sales_Model_Order_Item $item */
        foreach ($order->getAllVisibleItems() as $item) {
            $items[] = [
                'id'   => $item->getId(),
                'name' => $item->getName(),
                'qty'  => (int) $item->getQtyOrdered(),
                'sku'  => $item->getSku(),
            ];
        }
        return $items;
    }

    public function isHoneypotEnabled(): bool
    {
        return Mage::helper('b3it_revocation')->isHoneypotEnabled();
    }

    /**
     * Renders the Mage_Captcha block for this form when CAPTCHA is globally enabled and
     * the admin has added "Online Revocation" to the configured forms list.
     * Returns empty string when the module is absent or captcha is not required.
     */
    public function getCaptchaHtml(): string
    {
        if (!Mage::helper('core')->isModuleEnabled('Mage_Captcha')) {
            return '';
        }
        $formId = 'b3it_revocation';
        if (Mage::helper('core')->isModuleEnabled('Egovs_Captcha')) {
            /** @var Egovs_Captcha_Block_Captcha $block */
            $block = $this->getLayout()->createBlock('egovscaptcha/captcha');
        } else {
            /** @var Mage_Captcha_Block_Captcha_Zend $block */
            $block = $this->getLayout()->createBlock('captcha/captcha_zend');
        }

        $block->setFormId($formId);
        return $block->toHtml();
    }
}
