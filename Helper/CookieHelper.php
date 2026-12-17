<?php
/*
 * Copyright © Kiliba. All rights reserved.
 */

namespace Kiliba\Connector\Helper;

use Kiliba\Connector\Model\VisitTracking;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

class CookieHelper extends \Magento\Framework\App\Helper\AbstractHelper
{

    const KILIBA_CUSTOMER_KEY_COOKIE = "ki_cus";
    const KILIBA_RECENT_VISITS_COOKIE = "kiliba_recent";

    /**
     * @var KilibaLogger
     */
    protected $_kilibaLogger;

    /**
     * @var CookieMetadataFactory
     */
    protected $_cookieMetadataFactory;

    /**
     * @var CookieManagerInterface
     */
    protected $_cookieManager;
    private $visitTracking;

    /**
     * @param KilibaLogger $kilibaLogger
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param VisitTracking $visitTracking
     * @param CookieManagerInterface $cookieManager
     */
    public function __construct(
        KilibaLogger $kilibaLogger,
        CookieMetadataFactory $cookieMetadataFactory,
        VisitTracking $visitTracking,
        ?CookieManagerInterface $cookieManager = null
    ) {
        $this->_kilibaLogger = $kilibaLogger;
        $this->_cookieMetadataFactory = $cookieMetadataFactory;
        $this->_cookieManager = $cookieManager ?: ObjectManager::getInstance()->get(CookieManagerInterface::class);
        $this->visitTracking = $visitTracking;
    }

    /**
     * Read cookie to get Kiliba Customer Key
     */
    public function getKilibaCustomerKeyCookie($storeId = null) {
        return $this->visitTracking->allowsTracking($storeId)
            ? $this->_cookieManager->getCookie(self::KILIBA_CUSTOMER_KEY_COOKIE)
            : null;
    }

    public function getRecentVisitsCookie($storeId)
    {
        return $this->visitTracking->allowsVisitReplay($storeId)
            ? $this->_cookieManager->getCookie(self::KILIBA_RECENT_VISITS_COOKIE)
            : null;
    }

    /**
     * Read email from Kiliba Customer Key
     * @param string $customer_key
     */
    public function getCustomerEmailViaKilibaCustomerKey($customer_key) {
        $value = json_decode(base64_decode((string) $customer_key, true) ?: '', true);
        return isset($value['email']) && is_string($value['email']) ? $value['email'] : '';
    }

    /**
     * Write customer data to Kiliba Customer Key
     * @param string $customer_email
     */
    public function setKilibaCustomerKeyCookie($customer_email) {
        $ki_cus = base64_encode(json_encode(array("email" => $customer_email)));

        // Checkout still associates a directly supplied email with its quote.
        if (!$this->visitTracking->allowsTracking()) {
            return $ki_cus;
        }

        $cookieMetadata = $this->_cookieMetadataFactory
            ->createPublicCookieMetadata()
            ->setDuration(3600 * 24 * 365)
            ->setPath("/");

        if(method_exists($cookieMetadata, "setSameSite")) {
            $cookieMetadata->setSameSite("Strict");
        }

        $this->_cookieManager->setPublicCookie(self::KILIBA_CUSTOMER_KEY_COOKIE, $ki_cus, $cookieMetadata);

        return $ki_cus;
    }

    public function deleteVisitTrackingCookies()
    {
        foreach ([self::KILIBA_CUSTOMER_KEY_COOKIE, self::KILIBA_RECENT_VISITS_COOKIE] as $name) {
            if ($this->_cookieManager->getCookie($name) !== null) {
                $this->_cookieManager->deleteCookie($name, $this->_cookieMetadataFactory->createCookieMetadata()->setPath('/'));
            }
        }
    }
}
