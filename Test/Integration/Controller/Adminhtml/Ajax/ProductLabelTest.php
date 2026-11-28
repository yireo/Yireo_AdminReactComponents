<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\Controller\Adminhtml\Ajax;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ProductLabelTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        $this->resource = 'Magento_Catalog::products';
        $this->uri = 'backend/yireo_react/ajax/productLabel';
        $this->httpMethod = 'GET';
        parent::setUp();
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testReturnsProductLabel(): void
    {
        $productId = (int)$this->_objectManager->get(ProductRepositoryInterface::class)->get('simple')->getId();

        $this->assertSame(
            ['id' => $productId, 'label' => 'Simple Product (simple)'],
            $this->getLabelData((string)$productId)
        );
    }

    /**
     * @dataProvider getInvalidIdProvider
     */
    public function testReturnsEmptyDataForInvalidId(string $id): void
    {
        $this->assertSame(['id' => 0, 'label' => 'No product found'], $this->getLabelData($id));
    }

    public static function getInvalidIdProvider(): array
    {
        return [['999999'], ['abc'], ['-1'], ['']];
    }

    public function testPostRequestIsRejected(): void
    {
        $this->getRequest()->setMethod('POST')->setParam('id', 1);
        $this->dispatch($this->uri);

        $this->assertNotSame(200, $this->getResponse()->getHttpResponseCode());
    }

    private function getLabelData(string $id): array
    {
        $this->getRequest()->setMethod('GET')->setParam('id', $id);
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $contentType = $this->getResponse()->getHeader('Content-Type');
        $this->assertNotFalse($contentType);
        $this->assertStringContainsString('application/json', $contentType->getFieldValue());

        return json_decode((string)$this->getResponse()->getBody(), true);
    }
}
