<?php

namespace Kiliba\Connector\Model\Config\Backend;

use Kiliba\Connector\Model\VisitTracking;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class AxeptioVendor extends Value
{
    public function beforeSave()
    {
        $vendor = trim((string) $this->getValue());
        if ($vendor !== '' && !VisitTracking::isValidVendor($vendor)) {
            throw new LocalizedException(__('Enter a valid Axeptio service identifier.'));
        }
        $this->setValue($vendor);
        return parent::beforeSave();
    }
}
