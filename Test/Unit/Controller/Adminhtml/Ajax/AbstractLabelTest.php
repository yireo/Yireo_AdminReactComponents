<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Unit\Controller\Adminhtml\Ajax;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use RuntimeException;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\ProductLabel;

class AbstractLabelTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $productRepository;
    private LoggerInterface&MockObject $logger;
    private ?array $data = null;

    protected function setUp(): void
    {
        $this->productRepository = $this->createMock(ProductRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->data = null;
    }

    /**
     * @dataProvider getInvalidIdProvider
     */
    public function testInvalidIdReturnsEmptyDataWithoutRepositoryCall(mixed $id): void
    {
        $this->productRepository->expects($this->never())->method('getById');

        $this->execute($id);

        $this->assertSame(0, $this->data['id']);
        $this->assertSame('No product found', (string)$this->data['label']);
    }

    public static function getInvalidIdProvider(): array
    {
        return [[null], [''], ['0'], ['-1'], ['abc']];
    }

    public function testValidIdReturnsIdAndLabel(): void
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getName')->willReturn('Simple Product');
        $product->method('getSku')->willReturn('simple');
        $this->productRepository->method('getById')->with(42)->willReturn($product);

        $this->execute('42');

        $this->assertSame(['id' => 42, 'label' => 'Simple Product (simple)'], $this->data);
    }

    public function testNoSuchEntityReturnsEmptyDataWithoutLogging(): void
    {
        $this->productRepository->method('getById')
            ->willThrowException(new NoSuchEntityException(__('Not found')));
        $this->logger->expects($this->never())->method('error');

        $this->execute('42');

        $this->assertSame(0, $this->data['id']);
        $this->assertSame('No product found', (string)$this->data['label']);
    }

    public function testOtherExceptionReturnsEmptyDataAndLogs(): void
    {
        $exception = new RuntimeException('Database down');
        $this->productRepository->method('getById')->willThrowException($exception);
        $this->logger->expects($this->once())->method('error')
            ->with('Database down', ['exception' => $exception]);

        $this->execute('42');

        $this->assertSame(0, $this->data['id']);
        $this->assertSame('No product found', (string)$this->data['label']);
    }

    private function execute(mixed $id): void
    {
        $request = $this->createMock(Http::class);
        $request->method('getParam')->with('id')->willReturn($id);

        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function (array $data) use ($json) {
            $this->data = $data;
            return $json;
        });

        $jsonFactory = $this->createMock(JsonFactory::class);
        $jsonFactory->method('create')->willReturn($json);

        $reflection = new ReflectionClass(ProductLabel::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $properties = [
            'request' => $request,
            'resultJsonFactory' => $jsonFactory,
            'logger' => $this->logger,
            'productRepository' => $this->productRepository,
        ];

        foreach ($properties as $name => $value) {
            $property = $reflection->getProperty($name);
            $property->setValue($controller, $value);
        }

        $this->assertSame($json, $controller->execute());
    }
}
