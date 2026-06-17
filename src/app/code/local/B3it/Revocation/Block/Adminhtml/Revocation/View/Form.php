<?php /** @noinspection PhpUnused */

class B3it_Revocation_Block_Adminhtml_Revocation_View_Form extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * @throws Zend_Json_Exception
     */
    protected function _prepareForm(): self
    {
        /** @var B3it_Revocation_Model_Revocation $revocation */
        $revocation = Mage::registry('current_revocation');
        $helper     = Mage::helper('b3it_revocation');

        $form = new Varien_Data_Form([
            'id'     => 'edit_form',
            'action' => $this->getUrl('*/*/saveStatus', ['id' => $revocation->getId()]),
            'method' => 'post',
        ]);
        $form->setUseContainer(true);

        $fieldset = $form->addFieldset('base_fieldset', ['legend' => $helper->__('Revocation Details')]);

        $fieldset->addField('revocation_id', 'note', [
            'label' => $helper->__('ID'),
            'text'  => $revocation->getId(),
        ]);
        $fieldset->addField('increment_id', 'note', [
            'label' => $helper->__('Order Number'),
            'text'  => $this->escapeHtml($revocation->getIncrementId()),
        ]);
        $fieldset->addField('customer_name', 'note', [
            'label' => $helper->__('Name'),
            'text'  => $this->escapeHtml($revocation->getCustomerName() ?: '–'),
        ]);
        $fieldset->addField('customer_email', 'note', [
            'label' => $helper->__('Email'),
            'text'  => $this->escapeHtml($revocation->getCustomerEmail()),
        ]);
        $fieldset->addField('customer_zip', 'note', [
            'label' => $helper->__('ZIP Code'),
            'text'  => $this->escapeHtml($revocation->getCustomerZip()),
        ]);
        $fieldset->addField('item_ids', 'note', [
            'label' => $helper->__('Item IDs'),
            'text'  => $this->escapeHtml($revocation->getItemIds() ?: $helper->__('(entire order)')),
        ]);
        $fieldset->addField('item_descriptions', 'note', [
            'label' => $helper->__('Product Information'),
            'text'  => $this->_formatItemDescriptions($revocation->getItemDescriptions()),
        ]);
        $fieldset->addField('status', 'select', [
            'label'  => $helper->__('Status'),
            'name'   => 'status',
            'values' => Mage::getModel('b3it_revocation/system_config_source_status')->toOptionArray(),
        ]);
        $fieldset->addField('ip_address', 'note', [
            'label' => $helper->__('IP Address'),
            'text'  => $this->escapeHtml($revocation->getIpAddress()),
        ]);
        $fieldset->addField('created_at', 'note', [
            'label' => $helper->__('Received at'),
            'text'  => Mage::helper('core')->formatDate($revocation->getCreatedAt(), 'long', true),
        ]);
        $fieldset->addField('confirmation_sent_at', 'note', [
            'label' => $helper->__('Customer confirmation sent at'),
            'text'  => $revocation->getConfirmationSentAt()
                ? Mage::helper('core')->formatDate($revocation->getConfirmationSentAt(), 'long', true)
                : $helper->__('–'),
        ]);
        $fieldset->addField('notification_sent_at', 'note', [
            'label' => $helper->__('Internal notification sent at'),
            'text'  => $revocation->getNotificationSentAt()
                ? Mage::helper('core')->formatDate($revocation->getNotificationSentAt(), 'long', true)
                : $helper->__('–'),
        ]);

        $form->setValues($revocation->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * @throws Zend_Json_Exception
     */
    protected function _formatItemDescriptions(?string $json): string
    {
        if (empty($json)) {
            return Mage::helper('b3it_revocation')->__('–');
        }
        $items = Mage::helper('core')->jsonDecode($json);
        if (!is_array($items)) {
            return $this->escapeHtml($json);
        }

        $rows = '<table cellpadding="2" cellspacing="0" style="border-collapse:collapse;width:100%">';
        $rows .= '<tr>'
            . '<th style="text-align:left;border-bottom:1px solid #ccc;padding:4px 8px">' . $this->__('Order Item ID') . '</th>'
            . '<th style="text-align:left;border-bottom:1px solid #ccc;padding:4px 8px">' . $this->__('Product ID') . '</th>'
            . '<th style="text-align:left;border-bottom:1px solid #ccc;padding:4px 8px">' . $this->__('SKU') . '</th>'
            . '<th style="text-align:left;border-bottom:1px solid #ccc;padding:4px 8px">' . $this->__('Product') . '</th>'
            . '<th style="text-align:right;border-bottom:1px solid #ccc;padding:4px 8px">' . $this->__('Ordered Qty') . '</th>'
            . '<th style="text-align:right;border-bottom:1px solid #ccc;padding:4px 8px">' . $this->__('Revoked Qty') . '</th>'
            . '</tr>';

        foreach ($items as $item) {
            $rows .= '<tr>'
                . '<td style="padding:4px 8px">' . (int) ($item['order_item_id'] ?? 0) . '</td>'
                . '<td style="padding:4px 8px">' . (int) ($item['product_id'] ?? 0) . '</td>'
                . '<td style="padding:4px 8px">' . $this->escapeHtml($item['sku'] ?? '') . '</td>'
                . '<td style="padding:4px 8px">' . $this->escapeHtml($item['name'] ?? '') . '</td>'
                . '<td style="padding:4px 8px;text-align:right">' . (int) ($item['qty'] ?? 0) . '</td>'
                . '<td style="padding:4px 8px;text-align:right">' . (int) ($item['qty_revoke'] ?? $item['qty'] ?? 0) . '</td>'
                . '</tr>';
        }

        return $rows . '</table>';
    }
}
