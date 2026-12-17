<?php
/*
 * Copyright © Kiliba. All rights reserved.
 */

namespace Kiliba\Connector\Controller\Record;

use Magento\Framework\App\Action\Context;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Customer\Model\Session;
use Kiliba\Connector\Model\Import\Visit as ImportVisit;
use Kiliba\Connector\Helper\CookieHelper;
use Kiliba\Connector\Model\VisitTracking;

class Visit extends \Magento\Framework\App\Action\Action
{

    /**
     * @var FormKeyValidator
     */
    protected $_formKeyValidator;

    /**
     * @var ImportVisit
     */
    protected $_visitImportModel;

    /**
     * @var SerializerInterface
     */
    protected $_serializer;

    /**
     * @var Session
     */
    protected $_customer;

    /**
     * @var CookieHelper
     */
    protected $_cookieHelper;
    private $visitTracking;

    public function __construct(
        Context $context,
        FormKeyValidator $formKeyValidator,
        ImportVisit $visitImportModel,
        SerializerInterface $serializer,
        Session $customer,
        CookieHelper $cookieHelper,
        VisitTracking $visitTracking
    ) {
        parent::__construct($context);
        $this->_formKeyValidator = $formKeyValidator;
        $this->_visitImportModel = $visitImportModel;
        $this->_serializer = $serializer;
        $this->_customer = $customer;
        $this->_cookieHelper = $cookieHelper;
        $this->visitTracking = $visitTracking;
    }

    public function execute()
    {
        if (!$this->getRequest()->isPost()
            || !$this->_formKeyValidator->validate($this->getRequest())) {
            return;
        }

        if(!$this->_customer->isLoggedIn() && empty($this->_cookieHelper->getKilibaCustomerKeyCookie())) {
            return;
        }

        $data = [
            "url" => $this->_request->getParam("url"),
            "id_customer" => $this->_customer->getId(),
            "date" => date('Y-m-d H:i:s'),
            "id_product" => $this->_request->getParam("productId"),
            "id_category" => $this->_request->getParam("categoryId")
        ];

        $jsonData = $this->_serializer->serialize($data);
        $this->_visitImportModel->recordVisit($jsonData, $this->visitTracking->getStoreId());
    }
}
