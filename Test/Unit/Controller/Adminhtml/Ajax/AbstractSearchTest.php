<?php

declare(strict_types=1);

namespace Yireo\AdminReactComponents\Test\Unit\Controller\Adminhtml\Ajax;

use Exception;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Api\Filter;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\ObjectFactory;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Api\SortOrderBuilderFactory;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\AbstractSearch;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\CustomerSearch;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\OrderSearch;
use Yireo\AdminReactComponents\Controller\Adminhtml\Ajax\ProductSearch;

class AbstractSearchTest extends TestCase
{
    /**
     * @dataProvider getSearchWordsProvider
     */
    public function testGetSearchWords(string $search, array $expectedWords): void
    {
        $this->assertSame($expectedWords, $this->invoke('getSearchWords', ['search' => $search]));
    }

    public static function getSearchWordsProvider(): array
    {
        return [
            ['', []],
            ['   ', []],
            ['f', []],
            [' f ', []],
            ['fo', ['fo']],
            ['foo', ['foo']],
            ["  foo \t bar\nfoo ", ['foo', 'bar']],
            ['a b c d e f g', ['a', 'b', 'c', 'd', 'e']],
            [str_repeat('x', 150), [str_repeat('x', 100)]],
        ];
    }

    /**
     * @dataProvider getSearchQueryProvider
     */
    public function testGetSearchQuery(mixed $search, string $expectedQuery): void
    {
        $this->assertSame($expectedQuery, $this->invoke('getSearchQuery', ['search' => $search]));
    }

    public static function getSearchQueryProvider(): array
    {
        return [
            [null, ''],
            ["\x00\v\f", ''],
            ["\x00 ab \v", 'ab'],
            ['é', ''],
            ['éé', 'éé'],
            [str_repeat('é', 120), str_repeat('é', 100)],
        ];
    }

    public function testEscapeLikeValue(): void
    {
        $this->assertSame('a\\%b\\_c\\\\d', $this->invoke('escapeLikeValue', [], ['a%b_c\\d']));
    }

    /**
     * @dataProvider getSortProvider
     */
    public function testSortFieldAndDirection(
        string $sortField,
        string $sortDirection,
        string $expectedField,
        string $expectedDirection
    ): void {
        $params = ['sortField' => $sortField, 'sortDirection' => $sortDirection];
        $this->assertSame($expectedField, $this->invoke('getSortField', $params));
        $this->assertSame($expectedDirection, $this->invoke('getSortDirection', $params));
    }

    public static function getSortProvider(): array
    {
        return [
            ['id', 'desc', 'entity_id', 'DESC'],
            ['sku', 'ASC', 'sku', 'ASC'],
            ['password_hash', 'foobar', '', 'ASC'],
            ['name;DROP', '', '', 'ASC'],
        ];
    }

    /**
     * @dataProvider getSortFieldMappingProvider
     */
    public function testSortFieldMapping(string $className, array $expectedMapping): void
    {
        $this->assertSame($expectedMapping, $this->invoke('getSortFieldMapping', [], [], $className));
    }

    public static function getSortFieldMappingProvider(): array
    {
        return [
            [ProductSearch::class, ['id' => 'entity_id', 'name' => 'name', 'sku' => 'sku']],
            [
                CustomerSearch::class,
                [
                    'id' => 'entity_id',
                    'name' => 'firstname',
                    'email' => 'email',
                    'group_label' => 'group_id',
                    'website_label' => 'website_id',
                ],
            ],
            [
                OrderSearch::class,
                [
                    'id' => 'entity_id',
                    'increment_id' => 'increment_id',
                    'customer_email' => 'customer_email',
                    'created_at' => 'created_at',
                ],
            ],
        ];
    }

    public function testGetSearchCriteriaAddsLikeFilterPerFieldAndWord(): void
    {
        $searchCriteria = $this->getSearchCriteria(['search' => 'foo 10%', 'sortField' => 'sku', 'sortDirection' => 'desc']);

        $this->assertSame(10, $searchCriteria->getPageSize());
        $this->assertSame(0, (int)$searchCriteria->getCurrentPage());

        $filters = $this->getFilters($searchCriteria);
        $this->assertSame(
            [
                ['name', 'like', '%foo%'],
                ['name', 'like', '%10\\%%'],
                ['sku', 'like', '%foo%'],
                ['sku', 'like', '%10\\%%'],
            ],
            array_map(fn (Filter $filter) => [
                $filter->getField(),
                $filter->getConditionType(),
                $filter->getValue(),
            ], $filters)
        );

        $sortOrders = $searchCriteria->getSortOrders();
        $this->assertCount(1, $sortOrders);
        $this->assertSame('sku', $sortOrders[0]->getField());
        $this->assertSame('DESC', $sortOrders[0]->getDirection());
    }

