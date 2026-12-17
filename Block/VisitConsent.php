<?php
/*
 * Copyright © Kiliba. All rights reserved.
 */

namespace Kiliba\Connector\Block;

use Kiliba\Connector\Model\VisitTracking;
use Magento\Framework\View\Element\Template;

class VisitConsent extends Template
{
    private $visitTracking;

    public function __construct(Template\Context $context, VisitTracking $visitTracking, array $data = [])
    {
        parent::__construct($context, $data);
        $this->visitTracking = $visitTracking;
    }

    public function allowsVisitReplay()
    {
        return $this->visitTracking->allowsVisitReplay();
    }

    public function getConsentConfiguration()
    {
        $vendor = $this->visitTracking->getAxeptioVendor();
        if ($vendor === null) {
            return null;
        }
        return [
            'vendor' => $vendor,
            'consentUrl' => $this->getUrl('kilibam2/record/consent', ['_nosid' => true]),
            'visitUrl' => $this->getUrl('kilibam2/record/visit', ['_nosid' => true]),
        ];
    }
}
