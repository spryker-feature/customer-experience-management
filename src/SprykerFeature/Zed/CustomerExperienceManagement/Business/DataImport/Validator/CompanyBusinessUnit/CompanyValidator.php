<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyValidator implements CompanyValidatorInterface
{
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
    public function validateCompany(array $row, bool $isNewCompany, array $propertyNamesInFile): array
    {
        $errorMessages = [
            ...$this->companyBusinessUnitValueFormatValidator->findRequiredValueErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE, true, CompanyBusinessUnitValueFormatValidatorInterface::CODE_MAX_LENGTH, $propertyNamesInFile),
            ...$this->companyBusinessUnitValueFormatValidator->findRequiredValueErrors($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_NAME, $isNewCompany, CompanyBusinessUnitValueFormatValidatorInterface::NAME_MAX_LENGTH, $propertyNamesInFile),
        ];

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_STATUS)) {
            $statusErrorMessages = $this->companyBusinessUnitValueFormatValidator->findChoiceErrors(
                $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_STATUS),
                CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_STATUS,
                CompanyBusinessUnitDataSetInterface::COMPANY_STATUSES,
                'the company status is unknown',
                $propertyNamesInFile,
            );
            $errorMessages = [...$errorMessages, ...$statusErrorMessages];
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_IS_ACTIVE)) {
            $isActiveErrorMessages = $this->companyBusinessUnitValueFormatValidator->findChoiceErrors(
                $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_IS_ACTIVE),
                CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_IS_ACTIVE,
                [CompanyBusinessUnitDataSetInterface::FLAG_YES, CompanyBusinessUnitDataSetInterface::FLAG_NO],
                'it is not a yes or no value',
                $propertyNamesInFile,
            );
            $errorMessages = [...$errorMessages, ...$isActiveErrorMessages];
        }

        return $errorMessages;
    }
}
