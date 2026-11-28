<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Integration;

use Magento\Framework\App\Route\ConfigInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegisteredForReal;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use AssertModuleIsRegisteredForReal;

    public function testIfModuleWorks(): void
    {
        $this->assertModuleIsEnabled('Yireo_AdminReactComponents');
        $this->assertModuleIsRegistered('Yireo_AdminReactComponents');
        $this->assertModuleIsRegisteredForReal('Yireo_AdminReactComponents');
    }

    public function testAdminRouteIsRegistered(): void
    {
        $routeConfig = Bootstrap::getObjectManager()->get(ConfigInterface::class);

        $this->assertSame('yireo_react', $routeConfig->getRouteFrontName('yireo_react', 'adminhtml'));
        $this->assertContains(
            'Yireo_AdminReactComponents',
            $routeConfig->getModulesByFrontName('yireo_react', 'adminhtml')
        );
        $this->assertSame([], $routeConfig->getModulesByFrontName('yireo_react', 'frontend'));
    }
}
