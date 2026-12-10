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
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyUnitAddressWriterInterface;

class CompanyUnitAddressWriteStep extends AbstractCompanyBusinessUnitImportStep
{
    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyUnitAddressWriterInterface $companyUnitAddressWriter,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $businessUnitCodes = $this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
        $companyBusinessUnitsIndexedById = $this->companyBusinessUnitReader->getCompanyBusinessUnitsIndexedById($businessUnitCodes, []);
        $companyBusinessUnitsIndexedByCode = $this->indexCompanyBusinessUnitsByCode($companyBusinessUnitsIndexedById);
        $addressCodes = $this->companyBusinessUnitRowReader->collectAddressCodes($rows);
        $addressesIndexedByCode = $this->companyBusinessUnitReader->getCompanyUnitAddressesIndexedByCode($addressCodes);

        foreach ($rows as $row) {
            $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
            $companyBusinessUnitTransfer = $companyBusinessUnitsIndexedByCode[$businessUnitCode];
            $addressesIndexedByCode = $this->companyUnitAddressWriter->saveCompanyUnitAddresses(
                $row,
                $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
                $companyBusinessUnitTransfer->getFkCompanyOrFail(),
                $addressesIndexedByCode,
                $this->getCountryIdsIndexedByIso2Code(),
                $this->getLabelIdsIndexedByName(),
            );
        }

        return $response;
    }
}
