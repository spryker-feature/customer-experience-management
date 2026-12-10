<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnit;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyBusinessUnitWriter implements CompanyBusinessUnitWriterInterface
{
    public function __construct(
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, string> $row
     */
    public function saveCompanyBusinessUnit(
        array $row,
        int $idCompany,
        ?CompanyBusinessUnitTransfer $companyBusinessUnitTransfer,
        ?int $idParentCompanyBusinessUnit
    ): CompanyBusinessUnitTransfer {
        $companyBusinessUnitEntity = $companyBusinessUnitTransfer === null
            ? new SpyCompanyBusinessUnit()
            : SpyCompanyBusinessUnitQuery::create()
                ->filterByIdCompanyBusinessUnit($companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail())
                ->findOneOrCreate();

        if ($companyBusinessUnitEntity->isNew()) {
            $companyBusinessUnitEntity
                ->setKey($this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE))
                ->setFkCompany($idCompany);
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE)) {
            $companyBusinessUnitEntity->setFkParentCompanyBusinessUnit($idParentCompanyBusinessUnit);
        }

        $this->mapRowToCompanyBusinessUnitEntity($row, $companyBusinessUnitEntity);
        $companyBusinessUnitEntity->save();

        return (new CompanyBusinessUnitTransfer())
            ->setIdCompanyBusinessUnit($companyBusinessUnitEntity->getIdCompanyBusinessUnit())
            ->setKey($companyBusinessUnitEntity->getKey())
            ->setName($companyBusinessUnitEntity->getName())
            ->setFkCompany($companyBusinessUnitEntity->getFkCompany())
            ->setFkParentCompanyBusinessUnit($companyBusinessUnitEntity->getFkParentCompanyBusinessUnit());
    }

    /**
     * @param array<string, string> $row
     */
    protected function mapRowToCompanyBusinessUnitEntity(array $row, SpyCompanyBusinessUnit $companyBusinessUnitEntity): void
    {
        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_NAME)) {
            $companyBusinessUnitEntity->setName($this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_NAME));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_EMAIL)) {
            $companyBusinessUnitEntity->setEmail($this->findCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_EMAIL));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_PHONE)) {
            $companyBusinessUnitEntity->setPhone($this->findCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_PHONE));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_EXTERNAL_URL)) {
            $companyBusinessUnitEntity->setExternalUrl($this->findCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_EXTERNAL_URL));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_IBAN)) {
            $companyBusinessUnitEntity->setIban($this->findCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_IBAN));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_BIC)) {
            $companyBusinessUnitEntity->setBic($this->findCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BIC));
        }
    }

    /**
     * @param array<string, string> $row
     */
    protected function findCellValue(array $row, string $column): ?string
    {
        $value = $this->companyBusinessUnitRowReader->getCellValue($row, $column);

        return $value === '' ? null : $value;
    }
}
