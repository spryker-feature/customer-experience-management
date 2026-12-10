<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

interface CompanyBusinessUnitValueFormatValidatorInterface
{
    public const int CODE_MAX_LENGTH = 255;

    public const int NAME_MAX_LENGTH = 100;

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findRequiredValueErrors(array $row, string $column, bool $isRequiredWithoutColumn, int $maxLength, array $propertyNamesInFile): array;

    /**
     * @param array<string> $allowedValues
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findChoiceErrors(string $value, string $column, array $allowedValues, string $reason, array $propertyNamesInFile): array;

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findTooLongCellErrors(array $row, string $column, int $maxLength, array $propertyNamesInFile): array;

    /**
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function findTooLongValueErrors(string $value, string $column, int $maxLength, array $propertyNamesInFile): array;

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function createInvalidValueErrorMessage(string $value, string $column, string $reason, string $expected, array $propertyNamesInFile): string;

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function createRequiredValueErrorMessage(string $column, array $propertyNamesInFile): string;
}
