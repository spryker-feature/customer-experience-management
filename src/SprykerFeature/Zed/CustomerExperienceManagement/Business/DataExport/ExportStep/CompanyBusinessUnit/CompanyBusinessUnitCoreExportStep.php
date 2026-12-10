<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\ExportStep\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;

class CompanyBusinessUnitCoreExportStep implements ExportStepInterface
{
    protected const string INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT = '_id_company_business_unit';

    protected const string COLUMN_COMPANY_CODE = 'Company Code';

    protected const string COLUMN_COMPANY_NAME = 'Company Name';

    protected const string COLUMN_COMPANY_STATUS = 'Company Status';

    protected const string COLUMN_COMPANY_IS_ACTIVE = 'Active';

    protected const string COLUMN_BUSINESS_UNIT_CODE = 'Business Unit Code';

    protected const string COLUMN_BUSINESS_UNIT_NAME = 'Business Unit Name';

    protected const string COLUMN_PARENT_BUSINESS_UNIT_CODE = 'Parent Business Unit Code';

    protected const string COLUMN_EMAIL = 'Email';

    protected const string COLUMN_PHONE = 'Phone';

    protected const string COLUMN_EXTERNAL_URL = 'External URL';

    protected const string COLUMN_IBAN = 'IBAN';

    protected const string COLUMN_BIC = 'BIC';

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
        $companyBusinessUnitsIndexedById = $this->companyBusinessUnitReader->getCompanyBusinessUnitsWithCompanyIndexedById($companyBusinessUnitIds);

        foreach ($rows as $index => $row) {
            $idCompanyBusinessUnit = (int)($row[static::INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT] ?? 0);
            $companyBusinessUnitTransfer = $companyBusinessUnitsIndexedById[$idCompanyBusinessUnit] ?? null;

            if ($companyBusinessUnitTransfer === null) {
                continue;
            }

            foreach ($this->getValuesIndexedByColumn($companyBusinessUnitTransfer) as $column => $value) {
                if (in_array($column, $columns, true)) {
                    $rows[$index][$column] = $value;
                }
            }
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    protected function getValuesIndexedByColumn(CompanyBusinessUnitTransfer $companyBusinessUnitTransfer): array
    {
        $companyTransfer = $companyBusinessUnitTransfer->getCompany();

        return [
            static::COLUMN_COMPANY_CODE => (string)$companyTransfer?->getKey(),
            static::COLUMN_COMPANY_NAME => (string)$companyTransfer?->getName(),
            static::COLUMN_COMPANY_STATUS => (string)$companyTransfer?->getStatus(),
            static::COLUMN_COMPANY_IS_ACTIVE => $companyTransfer?->getIsActive() ? CompanyBusinessUnitDataSetInterface::FLAG_YES : CompanyBusinessUnitDataSetInterface::FLAG_NO,
            static::COLUMN_BUSINESS_UNIT_CODE => (string)$companyBusinessUnitTransfer->getKey(),
            static::COLUMN_BUSINESS_UNIT_NAME => (string)$companyBusinessUnitTransfer->getName(),
            static::COLUMN_PARENT_BUSINESS_UNIT_CODE => (string)$companyBusinessUnitTransfer->getParentCompanyBusinessUnit()?->getKey(),
            static::COLUMN_EMAIL => (string)$companyBusinessUnitTransfer->getEmail(),
            static::COLUMN_PHONE => (string)$companyBusinessUnitTransfer->getPhone(),
            static::COLUMN_EXTERNAL_URL => (string)$companyBusinessUnitTransfer->getExternalUrl(),
            static::COLUMN_IBAN => (string)$companyBusinessUnitTransfer->getIban(),
            static::COLUMN_BIC => (string)$companyBusinessUnitTransfer->getBic(),
        ];
    }
}
