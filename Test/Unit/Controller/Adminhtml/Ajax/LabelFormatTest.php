<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Unit\Controller\Adminhtml\Ajax;

use InvalidArgumentException;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\AbstractLabel;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\CustomerLabel;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\CustomerSearch;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\OrderLabel;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\OrderSearch;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\ProductLabel;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\ProductSearch;
use Yireo\AdminReactComponents\Model\CustomerData;

class LabelFormatTest extends TestCase
{
    public function testProductLabel(): void
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getName')->willReturn('Simple Product');
        $product->method('getSku')->willReturn('simple');
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->method('getById')->with(3)->willReturn($product);

        $controller = $this->getController(ProductLabel::class, ['productRepository' => $productRepository]);

        $this->assertSame('Simple Product (simple)', $this->getLabel($controller));
        $this->assertSame('No product found', $this->getEmptyLabel($controller));
    }

    public function testOrderLabel(): void
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getIncrementId')->willReturn('100000001');
        $order->method('getCreatedAt')->willReturn('2026-01-01 12:00:00');
        $order->method('getCustomerEmail')->willReturn('customer@example.com');
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->with(3)->willReturn($order);

        $controller = $this->getController(OrderLabel::class, ['orderRepository' => $orderRepository]);

        $this->assertSame('100000001 (2026-01-01 12:00:00 / customer@example.com)', $this->getLabel($controller));
        $this->assertSame('No order found', $this->getEmptyLabel($controller));
    }

    public function testOrderLabelConvertsInvalidArgumentException(): void
    {
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->willThrowException(new InvalidArgumentException('Invalid'));

        $controller = $this->getController(OrderLabel::class, ['orderRepository' => $orderRepository]);

        $this->expectException(NoSuchEntityException::class);
        $this->getLabel($controller);
    }

    public function testCustomerLabel(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $customerRepository->method('getById')->with(3)->willReturn($customer);
        $customerData = $this->createMock(CustomerData::class);
        $customerData->method('get')->with($customer)->willReturn(['label' => 'John Doe (john@example.com)']);

        $controller = $this->getController(CustomerLabel::class, [
            'customerRepository' => $customerRepository,
            'customerData' => $customerData,
        ]);

        $this->assertSame('John Doe (john@example.com)', $this->getLabel($controller));
        $this->assertSame('No customer found', $this->getEmptyLabel($controller));
    }

    public function testCustomerLabelConvertsLocalizedException(): void
    {
        $customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $customerRepository->method('getById')
            ->willThrowException(new LocalizedException(__('Invalid')));

        $controller = $this->getController(CustomerLabel::class, [
            'customerRepository' => $customerRepository,
            'customerData' => $this->createMock(CustomerData::class),
        ]);

        $this->expectException(NoSuchEntityException::class);
        $this->getLabel($controller);
    }

    /**
     * @dataProvider getAdminResourceProvider
     */
    public function testAdminResource(string $className, string $expectedResource): void
    {
        $this->assertSame($expectedResource, constant($className . '::ADMIN_RESOURCE'));
    }

    public static function getAdminResourceProvider(): array
    {
        return [
            [ProductSearch::class, 'Magento_Catalog::products'],
            [ProductLabel::class, 'Magento_Catalog::products'],
            [CustomerSearch::class, 'Magento_Customer::manage'],
            [CustomerLabel::class, 'Magento_Customer::manage'],
            [OrderSearch::class, 'Magento_Sales::actions_view'],
            [OrderLabel::class, 'Magento_Sales::actions_view'],
        ];
    }

    private function getController(string $className, array $arguments): AbstractLabel
    {
        $request = $this->createMock(Http::class);
        $request->method('getParam')->with('id')->willReturn('3');

        return (new ObjectManager($this))->getObject($className, $arguments + ['request' => $request]);
    }

    private function getLabel(AbstractLabel $controller): string
    {
        return $this->callMethod($controller, 'getLabel');
    }

    private function getEmptyLabel(AbstractLabel $controller): string
    {
        return $this->callMethod($controller, 'getEmptyLabel');
    }

    private function callMethod(AbstractLabel $controller, string $method): string
    {
        $reflectionMethod = new ReflectionMethod($controller, $method);

        return $reflectionMethod->invoke($controller);
    }
}
