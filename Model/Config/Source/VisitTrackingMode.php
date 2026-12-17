<?php

namespace Kiliba\Connector\Model\Config\Source;

use Kiliba\Connector\Model\VisitTracking;
use Magento\Framework\Data\OptionSourceInterface;

class VisitTrackingMode implements OptionSourceInterface
{
    public function toOptionArray()
    {
        return [
            ['value' => VisitTracking::LEGACY, 'label' => __('Active without filtering')],
            ['value' => VisitTracking::DISABLED, 'label' => __('Disabled')],
            ['value' => VisitTracking::AXEPTIO, 'label' => __('Axeptio')],
        ];
    }
}
