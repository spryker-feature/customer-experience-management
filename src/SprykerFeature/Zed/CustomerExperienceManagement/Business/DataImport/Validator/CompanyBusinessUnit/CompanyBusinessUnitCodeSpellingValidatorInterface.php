<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

interface CompanyBusinessUnitCodeSpellingValidatorInterface
{
    /**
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
    ): array;

    /**
     * @param array<int|string> $codes
     * @param array<string, array<string, string>> $codeSpellings
     *
     * @return array<string, array<string, string>>
     */
    public function indexCodeSpellings(array $codes, array $codeSpellings = []): array;
}
