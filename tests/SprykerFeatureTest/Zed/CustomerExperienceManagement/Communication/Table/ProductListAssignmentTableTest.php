<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Table;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Generated\Shared\Transfer\ProductListTransfer;
use Orm\Zed\ProductList\Persistence\Map\SpyProductListTableMap;
use Propel\Runtime\Connection\ConnectionWrapper;
use Propel\Runtime\Propel;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Controller\AvailableProductListTableController;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Table\AbstractCustomerGroupAssignmentTable;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Table
 * @group ProductListAssignmentTableTest
 * Add your own group annotations below this line
 */
class ProductListAssignmentTableTest extends Unit
{
    protected const int COLUMN_INDEX_TITLE = 1;

    protected const int COLUMN_INDEX_TYPE = 2;

    protected const string SORT_DIRECTION_DESC = 'desc';

    protected const string PATTERN_ORDER_BY_COLUMN_THEN_ID = '/ORDER BY spy_product_list\\.%s DESC,\\s*spy_product_list\\.id_product_list ASC/';

    protected const string COLUMN_TITLE = 'title';

    protected const string COLUMN_TYPE = 'type';

    protected const string FACTORY_METHOD_AVAILABLE_TABLE = 'createSelectableAvailableProductListTable';

    protected const string FACTORY_METHOD_ASSIGNED_TABLE = 'createSelectableAssignedProductListTable';

    protected const string FACTORY_METHOD_READ_ONLY_ASSIGNED_TABLE = 'createAssignedProductListTable';

    protected const array SQL_IDENTIFIER_QUOTES = ['`', '"'];

    protected const int COLUMN_INDEX_SELECT_CHECKBOX = 3;

    protected const int COLUMN_INDEX_ACTIONS = 3;

    /**
     * @uses \Spryker\Zed\ProductListGui\Communication\Controller\EditController::indexAction()
     */
    protected const string PRODUCT_LIST_EDIT_URL_TEMPLATE = '/product-list-gui/edit?id-product-list=%d';

    protected const string CHECKBOX_VALUE_TEMPLATE = 'value="%d"';

    protected CustomerExperienceManagementCommunicationTester $tester;

