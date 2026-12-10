<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;

class CompanyBusinessUnitRowReader implements CompanyBusinessUnitRowReaderInterface
{
    protected const string ADDRESS_COLUMN_PATTERN = '/^(address_[a-z_]+)\.(\d+)$/';

    protected const int ADDRESS_COLUMN_MATCH_FIELD = 1;

    protected const int ADDRESS_COLUMN_MATCH_SLOT = 2;

    protected const string ADDRESS_COLUMN_FORMAT = '%s.%s';

    /**
     * @phpstan-var non-empty-string
     */
    protected const string LIST_SEPARATOR = ';';

    /**
     * @param array<string, string> $row
     */
    public function getCellValue(array $row, string $column): string
    {
        return trim($row[$column] ?? '');
    }

    /**
     * @param array<string, string> $row
     */
    public function hasColumn(array $row, string $column): bool
    {
        return array_key_exists($column, $row);
    }

    /**
     * @return array<string>
     */
    public function getCellValues(string $cell): array
    {
        $values = [];

        foreach (explode(static::LIST_SEPARATOR, $cell) as $value) {
            $value = trim($value);

            if ($value !== '') {
                $values[$value] = $value;
            }
        }

        return array_values($values);
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<string, string>>
     */
    public function getAddressCellsIndexedBySlot(array $row): array
    {
        $addressCellsIndexedBySlot = [];

        foreach ($row as $column => $value) {
            if (!preg_match(static::ADDRESS_COLUMN_PATTERN, $column, $matches)) {
                continue;
            }

            $field = $matches[static::ADDRESS_COLUMN_MATCH_FIELD];

            if (!in_array($field, CompanyBusinessUnitDataSetInterface::ADDRESS_FIELDS, true)) {
                continue;
            }

            $addressCellsIndexedBySlot[$matches[static::ADDRESS_COLUMN_MATCH_SLOT]][$field] = trim($value);
        }

        ksort($addressCellsIndexedBySlot, SORT_NUMERIC);

        return $addressCellsIndexedBySlot;
    }

    /**
     * @param array<string, string> $addressCells
     */
    public function hasAddressDetails(array $addressCells): bool
    {
        $addressDetailCells = array_diff_key($addressCells, array_flip([
            CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE,
            CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS,
        ]));

        return array_filter($addressDetailCells, static fn (string $value): bool => $value !== '') !== [];
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    public function collectCodes(array $rows, string $column): array
    {
        $codes = [];

        foreach ($rows as $row) {
            $code = $this->getCellValue($row, $column);

            if ($code !== '') {
                $codes[$code] = $code;
            }
        }

        return array_values($codes);
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    public function collectAddressCodes(array $rows): array
    {
        $addressCodes = [];

        foreach ($rows as $row) {
            foreach ($this->getAddressCellsIndexedBySlot($row) as $addressCells) {
                $addressCode = $addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE] ?? '';

                if ($addressCode !== '') {
                    $addressCodes[$addressCode] = $addressCode;
                }
            }
        }

        return array_values($addressCodes);
    }

    public function getAddressColumn(string $field, string $slot): string
    {
        return sprintf(static::ADDRESS_COLUMN_FORMAT, $field, $slot);
    }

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
    ): bool {
        $companyCode = $this->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE);
        $ownerCompanyCodeInFile = $companyCodesIndexedByValidCode[$code] ?? null;

        if ($ownerCompanyCodeInFile !== null) {
            return $ownerCompanyCodeInFile === $companyCode;
        }

        return $idOwnerCompany === null || $idOwnerCompany === $companyTransfer?->getIdCompany();
    }
}
