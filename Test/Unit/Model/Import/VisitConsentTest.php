<?php

namespace Kiliba\Connector\Test\Unit\Model\Import;

use Kiliba\Connector\Api\Data\VisitInterfaceFactory;
use Kiliba\Connector\Api\VisitRepositoryInterface;
use Kiliba\Connector\Helper\ConfigHelper;
use Kiliba\Connector\Helper\CookieHelper;
use Kiliba\Connector\Helper\FormatterHelper;
use Kiliba\Connector\Helper\KilibaCaller;
use Kiliba\Connector\Helper\KilibaLogger;
use Kiliba\Connector\Model\Import\Visit;
use Kiliba\Connector\Model\VisitTracking;
use Magento\Customer\Model\ResourceModel\CustomerRepository;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\TestCase;

class VisitConsentTest extends TestCase
{
    public function testSharedWriteAppliesTheModeOfTheDestinationStore()
    {
        $tracking = $this->createMock(VisitTracking::class);
        $tracking->expects($this->once())->method('allowsTracking')->with(42)->willReturn(false);
        $repository = $this->createMock(VisitRepositoryInterface::class);
        $repository->expects($this->never())->method('save');

        $visit = $this->createImporter($tracking, $repository, $this->createMock(SerializerInterface::class));
        $visit->recordVisit('{"id_customer":"123","id_product":"456"}', 42);
    }

    public function testHistoricalReplayRequiresTheLegacyModeEvenWithCurrentConsent()
    {
        $tracking = $this->createMock(VisitTracking::class);
        $tracking->method('allowsTracking')->with(42)->willReturn(true);
        $tracking->expects($this->once())->method('allowsVisitReplay')->with(42)->willReturn(false);
        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->expects($this->never())->method('unserialize');
        $repository = $this->createMock(VisitRepositoryInterface::class);
        $repository->expects($this->never())->method('save');

        $visit = $this->createImporter($tracking, $repository, $serializer);
        $visit->addPreviousVisits('{"demo":{"product_id":"456","added_at":1700000000}}', 123, 42);
    }

    private function createImporter(VisitTracking $tracking, VisitRepositoryInterface $repository, SerializerInterface $serializer)
    {
        $config = $this->createMock(ConfigHelper::class);
        $config->expects($this->never())->method('getStoreById');

        return new Visit(
            $config,
            $this->createMock(FormatterHelper::class),
            $this->createMock(KilibaCaller::class),
            $this->createMock(KilibaLogger::class),
            $serializer,
            $this->createMock(SearchCriteriaBuilder::class),
            $this->createMock(ResourceConnection::class),
            $this->createMock(VisitInterfaceFactory::class),
            $repository,
            $this->createMock(CookieHelper::class),
            $this->createMock(CustomerRepository::class),
            $tracking
        );
    }
}
