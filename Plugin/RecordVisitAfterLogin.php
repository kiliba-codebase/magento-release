<?php
/*
 * Copyright © Kiliba. All rights reserved.
 */

namespace Kiliba\Connector\Plugin;

use Kiliba\Connector\Helper\CookieHelper;
use Kiliba\Connector\Model\Import\Visit as ImportVisit;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Model\Session;

class RecordVisitAfterLogin
{
    /**
     * @var CookieHelper
     */
    protected $_cookieHelper;

    /**
     * @var ImportVisit
     */
    protected $_visitImportModel;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * @var Session
     */
    protected $_customerSession;

    public function __construct(
        CookieHelper $cookieHelper,
        ImportVisit $visitImportModel,
        StoreManagerInterface $storeManager,
        Session $customerSession
    ) {
        $this->_cookieHelper = $cookieHelper;
        $this->_visitImportModel = $visitImportModel;
        $this->_storeManager = $storeManager;
        $this->_customerSession = $customerSession;
    }

    /**
     * Associate legacy visits with the customer after a successful login.
     *
     * @param \Magento\Customer\Controller\Account\LoginPost $subject
     * @param \Magento\Framework\Controller\Result\Redirect $result
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function afterExecute(
        \Magento\Customer\Controller\Account\LoginPost $subject,
        \Magento\Framework\Controller\Result\Redirect $result
    ) {
        if (!$this->_customerSession->isLoggedIn()) {
            return $result;
        }

        $storeId = $this->_storeManager->getStore()->getId();
        $recentlyViewedProducts = $this->_cookieHelper->getRecentVisitsCookie($storeId);
        if (!empty($recentlyViewedProducts) && $recentlyViewedProducts !== "{}") {
            $customerId = $this->_customerSession->getCustomerId();
            $this->_visitImportModel->addPreviousVisits($recentlyViewedProducts, $customerId, $storeId);
        }

        return $result;
    }
}
