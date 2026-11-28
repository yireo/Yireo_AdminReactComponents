<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Unit\Model;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Api\WebsiteRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\AdminReactComponents\Model\CustomerData;

class CustomerDataTest extends TestCase
{
    private GroupRepositoryInterface&MockObject $groupRepository;
    private WebsiteRepositoryInterface&MockObject $websiteRepository;

    protected function setUp(): void
    {
        $this->groupRepository = $this->createMock(GroupRepositoryInterface::class);
        $this->websiteRepository = $this->createMock(WebsiteRepositoryInterface::class);
    }

    public function testGetReturnsAllCustomerFields(): void
    {
        $this->groupRepository->method('getById')->with(1)->willReturn($this->getGroup('General'));
        $this->websiteRepository->method('getById')->with(1)->willReturn($this->getWebsite('Main Website'));

        $customer = $this->getCustomer('John', 'F.', 'Doe');

        $this->assertSame([
            'id' => '42',
            'label' => 'John F. Doe (john@example.com)',
            'name' => 'John F. Doe',
            'email' => 'john@example.com',
            'group_id' => '1',
            'group_label' => 'General',
            'website_id' => '1',
            'website_label' => 'Main Website',
        ], $this->getCustomerData()->get($customer));
    }

    /**
     * @dataProvider getNameProvider
     */
    public function testNameSkipsEmptyParts(?string $firstname, ?string $middlename, ?string $lastname, string $name): void
    {
        $this->groupRepository->method('getById')->willReturn($this->getGroup('General'));
        $this->websiteRepository->method('getById')->willReturn($this->getWebsite('Main Website'));

        $data = $this->getCustomerData()->get($this->getCustomer($firstname, $middlename, $lastname));

        $this->assertSame($name, $data['name']);
        $this->assertSame($name . ' (john@example.com)', $data['label']);
    }

    public static function getNameProvider(): array
    {
        return [
            ['John', null, 'Doe', 'John Doe'],
            ['John', '', 'Doe', 'John Doe'],
            ['John', null, null, 'John'],
            [null, null, 'Doe', 'Doe'],
        ];
    }

    public function testMissingGroupAndWebsiteGiveEmptyLabels(): void
    {
        $this->groupRepository->method('getById')->willThrowException(new NoSuchEntityException(__('No group')));
        $this->websiteRepository->method('getById')->willThrowException(new NoSuchEntityException(__('No website')));

        $data = $this->getCustomerData()->get($this->getCustomer('John', null, 'Doe'));

        $this->assertSame('', $data['group_label']);
        $this->assertSame('', $data['website_label']);
        $this->assertSame('1', $data['group_id']);
        $this->assertSame('1', $data['website_id']);
    }

    private function getCustomerData(): CustomerData
    {
        return new CustomerData($this->groupRepository, $this->websiteRepository);
    }

    private function getCustomer(?string $firstname, ?string $middlename, ?string $lastname): CustomerInterface
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn('42');
        $customer->method('getEmail')->willReturn('john@example.com');
        $customer->method('getFirstname')->willReturn($firstname);
        $customer->method('getMiddlename')->willReturn($middlename);
        $customer->method('getLastname')->willReturn($lastname);
        $customer->method('getGroupId')->willReturn('1');
        $customer->method('getWebsiteId')->willReturn('1');

        return $customer;
    }

    private function getGroup(string $code): GroupInterface
    {
        $group = $this->createMock(GroupInterface::class);
        $group->method('getCode')->willReturn($code);

        return $group;
    }

    private function getWebsite(string $name): WebsiteInterface
    {
        $website = $this->createMock(WebsiteInterface::class);
        $website->method('getName')->willReturn($name);

        return $website;
    }
}
