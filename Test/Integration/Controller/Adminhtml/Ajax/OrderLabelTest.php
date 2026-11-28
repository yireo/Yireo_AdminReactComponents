<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\Controller\Adminhtml\Ajax;

use Magento\Framework\Acl\Builder;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class OrderLabelTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        $this->resource = 'Magento_Sales::actions_view';
        $this->uri = 'backend/yireo_react/ajax/orderLabel';
        $this->httpMethod = 'GET';
        parent::setUp();
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testReturnsOrderLabel(): void
    {
        $order = $this->getOrder();
        $data = $this->getLabelData((string)$order->getId());

        $this->assertSame((int)$order->getId(), $data['id']);
        $this->assertSame(
            '100000001 (' . $order->getCreatedAt() . ' / ' . $order->getCustomerEmail() . ')',
            $data['label']
        );
    }

    /**
     * @dataProvider getInvalidIdProvider
     */
    public function testReturnsEmptyDataForInvalidId(string $id): void
    {
        $this->assertSame(['id' => 0, 'label' => 'No order found'], $this->getLabelData($id));
    }

    public static function getInvalidIdProvider(): array
    {
        return [['999999'], ['abc'], ['-1']];
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testDoesNotDiscloseOrderDataWithoutAclResource(): void
    {
        $acl = $this->_objectManager->get(Builder::class)->getAcl();
        $acl->deny($this->_auth->getUser()->getRoles(), $this->resource);

        $this->getRequest()->setMethod('GET')->setParam('id', $this->getOrder()->getId());
        $this->dispatch($this->uri);

        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString('100000001', (string)$this->getResponse()->getBody());
    }

    private function getOrder(): Order
    {
        return $this->_objectManager->get(OrderFactory::class)->create()->loadByIncrementId('100000001');
    }

    private function getLabelData(string $id): array
    {
        $this->getRequest()->setMethod('GET')->setParam('id', $id);
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());

        return json_decode((string)$this->getResponse()->getBody(), true);
    }
}
