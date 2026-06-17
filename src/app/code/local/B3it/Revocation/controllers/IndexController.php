<?php /** @noinspection PhpUnused */

class B3it_Revocation_IndexController extends Mage_Core_Controller_Front_Action
{
    protected function _getHelper(): B3it_Revocation_Helper_Data
    {
        return Mage::helper('b3it_revocation');
    }

    protected function _getSession(): Mage_Core_Model_Session
    {
        return Mage::getSingleton('core/session');
    }

    public function preDispatch(): void
    {
        parent::preDispatch();
        if (!$this->_getHelper()->isEnabled()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
    }

    public function indexAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * @throws Zend_Validate_Exception
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function submitAction(): self
    {
        if (!$this->getRequest()->isPost()) {
            return $this->_redirect('*/*/index');
        }

        $helper  = $this->_getHelper();
        $session = $this->_getSession();

        // CSRF / form key check
        if (!$this->_validateFormKey()) {
            $session->addError($this->__('Invalid session. Please reload the page and try again.'));
            return $this->_redirect('*/*/index');
        }

        $ip = $this->getRequest()->getServer('REMOTE_ADDR', '');

        // Rate-Limit
        if ($helper->isRateLimited($ip)) {
            $session->addError($this->__('Too many revocation requests. Please try again later.'));
            return $this->_redirect('*/*/index');
        }

        // Honeypot check
        if ($helper->isHoneypotEnabled()) {
            $honeypot = $this->getRequest()->getPost('revocation_confirm');
            if ($honeypot !== null && $honeypot !== '') {
                // Bot detected – silently redirect to success to avoid enumeration
                Mage::log('Revocation honeypot triggered from IP ' . $ip, Zend_Log::WARN, B3it_Revocation_Helper_Data::LOG_FILE);
                return $this->_redirect('*/*/success');
            }
        }

        // CAPTCHA check (Mage_Captcha, when enabled and form is configured)
        if (Mage::helper('core')->isModuleEnabled('Mage_Captcha')) {
            $formId = 'b3it_revocation';

            if (Mage::helper('core')->isModuleEnabled('Egovs_Captcha')) {
                /** @noinspection PhpPossiblePolymorphicInvocationInspection */
                $captchaModel = Mage::helper('egovscaptcha')->getCaptcha($formId);
            } else {
                $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
            }

            if ($captchaModel->isRequired()) {
                $captchaString = null;
                if ($captchaModel instanceof Mage_Captcha_Model_Zend) {
                    $captchaData = $this->getRequest()->getPost(Mage_Captcha_Helper_Data::INPUT_NAME_FIELD_VALUE);
                    if (!isset($captchaData[$formId])) {
                        $session->addError($this->__('Incorrect CAPTCHA. Please try again.'));
                        return $this->_redirect('*/*/index');
                    }
                    $captchaString = $captchaData[$formId];
                } else if ($captchaModel instanceof Egovs_Captcha_Model_Abstract) {
                    $captchaString = $captchaModel->getRequiredPostFields($this);
                }

                if (!$captchaModel->isCorrect($captchaString)) {
                    $session->addError($this->__('Incorrect CAPTCHA. Please try again.'));
                    return $this->_redirect('*/*/index');
                }
            }
        }

        $incrementId   = trim($this->getRequest()->getPost('increment_id', ''));
        $customerName  = trim($this->getRequest()->getPost('customer_name', ''));
        $customerEmail = trim($this->getRequest()->getPost('customer_email', ''));
        $customerZip   = trim($this->getRequest()->getPost('customer_zip', ''));
        $itemIds       = $this->getRequest()->getPost('item_ids', []);
        $itemQtys      = $this->getRequest()->getPost('item_qty', []);

        // Validate required fields
        $errors = [];
        if (empty($incrementId)) {
            $errors[] = $this->__('Please enter your order number.');
        }
        if (empty($customerEmail) || !Zend_Validate::is($customerEmail, 'EmailAddress')) {
            $errors[] = $this->__('Please enter a valid email address.');
        }
        if (empty($customerZip)) {
            $errors[] = $this->__('Please enter your ZIP code.');
        }

        if ($errors) {
            foreach ($errors as $error) {
                $session->addError($error);
            }
            return $this->_redirect('*/*/index');
        }

        // Verify order exists and ZIP + email match
        /** @var Mage_Sales_Model_Order $order */
        $order = Mage::getModel('sales/order')->loadByIncrementId($incrementId);
        if (!$order->getId()) {
            // Generic error to prevent order enumeration
            $session->addError($this->__('The order details provided could not be verified.'));
            return $this->_redirect('*/*/index');
        }

        $billingAddress = $order->getBillingAddress();
        $orderZip       = $billingAddress ? strtoupper(preg_replace('/\s+/', '', $billingAddress->getPostcode())) : '';
        $inputZip       = strtoupper(preg_replace('/\s+/', '', $customerZip));
        $orderEmail     = strtolower($order->getCustomerEmail());
        $inputEmail     = strtolower($customerEmail);

        if ($orderEmail !== $inputEmail || $orderZip !== $inputZip) {
            $session->addError($this->__('The order details provided could not be verified.'));
            return $this->_redirect('*/*/index');
        }

        // Check order status and revocation deadline
        $blockReason = $helper->getRevocationBlockReason($order);
        if ($blockReason !== null) {
            $session->addError($blockReason);
            return $this->_redirect('*/*/index');
        }

        // Collect item IDs and product data
        $itemIdsInt   = is_array($itemIds) ? array_map('intval', array_filter($itemIds)) : [];
        $itemIdsStr   = implode(',', $itemIdsInt);
        $itemQtysNorm = [];
        if (is_array($itemQtys)) {
            foreach ($itemQtys as $k => $v) {
                $itemQtysNorm[(int) $k] = max(1, (int) $v);
            }
        }
        $itemData = [];

        /** @var Mage_Sales_Model_Order_Item $item */
        foreach ($order->getAllVisibleItems() as $item) {
            $itemId = (int) $item->getId();
            if (empty($itemIdsInt) || in_array($itemId, $itemIdsInt, true)) {
                $maxQty    = (int) $item->getQtyOrdered();
                $qtyRevoke = isset($itemQtysNorm[$itemId])
                    ? min($itemQtysNorm[$itemId], $maxQty)
                    : $maxQty;
                $itemData[] = [
                    'order_item_id' => $itemId,
                    'product_id'    => (int) $item->getProductId(),
                    'sku'           => $item->getSku(),
                    'name'          => $item->getName(),
                    'qty'           => $maxQty,
                    'qty_revoke'    => $qtyRevoke,
                ];
            }
        }

        /** @var B3it_Revocation_Model_Revocation $revocation */
        $revocation = Mage::getModel('b3it_revocation/revocation');
        $revocation->setIncrementId($incrementId)
            ->setOrderId($order->getId())
            ->setCustomerName($customerName ?: null)
            ->setCustomerEmail($customerEmail)
            ->setCustomerZip($customerZip)
            ->setItemIds($itemIdsStr)
            ->setItemDescriptions(Mage::helper('core')->jsonEncode($itemData))
            ->setStatus(B3it_Revocation_Model_Revocation::STATUS_NEW)
            ->setIpAddress($ip)
            ->setStoreId(Mage::app()->getStore()->getId());

        try {
            $revocation->save();
            $helper->sendConfirmationEmail($revocation);
            $helper->sendNotificationEmail($revocation);
        } catch (Throwable $e) {
            Mage::logException($e);
            $session->addError($this->__('An error occurred while processing your revocation. Please try again later.'));
            return $this->_redirect('*/*/index');
        }

        return $this->_redirect('*/*/success');
    }

    public function successAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }
}
