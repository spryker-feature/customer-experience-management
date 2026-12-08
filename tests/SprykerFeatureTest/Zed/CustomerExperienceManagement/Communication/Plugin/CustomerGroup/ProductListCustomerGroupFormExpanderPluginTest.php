<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\CustomerGroup;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerGroupToCustomerAssignmentTransfer;
use Generated\Shared\Transfer\CustomerGroupToProductListAssignmentTransfer;
use Generated\Shared\Transfer\CustomerGroupTransfer;
use Spryker\Zed\CustomerGroup\Communication\CustomerGroupCommunicationFactory;
use Spryker\Zed\CustomerGroup\CustomerGroupDependencyProvider;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\CustomerGroup\ProductListCustomerGroupFormExpanderPlugin;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementCommunicationTester;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group CustomerGroup
 * @group ProductListCustomerGroupFormExpanderPluginTest
 * Add your own group annotations below this line
 */
class ProductListCustomerGroupFormExpanderPluginTest extends Unit
{
    /**
     * @uses \Spryker\Zed\CustomerGroup\Communication\Form\CustomerGroupForm::FIELD_NAME
     */
    protected const string FIELD_NAME = 'name';

    protected const int ID_NON_EXISTENT = 2147483647;

    protected const int ID_SECOND_NON_EXISTENT = 2147483646;

    protected const string MESSAGE_UNKNOWN_PRODUCT_LIST_IDS_TWO = 'Unknown product list IDs: %d, %d.';

    protected const string MESSAGE_UNKNOWN_PRODUCT_LIST_IDS = 'Unknown product list IDs: %d.';

    protected const string MESSAGE_ALREADY_ASSIGNED_PRODUCT_LIST_IDS = 'Product list IDs already assigned to the customer group: %d.';

    protected const string MESSAGE_NOT_ASSIGNED_PRODUCT_LIST_IDS = 'Product list IDs not assigned to the customer group: %d.';

    protected const string MESSAGE_PRODUCT_LIST_IDS_TO_ASSIGN_AND_DE_ASSIGN = 'Product list IDs selected to be both assigned and de-assigned: %d.';

