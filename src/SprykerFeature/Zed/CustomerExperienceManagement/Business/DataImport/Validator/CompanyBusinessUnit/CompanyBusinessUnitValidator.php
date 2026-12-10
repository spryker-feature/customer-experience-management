<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyBusinessUnitValidator implements CompanyBusinessUnitValidatorInterface
{
    protected const int EMAIL_MAX_LENGTH = 255;

    protected const int PHONE_MAX_LENGTH = 255;

    protected const int EXTERNAL_URL_MAX_LENGTH = 255;

    protected const int IBAN_MAX_LENGTH = 100;

    protected const int BIC_MAX_LENGTH = 100;

    public function __construct(
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyBusinessUnitValueFormatValidatorInterface $companyBusinessUnitValueFormatValidator,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateBusinessUnit(array $row, bool $isNewBusinessUnit, array $propertyNamesInFile): array
    {
        $email = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_EMAIL);
        $externalUrl = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_EXTERNAL_URL);
        $errorMessages = [
            ...$this->companyBusinessUnitValueFormatValidator->findRequiredValueErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE, true, CompanyBusinessUnitValueFormatValidatorInterface::CODE_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findRequiredValueErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_NAME, $isNewBusinessUnit, CompanyBusinessUnitValueFormatValidatorInterface::NAME_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findTooLongCellErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_EMAIL, static::EMAIL_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findTooLongCellErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_PHONE, static::PHONE_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findTooLongCellErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_EXTERNAL_URL, static::EXTERNAL_URL_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findTooLongCellErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_IBAN, static::IBAN_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findTooLongCellErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_BIC, static::BIC_MAX_LENGTH, $propertyNamesInFile),
        ];

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $email,
                CompanyBusinessUnitDataSetInterface::COLUMN_EMAIL,
                'it is not an email address',
                'a valid email address',
                $propertyNamesInFile,
            );
        }

        if ($externalUrl !== '' && filter_var($externalUrl, FILTER_VALIDATE_URL) === false) {
            $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $externalUrl,
                CompanyBusinessUnitDataSetInterface::COLUMN_EXTERNAL_URL,
                'it is not a URL',
                'a valid URL, for example https://example.com',
                $propertyNamesInFile,
            );
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidBusinessUnitCode
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateOwnership(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $companyBusinessUnitsIndexedByCode,
        array $companyCodesIndexedByValidBusinessUnitCode,
        array $propertyNamesInFile
    ): array {
        $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
        $idBusinessUnitCompany = ($companyBusinessUnitsIndexedByCode[$businessUnitCode] ?? null)?->getFkCompany();

        if (!$this->companyBusinessUnitRowReader->isOwnedByCompanyOfRow($row, $businessUnitCode, $companyTransfer, $idBusinessUnitCompany, $companyCodesIndexedByValidBusinessUnitCode)) {
            return [$this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $businessUnitCode,
                CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE,
                'the business unit belongs to another company',
                'a business unit code of this company or a new one',
                $propertyNamesInFile,
            )];
        }

        return [];
    }
}
