<?php
/*
 * Copyright © Kiliba. All rights reserved.
 */

namespace Kiliba\Connector\Controller\Record;

use Kiliba\Connector\Helper\CookieHelper;
use Kiliba\Connector\Model\VisitTracking;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;

class Consent extends Action
{
    private $jsonFactory;
    private $formKeyValidator;
    private $tracking;
    private $identityCookie;
    private $customerSession;
    private $checkoutSession;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        Validator $formKeyValidator,
        VisitTracking $tracking,
        CookieHelper $identityCookie,
        CustomerSession $customerSession,
        CheckoutSession $checkoutSession
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->formKeyValidator = $formKeyValidator;
        $this->tracking = $tracking;
        $this->identityCookie = $identityCookie;
        $this->customerSession = $customerSession;
        $this->checkoutSession = $checkoutSession;
    }

    public function execute()
    {
        $result = $this->jsonFactory->create()->setHeader('Cache-Control', 'no-store', true);
        $request = $this->getRequest();
        if (!$request->isPost() || !$this->formKeyValidator->validate($request)) {
            return $result->setHttpResponseCode(403)->setData(['accepted' => false]);
        }

        $vendor = $this->tracking->getAxeptioVendor();
        $choice = $request->getParam('choice');
        if ($vendor === null || $vendor !== $request->getParam('vendor')
            || !in_array($choice, ['accepted', 'refused'], true)) {
            return $result->setHttpResponseCode(400)->setData(['accepted' => false]);
        }

        if ($choice === 'refused') {
            $this->tracking->forgetConsent();
            $this->identityCookie->deleteVisitTrackingCookies();
            return $result->setData(['accepted' => false]);
        }
        if (!$this->tracking->rememberConsent()) {
            return $result->setHttpResponseCode(503)->setData(['accepted' => false]);
        }

        // A visitor can accept after logging in or entering an email during checkout.
        $email = $this->getKnownEmail();
        $existingKey = $this->identityCookie->getKilibaCustomerKeyCookie();
        if ($email && (!$existingKey || $this->identityCookie->getCustomerEmailViaKilibaCustomerKey($existingKey) !== $email)) {
            $this->identityCookie->setKilibaCustomerKeyCookie($email);
        }
        return $result->setData(['accepted' => true]);
    }

    private function getKnownEmail()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getCustomer()->getEmail();
        }
        if (!$this->checkoutSession->getQuoteId()) {
            return null;
        }
        $quote = $this->checkoutSession->getQuote();
        if ($quote->getCustomerEmail()) {
            return $quote->getCustomerEmail();
        }
        $key = $quote->getKilibaCustomerKey();
        return $key ? $this->identityCookie->getCustomerEmailViaKilibaCustomerKey($key) : null;
    }
}
