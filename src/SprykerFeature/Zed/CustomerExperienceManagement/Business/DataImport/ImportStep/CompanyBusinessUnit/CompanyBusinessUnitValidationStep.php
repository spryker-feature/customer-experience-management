<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitCodeSpellingValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitParentValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyUnitAddressValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyValidatorInterface;

class CompanyBusinessUnitValidationStep extends AbstractCompanyBusinessUnitImportStep
{
    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyValidatorInterface $companyValidator,
        protected CompanyBusinessUnitValidatorInterface $companyBusinessUnitValidator,
        protected CompanyBusinessUnitParentValidatorInterface $companyBusinessUnitParentValidator,
        protected CompanyUnitAddressValidatorInterface $companyUnitAddressValidator,
        protected CompanyBusinessUnitCodeSpellingValidatorInterface $companyBusinessUnitCodeSpellingValidator,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        /** @var array<string, string> $propertyNamesInFile */
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $companyCodes = $this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
        $companiesIndexedByCode = $this->companyBusinessUnitReader->getCompaniesIndexedByCode($companyCodes);
        $companyBusinessUnitsIndexedById = $this->getCompanyBusinessUnitsOfRowsIndexedById($rows, $companiesIndexedByCode);
        $companyBusinessUnitsIndexedByCode = $this->indexCompanyBusinessUnitsByCode($companyBusinessUnitsIndexedById);
        $addressCodes = $this->companyBusinessUnitRowReader->collectAddressCodes($rows);
        $addressesIndexedByCode = $this->companyBusinessUnitReader->getCompanyUnitAddressesIndexedByCode($addressCodes);
        $parentTreeKeysIndexedByTreeKey = $this->companyBusinessUnitParentValidator->getParentTreeKeysIndexedByTreeKey($companyBusinessUnitsIndexedById);
        $companyCodeSpellings = $this->companyBusinessUnitCodeSpellingValidator->indexCodeSpellings(array_keys($companiesIndexedByCode));
        $businessUnitCodeSpellings = $this->companyBusinessUnitCodeSpellingValidator->indexCodeSpellings(array_keys($companyBusinessUnitsIndexedByCode));
        $addressCodeSpellings = $this->companyBusinessUnitCodeSpellingValidator->indexCodeSpellings(array_keys($addressesIndexedByCode));
        $companyCodesIndexedByValidBusinessUnitCode = [];
        $companyCodesIndexedByValidAddressCode = [];

        foreach ($rows as $rowNumber => $row) {
            $companyCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
            $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
            $isNewBusinessUnit = !isset($companyBusinessUnitsIndexedByCode[$businessUnitCode])
                && !isset($companyCodesIndexedByValidBusinessUnitCode[$businessUnitCode]);
            $isNewCompany = !isset($companyCodeSpellings[mb_strtolower($companyCode)][$companyCode]);
            $errorMessages = $this->companyBusinessUnitCodeSpellingValidator->validateCodeSpellings($row, $companyCodeSpellings, $businessUnitCodeSpellings, $addressCodeSpellings, $propertyNamesInFile) ?: [
                ...$this->companyValidator->validateCompany($row, $isNewCompany, $propertyNamesInFile),
                ...$this->companyBusinessUnitValidator->validateBusinessUnit($row, $isNewBusinessUnit, $propertyNamesInFile),
                ...$this->validateRelations(
                    $row,
                    $companiesIndexedByCode[$companyCode] ?? null,
                    $companyBusinessUnitsIndexedById,
                    $companyBusinessUnitsIndexedByCode,
                    $addressesIndexedByCode,
                    $companyCodesIndexedByValidBusinessUnitCode,
                    $companyCodesIndexedByValidAddressCode,
                    $parentTreeKeysIndexedByTreeKey,
                    $propertyNamesInFile,
                ),
            ];

            if ($errorMessages !== []) {
                $this->addErrors($response, $rowNumber, $errorMessages);
                unset($rows[$rowNumber]);

                continue;
            }

            $companyCodesIndexedByValidBusinessUnitCode[$businessUnitCode] = $companyCode;
            $companyCodeSpellings = $this->companyBusinessUnitCodeSpellingValidator->indexCodeSpellings([$companyCode], $companyCodeSpellings);
            $businessUnitCodeSpellings = $this->companyBusinessUnitCodeSpellingValidator->indexCodeSpellings([$businessUnitCode], $businessUnitCodeSpellings);
            $parentTreeKeysIndexedByTreeKey = $this->companyBusinessUnitParentValidator->registerParentTreeKey(
                $row,
                $businessUnitCode,
                $isNewBusinessUnit,
                $companyBusinessUnitsIndexedByCode,
                $parentTreeKeysIndexedByTreeKey,
            );

            foreach ($this->companyBusinessUnitRowReader->collectAddressCodes([$row]) as $addressCode) {
                $companyCodesIndexedByValidAddressCode[$addressCode] = $companyCode;
                $addressCodeSpellings = $this->companyBusinessUnitCodeSpellingValidator->indexCodeSpellings([$addressCode], $addressCodeSpellings);
            }
        }

        $importStepRequestTransfer->setRows($rows);

        return $response;
    }

    /**
     * @param array<string, string> $row
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressesIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidBusinessUnitCode
     * @param array<string, string> $companyCodesIndexedByValidAddressCode
     * @param array<string, string|null> $parentTreeKeysIndexedByTreeKey
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function validateRelations(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $companyBusinessUnitsIndexedById,
        array $companyBusinessUnitsIndexedByCode,
        array $addressesIndexedByCode,
        array $companyCodesIndexedByValidBusinessUnitCode,
        array $companyCodesIndexedByValidAddressCode,
        array $parentTreeKeysIndexedByTreeKey,
        array $propertyNamesInFile
    ): array {
        $companyCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
        $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);

        if ($companyCode === '' || $businessUnitCode === '') {
            return [];
        }

        $businessUnitErrorMessages = $this->companyBusinessUnitValidator->validateOwnership($row, $companyTransfer, $companyBusinessUnitsIndexedByCode, $companyCodesIndexedByValidBusinessUnitCode, $propertyNamesInFile)
            ?: $this->companyBusinessUnitParentValidator->validateParent($row, $companyTransfer, $companyBusinessUnitsIndexedById, $companyBusinessUnitsIndexedByCode, $companyCodesIndexedByValidBusinessUnitCode, $parentTreeKeysIndexedByTreeKey, $propertyNamesInFile);
        $addressErrorMessages = $this->companyUnitAddressValidator->validateAddresses(
            $row,
            $companyTransfer,
            $addressesIndexedByCode,
            $companyCodesIndexedByValidAddressCode,
            $this->getCountryIdsIndexedByIso2Code(),
            $this->getLabelIdsIndexedByName(),
            $propertyNamesInFile,
        );

        return [...$businessUnitErrorMessages, ...$addressErrorMessages];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, \Generated\Shared\Transfer\CompanyTransfer> $companiesIndexedByCode
     *
     * @return array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    protected function getCompanyBusinessUnitsOfRowsIndexedById(array $rows, array $companiesIndexedByCode): array
    {
        $businessUnitCodes = [
            ...$this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE),
            ...$this->companyBusinessUnitRowReader->collectCodes($rows, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE),
        ];
        $companyIds = array_map(
            static fn (CompanyTransfer $companyTransfer): int => $companyTransfer->getIdCompanyOrFail(),
            array_values($companiesIndexedByCode),
        );

        return $this->companyBusinessUnitReader->getCompanyBusinessUnitsIndexedById($businessUnitCodes, $companyIds);
    }
}
