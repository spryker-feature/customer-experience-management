<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyBusinessUnitWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyWriterInterface;

class CompanyBusinessUnitWriteStep extends AbstractCompanyBusinessUnitImportStep
{
    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyWriterInterface $companyWriter,
        protected CompanyBusinessUnitWriterInterface $companyBusinessUnitWriter,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $companyCodes = $this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
        $companiesIndexedByCode = $this->companyBusinessUnitReader->getCompaniesIndexedByCode($companyCodes);
        $companyBusinessUnitsIndexedByCode = $this->getCompanyBusinessUnitsOfRowsIndexedByCode($rows);

        foreach ($rows as $row) {
            $companyCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
            $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
            $parentCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE);

            $companyTransfer = $this->companyWriter->saveCompany(
                $row,
                $this->getPermissionIdsIndexedByKey(),
                $response,
                $companiesIndexedByCode[$companyCode] ?? null,
            );
            $companiesIndexedByCode[$companyCode] = $companyTransfer;

            $companyBusinessUnitsIndexedByCode[$businessUnitCode] = $this->companyBusinessUnitWriter->saveCompanyBusinessUnit(
                $row,
                $companyTransfer->getIdCompanyOrFail(),
                $companyBusinessUnitsIndexedByCode[$businessUnitCode] ?? null,
                ($companyBusinessUnitsIndexedByCode[$parentCode] ?? null)?->getIdCompanyBusinessUnit(),
            );
        }

        return $response;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    protected function getCompanyBusinessUnitsOfRowsIndexedByCode(array $rows): array
    {
        $businessUnitCodes = [
            ...$this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE),
            ...$this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE),
        ];
        $companyBusinessUnitsIndexedById = $this->companyBusinessUnitReader->getCompanyBusinessUnitsIndexedById($businessUnitCodes, []);

        return $this->indexCompanyBusinessUnitsByCode($companyBusinessUnitsIndexedById);
    }
}
