<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdminReactComponents\Model\CustomerData;

class CustomerDataTest extends TestCase
{
    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testGetWithRealRepositories(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $customer = $objectManager->get(CustomerRepositoryInterface::class)->get('customer@example.com');

        $data = $objectManager->get(CustomerData::class)->get($customer);

        $this->assertSame('customer@example.com', $data['email']);
        $this->assertSame('General', $data['group_label']);
        $this->assertSame('Main Website', $data['website_label']);
        $this->assertSame($data['name'] . ' (customer@example.com)', $data['label']);
        $this->assertStringContainsString((string)$customer->getFirstname(), $data['name']);
        $this->assertStringContainsString((string)$customer->getLastname(), $data['name']);
    }

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testUnknownGroupAndWebsiteGiveEmptyLabels(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $customer = $objectManager->get(CustomerRepositoryInterface::class)->get('customer@example.com');
        $customer->setGroupId(999999);
        $customer->setWebsiteId(999999);

        $data = $objectManager->get(CustomerData::class)->get($customer);

        $this->assertSame('', $data['group_label']);
        $this->assertSame('', $data['website_label']);
    }
}
