<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\Controller;

use Magento\TestFramework\TestCase\AbstractController;

/**
 * @magentoAppArea frontend
 */
class FrontendRouteTest extends AbstractController
{
    /**
     * @dataProvider getActionProvider
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testAjaxActionsAreNotAvailableOnStorefront(string $action): void
    {
        $this->getRequest()->setMethod('GET')->setParams(['search' => 'customer@example.com', 'id' => 1]);
        $this->dispatch('yireo_react/ajax/' . $action);

        $this->assert404NotFound();
        $this->assertStringNotContainsString('customer@example.com', (string)$this->getResponse()->getBody());
    }

    public static function getActionProvider(): array
    {
        return [
            ['customerSearch'],
            ['customerLabel'],
            ['productSearch'],
            ['productLabel'],
            ['orderSearch'],
            ['orderLabel'],
        ];
    }
}
