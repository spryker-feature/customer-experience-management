<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyBusinessUnitValueFormatValidator implements CompanyBusinessUnitValueFormatValidatorInterface
{
    protected const string ERROR_MESSAGE_REQUIRED = 'Column \'%s\' has no value for this row. This column cannot be empty, provide a value and try again.';

    protected const string ERROR_MESSAGE_TOO_LONG = 'The value \'%s\' in field \'%s\' is not valid because it is longer than %d characters. Expected: a value of at most %d characters. Please update the value.';

    protected const string ERROR_MESSAGE_INVALID = 'The value \'%s\' in field \'%s\' is not valid because %s. Expected: %s. Please update the value.';

    public function __construct(
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
    ) {
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findRequiredValueErrors(array $row, string $column, bool $isRequiredWithoutColumn, int $maxLength, array $propertyNamesInFile): array
    {
        $value = $this->companyBusinessUnitRowReader->getCellValue($row, $column);

        if ($value === '' && ($isRequiredWithoutColumn || $this->companyBusinessUnitRowReader->hasColumn($row, $column))) {
            return [$this->createRequiredValueErrorMessage($column, $propertyNamesInFile)];
        }

        return $this->findTooLongValueErrors($value, $column, $maxLength, $propertyNamesInFile);
    }

    /**
     * @param array<string> $allowedValues
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findChoiceErrors(string $value, string $column, array $allowedValues, string $reason, array $propertyNamesInFile): array
    {
        if ($value === '') {
            return [$this->createRequiredValueErrorMessage($column, $propertyNamesInFile)];
        }

        if (in_array(strtolower($value), $allowedValues, true)) {
            return [];
        }

        return [$this->createInvalidValueErrorMessage($value, $column, $reason, sprintf('one of %s', implode(', ', $allowedValues)), $propertyNamesInFile)];
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findTooLongCellErrors(array $row, string $column, int $maxLength, array $propertyNamesInFile): array
    {
        $value = $this->companyBusinessUnitRowReader->getCellValue($row, $column);

        return $this->findTooLongValueErrors($value, $column, $maxLength, $propertyNamesInFile);
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findTooLongValueErrors(string $value, string $column, int $maxLength, array $propertyNamesInFile): array
    {
        if (mb_strlen($value) <= $maxLength) {
            return [];
        }

        return [sprintf(static::ERROR_MESSAGE_TOO_LONG, $value, $this->getFieldName($column, $propertyNamesInFile), $maxLength, $maxLength)];
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function createInvalidValueErrorMessage(string $value, string $column, string $reason, string $expected, array $propertyNamesInFile): string
    {
        return sprintf(static::ERROR_MESSAGE_INVALID, $value, $this->getFieldName($column, $propertyNamesInFile), $reason, $expected);
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function createRequiredValueErrorMessage(string $column, array $propertyNamesInFile): string
    {
        return sprintf(static::ERROR_MESSAGE_REQUIRED, $this->getFieldName($column, $propertyNamesInFile));
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function getFieldName(string $column, array $propertyNamesInFile): string
    {
        return $propertyNamesInFile[$column] ?? $column;
    }
}
