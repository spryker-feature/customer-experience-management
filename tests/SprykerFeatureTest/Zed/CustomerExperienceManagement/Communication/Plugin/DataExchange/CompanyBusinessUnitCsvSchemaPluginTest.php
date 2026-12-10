<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Communication\Plugin\DataExchange;

use Codeception\Test\Unit;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\DataProvider\CompanyBusinessUnit\CompanyBusinessUnitExportDataProvider;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\ExportStep\CompanyBusinessUnit\CompanyBusinessUnitCoreExportStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\ExportStep\CompanyBusinessUnit\CompanyUnitAddressExportStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\PlaceholderProvider\CompanyBusinessUnit\CompanyBusinessUnitPlaceholderProvider;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit\CompanyBusinessUnitValidationStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit\CompanyBusinessUnitWriteStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit\CompanyUnitAddressWriteStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\DataExchange\CompanyBusinessUnitCsvSchemaPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Communication
 * @group Plugin
 * @group DataExchange
 * @group CompanyBusinessUnitCsvSchemaPluginTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitCsvSchemaPluginTest extends Unit
{
    protected const string TYPE = 'company-business-unit-csv-import';

    public function testHasTheCompanyBusinessUnitCsvImportType(): void
    {
        // Act
        $type = (new CompanyBusinessUnitCsvSchemaPlugin())->getType();

        // Assert
        $this->assertSame(static::TYPE, $type);
    }

    public function testOnlyTheCompanyCodeAndTheBusinessUnitCodeAreRequiredColumns(): void
    {
        // Act
        $schema = (new CompanyBusinessUnitCsvSchemaPlugin())->getSchema();

        // Assert
        $requiredColumns = array_column(array_filter($schema, static fn (array $schemaEntry): bool => ($schemaEntry['is_required'] ?? false) === true), 'property_name_in_file');
        $this->assertSame(['Company Code', 'Business Unit Code'], $requiredColumns);
        $this->assertSame(['property_name_in_file' => 'Address Labels ({n})', 'system_property_name' => 'address_labels.{n}'], end($schema));
        $this->assertCount(21, $schema);
    }

    public function testImportStepsAreValidationThenCompaniesAndBusinessUnitsThenAddresses(): void
    {
        // Act
        $importSteps = (new CompanyBusinessUnitCsvSchemaPlugin())->getImportSteps();

        // Assert
        $this->assertSame(
            [CompanyBusinessUnitValidationStep::class, CompanyBusinessUnitWriteStep::class, CompanyUnitAddressWriteStep::class],
            array_map(static fn (object $importStep): string => $importStep::class, $importSteps),
        );
    }

    public function testExportIsSeededByBusinessUnitAndFilledByTheCoreAndAddressSteps(): void
    {
        // Arrange
        $plugin = new CompanyBusinessUnitCsvSchemaPlugin();

        // Act
        $exportSteps = $plugin->getExportSteps();

        // Assert
        $this->assertSame(
            [CompanyBusinessUnitCoreExportStep::class, CompanyUnitAddressExportStep::class],
            array_map(static fn (object $exportStep): string => $exportStep::class, $exportSteps),
        );
        $this->assertInstanceOf(CompanyBusinessUnitExportDataProvider::class, $plugin->getExportDataProvider());
        $this->assertInstanceOf(CompanyBusinessUnitPlaceholderProvider::class, $plugin->getPlaceholderProvider());
    }
}
