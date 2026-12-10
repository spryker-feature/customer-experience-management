<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\ExportStep\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;

class CompanyUnitAddressExportStep implements ExportStepInterface
{
    protected const string INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT = '_id_company_business_unit';

    protected const string COLUMN_FORMAT_ADDRESS_CODE = 'Address Code (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_COUNTRY = 'Address Country (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_STREET = 'Address Street (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_NUMBER = 'Address Number (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_ADDITION = 'Address Addition (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_ZIP_CODE = 'Address Zip Code (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_CITY = 'Address City (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_COMMENT = 'Address Comment (%d)';

    protected const string COLUMN_FORMAT_ADDRESS_LABELS = 'Address Labels (%d)';

    protected const string LIST_SEPARATOR = ';';

    protected const int FIRST_ADDRESS_NUMBER = 1;

    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();
        $companyBusinessUnitIds = array_map(static fn (string $id): int => (int)$id, array_column($rows, static::INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT));
        $addressesGroupedByIdCompanyBusinessUnit = $this->companyBusinessUnitReader->getCompanyUnitAddressesGroupedByIdCompanyBusinessUnit($companyBusinessUnitIds);
        $addressIds = $this->collectAddressIds($addressesGroupedByIdCompanyBusinessUnit);
        $labelNamesGroupedByIdAddress = $this->companyBusinessUnitReader->getLabelNamesGroupedByIdCompanyUnitAddress($addressIds);

        foreach ($rows as $index => $row) {
            $idCompanyBusinessUnit = (int)($row[static::INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT] ?? 0);
            $addressTransfers = $addressesGroupedByIdCompanyBusinessUnit[$idCompanyBusinessUnit] ?? [];
            $rows[$index] = $this->addAddressColumns($row, $addressTransfers, $labelNamesGroupedByIdAddress, $columns);
        }

        return $rows;
    }

    /**
     * @param array<string, string> $row
     * @param array<\Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressTransfers
     * @param array<int, array<string>> $labelNamesGroupedByIdAddress
     * @param array<string> $columns
     *
     * @return array<string, string>
     */
    protected function addAddressColumns(array $row, array $addressTransfers, array $labelNamesGroupedByIdAddress, array $columns): array
    {
        foreach (array_values($addressTransfers) as $position => $addressTransfer) {
            $labelNames = $labelNamesGroupedByIdAddress[$addressTransfer->getIdCompanyUnitAddressOrFail()] ?? [];
            $values = $this->getValuesIndexedByColumn($addressTransfer, $position + static::FIRST_ADDRESS_NUMBER, $labelNames);
            $row = array_replace($row, array_intersect_key($values, array_flip($columns)));
        }

        return $row;
    }

    /**
     * @param array<string> $labelNames
     *
     * @return array<string, string>
     */
    protected function getValuesIndexedByColumn(CompanyUnitAddressTransfer $companyUnitAddressTransfer, int $number, array $labelNames): array
    {
        return [
            sprintf(static::COLUMN_FORMAT_ADDRESS_CODE, $number) => (string)$companyUnitAddressTransfer->getKey(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_COUNTRY, $number) => (string)$companyUnitAddressTransfer->getIso2Code(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_STREET, $number) => (string)$companyUnitAddressTransfer->getAddress1(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_NUMBER, $number) => (string)$companyUnitAddressTransfer->getAddress2(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_ADDITION, $number) => (string)$companyUnitAddressTransfer->getAddress3(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_ZIP_CODE, $number) => (string)$companyUnitAddressTransfer->getZipCode(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_CITY, $number) => (string)$companyUnitAddressTransfer->getCity(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_COMMENT, $number) => (string)$companyUnitAddressTransfer->getComment(),
            sprintf(static::COLUMN_FORMAT_ADDRESS_LABELS, $number) => implode(static::LIST_SEPARATOR, $labelNames),
        ];
    }

    /**
     * @param array<int, array<\Generated\Shared\Transfer\CompanyUnitAddressTransfer>> $addressesGroupedByIdCompanyBusinessUnit
     *
     * @return array<int>
     */
    protected function collectAddressIds(array $addressesGroupedByIdCompanyBusinessUnit): array
    {
        $addressIds = [];

        foreach ($addressesGroupedByIdCompanyBusinessUnit as $addressTransfers) {
            foreach ($addressTransfers as $addressTransfer) {
                $addressIds[$addressTransfer->getIdCompanyUnitAddressOrFail()] = $addressTransfer->getIdCompanyUnitAddressOrFail();
            }
        }

        return array_values($addressIds);
    }
}