    protected string $titlePrefix;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titlePrefix = uniqid('cg-product-list-table-', false);
    }

    public function testAvailableProductListTableListsOnlyTheProductListsNotAssignedToTheCustomerGroup(): void
    {
        // Arrange
        $assignedProductListTransfer = $this->haveProductListTitled('assigned');
        $availableProductListTransfer = $this->haveProductListTitled('available');
        $customerGroupTransfer = $this->haveCustomerGroupWithProductLists([$assignedProductListTransfer]);
        $this->tester->setTableSearchRequest($this->titlePrefix);

        // Act
        $rows = $this->tester->getCommunicationFactory()
            ->createSelectableAvailableProductListTable($customerGroupTransfer->getIdCustomerGroup())
            ->fetchData()['data'];

        // Assert
        $this->assertSame([$availableProductListTransfer->getIdProductListOrFail()], $this->tester->getTableRowIds($rows));
    }

    public function testAvailableProductListTableListsAllProductListsWithoutCustomerGroup(): void
    {
        // Arrange
        $firstProductListTransfer = $this->haveProductListTitled('first');
        $secondProductListTransfer = $this->haveProductListTitled('second');
        $this->haveCustomerGroupWithProductLists([$firstProductListTransfer]);
        $this->tester->setTableSearchRequest($this->titlePrefix);

        // Act
        $rows = $this->tester->getCommunicationFactory()->createSelectableAvailableProductListTable(null)->fetchData()['data'];

        // Assert
        $this->assertEqualsCanonicalizing(
            [$firstProductListTransfer->getIdProductListOrFail(), $secondProductListTransfer->getIdProductListOrFail()],
            $this->tester->getTableRowIds($rows),
        );
    }

    public function testAssignedProductListTableListsOnlyTheProductListsOfTheCustomerGroupWithTheirType(): void
    {
        // Arrange
        $whitelistProductListTransfer = $this->haveProductListTitled('assigned-whitelist', SpyProductListTableMap::COL_TYPE_WHITELIST);
        $blacklistProductListTransfer = $this->haveProductListTitled('assigned-blacklist', SpyProductListTableMap::COL_TYPE_BLACKLIST);
        $this->haveProductListTitled('available');
        $customerGroupTransfer = $this->haveCustomerGroupWithProductLists([$whitelistProductListTransfer, $blacklistProductListTransfer]);
        $this->tester->setTableSearchRequest($this->titlePrefix);

        // Act
        $rows = $this->tester->getCommunicationFactory()
            ->createSelectableAssignedProductListTable($customerGroupTransfer->getIdCustomerGroup())
            ->fetchData()['data'];

        // Assert
        $this->assertEquals(
            [
                $whitelistProductListTransfer->getIdProductListOrFail() => SpyProductListTableMap::COL_TYPE_WHITELIST,
                $blacklistProductListTransfer->getIdProductListOrFail() => SpyProductListTableMap::COL_TYPE_BLACKLIST,
            ],
            $this->getTypesIndexedByIdProductList($rows),
        );
    }

    /**
     * MariaDB happens to return rows that tie on the sorted column in ID order, so the rows alone cannot show a missing tie-break.
     * The test also reads the ORDER BY of the executed query.
     *
     * @dataProvider getTieBreakCasesDataProvider
     */
    public function testProductListTableOrdersRowsThatTieOnTheSortedColumnByTheirId(
        string $factoryMethod,
        bool $isAssigned,
        int $orderColumnIndex,
        string $orderColumn
    ): void {
        // Arrange
        $firstProductListTransfer = $this->haveProductListTitled('same-title');
        $secondProductListTransfer = $this->haveProductListTitled('same-title');
        $idCustomerGroup = $isAssigned
            ? $this->haveCustomerGroupWithProductLists([$firstProductListTransfer, $secondProductListTransfer])->getIdCustomerGroupOrFail()
            : null;
        $this->tester->setSortedTableSearchRequest($this->titlePrefix, $orderColumnIndex, static::SORT_DIRECTION_DESC);

        // Act
        [$rows, $lastExecutedQuery] = $this->fetchRowsAndLastExecutedQuery($factoryMethod, $idCustomerGroup);

        // Assert
        $this->assertSame(
            [$firstProductListTransfer->getIdProductListOrFail(), $secondProductListTransfer->getIdProductListOrFail()],
            $this->tester->getTableRowIds($rows),
        );
        $this->assertMatchesRegularExpression(sprintf(static::PATTERN_ORDER_BY_COLUMN_THEN_ID, $orderColumn), $lastExecutedQuery);
    }

    /**
     * @return array<string, array{string, bool, int, string}>
     */
    public static function getTieBreakCasesDataProvider(): array
    {
        return [
            'available table sorted by title' => [static::FACTORY_METHOD_AVAILABLE_TABLE, false, static::COLUMN_INDEX_TITLE, static::COLUMN_TITLE],
            'available table sorted by type' => [static::FACTORY_METHOD_AVAILABLE_TABLE, false, static::COLUMN_INDEX_TYPE, static::COLUMN_TYPE],
            'assigned table sorted by title' => [static::FACTORY_METHOD_ASSIGNED_TABLE, true, static::COLUMN_INDEX_TITLE, static::COLUMN_TITLE],
            'assigned table sorted by type' => [static::FACTORY_METHOD_ASSIGNED_TABLE, true, static::COLUMN_INDEX_TYPE, static::COLUMN_TYPE],
            'read-only assigned table sorted by title' => [static::FACTORY_METHOD_READ_ONLY_ASSIGNED_TABLE, true, static::COLUMN_INDEX_TITLE, static::COLUMN_TITLE],
            'read-only assigned table sorted by type' => [static::FACTORY_METHOD_READ_ONLY_ASSIGNED_TABLE, true, static::COLUMN_INDEX_TYPE, static::COLUMN_TYPE],
        ];
    }

    public function testAssignedProductListTableListsNothingWithoutCustomerGroup(): void
    {
        // Arrange
        $this->haveCustomerGroupWithProductLists([$this->haveProductListTitled('assigned')]);
        $this->tester->setTableSearchRequest($this->titlePrefix);

        // Act
        $tableData = $this->tester->getCommunicationFactory()->createSelectableAssignedProductListTable(null)->fetchData();

        // Assert
        $this->assertSame([], $tableData['data']);
    }

    public function testReadOnlyAssignedProductListTableLinksEachProductListToItsEditPage(): void
    {
        // Arrange
        $productListTransfer = $this->haveProductListTitled('assigned');
        $customerGroupTransfer = $this->haveCustomerGroupWithProductLists([$productListTransfer]);
        $this->tester->setTableSearchRequest($this->titlePrefix);

        // Act
        $rows = $this->tester->getCommunicationFactory()
            ->createAssignedProductListTable($customerGroupTransfer->getIdCustomerGroup())
            ->fetchData()['data'];

        // Assert
        $this->assertStringContainsString(
            sprintf(static::PRODUCT_LIST_EDIT_URL_TEMPLATE, $productListTransfer->getIdProductListOrFail()),
            $rows[0][static::COLUMN_INDEX_ACTIONS],
        );
    }

    public function testAvailableProductListTableControllerListsTheSelectableProductListsNotAssignedToTheRequestedCustomerGroup(): void
    {
        // Arrange
        $assignedProductListTransfer = $this->haveProductListTitled('assigned');
        $availableProductListTransfer = $this->haveProductListTitled('available');
        $customerGroupTransfer = $this->haveCustomerGroupWithProductLists([$assignedProductListTransfer]);
        $this->tester->setTableSearchRequest($this->titlePrefix);

        // Act
        $jsonResponse = (new AvailableProductListTableController())->selectableTableAction(
            new Request([AbstractCustomerGroupAssignmentTable::PARAM_ID_CUSTOMER_GROUP => (string)$customerGroupTransfer->getIdCustomerGroupOrFail()]),
        );

        // Assert
        $rows = $this->getRows($jsonResponse);
        $this->assertSame([$availableProductListTransfer->getIdProductListOrFail()], $this->tester->getTableRowIds($rows));
        $this->assertStringContainsString(
            sprintf(static::CHECKBOX_VALUE_TEMPLATE, $availableProductListTransfer->getIdProductListOrFail()),
            $rows[0][static::COLUMN_INDEX_SELECT_CHECKBOX],
        );
    }

    /**
     * Turns on query logging for the table call only: the Propel connection is shared by every later test.
     *
     * @return array{list<list<mixed>>, string}
     */
    protected function fetchRowsAndLastExecutedQuery(string $factoryMethod, ?int $idCustomerGroup): array
    {
        $connection = Propel::getConnection();
        $this->assertInstanceOf(ConnectionWrapper::class, $connection);
        $wasInDebugMode = $connection->isInDebugMode();
        $connection->useDebug(true);

        try {
            $rows = $this->tester->getCommunicationFactory()->$factoryMethod($idCustomerGroup)->fetchData()['data'];

            return [$rows, str_replace(static::SQL_IDENTIFIER_QUOTES, '', $connection->getLastExecutedQuery())];
        } finally {
            $connection->useDebug($wasInDebugMode);
        }
    }

    /**
     * @return list<list<mixed>>
     */
    protected function getRows(JsonResponse $jsonResponse): array
    {
        return json_decode((string)$jsonResponse->getContent(), true)['data'];
    }

    /**
     * @param list<list<mixed>> $rows
     *
     * @return array<int, string>
     */
    protected function getTypesIndexedByIdProductList(array $rows): array
    {
        return array_combine($this->tester->getTableRowIds($rows), array_column($rows, static::COLUMN_INDEX_TYPE));
    }

    protected function haveProductListTitled(string $titleSuffix, string $type = SpyProductListTableMap::COL_TYPE_WHITELIST): ProductListTransfer
    {
        return $this->tester->haveProductList([
            ProductListTransfer::TITLE => sprintf('%s-%s', $this->titlePrefix, $titleSuffix),
            ProductListTransfer::TYPE => $type,
        ]);
    }

    /**
     * @param list<\Generated\Shared\Transfer\ProductListTransfer> $productListTransfers
     */
    protected function haveCustomerGroupWithProductLists(array $productListTransfers): CustomerGroupTransfer
    {
        $customerGroupTransfer = $this->tester->haveCustomerGroup();

        foreach ($productListTransfers as $productListTransfer) {
            $this->tester->haveProductListRelation($customerGroupTransfer, $productListTransfer);
        }

        return $customerGroupTransfer;
    }
}
