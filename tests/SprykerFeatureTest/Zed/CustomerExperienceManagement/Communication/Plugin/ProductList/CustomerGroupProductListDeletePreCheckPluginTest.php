<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\ProductList;

use Codeception\Test\Unit;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\ProductList\CustomerGroupProductListDeletePreCheckPlugin;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group ProductList
 * @group CustomerGroupProductListDeletePreCheckPluginTest
 * Add your own group annotations below this line
 */
class CustomerGroupProductListDeletePreCheckPluginTest extends Unit
{
    protected const string MESSAGE_PARAMETER_CUSTOMER_GROUP = '%customer_group%';

    protected const string MESSAGE_PRODUCT_LIST_USED_BY_CUSTOMER_GROUP = 'Unable to delete Product List since it\'s used by Customer Group "%customer_group%".';

    protected const int CUSTOMER_GROUP_MESSAGE_LIMIT = 10;

    protected CustomerExperienceManagementCommunicationTester $tester;

    public function testExecuteReturnsOneMessagePerCustomerGroupTheProductListIsAssignedTo(): void
    {
        // Arrange
        $productListTransfer = $this->tester->haveProductList();
        $firstCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $secondCustomerGroupTransfer = $this->tester->haveCustomerGroup();
        $this->tester->haveProductListRelation($firstCustomerGroupTransfer, $productListTransfer);
        $this->tester->haveProductListRelation($secondCustomerGroupTransfer, $productListTransfer);

        // Act
        $productListResponseTransfer = (new CustomerGroupProductListDeletePreCheckPlugin())->execute($productListTransfer);

        // Assert
        $this->assertFalse($productListResponseTransfer->getIsSuccessful());
        $this->assertSame($productListTransfer, $productListResponseTransfer->getProductList());
        $this->assertSame(
            [static::MESSAGE_PRODUCT_LIST_USED_BY_CUSTOMER_GROUP, static::MESSAGE_PRODUCT_LIST_USED_BY_CUSTOMER_GROUP],
            array_map(
                fn ($messageTransfer): string => $messageTransfer->getValue(),
                $productListResponseTransfer->getMessages()->getArrayCopy(),
            ),
        );
        $this->assertEqualsCanonicalizing(
            [$firstCustomerGroupTransfer->getNameOrFail(), $secondCustomerGroupTransfer->getNameOrFail()],
            array_map(
                fn ($messageTransfer): string => $messageTransfer->getParameters()[static::MESSAGE_PARAMETER_CUSTOMER_GROUP],
                $productListResponseTransfer->getMessages()->getArrayCopy(),
            ),
        );
    }

    public function testExecuteReturnsAtMostTheMessageLimitWhenTheProductListIsAssignedToMoreCustomerGroups(): void
    {
        // Arrange
        $productListTransfer = $this->tester->haveProductList();
        for ($i = 0; $i <= static::CUSTOMER_GROUP_MESSAGE_LIMIT; $i++) {
            $this->tester->haveProductListRelation($this->tester->haveCustomerGroup(), $productListTransfer);
        }

        // Act
        $productListResponseTransfer = (new CustomerGroupProductListDeletePreCheckPlugin())->execute($productListTransfer);

        // Assert
        $this->assertFalse($productListResponseTransfer->getIsSuccessful());
        $this->assertCount(static::CUSTOMER_GROUP_MESSAGE_LIMIT, $productListResponseTransfer->getMessages());
    }

    public function testExecuteReturnsASuccessfulResponseForAnUnassignedProductList(): void
    {
        // Arrange
        $productListTransfer = $this->tester->haveProductList();

        // Act
        $productListResponseTransfer = (new CustomerGroupProductListDeletePreCheckPlugin())->execute($productListTransfer);

        // Assert
        $this->assertTrue($productListResponseTransfer->getIsSuccessful());
        $this->assertCount(0, $productListResponseTransfer->getMessages());
    }
}
