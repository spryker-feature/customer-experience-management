<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement\Business\DataExport;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use SprykerFeatureTest\Zed\CustomerExperienceManagement\CustomerExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group CustomerExperienceManagement
 * @group Business
 * @group DataExport
 * @group CompanyBusinessUnitExportTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitExportTest extends Unit
{
    protected const string FIXTURE_EXAMPLE = 'company-business-unit-csv-example.csv';

    protected const string LABEL_CONTACT_PERSON = 'csv-test-contact person';

    protected const string LABEL_BILLING = 'csv-test-billing';

    protected const string HEADER_BUSINESS_UNIT_CODE = 'Business Unit Code';

    protected const string CODE_PREFIX = 'csv-test-';

    protected const int BATCH_SIZE = 2;

    protected CustomerExperienceManagementBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->resetCompanyBusinessUnitImportCaches();
        $this->tester->haveCompanyUnitAddressLabel(static::LABEL_CONTACT_PERSON);
        $this->tester->haveCompanyUnitAddressLabel(static::LABEL_BILLING);
    }

    public function testExportsTheImportedFileRowByRowWithParentsBeforeChildren(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $importStepRequestTransfer = $this->tester->createCompanyBusinessUnitImportStepRequest($rows, $propertyNamesInFile);

        foreach ($this->tester->getBusinessFactory()->createCompanyBusinessUnitImportSteps() as $importStep) {
            $importStep->executeBatch($importStepRequestTransfer);
        }

        $fixtureRowsIndexedByBusinessUnitCode = $this->readFixtureRowsIndexedByBusinessUnitCode();
        $columns = array_keys($fixtureRowsIndexedByBusinessUnitCode['csv-test-nordwind-hq']);

        // Act
        $exportedRowsIndexedByBusinessUnitCode = $this->exportRowsIndexedByBusinessUnitCode($columns);

        // Assert
        $this->assertSame(
            ['csv-test-nordwind-hq', 'csv-test-suedwind-hq', 'csv-test-nordwind-sales', 'csv-test-nordwind-sales-north'],
            array_keys($exportedRowsIndexedByBusinessUnitCode),
            'parents come before their children, so the file imports into an empty shop',
        );
        $this->assertSame($fixtureRowsIndexedByBusinessUnitCode['csv-test-nordwind-hq'], $exportedRowsIndexedByBusinessUnitCode['csv-test-nordwind-hq'], 'the first row is exported as it was imported');
        $this->assertSame($fixtureRowsIndexedByBusinessUnitCode['csv-test-suedwind-hq'], $exportedRowsIndexedByBusinessUnitCode['csv-test-suedwind-hq']);
        $this->assertSame('Torstraße', $exportedRowsIndexedByBusinessUnitCode['csv-test-nordwind-sales']['Address Street (1)'], 'a linked address is exported with all its fields');
        $this->assertSame('yes', $exportedRowsIndexedByBusinessUnitCode['csv-test-nordwind-sales-north']['Active']);
    }

    public function testThePlaceholderCoversTheBusinessUnitWithTheMostAddresses(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->tester->loadCompanyBusinessUnitFixture(static::FIXTURE_EXAMPLE);
        $importStepRequestTransfer = $this->tester->createCompanyBusinessUnitImportStepRequest($rows, $propertyNamesInFile);

        foreach ($this->tester->getBusinessFactory()->createCompanyBusinessUnitImportSteps() as $importStep) {
            $importStep->executeBatch($importStepRequestTransfer);
        }

        // Act
        $placeholderValues = $this->tester->getBusinessFactory()->createCompanyBusinessUnitPlaceholderProvider()->getPlaceholderValues();

        // Assert
        $this->assertContains('2', $placeholderValues['n']);
        $this->assertSame('1', $placeholderValues['n'][0]);
    }

    /**
     * @param array<string> $columns
     *
     * @return array<string, array<string, string>>
     */
    protected function exportRowsIndexedByBusinessUnitCode(array $columns): array
    {
        $dataProvider = $this->tester->getBusinessFactory()->createCompanyBusinessUnitExportDataProvider();
        $exportSteps = $this->tester->getBusinessFactory()->createCompanyBusinessUnitExportSteps();
        $exportedRowsIndexedByBusinessUnitCode = [];
        $lastId = 0;

        $exportDataProviderRequestTransfer = (new ExportDataProviderRequestTransfer())
            ->setColumns($columns)
            ->setLimit(static::BATCH_SIZE)
            ->setCursor($lastId);

        while (($seedRows = $dataProvider->getBatch($exportDataProviderRequestTransfer)) !== []) {
            $lastId = (int)end($seedRows)['_cursor_id'];
            $exportDataProviderRequestTransfer->setCursor($lastId);

            foreach ($exportSteps as $exportStep) {
                $seedRows = $exportStep->exportRows((new ExportStepRequestTransfer())->setRows($seedRows)->setColumns($columns));
            }

            foreach ($seedRows as $seedRow) {
                if (str_starts_with($seedRow[static::HEADER_BUSINESS_UNIT_CODE], static::CODE_PREFIX)) {
                    $exportedRowsIndexedByBusinessUnitCode[$seedRow[static::HEADER_BUSINESS_UNIT_CODE]] = array_intersect_key($seedRow, array_flip($columns));
                }
            }
        }

        return $exportedRowsIndexedByBusinessUnitCode;
    }

    /**
     * @return array<string, array<string, string>>
     */
    protected function readFixtureRowsIndexedByBusinessUnitCode(): array
    {
        $handle = fopen(codecept_data_dir(static::FIXTURE_EXAMPLE), 'r');
        $this->assertNotFalse($handle);
        $headers = array_map(static fn (mixed $header): string => (string)$header, (array)fgetcsv($handle, null, ',', '"', '\\'));
        $rowsIndexedByBusinessUnitCode = [];

        while (($rawRow = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $row = array_combine($headers, array_map(static fn (mixed $value): string => (string)$value, $rawRow));
            $rowsIndexedByBusinessUnitCode[$row[static::HEADER_BUSINESS_UNIT_CODE]] = $row;
        }

        fclose($handle);

        return $rowsIndexedByBusinessUnitCode;
    }
}
