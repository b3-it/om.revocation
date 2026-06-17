<?php /** @noinspection PhpUnused */

class B3it_Revocation_Adminhtml_RevocationController extends Mage_Adminhtml_Controller_Action
{
    protected function _isAllowed(): bool
    {
        return Mage::getSingleton('admin/session')->isAllowed('sales/b3it_revocation');
    }

    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_setActiveMenu('sales/b3it_revocation');
        $this->_addBreadcrumb(
            Mage::helper('b3it_revocation')->__('Revocations'),
            Mage::helper('b3it_revocation')->__('Revocations')
        );
        $this->renderLayout();
    }

    /**
     * @throws Mage_Core_Exception
     */
    public function viewAction()
    {
        $id = (int) $this->getRequest()->getParam('id');
        /** @var B3it_Revocation_Model_Revocation $revocation */
        $revocation = Mage::getModel('b3it_revocation/revocation')->load($id);

        if (!$revocation->getId()) {
            $this->_getSession()->addError(Mage::helper('b3it_revocation')->__('Revocation not found.'));
            return $this->_redirect('*/*/index');
        }

        Mage::register('current_revocation', $revocation);

        $this->loadLayout();
        $this->_setActiveMenu('sales/b3it_revocation');
        $this->renderLayout();
        return $this;
    }

    public function saveStatusAction(): self
    {
        $id     = (int) $this->getRequest()->getParam('id');
        $status = $this->getRequest()->getPost('status');

        /** @var B3it_Revocation_Model_Revocation $revocation */
        $revocation = Mage::getModel('b3it_revocation/revocation')->load($id);
        if (!$revocation->getId()) {
            $this->_getSession()->addError(Mage::helper('b3it_revocation')->__('Revocation not found.'));
            return $this->_redirect('*/*/index');
        }

        $allowed = array_keys(B3it_Revocation_Model_Revocation::getStatuses());
        if (!in_array($status, $allowed, true)) {
            $this->_getSession()->addError(Mage::helper('b3it_revocation')->__('Invalid status.'));
            return $this->_redirect('*/*/view', ['id' => $id]);
        }

        try {
            $revocation->setStatus($status)->save();
            $this->_getSession()->addSuccess(Mage::helper('b3it_revocation')->__('Status has been updated.'));
        } catch (Throwable $e) {
            Mage::logException($e);
            $this->_getSession()->addError(Mage::helper('b3it_revocation')->__('Error saving status.'));
        }

        return $this->_redirect('*/*/view', ['id' => $id]);
    }
}
