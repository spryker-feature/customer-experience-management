<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\DataProvider\CompanyBusinessUnit;

use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;

class CompanyBusinessUnitExportDataProvider implements ExportDataProviderInterface
{
    protected const string INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT = '_id_company_business_unit';

    protected const int DEPTH_FACTOR = 4294967296;

    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function getBatch(ExportDataProviderRequestTransfer $exportDataProviderRequestTransfer): array
    {
        $emptyRow = array_fill_keys($exportDataProviderRequestTransfer->getColumns(), '');
        $seedRows = [];
        $companyBusinessUnitIdsIndexedByCursor = $this->getCompanyBusinessUnitIdsIndexedByCursorAfter(
            $exportDataProviderRequestTransfer->getCursorOrFail(),
            $exportDataProviderRequestTransfer->getLimitOrFail(),
        );

        foreach ($companyBusinessUnitIdsIndexedByCursor as $cursor => $idCompanyBusinessUnit) {
            $row = $emptyRow;
            $row[static::INTERNAL_COLUMN_ID_COMPANY_BUSINESS_UNIT] = (string)$idCompanyBusinessUnit;
            $row[static::INTERNAL_COLUMN_CURSOR_ID] = (string)$cursor;
            $seedRows[] = $row;
        }

        return $seedRows;
    }

    /**
     * @return array<int, int>
     */
    protected function getCompanyBusinessUnitIdsIndexedByCursorAfter(int $lastId, int $limit): array
    {
        $parentIdsIndexedById = $this->companyBusinessUnitReader->getParentCompanyBusinessUnitIdsIndexedByIdCompanyBusinessUnit();
        $companyBusinessUnitIdsIndexedByCursor = [];

        foreach (array_keys($parentIdsIndexedById) as $idCompanyBusinessUnit) {
            $cursor = $this->getDepth($idCompanyBusinessUnit, $parentIdsIndexedById) * static::DEPTH_FACTOR + $idCompanyBusinessUnit;

            if ($cursor > $lastId) {
                $companyBusinessUnitIdsIndexedByCursor[$cursor] = $idCompanyBusinessUnit;
            }
        }

        ksort($companyBusinessUnitIdsIndexedByCursor);

        return array_slice($companyBusinessUnitIdsIndexedByCursor, 0, $limit, true);
    }

    /**
     * @param array<int, int|null> $parentIdsIndexedById
     */
    protected function getDepth(int $idCompanyBusinessUnit, array $parentIdsIndexedById): int
    {
        $depth = 0;
        $visitedIds = [$idCompanyBusinessUnit => true];
        $idParent = $parentIdsIndexedById[$idCompanyBusinessUnit] ?? null;

        while ($idParent !== null && !isset($visitedIds[$idParent])) {
            $depth++;
            $visitedIds[$idParent] = true;
            $idParent = $parentIdsIndexedById[$idParent] ?? null;
        }

        return $depth;
    }
}
