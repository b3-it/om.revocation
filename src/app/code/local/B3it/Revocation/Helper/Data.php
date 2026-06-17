<?php

class B3it_Revocation_Helper_Data extends Mage_Core_Helper_Abstract
{
    const LOG_FILE = 'b3it_revocation.log';
    const XML_PATH_ENABLED           = 'b3it_revocation/general/enabled';
    const XML_PATH_ENABLE_HONEYPOT   = 'b3it_revocation/general/enable_honeypot';
    const XML_PATH_RATE_LIMIT        = 'b3it_revocation/general/rate_limit';
    const XML_PATH_RATE_LIMIT_WINDOW = 'b3it_revocation/general/rate_limit_window';
    const XML_PATH_SENDER_IDENTITY   = 'b3it_revocation/general/sender_email_identity';
    const XML_PATH_CONFIRM_TEMPLATE  = 'b3it_revocation/general/confirmation_template';
    const XML_PATH_CONFIRM_TEXT      = 'b3it_revocation/general/confirmation_text';
    const XML_PATH_REVOCATION_DAYS   = 'b3it_revocation/general/revocation_days';
    const XML_PATH_NOTIFY_ENABLED    = 'b3it_revocation/notification/enabled';
    const XML_PATH_NOTIFY_EMAIL      = 'b3it_revocation/notification/recipient_email';
    const XML_PATH_NOTIFY_NAME       = 'b3it_revocation/notification/recipient_name';
    const XML_PATH_NOTIFY_TEMPLATE   = 'b3it_revocation/notification/template';