    public function testGetSearchCriteriaWithoutQueryOrValidSortField(): void
    {
        $searchCriteria = $this->getSearchCriteria(['search' => 'x', 'sortField' => 'password_hash']);

        $this->assertSame([], $this->getFilters($searchCriteria));
        $this->assertEmpty($searchCriteria->getSortOrders());
        $this->assertSame(10, $searchCriteria->getPageSize());
    }

    public function testExecuteReturnsEmptyArrayAndLogsOnException(): void
    {
        $exception = new Exception('Repository failure');
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->method('getList')->willThrowException($exception);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')
            ->with('Repository failure', ['exception' => $exception]);

        $json = $this->createMock(Json::class);
        $json->expects($this->once())->method('setData')->with([])->willReturnSelf();
        $jsonFactory = $this->createMock(JsonFactory::class);
        $jsonFactory->method('create')->willReturn($json);

        $controller = $this->getController(ProductSearch::class, ['search' => 'foo'], $this->getBuilders() + [
            'productRepository' => $productRepository,
            'resultJsonFactory' => $jsonFactory,
            'logger' => $logger,
        ]);

        $this->assertSame($json, $controller->execute());
    }

    private function getSearchCriteria(array $params): SearchCriteria
    {
        return $this->invoke('getSearchCriteria', $params, [['name', 'sku']], ProductSearch::class, $this->getBuilders());
    }

    private function getBuilders(): array
    {
        $objectFactory = $this->createMock(ObjectFactory::class);
        $objectFactory->method('create')
            ->willReturnCallback(fn (string $className, array $arguments) => new $className($arguments['data'] ?? []));

        $searchCriteriaBuilderFactory = $this->createMock(SearchCriteriaBuilderFactory::class);
        $searchCriteriaBuilderFactory->method('create')->willReturnCallback(
            fn () => new SearchCriteriaBuilder(
                $objectFactory,
                new FilterGroupBuilder($objectFactory, new FilterBuilder($objectFactory)),
                new FilterBuilder($objectFactory)
            )
        );

        $sortOrderBuilderFactory = $this->createMock(SortOrderBuilderFactory::class);
        $sortOrderBuilderFactory->method('create')->willReturnCallback(fn () => new SortOrderBuilder($objectFactory));

        return [
            'searchCriteriaBuilderFactory' => $searchCriteriaBuilderFactory,
            'filterBuilder' => new FilterBuilder($objectFactory),
            'sortOrderBuilderFactory' => $sortOrderBuilderFactory,
        ];
    }

    /**
     * @return Filter[]
     */
    private function getFilters(SearchCriteria $searchCriteria): array
    {
        $filters = [];
        foreach ($searchCriteria->getFilterGroups() as $filterGroup) {
            foreach ($filterGroup->getFilters() as $filter) {
                $filters[] = $filter;
            }
        }

        return $filters;
    }

    private function invoke(
        string $method,
        array $params,
        array $arguments = [],
        string $className = ProductSearch::class,
        array $properties = []
    ): mixed {
        $controller = $this->getController($className, $params, $properties);
        $reflectionMethod = (new ReflectionClass($controller))->getMethod($method);

        return $reflectionMethod->invokeArgs($controller, $arguments);
    }

    private function getController(string $className, array $params, array $properties = []): AbstractSearch
    {
        $request = $this->createMock(Http::class);
        $request->method('getParam')->willReturnCallback(fn (string $name) => $params[$name] ?? null);

        $reflection = new ReflectionClass($className);
        $controller = $reflection->newInstanceWithoutConstructor();

        foreach (['request' => $request] + $properties as $name => $value) {
            $class = $reflection;
            while (!$class->hasProperty($name) || $class->getProperty($name)->getDeclaringClass()->getName() !== $class->getName()) {
                $class = $class->getParentClass();
            }

            $property = $class->getProperty($name);
            $property->setValue($controller, $value);
        }

        return $controller;
    }
}
