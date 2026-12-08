<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\ProductListGui;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Generated\Shared\Transfer\ProductListTransfer;
use Generated\Shared\Transfer\ProductListUsedByTableRowTransfer;
use Generated\Shared\Transfer\ProductListUsedByTableTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\ProductListGui\CustomerGroupProductListUsedByTableExpanderPlugin;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group ProductListGui
 * @group CustomerGroupProductListUsedByTableExpanderPluginTest
 * Add your own group annotations below this line
 */
class CustomerGroupProductListUsedByTableExpanderPluginTest extends Unit
{
    protected const string ROW_TITLE_EXISTING = 'Merchant Relation';

    protected const string ROW_TITLE_CUSTOMER_GROUP = 'Customer Group';

    /**
     * @uses \Spryker\Zed\CustomerGroup\Communication\Controller\EditController::indexAction()
     */
    protected const string CUSTOMER_GROUP_EDIT_URL_TEMPLATE = '/customer-group/edit?id-customer-group=%d#tab-content-manage-relations';

    protected const string BUTTON_OPTION_CLASS = 'class';

    protected const string BUTTON_CLASS_EDIT = 'btn-edit';

    protected CustomerExperienceManagementCommunicationTester $tester;

    public function testExpandAppendsOneRowPerAssignedCustomerGroupAndKeepsExistingRows(): void
    {
        // Arrange
        $productListTransfer = $this->tester->haveProductList();
        $firstCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $secondCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveProductListRelation($firstCustomerGroupTransfer, $productListTransfer);
        $this->tester->haveProductListRelation($secondCustomerGroupTransfer, $productListTransfer);

        // Act
        $productListUsedByTableTransfer = (new CustomerGroupProductListUsedByTableExpanderPlugin())->expand(
            $this->createUsedByTable($productListTransfer)->addRow((new ProductListUsedByTableRowTransfer())->setTitle(static::ROW_TITLE_EXISTING)),
        );

        // Assert
        $rows = $productListUsedByTableTransfer->getRows()->getArrayCopy();
        $this->assertCount(3, $rows);
        $this->assertSame(static::ROW_TITLE_EXISTING, $rows[0]->getTitle());
        $this->assertCustomerGroupRow($firstCustomerGroupTransfer, $rows[1]);
        $this->assertCustomerGroupRow($secondCustomerGroupTransfer, $rows[2]);
    }

    public function testExpandAddsNoRowForAProductListWithoutCustomerGroups(): void
    {
        // Arrange
        $productListTransfer = $this->tester->haveProductList();

        // Act
        $productListUsedByTableTransfer = (new CustomerGroupProductListUsedByTableExpanderPlugin())->expand($this->createUsedByTable($productListTransfer));

        // Assert
        $this->assertCount(0, $productListUsedByTableTransfer->getRows());
    }

    protected function assertCustomerGroupRow(
        CustomerGroupTransfer $customerGroupTransfer,
        ProductListUsedByTableRowTransfer $productListUsedByTableRowTransfer
    ): void {
        $this->assertSame(static::ROW_TITLE_CUSTOMER_GROUP, $productListUsedByTableRowTransfer->getTitle());
        $this->assertSame($customerGroupTransfer->getNameOrFail(), $productListUsedByTableRowTransfer->getName());

        /** @var \Generated\Shared\Transfer\ButtonTransfer $buttonTransfer */
        $buttonTransfer = $productListUsedByTableRowTransfer->getActionButtonsOrFail()->getButtons()->offsetGet(0);
        $this->assertSame(sprintf(static::CUSTOMER_GROUP_EDIT_URL_TEMPLATE, $customerGroupTransfer->getIdCustomerGroupOrFail()), $buttonTransfer->getUrl());
        $this->assertSame(static::BUTTON_CLASS_EDIT, $buttonTransfer->getDefaultOptions()[static::BUTTON_OPTION_CLASS]);
    }

    protected function createUsedByTable(ProductListTransfer $productListTransfer): ProductListUsedByTableTransfer
    {
        return (new ProductListUsedByTableTransfer())->setProductList($productListTransfer);
    }
}
