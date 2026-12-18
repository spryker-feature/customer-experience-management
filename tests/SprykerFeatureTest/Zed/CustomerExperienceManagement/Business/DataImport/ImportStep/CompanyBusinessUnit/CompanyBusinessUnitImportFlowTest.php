<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Spryker\Zed\Company\Dependency\CompanyEvents;
use Spryker\Zed\CompanyRole\Business\CompanyRoleFacadeInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementDependencyProvider;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Business
 * @group DataImport
 * @group ImportStep
 * @group CompanyBusinessUnit
 * @group CompanyBusinessUnitImportFlowTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitImportFlowTest extends Unit
{
    protected const string FIXTURE_EXAMPLE = 'company-business-unit-csv-example.csv';

    protected const string FIXTURE_NEGATIVE_EXAMPLE = 'company-business-unit-csv-negative-example.csv';

    protected const string EVENT_ENTITY_SPY_COMPANY_CREATE = 'Entity.spy_company.create';

    protected const string LABEL_CONTACT_PERSON = 'csv-test-contact person';

    protected const string LABEL_BILLING = 'csv-test-billing';

    protected const string COMPANY_NORDWIND = 'csv-test-nordwind';

    protected const string COMPANY_SUEDWIND = 'csv-test-suedwind';

    protected const string BUSINESS_UNIT_NORDWIND_HQ = 'csv-test-nordwind-hq';

    protected const string BUSINESS_UNIT_NORDWIND_SALES = 'csv-test-nordwind-sales';

    protected const string BUSINESS_UNIT_NORDWIND_SALES_NORTH = 'csv-test-nordwind-sales-north';

    protected const string BUSINESS_UNIT_SUEDWIND_HQ = 'csv-test-suedwind-hq';

    protected const string ADDRESS_NORDWIND_BERLIN = 'csv-test-nordwind-berlin';

    protected const string ADDRESS_NORDWIND_HAMBURG = 'csv-test-nordwind-hamburg';

    protected const string ADDRESS_SUEDWIND_MUNICH = 'csv-test-suedwind-munich';

    protected const string HEADER_COMPANY_CODE = 'Company Code';

    protected const string HEADER_COMPANY_NAME = 'Company Name';

    protected const string HEADER_COMPANY_STATUS = 'Company Status';

    protected const string HEADER_COMPANY_IS_ACTIVE = 'Active';

    protected const string HEADER_BUSINESS_UNIT_CODE = 'Business Unit Code';

    protected const string HEADER_BUSINESS_UNIT_NAME = 'Business Unit Name';

    protected const string HEADER_PARENT_BUSINESS_UNIT_CODE = 'Parent Business Unit Code';

    protected const string HEADER_EMAIL = 'Email';

    protected const string HEADER_ADDRESS_CODE_1 = 'Address Code (1)';

    protected const string HEADER_ADDRESS_LABELS_1 = 'Address Labels (1)';

    protected const string HEADER_ADDRESS_CITY_1 = 'Address City (1)';

    protected const string HEADER_ADDRESS_COMMENT_1 = 'Address Comment (1)';

    protected const string STEP_KEY_COMPANY_ROLES = 'company_roles';

    protected const string CONFIGURATION_KEY_ROLE_NAMES = 'role_names';

    protected const string ROLE_NAME_ADMINISTRATOR = 'csv-test-administrator';

    protected const string ROLE_NAME_BUYER = 'csv-test-buyer';

    protected const string ROLE_NAME_APPROVER = 'csv-test-approver';

    protected CustomerExperienceManagementBusinessTester $tester;

    /**
     * @var array<string, array<int>>
     */
    protected array $publishedEntityIdsByEventName = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->resetCompanyBusinessUnitImportCaches();
        $this->tester->haveCompanyUnitAddressLabel(static::LABEL_CONTACT_PERSON);
        $this->tester->haveCompanyUnitAddressLabel(static::LABEL_BILLING);
    }

    public function testImportsTheExampleFileAsCompaniesWithBusinessUnitTreesAndAddresses(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $nordwindEntity = $this->tester->findCompanyEntityByKey(static::COMPANY_NORDWIND);
        $this->assertNotNull($nordwindEntity);
        $this->assertSame('Nordwind GmbH', $nordwindEntity->getName());
        $this->assertSame('approved', $nordwindEntity->getStatus());
        $this->assertTrue($nordwindEntity->getIsActive());
        $this->assertFalse($this->tester->findCompanyEntityByKey(static::COMPANY_SUEDWIND)?->getIsActive(), '"no" deactivates the company');
        $this->assertTrue($this->tester->getCompanyRoleDefaultFlagsIndexedByName(static::COMPANY_NORDWIND)['Administrator'] ?? false, 'a new company gets the predefined roles, the administrator is the default one');
        $this->assertSame([$nordwindEntity->getIdCompany(), $this->tester->findCompanyEntityByKey(static::COMPANY_SUEDWIND)?->getIdCompany()], $this->publishedEntityIdsByEventName[static::EVENT_ENTITY_SPY_COMPANY_CREATE] ?? []);
        $this->assertArrayNotHasKey(CompanyEvents::ENTITY_SPY_COMPANY_UPDATE, $this->publishedEntityIdsByEventName, 'the later rows of a company repeat its values and change nothing');
        $this->assertNull($this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_HQ)?->getFkParentCompanyBusinessUnit());
        $this->assertSame($this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_HQ)?->getIdCompanyBusinessUnit(), $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES)?->getFkParentCompanyBusinessUnit());
        $this->assertSame($this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES)?->getIdCompanyBusinessUnit(), $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES_NORTH)?->getFkParentCompanyBusinessUnit(), 'a grandchild hangs under the child created above it');
        $this->assertSame('COBADEFFXXX', $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_HQ)?->getBic());
        $this->assertSame([static::ADDRESS_NORDWIND_BERLIN, static::ADDRESS_NORDWIND_HAMBURG], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_NORDWIND_HQ));
        $this->assertSame([static::ADDRESS_NORDWIND_BERLIN], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_NORDWIND_SALES), 'a code alone links the existing address of the company');
        $this->assertSame([static::ADDRESS_NORDWIND_HAMBURG], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_NORDWIND_SALES_NORTH));
        $berlinEntity = $this->tester->findCompanyUnitAddressEntityByKey(static::ADDRESS_NORDWIND_BERLIN);
        $this->assertNotNull($berlinEntity);
        $this->assertSame('Torstraße', $berlinEntity->getAddress1());
        $this->assertSame('1', $berlinEntity->getAddress2());
        $this->assertSame('3. OG', $berlinEntity->getAddress3());
        $this->assertSame('10119', $berlinEntity->getZipCode());
        $this->assertSame($nordwindEntity->getIdCompany(), $berlinEntity->getFkCompany());
        $this->assertNull($this->tester->findCompanyUnitAddressEntityByKey(static::ADDRESS_NORDWIND_HAMBURG)?->getAddress3(), 'an empty cell writes no value');
        $this->assertSame([static::LABEL_CONTACT_PERSON], $this->tester->getLabelNamesOfCompanyUnitAddress(static::ADDRESS_NORDWIND_BERLIN));
        $this->assertSame([static::ADDRESS_SUEDWIND_MUNICH], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_SUEDWIND_HQ));
    }

    public function testTheNextBatchSeesTheCompaniesAndBusinessUnitsOfTheEarlierBatch(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $steps = $this->tester->getBusinessFactory()->createCompanyBusinessUnitImportSteps();

        // Act
        $errorsOfFirstBatch = $this->runStepsForBatch($steps, array_slice($rows, 0, 1, true), $propertyNamesInFile);
        $errorsOfSecondBatch = $this->runStepsForBatch($steps, array_slice($rows, 1, null, true), $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsOfFirstBatch);
        $this->assertSame([], $errorsOfSecondBatch);
        $this->assertSame([static::ADDRESS_NORDWIND_BERLIN], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_NORDWIND_SALES));
        $this->assertSame(
            $this->tester->findCompanyEntityByKey(static::COMPANY_NORDWIND)?->getIdCompany(),
            $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES_NORTH)?->getFkCompany(),
        );
    }

    public function testASecondImportUpdatesOnlyTheColumnsOfTheFileAndEmptyCellsClearTheValue(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        [$updateRows, $updatePropertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([
            2 => [
                static::HEADER_COMPANY_CODE => static::COMPANY_NORDWIND,
                static::HEADER_COMPANY_NAME => 'Nordwind SE',
                static::HEADER_BUSINESS_UNIT_CODE => static::BUSINESS_UNIT_NORDWIND_SALES_NORTH,
                static::HEADER_PARENT_BUSINESS_UNIT_CODE => '',
                static::HEADER_EMAIL => '',
                static::HEADER_ADDRESS_CODE_1 => static::ADDRESS_NORDWIND_BERLIN,
                static::HEADER_ADDRESS_CITY_1 => 'Berlin-Mitte',
                static::HEADER_ADDRESS_COMMENT_1 => '',
                static::HEADER_ADDRESS_LABELS_1 => static::LABEL_BILLING,
            ],
            3 => [
                static::HEADER_COMPANY_CODE => static::COMPANY_NORDWIND,
                static::HEADER_BUSINESS_UNIT_CODE => static::BUSINESS_UNIT_NORDWIND_HQ,
                static::HEADER_ADDRESS_CODE_1 => static::ADDRESS_NORDWIND_HAMBURG,
                static::HEADER_ADDRESS_LABELS_1 => '',
            ],
        ]);

        // Act
        $errorsByRow = $this->runImport($updateRows, $updatePropertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $nordwindEntity = $this->tester->findCompanyEntityByKey(static::COMPANY_NORDWIND);
        $this->assertNotNull($nordwindEntity);
        $this->assertSame('Nordwind SE', $nordwindEntity->getName());
        $this->assertSame('approved', $nordwindEntity->getStatus(), 'a column missing from the file keeps the value');
        $this->assertSame([$nordwindEntity->getIdCompany()], $this->publishedEntityIdsByEventName[CompanyEvents::ENTITY_SPY_COMPANY_UPDATE] ?? []);
        $salesNorthEntity = $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES_NORTH);
        $this->assertNull($salesNorthEntity?->getFkParentCompanyBusinessUnit(), 'an empty parent moves the business unit to the top');
        $this->assertNull($salesNorthEntity?->getEmail(), 'an empty cell clears the value');
        $this->assertSame('Nordwind Sales North', $salesNorthEntity?->getName());
        $berlinEntity = $this->tester->findCompanyUnitAddressEntityByKey(static::ADDRESS_NORDWIND_BERLIN);
        $this->assertNotNull($berlinEntity);
        $this->assertSame('Berlin-Mitte', $berlinEntity->getCity());
        $this->assertNull($berlinEntity->getComment());
        $this->assertSame('Torstraße', $berlinEntity->getAddress1(), 'the address columns missing from the file keep their value');
        $this->assertSame([static::LABEL_BILLING], $this->tester->getLabelNamesOfCompanyUnitAddress(static::ADDRESS_NORDWIND_BERLIN), 'the labels of the file replace the labels of the address, as in the Back Office');
        $this->assertSame([], $this->tester->getLabelNamesOfCompanyUnitAddress(static::ADDRESS_NORDWIND_HAMBURG), 'an empty labels cell removes the labels, as the Back Office does');
        $this->assertSame([static::ADDRESS_NORDWIND_BERLIN, static::ADDRESS_NORDWIND_HAMBURG], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_NORDWIND_SALES_NORTH));
        $this->assertSame([static::ADDRESS_NORDWIND_BERLIN, static::ADDRESS_NORDWIND_HAMBURG], $this->tester->getCompanyUnitAddressCodesOfCompanyBusinessUnit(static::BUSINESS_UNIT_NORDWIND_HQ), 'the import adds addresses and never unlinks one');
    }

    public function testReportsEveryErrorOfARowOfTheNegativeFileAndSkipsTheRow(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_NEGATIVE_EXAMPLE);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame(["Column 'Company Code' has no value for this row. This column cannot be empty, provide a value and try again."], $errorsByRow[2]);
        $this->assertSame(["Column 'Company Name' has no value for this row. This column cannot be empty, provide a value and try again."], $errorsByRow[3], 'a new company needs a name');
        $this->assertSame([
            "The value 'unknown' in field 'Company Status' is not valid because the company status is unknown. Expected: one of pending, approved, denied. Please update the value.",
            "Column 'Active' has no value for this row. This column cannot be empty, provide a value and try again.",
        ], $errorsByRow[4]);
        $this->assertSame(["The value 'csv-test-negative-missing' in field 'Parent Business Unit Code' is not valid because the business unit does not exist in the shop or above in the file. Expected: an existing business unit code. Please update the value."], $errorsByRow[5]);
        $this->assertSame([
            "The value '+49 30 " . str_repeat('1', 249) . "' in field 'Phone' is not valid because it is longer than 255 characters. Expected: a value of at most 255 characters. Please update the value.",
            "The value 'not-an-email' in field 'Email' is not valid because it is not an email address. Expected: a valid email address. Please update the value.",
            "The value 'not a url' in field 'External URL' is not valid because it is not a URL. Expected: a valid URL, for example https://example.com. Please update the value.",
        ], $errorsByRow[6]);
        $this->assertSame(["The value 'csv-test-negative-unknown-address' in field 'Address Code (1)' is not valid because the address does not exist in the company. Expected: the code of an existing address of the company, or the address fields of a new address. Please update the value."], $errorsByRow[7]);
        $this->assertSame([
            "The value 'XX' in field 'Address Country (1)' is not valid because the country is unknown. Expected: the ISO-2 code of an existing country, for example DE. Please update the value.",
            "The value '12345678901' in field 'Address Zip Code (1)' is not valid because it is longer than 10 characters. Expected: a value of at most 10 characters. Please update the value.",
            "The value 'csv-test-unknown label' in field 'Address Labels (1)' is not valid because the address label does not exist. Expected: the names of existing address labels, separated by semicolons. Please update the value.",
        ], $errorsByRow[8]);
        $this->assertSame(["Column 'Business Unit Code' has no value for this row. This column cannot be empty, provide a value and try again."], $errorsByRow[9]);
        $this->assertSame(["Column 'Address Code (1)' has no value for this row. This column cannot be empty, provide a value and try again."], $errorsByRow[10]);
        $this->assertArrayNotHasKey(11, $errorsByRow, 'a business unit without addresses is imported, as in the Back Office');
        $this->assertNotNull($this->tester->findCompanyBusinessUnitEntityByKey('csv-test-negative-bu-10'));
        $this->assertArrayNotHasKey(12, $errorsByRow, 'a new address without labels is allowed');
        $this->assertSame([
            "Column 'Company Status' has no value for this row. This column cannot be empty, provide a value and try again.",
            "The value 'maybe' in field 'Active' is not valid because it is not a yes or no value. Expected: one of yes, no. Please update the value.",
        ], $errorsByRow[13], 'a later row of a company the file already created still needs the status and the active flag');
        $this->assertNull($this->tester->findCompanyEntityByKey('csv-test-negative-new'), 'a rejected row writes nothing');
        $this->assertNull($this->tester->findCompanyBusinessUnitEntityByKey('csv-test-negative-bu-3'), 'a rejected row writes nothing');
    }

    public function testRejectsABusinessUnitAndAnAddressOfAnotherCompany(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        [$updateRows, $updatePropertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([
            2 => $this->buildSuedwindRow(static::BUSINESS_UNIT_NORDWIND_SALES, ''),
            3 => $this->buildSuedwindRow(static::BUSINESS_UNIT_SUEDWIND_HQ, static::BUSINESS_UNIT_NORDWIND_HQ),
            4 => $this->buildSuedwindRow(static::BUSINESS_UNIT_SUEDWIND_HQ, '') + [static::HEADER_ADDRESS_CODE_1 => static::ADDRESS_NORDWIND_BERLIN],
        ]);

        // Act
        $errorsByRow = $this->runImport($updateRows, $updatePropertyNamesInFile);

        // Assert
        $this->assertSame(["The value 'csv-test-nordwind-sales' in field 'Business Unit Code' is not valid because the business unit belongs to another company. Expected: a business unit code of this company or a new one. Please update the value."], $errorsByRow[2]);
        $this->assertSame(["The value 'csv-test-nordwind-hq' in field 'Parent Business Unit Code' is not valid because the parent business unit belongs to another company. Expected: a business unit code of the same company. Please update the value."], $errorsByRow[3]);
        $this->assertSame(["The value 'csv-test-nordwind-berlin' in field 'Address Code (1)' is not valid because the address belongs to another company. Expected: an address code of this company or a new one. Please update the value."], $errorsByRow[4]);
    }

    public function testRejectsAParentThatWouldCreateACycle(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        [$updateRows, $updatePropertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([
            2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_HQ, static::BUSINESS_UNIT_NORDWIND_SALES_NORTH),
            3 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_SALES, static::BUSINESS_UNIT_NORDWIND_SALES),
        ]);

        // Act
        $errorsByRow = $this->runImport($updateRows, $updatePropertyNamesInFile);

        // Assert
        $this->assertSame(["The value 'csv-test-nordwind-sales-north' in field 'Parent Business Unit Code' is not valid because the business unit would become its own ancestor. Expected: a business unit that is not the business unit itself or one of its children. Please update the value."], $errorsByRow[2], 'a grandchild cannot become the parent of its grandparent');
        $this->assertCount(1, $errorsByRow[3], 'a business unit cannot be its own parent');
        $this->assertNull($this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_HQ)?->getFkParentCompanyBusinessUnit());
    }

    public function testRejectsACodeThatDiffersFromAStoredOrEarlierCodeOnlyInCase(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        [$updateRows, $updatePropertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([
            2 => [static::HEADER_COMPANY_CODE => 'CSV-TEST-NORDWIND'] + $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_SALES, ''),
            3 => $this->buildNordwindRow('CSV-TEST-NORDWIND-SALES', ''),
            4 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_SALES, '') + [static::HEADER_ADDRESS_CODE_1 => 'CSV-TEST-NORDWIND-BERLIN'],
            5 => $this->buildNordwindRow('csv-test-nordwind-new', ''),
            6 => $this->buildNordwindRow('CSV-TEST-NORDWIND-NEW', ''),
        ]);

        // Act
        $errorsByRow = $this->runImport($updateRows, $updatePropertyNamesInFile);

        // Assert
        $this->assertSame(["The value 'CSV-TEST-NORDWIND' in field 'Company Code' is not valid because the code is already written as 'csv-test-nordwind' in the shop or earlier in this file, and codes match regardless of case. Expected: the spelling 'csv-test-nordwind'. Please update the value."], $errorsByRow[2]);
        $this->assertSame(["The value 'CSV-TEST-NORDWIND-SALES' in field 'Business Unit Code' is not valid because the code is already written as 'csv-test-nordwind-sales' in the shop or earlier in this file, and codes match regardless of case. Expected: the spelling 'csv-test-nordwind-sales'. Please update the value."], $errorsByRow[3]);
        $this->assertSame(["The value 'CSV-TEST-NORDWIND-BERLIN' in field 'Address Code (1)' is not valid because the code is already written as 'csv-test-nordwind-berlin' in the shop or earlier in this file, and codes match regardless of case. Expected: the spelling 'csv-test-nordwind-berlin'. Please update the value."], $errorsByRow[4]);
        $this->assertArrayNotHasKey(5, $errorsByRow);
        $this->assertSame(["The value 'CSV-TEST-NORDWIND-NEW' in field 'Business Unit Code' is not valid because the code is already written as 'csv-test-nordwind-new' in the shop or earlier in this file, and codes match regardless of case. Expected: the spelling 'csv-test-nordwind-new'. Please update the value."], $errorsByRow[6]);
        $this->assertSame(1, SpyCompanyQuery::create()->where('LOWER(SpyCompany.Key) = ?', static::COMPANY_NORDWIND)->count(), 'no second company');
        $this->assertSame(1, SpyCompanyBusinessUnitQuery::create()->where('LOWER(SpyCompanyBusinessUnit.Key) = ?', 'csv-test-nordwind-new')->count());
    }

    /**
     * A business unit created in the Back Office or the storefront has no code, so the export writes an empty parent cell for its children.
     */
    public function testRejectsAnEmptyParentCellWhenTheStoredParentHasNoCode(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $companyTransfer = (new CompanyTransfer())->setIdCompany($this->tester->findCompanyEntityByKey(static::COMPANY_NORDWIND)->getIdCompany());
        $idParentWithoutCode = $this->tester->haveCompanyBusinessUnitNamed($companyTransfer, 'EMEA')->getIdCompanyBusinessUnitOrFail();
        SpyCompanyBusinessUnitQuery::create()->filterByIdCompanyBusinessUnit($idParentWithoutCode)->update(['Key' => null]);
        $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES)->setFkParentCompanyBusinessUnit($idParentWithoutCode)->save();
        [$updateRows, $updatePropertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([
            2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_SALES, ''),
        ]);

        // Act
        $errorsByRow = $this->runImport($updateRows, $updatePropertyNamesInFile);

        // Assert
        $this->assertSame(["The value '' in field 'Parent Business Unit Code' is not valid because the stored parent business unit 'EMEA' has no code, so an empty cell would remove it. Expected: the code of the parent business unit, or remove the column to keep the stored parent. Please update the value."], $errorsByRow[2]);
        $this->assertSame($idParentWithoutCode, $this->tester->findCompanyBusinessUnitEntityByKey(static::BUSINESS_UNIT_NORDWIND_SALES)->getFkParentCompanyBusinessUnit());
    }

    public function testCreatesTheBackOfficeRolesOfTheCompanyRoleModuleWhenTheProjectDefinesNoImportRoles(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_HQ, '')]);
        $expectedDefaultFlagsIndexedByName = [];

        foreach ($this->tester->getLocator()->companyRole()->facade()->getPredefinedCompanyRoles() as $companyRoleTransfer) {
            $expectedDefaultFlagsIndexedByName[$companyRoleTransfer->getNameOrFail()] = (bool)$companyRoleTransfer->getIsDefault();
        }

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertTrue($expectedDefaultFlagsIndexedByName['Administrator'] ?? false, 'the CompanyRole module predefines the default Administrator role');
        $this->assertSame($expectedDefaultFlagsIndexedByName, $this->tester->getCompanyRoleDefaultFlagsIndexedByName(static::COMPANY_NORDWIND));
    }

    public function testCreatesTheDefaultRoleAndTheRolesTheJobSelectsForANewCompany(): void
    {
        // Arrange
        $this->mockPredefinedCompanyRoles();
        [$rows, $propertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_HQ, '')]);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile, [static::STEP_KEY_COMPANY_ROLES => [static::CONFIGURATION_KEY_ROLE_NAMES => [static::ROLE_NAME_APPROVER]]]);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame(
            [static::ROLE_NAME_ADMINISTRATOR => true, static::ROLE_NAME_APPROVER => false],
            $this->tester->getCompanyRoleDefaultFlagsIndexedByName(static::COMPANY_NORDWIND),
        );
    }

    public function testCreatesOnlyTheDefaultRoleWhenTheJobSelectsNoRole(): void
    {
        // Arrange
        $this->mockPredefinedCompanyRoles();
        [$rows, $propertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_HQ, '')]);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile, [static::STEP_KEY_COMPANY_ROLES => [static::CONFIGURATION_KEY_ROLE_NAMES => []]]);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame([static::ROLE_NAME_ADMINISTRATOR => true], $this->tester->getCompanyRoleDefaultFlagsIndexedByName(static::COMPANY_NORDWIND));
    }

    public function testCreatesEveryPredefinedRoleWhenTheJobHasNoRoleConfiguration(): void
    {
        // Arrange
        $this->mockPredefinedCompanyRoles();
        [$rows, $propertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_HQ, '')]);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame(
            [static::ROLE_NAME_ADMINISTRATOR => true, static::ROLE_NAME_BUYER => false, static::ROLE_NAME_APPROVER => false],
            $this->tester->getCompanyRoleDefaultFlagsIndexedByName(static::COMPANY_NORDWIND),
        );
    }

    public function testSkipsASelectedRoleNameThatIsNoLongerPredefinedAndStillCreatesTheDefaultRole(): void
    {
        // Arrange
        $this->mockPredefinedCompanyRoles();
        [$rows, $propertyNamesInFile] = $this->tester->mapCompanyBusinessUnitRows([2 => $this->buildNordwindRow(static::BUSINESS_UNIT_NORDWIND_HQ, '')]);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile, [static::STEP_KEY_COMPANY_ROLES => [static::CONFIGURATION_KEY_ROLE_NAMES => ['csv-test-renamed-role']]]);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame([static::ROLE_NAME_ADMINISTRATOR => true], $this->tester->getCompanyRoleDefaultFlagsIndexedByName(static::COMPANY_NORDWIND));
    }

    public function testOffersThePredefinedRolesAsTheJobConfigurationWithTheDefaultRoleDisabledAndPreselectsTheOthers(): void
    {
        // Arrange
        $this->mockPredefinedCompanyRoles();

        // Act
        $dataExchangeStepConfigurationCollectionTransfer = $this->tester->getBusinessFactory()->createCompanyBusinessUnitWriteStep()->getStepConfiguration();

        // Assert
        $this->assertSame(static::STEP_KEY_COMPANY_ROLES, $dataExchangeStepConfigurationCollectionTransfer->getStepKey());
        $dataExchangeStepConfigurationTransfer = $dataExchangeStepConfigurationCollectionTransfer->getConfigurations()->offsetGet(0);
        $this->assertSame(static::CONFIGURATION_KEY_ROLE_NAMES, $dataExchangeStepConfigurationTransfer->getConfigurationKey());
        $this->assertSame('multiselect', $dataExchangeStepConfigurationTransfer->getConfigurationType());
        $this->assertFalse($dataExchangeStepConfigurationTransfer->getIsConfigurationRequired());
        $this->assertSame([static::ROLE_NAME_BUYER, static::ROLE_NAME_APPROVER], $dataExchangeStepConfigurationTransfer->getDefaultConfigurationValues());
        $optionDisabledFlagsIndexedByValue = [];

        foreach ($dataExchangeStepConfigurationTransfer->getConfigurationOptions() as $dataExchangeStepConfigurationOptionTransfer) {
            $optionDisabledFlagsIndexedByValue[$dataExchangeStepConfigurationOptionTransfer->getValue()] = (bool)$dataExchangeStepConfigurationOptionTransfer->getIsDisabled();
        }

        $this->assertSame(
            [static::ROLE_NAME_ADMINISTRATOR => true, static::ROLE_NAME_BUYER => false, static::ROLE_NAME_APPROVER => false],
            $optionDisabledFlagsIndexedByValue,
        );
    }

    public function testDeclaresNoJobConfigurationWhenNoCompanyRoleIsPredefined(): void
    {
        // Arrange
        $companyRoleFacadeMock = $this->createMock(CompanyRoleFacadeInterface::class);
        $companyRoleFacadeMock->method('getPredefinedCompanyRoles')->willReturn([]);
        $this->tester->mockConfigMethod('getPredefinedCompanyRoles', []);
        $this->tester->setDependency(CustomerExperienceManagementDependencyProvider::FACADE_COMPANY_ROLE, $companyRoleFacadeMock);

        // Act
        $dataExchangeStepConfigurationCollectionTransfer = $this->tester->getBusinessFactory()->createCompanyBusinessUnitWriteStep()->getStepConfiguration();

        // Assert
        $this->assertCount(0, $dataExchangeStepConfigurationCollectionTransfer->getConfigurations());
    }

    protected function mockPredefinedCompanyRoles(): void
    {
        $this->tester->mockConfigMethod('getPredefinedCompanyRoles', [
            (new CompanyRoleTransfer())->setName(static::ROLE_NAME_ADMINISTRATOR)->setIsDefault(true),
            (new CompanyRoleTransfer())->setName(static::ROLE_NAME_BUYER),
            (new CompanyRoleTransfer())->setName(static::ROLE_NAME_APPROVER),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function buildNordwindRow(string $businessUnitCode, string $parentBusinessUnitCode): array
    {
        return [
            static::HEADER_COMPANY_CODE => static::COMPANY_NORDWIND,
            static::HEADER_COMPANY_NAME => 'Nordwind GmbH',
            static::HEADER_COMPANY_STATUS => 'approved',
            static::HEADER_COMPANY_IS_ACTIVE => 'yes',
            static::HEADER_BUSINESS_UNIT_CODE => $businessUnitCode,
            static::HEADER_BUSINESS_UNIT_NAME => $businessUnitCode,
            static::HEADER_PARENT_BUSINESS_UNIT_CODE => $parentBusinessUnitCode,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function buildSuedwindRow(string $businessUnitCode, string $parentBusinessUnitCode): array
    {
        return [
            static::HEADER_COMPANY_CODE => static::COMPANY_SUEDWIND,
            static::HEADER_BUSINESS_UNIT_CODE => $businessUnitCode,
            static::HEADER_PARENT_BUSINESS_UNIT_CODE => $parentBusinessUnitCode,
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     * @param array<string, mixed> $importJobConfiguration
     *
     * @return array<int, array<string>>
     */
    protected function runImport(array $rows, array $propertyNamesInFile, array $importJobConfiguration = []): array
    {
        return $this->runStepsForBatch($this->tester->getBusinessFactory()->createCompanyBusinessUnitImportSteps(), $rows, $propertyNamesInFile, $importJobConfiguration);
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     * @param array<string, mixed> $importJobConfiguration
     *
     * @return array<int, array<string>>
     */
    protected function runStepsForBatch(array $steps, array $rows, array $propertyNamesInFile, array $importJobConfiguration = []): array
    {
        $importStepRequestTransfer = $this->tester->createCompanyBusinessUnitImportStepRequest($rows, $propertyNamesInFile)
            ->setImportJobConfiguration($importJobConfiguration);
        $errorsByRow = [];
        $this->publishedEntityIdsByEventName = [];

        foreach ($steps as $step) {
            $importStepResponseTransfer = $step->executeBatch($importStepRequestTransfer);

            foreach ($importStepResponseTransfer->getErrors() as $importStepErrorTransfer) {
                $errorsByRow[$importStepErrorTransfer->getCsvRowNumberOrFail()][] = $importStepErrorTransfer->getErrorMessageOrFail();
            }

            foreach ($importStepResponseTransfer->getPublishEvents() as $importPublishEventTransfer) {
                $this->publishedEntityIdsByEventName[$importPublishEventTransfer->getEventNameOrFail()][] = $importPublishEventTransfer->getEntityIdOrFail();
            }
        }

        foreach ($steps as $step) {
            if ($step instanceof CacheResettableImportStepInterface) {
                $step->resetCache();
            }
        }

        return $errorsByRow;
    }
}
