<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\DataImport;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Propel\Runtime\Exception\PropelException;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\DataImport\CustomerGroupProductListDataImportPlugin;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementEntityManager;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementPersistenceFactory;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group DataImport
 * @group CustomerGroupProductListDataImportPluginTest
 * Add your own group annotations below this line
 */
class CustomerGroupProductListDataImportPluginTest extends Unit
{
    protected const string IMPORT_TYPE = 'customer-group-product-list';

    /**
     * @var list<string>
     */
    protected const array HEADER = ['customer_group_name', 'product_list_key'];

    protected const string UNKNOWN_VALUE_PREFIX = 'cg-import-unknown-';

    protected const int WRITE_CHUNK_SIZE = 2;

    protected const string REFUSAL_MESSAGE = 'The database refused the relations.';

    protected CustomerExperienceManagementCommunicationTester $tester;

    /**
     * @disableTransaction
     */
    public function testImportAssignsTheProductListsToTheCustomerGroupAndCreatesNoDuplicateOnReImport(): void
    {
        // Arrange
        $firstProductListTransfer = $this->tester->haveProductListWithKey();
        $secondProductListTransfer = $this->tester->haveProductListWithKey();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$customerGroupTransfer->getNameOrFail(), $firstProductListTransfer->getKeyOrFail()],
            [$customerGroupTransfer->getNameOrFail(), $secondProductListTransfer->getKeyOrFail()],
        ]);
        $firstDataImporterReportTransfer = (new CustomerGroupProductListDataImportPlugin())->import($dataImporterConfigurationTransfer);

        // Act
        $dataImporterReportTransfer = (new CustomerGroupProductListDataImportPlugin())->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertTrue($firstDataImporterReportTransfer->getIsSuccess());
        $this->assertTrue($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(
            [$firstProductListTransfer->getIdProductListOrFail(), $secondProductListTransfer->getIdProductListOrFail()],
            $this->tester->getAssignedProductListIds($customerGroupTransfer),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportRejectsTheRowsWithAnUnknownCustomerGroupOrProductListAndKeepsExistingAssignments(): void
    {
        // Arrange
        $existingProductListTransfer = $this->tester->haveProductListWithKey();
        $importedProductListTransfer = $this->tester->haveProductListWithKey();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveProductListRelation($customerGroupTransfer, $existingProductListTransfer);
        $unknownCustomerGroupName = uniqid(static::UNKNOWN_VALUE_PREFIX, false);
        $unknownProductListKey = uniqid(static::UNKNOWN_VALUE_PREFIX, true);
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$unknownCustomerGroupName, $importedProductListTransfer->getKeyOrFail()],
            [$customerGroupTransfer->getNameOrFail(), $unknownProductListKey],
            [$customerGroupTransfer->getNameOrFail(), $importedProductListTransfer->getKeyOrFail()],
        ]);

        // Act
        $dataImporterReportTransfer = (new CustomerGroupProductListDataImportPlugin())->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(1, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertSame([
            1 => sprintf('Customer group "%s" was not found.', $unknownCustomerGroupName),
            2 => sprintf('Product list with key "%s" was not found.', $unknownProductListKey),
        ], $this->tester->getDataImporterReportMessagesByDataSetNumber($dataImporterReportTransfer));
        $this->assertEqualsCanonicalizing(
            [$existingProductListTransfer->getIdProductListOrFail(), $importedProductListTransfer->getIdProductListOrFail()],
            $this->tester->getAssignedProductListIds($customerGroupTransfer),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportRejectsARowWithAnEmptyProductListKeyAndImportsTheValidRow(): void
    {
        // Arrange
        $productListTransfer = $this->tester->haveProductListWithKey();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$customerGroupTransfer->getNameOrFail(), ''],
            [$customerGroupTransfer->getNameOrFail(), $productListTransfer->getKeyOrFail()],
        ]);

        // Act
        $dataImporterReportTransfer = (new CustomerGroupProductListDataImportPlugin())->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame([1 => 'The product list key is empty.'], $this->tester->getDataImporterReportMessagesByDataSetNumber($dataImporterReportTransfer));
        $this->assertSame([$productListTransfer->getIdProductListOrFail()], $this->tester->getAssignedProductListIds($customerGroupTransfer));
    }

    /**
     * @disableTransaction
     */
    public function testImportWritesEveryRelationOfAFileLongerThanOneWriteChunkAndADuplicateRowOnce(): void
    {
        // Arrange
        $firstProductListTransfer = $this->tester->haveProductListWithKey();
        $secondProductListTransfer = $this->tester->haveProductListWithKey();
        $thirdProductListTransfer = $this->tester->haveProductListWithKey();
        $firstCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $secondCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$firstCustomerGroupTransfer->getNameOrFail(), $firstProductListTransfer->getKeyOrFail()],
            [$firstCustomerGroupTransfer->getNameOrFail(), $secondProductListTransfer->getKeyOrFail()],
            [$secondCustomerGroupTransfer->getNameOrFail(), $firstProductListTransfer->getKeyOrFail()],
            [$firstCustomerGroupTransfer->getNameOrFail(), $firstProductListTransfer->getKeyOrFail()],
            [$firstCustomerGroupTransfer->getNameOrFail(), $thirdProductListTransfer->getKeyOrFail()],
        ]);
        $customerGroupProductListDataImportPlugin = (new CustomerGroupProductListDataImportPlugin())
            ->setBusinessFactory($this->tester->createBusinessFactoryWithRelationChunkSize(static::WRITE_CHUNK_SIZE));

        // Act
        $dataImporterReportTransfer = $customerGroupProductListDataImportPlugin->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertTrue($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(5, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertSame(
            [
                $firstProductListTransfer->getIdProductListOrFail(),
                $secondProductListTransfer->getIdProductListOrFail(),
                $thirdProductListTransfer->getIdProductListOrFail(),
            ],
            $this->tester->getAssignedProductListIds($firstCustomerGroupTransfer),
        );
        $this->assertSame([$firstProductListTransfer->getIdProductListOrFail()], $this->tester->getAssignedProductListIds($secondCustomerGroupTransfer));
    }

    /**
     * @disableTransaction
     */
    public function testImportTakesTheRowsOfARefusedWriteChunkBackFromTheImportedDataSetCount(): void
    {
        // Arrange
        $firstProductListTransfer = $this->tester->haveProductListWithKey();
        $secondProductListTransfer = $this->tester->haveProductListWithKey();
        $thirdProductListTransfer = $this->tester->haveProductListWithKey();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $refusedCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$customerGroupTransfer->getNameOrFail(), $firstProductListTransfer->getKeyOrFail()],
            [$customerGroupTransfer->getNameOrFail(), $secondProductListTransfer->getKeyOrFail()],
            [$refusedCustomerGroupTransfer->getNameOrFail(), $firstProductListTransfer->getKeyOrFail()],
            [$refusedCustomerGroupTransfer->getNameOrFail(), $secondProductListTransfer->getKeyOrFail()],
            [$customerGroupTransfer->getNameOrFail(), $thirdProductListTransfer->getKeyOrFail()],
        ]);
        $customerExperienceManagementBusinessFactory = $this->tester->createBusinessFactoryWithRelationChunkSize(static::WRITE_CHUNK_SIZE);
        $customerExperienceManagementBusinessFactory->setEntityManager(
            $this->createEntityManagerRefusingCustomerGroup($refusedCustomerGroupTransfer->getIdCustomerGroupOrFail()),
        );
        $customerGroupProductListDataImportPlugin = (new CustomerGroupProductListDataImportPlugin())
            ->setBusinessFactory($customerExperienceManagementBusinessFactory);

        // Act
        $dataImporterReportTransfer = $customerGroupProductListDataImportPlugin->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(3, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertSame(
            [4 => sprintf('Saving the 2 memberships of the last 2 accepted rows failed, none of them is saved: %s', static::REFUSAL_MESSAGE)],
            $this->tester->getDataImporterReportMessagesByDataSetNumber($dataImporterReportTransfer),
        );
        $this->assertSame(
            [
                $firstProductListTransfer->getIdProductListOrFail(),
                $secondProductListTransfer->getIdProductListOrFail(),
                $thirdProductListTransfer->getIdProductListOrFail(),
            ],
            $this->tester->getAssignedProductListIds($customerGroupTransfer),
        );
        $this->assertSame([], $this->tester->getAssignedProductListIds($refusedCustomerGroupTransfer));
    }

    protected function createEntityManagerRefusingCustomerGroup(int $idRefusedCustomerGroup): CustomerExperienceManagementEntityManager
    {
        $customerExperienceManagementEntityManager = new class ($idRefusedCustomerGroup, static::REFUSAL_MESSAGE) extends CustomerExperienceManagementEntityManager {
            public function __construct(protected int $idRefusedCustomerGroup, protected string $refusalMessage)
            {
            }

            /**
             * @param array<int, array<int>> $productListIdsByIdCustomerGroup
             *
             * @throws \Propel\Runtime\Exception\PropelException
             */
            public function createCustomerGroupToProductListRelations(array $productListIdsByIdCustomerGroup): void
            {
                if (isset($productListIdsByIdCustomerGroup[$this->idRefusedCustomerGroup])) {
                    throw new PropelException($this->refusalMessage);
                }

                parent::createCustomerGroupToProductListRelations($productListIdsByIdCustomerGroup);
            }
        };
        $customerExperienceManagementEntityManager->setFactory(new CustomerExperienceManagementPersistenceFactory());

        return $customerExperienceManagementEntityManager;
    }

    /**
     * @param list<list<string>> $rows
     */
    protected function haveImportConfiguration(array $rows): DataImporterConfigurationTransfer
    {
        return $this->tester->haveCsvDataImportConfiguration(static::IMPORT_TYPE, static::HEADER, $rows);
    }
}