    protected CustomerExperienceManagementCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setDependency(CustomerGroupDependencyProvider::PLUGINS_CUSTOMER_GROUP_FORM_EXPANDER, [
            new ProductListCustomerGroupFormExpanderPlugin(),
        ]);
    }

    public function testSubmittedIdsAreMappedToTheProductListAssignment(): void
    {
        // Arrange
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $productListToAssignTransfer = $this->tester->haveProductList();
        $productListToDeAssignTransfer = $this->tester->haveProductList();
        $this->tester->haveProductListRelation($customerGroupTransfer, $productListToDeAssignTransfer);
        $form = $this->createCustomerGroupForm($customerGroupTransfer);

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => (string)$productListToAssignTransfer->getIdProductListOrFail(),
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_DE_ASSIGN => (string)$productListToDeAssignTransfer->getIdProductListOrFail(),
        ]), false);

        // Assert
        $this->assertTrue($form->isValid());

        /** @var \Generated\Shared\Transfer\CustomerGroupTransfer $submittedCustomerGroupTransfer */
        $submittedCustomerGroupTransfer = $form->getData();
        $customerGroupToProductListAssignmentTransfer = $submittedCustomerGroupTransfer->getProductListAssignmentOrFail();
        $this->assertSame([$productListToAssignTransfer->getIdProductListOrFail()], $customerGroupToProductListAssignmentTransfer->getIdsProductListToAssign());
        $this->assertSame([$productListToDeAssignTransfer->getIdProductListOrFail()], $customerGroupToProductListAssignmentTransfer->getIdsProductListToDeAssign());
    }

    public function testProductListIdThatDoesNotExistInvalidatesTheForm(): void
    {
        // Arrange
        $form = $this->createCustomerGroupForm();

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => (string)static::ID_NON_EXISTENT,
        ]), false);

        // Assert
        $this->assertFalse($form->isValid());
        $this->assertSame(
            sprintf(static::MESSAGE_UNKNOWN_PRODUCT_LIST_IDS, static::ID_NON_EXISTENT),
            $this->getFirstProductListAssignmentErrorMessage($form),
        );
    }

    public function testSeveralProductListIdsThatDoNotExistAreListedInOneMessage(): void
    {
        // Arrange
        $form = $this->createCustomerGroupForm();

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => implode(',', [static::ID_SECOND_NON_EXISTENT, static::ID_NON_EXISTENT]),
        ]), false);

        // Assert
        $this->assertFalse($form->isValid());
        $this->assertSame(
            sprintf(static::MESSAGE_UNKNOWN_PRODUCT_LIST_IDS_TWO, static::ID_SECOND_NON_EXISTENT, static::ID_NON_EXISTENT),
            $this->getFirstProductListAssignmentErrorMessage($form),
        );
    }

    public function testProductListIdToDeAssignThatDoesNotExistInvalidatesTheForm(): void
    {
        // Arrange
        $form = $this->createCustomerGroupForm($this->tester->haveCustomerGroup());

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_DE_ASSIGN => (string)static::ID_NON_EXISTENT,
        ]), false);

        // Assert
        $this->assertFalse($form->isValid());
        $this->assertSame(
            sprintf(static::MESSAGE_UNKNOWN_PRODUCT_LIST_IDS, static::ID_NON_EXISTENT),
            $this->getFirstProductListAssignmentErrorMessage($form),
        );
    }

    public function testEmptyProductListAssignmentIsValid(): void
    {
        // Arrange
        $form = $this->createCustomerGroupForm($this->tester->haveCustomerGroup());

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => '',
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_DE_ASSIGN => '',
        ]), false);

        // Assert
        $this->assertTrue($form->isValid());

        /** @var \Generated\Shared\Transfer\CustomerGroupTransfer $submittedCustomerGroupTransfer */
        $submittedCustomerGroupTransfer = $form->getData();
        $this->assertSame([], $submittedCustomerGroupTransfer->getProductListAssignmentOrFail()->getIdsProductListToAssign());
        $this->assertSame([], $submittedCustomerGroupTransfer->getProductListAssignmentOrFail()->getIdsProductListToDeAssign());
    }

    public function testProductListAlreadyAssignedToTheCustomerGroupInvalidatesTheForm(): void
    {
        // Arrange
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $productListTransfer = $this->tester->haveProductList();
        $this->tester->haveProductListRelation($customerGroupTransfer, $productListTransfer);
        $form = $this->createCustomerGroupForm($customerGroupTransfer);

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => (string)$productListTransfer->getIdProductListOrFail(),
        ]), false);

        // Assert
        $this->assertFalse($form->isValid());
        $this->assertSame(
            sprintf(static::MESSAGE_ALREADY_ASSIGNED_PRODUCT_LIST_IDS, $productListTransfer->getIdProductListOrFail()),
            $this->getFirstProductListAssignmentErrorMessage($form),
        );
    }

    public function testProductListNotAssignedToTheCustomerGroupCannotBeDeAssigned(): void
    {
        // Arrange
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $productListTransfer = $this->tester->haveProductList();
        $form = $this->createCustomerGroupForm($customerGroupTransfer);

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_DE_ASSIGN => (string)$productListTransfer->getIdProductListOrFail(),
        ]), false);

        // Assert
        $this->assertFalse($form->isValid());
        $this->assertSame(
            sprintf(static::MESSAGE_NOT_ASSIGNED_PRODUCT_LIST_IDS, $productListTransfer->getIdProductListOrFail()),
            $this->getFirstProductListAssignmentErrorMessage($form),
        );
    }

    public function testProductListSelectedToBeBothAssignedAndDeAssignedInvalidatesTheForm(): void
    {
        // Arrange
        $customerGroupTransfer = $this->tester->haveCustomerGroup();
        $idProductList = $this->tester->haveProductList()->getIdProductListOrFail();
        $form = $this->createCustomerGroupForm($customerGroupTransfer);

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => (string)$idProductList,
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_DE_ASSIGN => (string)$idProductList,
        ]), false);

        // Assert
        $this->assertFalse($form->isValid());
        $this->assertSame(
            sprintf(static::MESSAGE_PRODUCT_LIST_IDS_TO_ASSIGN_AND_DE_ASSIGN, $idProductList),
            $this->getFirstProductListAssignmentErrorMessage($form),
        );
    }

    public function testProductListCanBeAssignedOnTheAddPageBeforeTheCustomerGroupExists(): void
    {
        // Arrange
        $idProductList = $this->tester->haveProductList()->getIdProductListOrFail();
        $form = $this->createCustomerGroupForm();

        // Act
        $form->submit($this->createFormData([
            CustomerGroupToProductListAssignmentTransfer::IDS_PRODUCT_LIST_TO_ASSIGN => (string)$idProductList,
        ]), false);

        // Assert
        $this->assertTrue($form->isValid());

        /** @var \Generated\Shared\Transfer\CustomerGroupTransfer $submittedCustomerGroupTransfer */
        $submittedCustomerGroupTransfer = $form->getData();
        $this->assertSame([$idProductList], $submittedCustomerGroupTransfer->getProductListAssignmentOrFail()->getIdsProductListToAssign());
    }

    /**
     * @param \Symfony\Component\Form\FormInterface<mixed> $form
     */
    protected function getFirstProductListAssignmentErrorMessage(FormInterface $form): string
    {
        $formError = $form->get(CustomerGroupTransfer::PRODUCT_LIST_ASSIGNMENT)->getErrors(true)->current();
        $this->assertInstanceOf(FormError::class, $formError);

        return $formError->getMessage();
    }

    /**
     * @return \Symfony\Component\Form\FormInterface<mixed>
     */
    protected function createCustomerGroupForm(?CustomerGroupTransfer $customerGroupTransfer = null): FormInterface
    {
        return (new CustomerGroupCommunicationFactory())->createCustomerGroupForm(
            ($customerGroupTransfer ?? new CustomerGroupTransfer())->setCustomerAssignment(new CustomerGroupToCustomerAssignmentTransfer()),
        );
    }

    /**
     * @param array<string, string> $productListAssignmentData
     *
     * @return array<string, mixed>
     */
    protected function createFormData(array $productListAssignmentData): array
    {
        return [
            static::FIELD_NAME => uniqid('customer-group-', false),
            CustomerGroupTransfer::PRODUCT_LIST_ASSIGNMENT => $productListAssignmentData,
        ];
    }
}
