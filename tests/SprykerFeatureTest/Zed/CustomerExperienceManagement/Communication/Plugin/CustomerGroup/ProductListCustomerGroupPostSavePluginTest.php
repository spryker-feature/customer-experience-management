<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\CustomerGroup;

use Codeception\Test\Unit;
use Generated\Shared\DataBuilder\CustomerGroupBuilder;
use Generated\Shared\Transfer\CustomerGroupToProductListAssignmentTransfer;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group CustomerGroup
 * @group ProductListCustomerGroupPostSavePluginTest
 * Add your own group annotations below this line
 */
class ProductListCustomerGroupPostSavePluginTest extends Unit
{
    protected const int RELATION_CHUNK_SIZE = 1;

    protected const int PRODUCT_LIST_COUNT = 3;

    protected CustomerExperienceManagementCommunicationTester $tester;

    public function testAddAssignsTheProductListsToAssignToTheNewCustomerGroup(): void
    {
        // Arrange
        $this->tester->setProductListCustomerGroupPostSavePlugin();
        $idProductList = $this->tester->haveProductList()->getIdProductListOrFail();
        $customerGroupTransfer = (new CustomerGroupBuilder())->build()
            ->setProductListAssignment((new CustomerGroupToProductListAssignmentTransfer())->addIdProductListToAssign($idProductList));

        // Act
        $customerGroupTransfer = $this->tester->getCustomerGroupFacade()->add($customerGroupTransfer);

        // Assert
        $this->assertSame([$idProductList], $this->tester->getAssignedProductListIds($customerGroupTransfer));
    }

    public function testUpdateAssignsAndDeAssignsInOneSaveAndStoresADuplicateIdOnce(): void
    {
        // Arrange
        $this->tester->setProductListCustomerGroupPostSavePlugin();
        $firstProductListTransfer = $this->tester->haveProductList();
        $idSecondProductList = $this->tester->haveProductList()->getIdProductListOrFail();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveProductListRelation($customerGroupTransfer, $firstProductListTransfer);

        // Act
        $this->updateProductListAssignment($customerGroupTransfer, [$idSecondProductList, $idSecondProductList], [$firstProductListTransfer->getIdProductListOrFail()]);

        // Assert
        $this->assertSame([$idSecondProductList], $this->tester->getAssignedProductListIds($customerGroupTransfer));
    }

    public function testUpdateKeepsTheAssignedProductListsWhenTheAssignmentIsNotSet(): void
    {
        // Arrange
        $this->tester->setProductListCustomerGroupPostSavePlugin();
        $productListTransfer = $this->tester->haveProductList();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveProductListRelation($customerGroupTransfer, $productListTransfer);

        // Act
        $this->tester->getCustomerGroupFacade()->update($customerGroupTransfer->setProductListAssignment(null));

        // Assert
        $this->assertSame([$productListTransfer->getIdProductListOrFail()], $this->tester->getAssignedProductListIds($customerGroupTransfer));
    }

    public function testUpdateAssignsAndDeAssignsEveryProductListWhenTheIdsSpanSeveralChunks(): void
    {
        // Arrange
        $this->tester->setProductListCustomerGroupPostSavePluginWithRelationChunkSize(static::RELATION_CHUNK_SIZE);
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $productListIdsToDeAssign = $this->haveProductListsAssignedTo($customerGroupTransfer);
        $productListIdsToAssign = $this->haveProductListIds();

        // Act
        $this->updateProductListAssignment($customerGroupTransfer, $productListIdsToAssign, $productListIdsToDeAssign);

        // Assert
        $this->assertSame($productListIdsToAssign, $this->tester->getAssignedProductListIds($customerGroupTransfer));
    }

    public function testUpdateKeepsTheAssignedProductListsWhenTheAssignmentIsEmpty(): void
    {
        // Arrange
        $this->tester->setProductListCustomerGroupPostSavePlugin();
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $productListIds = $this->haveProductListsAssignedTo($customerGroupTransfer);

        // Act
        $this->updateProductListAssignment($customerGroupTransfer, [], []);

        // Assert
        $this->assertSame($productListIds, $this->tester->getAssignedProductListIds($customerGroupTransfer));
    }

    /**
     * @return list<int>
     */
    protected function haveProductListIds(): array
    {
        $productListIds = [];

        for ($i = 0; $i < static::PRODUCT_LIST_COUNT; $i++) {
            $productListIds[] = $this->tester->haveProductList()->getIdProductListOrFail();
        }

        return $productListIds;
    }

    /**
     * @return list<int>
     */
    protected function haveProductListsAssignedTo(CustomerGroupTransfer $customerGroupTransfer): array
    {
        $productListIds = [];

        for ($i = 0; $i < static::PRODUCT_LIST_COUNT; $i++) {
            $productListTransfer = $this->tester->haveProductList();
            $this->tester->haveProductListRelation($customerGroupTransfer, $productListTransfer);
            $productListIds[] = $productListTransfer->getIdProductListOrFail();
        }

        return $productListIds;
    }

    /**
     * @param list<int> $productListIdsToAssign
     * @param list<int> $productListIdsToDeAssign
     */
    protected function updateProductListAssignment(
        CustomerGroupTransfer $customerGroupTransfer,
        array $productListIdsToAssign,
        array $productListIdsToDeAssign
    ): void {
        $this->tester->getCustomerGroupFacade()->update(
            $customerGroupTransfer->setProductListAssignment(
                (new CustomerGroupToProductListAssignmentTransfer())
                    ->setIdsProductListToAssign($productListIdsToAssign)
                    ->setIdsProductListToDeAssign($productListIdsToDeAssign),
            ),
        );
    }
}