    public function isEnabled($store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED, $store);
    }

    public function isHoneypotEnabled($store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLE_HONEYPOT, $store);
    }

    public function getRateLimit($store = null): int
    {
        return (int) Mage::getStoreConfig(self::XML_PATH_RATE_LIMIT, $store);
    }

    public function getRateLimitWindow($store = null): int
    {
        return (int) Mage::getStoreConfig(self::XML_PATH_RATE_LIMIT_WINDOW, $store);
    }

    public function getSenderIdentity($store = null): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_SENDER_IDENTITY, $store);
    }

    public function getConfirmationTemplate($store = null): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_CONFIRM_TEMPLATE, $store);
    }

    public function getConfirmationText($store = null): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_CONFIRM_TEXT, $store);
    }

    public function getRevocationDays($store = null): int
    {
        return max(1, (int) Mage::getStoreConfig(self::XML_PATH_REVOCATION_DAYS, $store));
    }

    public function isNotificationEnabled($store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_NOTIFY_ENABLED, $store);
    }

    public function getNotificationRecipientEmail($store = null): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_NOTIFY_EMAIL, $store);
    }

    public function getNotificationRecipientName($store = null): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_NOTIFY_NAME, $store);
    }

    public function getNotificationTemplate($store = null): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_NOTIFY_TEMPLATE, $store);
    }

    /**
     * Check whether an order is still within the revocation period and has a revocable status.
     * Returns null if allowed, or a translated error message string if not.
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public function getRevocationBlockReason(Mage_Sales_Model_Order $order, $store = null): ?string
    {
        $blockedStatuses = [
            Mage_Sales_Model_Order::STATE_CANCELED,
            Mage_Sales_Model_Order::STATE_CLOSED,
        ];
        if (in_array($order->getState(), $blockedStatuses, true)) {
            return $this->__(
                'A revocation is not possible for cancelled or closed orders.'
            );
        }

        $billing = $order->getBillingAddress();
        if ($billing) {
            $company = trim((string) $billing->getCompany());
            $vatId   = trim((string) $billing->getVatId());
            if ($company !== '' || $vatId !== '') {
                return $this->__('Revocation is not available for business customers.');
            }
        }

        $days     = $this->getRevocationDays($store);
        $refDate  = $this->_getRevocationReferenceDate($order);
        $deadline = strtotime('+' . $days . ' days', $refDate);

        if (time() > $deadline) {
            $deadlineStr = Mage::helper('core')->formatDate(
                date('Y-m-d H:i:s', $deadline),
                'medium'
            );
            return $this->__(
                'The revocation period of %d days has expired (deadline: %s).',
                $days,
                $deadlineStr
            );
        }

        return null;
    }

    protected function _getRevocationReferenceDate(Mage_Sales_Model_Order $order): int
    {
        // Virtual orders have no shipment — use order date
        if ($order->getIsVirtual()) {
            return strtotime($order->getCreatedAt());
        }

        // Use date of last shipment if available
        $shipments = $order->getShipmentsCollection();
        $latest    = null;
        foreach ($shipments as $shipment) {
            $ts = strtotime($shipment->getCreatedAt());
            if ($latest === null || $ts > $latest) {
                $latest = $ts;
            }
        }

        return $latest ?? strtotime($order->getCreatedAt());
    }

    /**
     * Check whether IP has exceeded the rate limit.
     * @throws Mage_Core_Exception
     */
    public function isRateLimited(string $ip): bool
    {
        $limit  = $this->getRateLimit();
        $window = $this->getRateLimitWindow();
        if ($limit <= 0) {
            return false;
        }

        $since = date('Y-m-d H:i:s', time() - $window);
        /** @var B3it_Revocation_Model_Resource_Revocation_Collection $collection */
        $collection = Mage::getModel('b3it_revocation/revocation')->getCollection();
        $collection->addFieldToFilter('ip_address', $ip)
            ->addFieldToFilter('created_at', ['gteq' => $since]);

        return $collection->getSize() >= $limit;
    }

    /**
     * Send confirmation e-mail to the customer.
     * @throws Mage_Core_Model_Store_Exception
     * @throws Mage_Core_Exception
     */
    public function sendConfirmationEmail(B3it_Revocation_Model_Revocation $revocation): void
    {
        $store    = Mage::app()->getStore($revocation->getStoreId());
        $template = $this->getConfirmationTemplate($store->getId());
        $sender   = $this->getSenderIdentity($store->getId());

        $templateVars = [
            'revocation'        => $revocation,
            'increment_id'      => $revocation->getIncrementId(),
            'customer_name'     => $revocation->getCustomerName(),
            'created_at'        => Mage::helper('core')->formatDate($revocation->getCreatedAt(), 'long', true),
            'confirmation_text' => $this->getConfirmationText($store->getId()),
            'store'             => $store,
            'store_name'        => $store->getName(),
        ];

        /** @var Mage_Core_Model_Email_Template $mailer */
        $mailer = Mage::getModel('core/email_template');
        $mailer->setDesignConfig(['area' => 'frontend', 'store' => $store->getId()]);
        $mailer->sendTransactional(
            $template,
            $sender,
            $revocation->getCustomerEmail(),
            null,
            $templateVars,
            $store->getId()
        );

        $revocation->saveColumn('confirmation_sent_at', Mage::getSingleton('core/date')->gmtDate());
    }

    /**
     * Send internal notification e-mail to the configured backend recipient.
     * @throws Mage_Core_Model_Store_Exception
     * @throws Mage_Core_Exception
     */
    public function sendNotificationEmail(B3it_Revocation_Model_Revocation $revocation): void
    {
        $store = Mage::app()->getStore($revocation->getStoreId());
        if (!$this->isNotificationEnabled($store->getId())) {
            return;
        }

        $recipientEmail = $this->getNotificationRecipientEmail($store->getId());
        if (empty($recipientEmail)) {
            Mage::log('Revocation notification skipped: no recipient e-mail configured.', Zend_Log::WARN, self::LOG_FILE);
            return;
        }

        $template      = $this->getNotificationTemplate($store->getId());
        $sender        = $this->getSenderIdentity($store->getId());
        $recipientName = $this->getNotificationRecipientName($store->getId()) ?: $recipientEmail;

        $templateVars = [
            'revocation'     => $revocation,
            'increment_id'   => $revocation->getIncrementId(),
            'customer_name'  => $revocation->getCustomerName(),
            'created_at'     => Mage::helper('core')->formatDate($revocation->getCreatedAt(), 'long', true),
            'customer_email' => $revocation->getCustomerEmail(),
            'customer_zip'   => $revocation->getCustomerZip(),
            'item_ids'       => $revocation->getItemIds(),
            'ip_address'     => $revocation->getIpAddress(),
            'store'          => $store,
            'store_name'     => $store->getName(),
        ];

        /** @var Mage_Core_Model_Email_Template $mailer */
        $mailer = Mage::getModel('core/email_template');
        $mailer->setDesignConfig(['area' => 'frontend', 'store' => $store->getId()]);
        $mailer->sendTransactional(
            $template,
            $sender,
            $recipientEmail,
            $recipientName,
            $templateVars,
            $store->getId()
        );

        $revocation->saveColumn('notification_sent_at', Mage::getSingleton('core/date')->gmtDate());
    }
}
