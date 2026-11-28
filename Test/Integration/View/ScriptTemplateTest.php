<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration\View;

use Magento\Backend\Block\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 */
class ScriptTemplateTest extends TestCase
{
    public function testRendersAjaxUrlsAsJson(): void
    {
        $block = Bootstrap::getObjectManager()->get(LayoutInterface::class)->createBlock(Template::class);
        $block->setTemplate('Yireo_AdminReactComponents::script.phtml');
        $html = trim($block->toHtml(), " \f\n\r\t\v\x00");

        $this->assertSame(1, substr_count($html, '<script'));
        $this->assertMatchesRegularExpression('/^<script[^>]*>window\.yireo_react = (\{[^<]+\});<\/script>$/', $html);

        preg_match('/window\.yireo_react = (\{[^<]+\});/', $html, $matches);
        $urls = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

        $expectedActions = [
            'customerSearchAjaxUrl' => 'customerSearch',
            'productSearchAjaxUrl' => 'productSearch',
            'orderSearchAjaxUrl' => 'orderSearch',
            'customerLabelAjaxUrl' => 'customerLabel',
            'productLabelAjaxUrl' => 'productLabel',
            'orderLabelAjaxUrl' => 'orderLabel',
        ];

        $this->assertSame(array_keys($expectedActions), array_keys($urls));
        foreach ($expectedActions as $key => $action) {
            $this->assertStringContainsString('/yireo_react/ajax/' . $action . '/', $urls[$key]);
        }
    }
}
