<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\Controller\Adminhtml\Ajax;

use Magento\Sales\Model\OrderFactory;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class OrderSearchTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        $this->resource = 'Magento_Sales::actions_view';
        $this->uri = 'backend/yireo_react/ajax/orderSearch';
        $this->httpMethod = 'GET';
        parent::setUp();
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testSearchByIncrementId(): void
    {
        $order = $this->_objectManager->get(OrderFactory::class)->create()->loadByIncrementId('100000001');
        $data = $this->search(['search' => '100000001', 'sortField' => 'created_at', 'sortDirection' => 'DESC']);

        $this->assertCount(1, $data);
        $this->assertSame(['id', 'increment_id', 'customer_email', 'created_at'], array_keys($data[0]));
        $this->assertSame('100000001', $data[0]['increment_id']);
        $this->assertSame((int)$order->getId(), (int)$data[0]['id']);
        $this->assertSame($order->getCustomerEmail(), $data[0]['customer_email']);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testSearchByCustomerEmail(): void
    {
        $order = $this->_objectManager->get(OrderFactory::class)->create()->loadByIncrementId('100000001');
        $data = $this->search(['search' => (string)$order->getCustomerEmail()]);

        $this->assertContains('100000001', array_column($data, 'increment_id'));
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testSearchWithUnknownWordReturnsNothing(): void
    {
        $this->assertSame([], $this->search(['search' => 'doesnotexist']));
        $this->assertSame([], $this->search(['search' => '1000000_1']));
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
}
