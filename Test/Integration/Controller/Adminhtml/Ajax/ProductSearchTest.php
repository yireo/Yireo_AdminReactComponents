<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\Controller\Adminhtml\Ajax;

use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ProductSearchTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        $this->resource = 'Magento_Catalog::products';
        $this->uri = 'backend/yireo_react/ajax/productSearch';
        $this->httpMethod = 'GET';
        parent::setUp();
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testSearchBySku(): void
    {
        $data = $this->search([
            'search' => 'simple',
            'sortField' => 'sku',
            'sortDirection' => 'ASC',
        ]);

        $this->assertContains('simple', array_column($data, 'sku'));
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testSearchByNameReturnsProductFields(): void
    {
        $data = $this->search(['search' => 'Simple Product']);

        $this->assertNotEmpty($data);
        $this->assertSame(['id', 'sku', 'name'], array_keys($data[0]));
        $this->assertContains('Simple Product', array_column($data, 'name'));
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testSearchWithUnknownWordReturnsNothing(): void
    {
        $this->assertSame([], $this->search(['search' => 'doesnotexist']));
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testWildcardsAreTreatedLiterally(): void
    {
        $this->assertNotEmpty($this->search(['search' => 'imple']));
        $this->assertSame([], $this->search(['search' => '_imple']));
        $this->assertSame([], $this->search(['search' => '%%']));
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testResultsAreLimitedAndSorted(): void
    {
        $this->createProducts(12);

        $data = $this->search(['search' => 'PW Search', 'sortField' => 'id', 'sortDirection' => 'DESC']);
        $this->assertCount(10, $data);

        $ids = array_map('intval', array_column($data, 'id'));
        $sortedIds = $ids;
        rsort($sortedIds);
        $this->assertSame($sortedIds, $ids);

        $data = $this->search(['search' => 'PW Search', 'sortField' => 'sku', 'sortDirection' => 'ASC']);
        $this->assertSame('pw-search-01', $data[0]['sku']);
    }

    public function testPostRequestIsRejected(): void
    {
        $this->getRequest()->setMethod('POST')->setParams(['search' => 'simple']);
        $this->dispatch($this->uri);

        $this->assertNotSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertNull(json_decode((string)$this->getResponse()->getBody(), true));
    }

    private function search(array $params): array
    {
        $this->getRequest()->setMethod('GET')->setParams($params);
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $data = json_decode((string)$this->getResponse()->getBody(), true);
        $this->assertIsArray($data);
        $this->resetRequest();

        return $data;
    }

    private function createProducts(int $count): void
    {
        $productFactory = $this->_objectManager->get(ProductInterfaceFactory::class);
        $productRepository = $this->_objectManager->get(ProductRepositoryInterface::class);

        for ($i = 1; $i <= $count; $i++) {
            $product = $productFactory->create();
            $product->setTypeId(Type::TYPE_SIMPLE)
                ->setAttributeSetId(4)
                ->setWebsiteIds([1])
                ->setSku(sprintf('pw-search-%02d', $i))
                ->setName(sprintf('PW Search %02d', $i))
                ->setPrice(10)
                ->setVisibility(Visibility::VISIBILITY_BOTH)
                ->setStatus(Status::STATUS_ENABLED);
            $productRepository->save($product);
        }
    }
}
