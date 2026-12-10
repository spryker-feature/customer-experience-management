<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;

interface CompanyBusinessUnitRowReaderInterface
{
    /**
     * @param array<string, string> $row
     */
    public function getCellValue(array $row, string $column): string;

    /**
     * @param array<string, string> $row
     */
    public function hasColumn(array $row, string $column): bool;

    /**
     * @return array<string>
     */
    public function getCellValues(string $cell): array;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<string, string>>
     */
    public function getAddressCellsIndexedBySlot(array $row): array;

    /**
     * @param array<string, string> $addressCells
     */
    public function hasAddressDetails(array $addressCells): bool;

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    public function collectCodes(array $rows, string $column): array;

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    public function collectAddressCodes(array $rows): array;

    public function getAddressColumn(string $field, string $slot): string;

    /**
     * @param array<string, string> $row
     * @param array<string, string> $companyCodesIndexedByValidCode
     */
    public function isOwnedByCompanyOfRow(
        array $row,
        string $code,
        ?CompanyTransfer $companyTransfer,
        ?int $idOwnerCompany,
        array $companyCodesIndexedByValidCode
    ): bool;
}
