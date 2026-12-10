<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyBusinessUnitCodeSpellingValidator implements CompanyBusinessUnitCodeSpellingValidatorInterface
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
     * @param array<string, array<string, string>> $companyCodeSpellings
     * @param array<string, array<string, string>> $businessUnitCodeSpellings
     * @param array<string, array<string, string>> $addressCodeSpellings
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateCodeSpellings(
        array $row,
        array $companyCodeSpellings,
        array $businessUnitCodeSpellings,
        array $addressCodeSpellings,
        array $propertyNamesInFile
    ): array {
        $codeSpellingsIndexedByColumn = [
            CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE => $companyCodeSpellings,
            CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE => $businessUnitCodeSpellings,
            CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE => $businessUnitCodeSpellings,
        ];
        $codesIndexedByColumn = [];

        foreach (array_keys($codeSpellingsIndexedByColumn) as $column) {
            $codesIndexedByColumn[$column] = $this->companyBusinessUnitRowReader->getCellValue($row, $column);
        }

        foreach ($this->companyBusinessUnitRowReader->getAddressCellsIndexedBySlot($row) as $slot => $addressCells) {
            $column = $this->companyBusinessUnitRowReader->getAddressColumn(CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE, (string)$slot);
            $codeSpellingsIndexedByColumn[$column] = $addressCodeSpellings;
            $codesIndexedByColumn[$column] = $addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE] ?? '';
        }

        $errorMessages = [];

        foreach ($codesIndexedByColumn as $column => $code) {
            $spellings = $codeSpellingsIndexedByColumn[$column][mb_strtolower($code)] ?? [];

            if ($code === '' || $spellings === [] || isset($spellings[$code])) {
                continue;
            }

            $spelling = (string)reset($spellings);
            $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $code,
                $column,
                sprintf('the code is already written as \'%s\' in the shop or earlier in this file, and codes match regardless of case', $spelling),
                sprintf('the spelling \'%s\'', $spelling),
                $propertyNamesInFile,
            );
        }

        return $errorMessages;
    }

    /**
     * @param array<int|string> $codes
     * @param array<string, array<string, string>> $codeSpellings
     *
     * @return array<string, array<string, string>>
     */
    public function indexCodeSpellings(array $codes, array $codeSpellings = []): array
    {
        foreach ($codes as $code) {
            $code = (string)$code;
            $codeSpellings[mb_strtolower($code)][$code] = $code;
        }

        return $codeSpellings;
    }
}
