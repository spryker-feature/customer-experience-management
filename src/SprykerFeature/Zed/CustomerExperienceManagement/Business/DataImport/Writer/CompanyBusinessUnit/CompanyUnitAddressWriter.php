<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddress;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddressQuery;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddressToCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Map\TableMap;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyUnitAddressWriter implements CompanyUnitAddressWriterInterface
{
    use TransactionTrait;

    protected const array ADDRESS_COLUMNS_INDEXED_BY_FIELD = [
        CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_STREET => 'address1',
        CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_NUMBER => 'address2',
        CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_ADDITION => 'address3',
        CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_ZIP_CODE => 'zip_code',
        CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CITY => 'city',
        CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_COMMENT => 'comment',
    ];

    public function __construct(
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressesIndexedByCode
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, int> $labelIdsIndexedByName
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer>
     */
    public function saveCompanyUnitAddresses(
        array $row,
        int $idCompanyBusinessUnit,
        int $idCompany,
        array $addressesIndexedByCode,
        array $countryIdsIndexedByIso2Code,
        array $labelIdsIndexedByName
    ): array {
        return $this->getTransactionHandler()->handleTransaction(fn (): array => $this->executeSaveCompanyUnitAddressesTransaction(
            $row,
            $idCompanyBusinessUnit,
            $idCompany,
            $addressesIndexedByCode,
            $countryIdsIndexedByIso2Code,
            $labelIdsIndexedByName,
        ));
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressesIndexedByCode
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, int> $labelIdsIndexedByName
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer>
     */
    protected function executeSaveCompanyUnitAddressesTransaction(
        array $row,
        int $idCompanyBusinessUnit,
        int $idCompany,
        array $addressesIndexedByCode,
        array $countryIdsIndexedByIso2Code,
        array $labelIdsIndexedByName
    ): array {
        foreach ($this->companyBusinessUnitRowReader->getAddressCellsIndexedBySlot($row) as $addressCells) {
            $addressCode = $addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE] ?? '';

            if ($addressCode === '') {
                continue;
            }

            $addressTransfer = $this->companyBusinessUnitRowReader->hasAddressDetails($addressCells)
                ? $this->saveCompanyUnitAddress($addressCells, $idCompany, $addressesIndexedByCode[$addressCode] ?? null, $countryIdsIndexedByIso2Code)
                : $addressesIndexedByCode[$addressCode];
            $idCompanyUnitAddress = $addressTransfer->getIdCompanyUnitAddressOrFail();
            $addressesIndexedByCode[$addressCode] = $addressTransfer;
            $this->assignCompanyUnitAddressToCompanyBusinessUnit($idCompanyUnitAddress, $idCompanyBusinessUnit);
            $this->saveCompanyUnitAddressLabels($idCompanyUnitAddress, $addressCells, $labelIdsIndexedByName);
        }

        return $addressesIndexedByCode;
    }

    /**
     * @param array<string, string> $addressCells
     * @param array<string, int> $countryIdsIndexedByIso2Code
     */
    protected function saveCompanyUnitAddress(
        array $addressCells,
        int $idCompany,
        ?CompanyUnitAddressTransfer $companyUnitAddressTransfer,
        array $countryIdsIndexedByIso2Code
    ): CompanyUnitAddressTransfer {
        $addressEntity = $companyUnitAddressTransfer === null
            ? new SpyCompanyUnitAddress()
            : SpyCompanyUnitAddressQuery::create()
                ->filterByIdCompanyUnitAddress($companyUnitAddressTransfer->getIdCompanyUnitAddressOrFail())
                ->findOneOrCreate();

        if ($addressEntity->isNew()) {
            $addressEntity
                ->setKey($addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE])
                ->setFkCompany($idCompany);
        }

        if (isset($addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_COUNTRY])) {
            $iso2Code = strtoupper($addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_COUNTRY]);
            $addressEntity->setFkCountry($countryIdsIndexedByIso2Code[$iso2Code]);
        }

        foreach (static::ADDRESS_COLUMNS_INDEXED_BY_FIELD as $field => $column) {
            if (array_key_exists($field, $addressCells)) {
                $addressEntity->setByName($column, $addressCells[$field] === '' ? null : $addressCells[$field], TableMap::TYPE_FIELDNAME);
            }
        }

        $addressEntity->save();

        return (new CompanyUnitAddressTransfer())
            ->setIdCompanyUnitAddress($addressEntity->getIdCompanyUnitAddress())
            ->setKey($addressEntity->getKey())
            ->setFkCompany($addressEntity->getFkCompany());
    }

    protected function assignCompanyUnitAddressToCompanyBusinessUnit(int $idCompanyUnitAddress, int $idCompanyBusinessUnit): void
    {
        $relationEntity = SpyCompanyUnitAddressToCompanyBusinessUnitQuery::create()
            ->filterByFkCompanyUnitAddress($idCompanyUnitAddress)
            ->filterByFkCompanyBusinessUnit($idCompanyBusinessUnit)
            ->findOneOrCreate();

        if ($relationEntity->isNew()) {
            $relationEntity->save();
        }
    }

    /**
     * @param array<string, string> $addressCells
     * @param array<string, int> $labelIdsIndexedByName
     */
    protected function saveCompanyUnitAddressLabels(int $idCompanyUnitAddress, array $addressCells, array $labelIdsIndexedByName): void
    {
        if (!array_key_exists(CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS, $addressCells)) {
            return;
        }

        $labelNames = $this->companyBusinessUnitRowReader->getCellValues($addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS]);
        $labelIds = array_map(static fn (string $labelName): int => $labelIdsIndexedByName[$labelName], $labelNames);

        SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery::create()
            ->filterByFkCompanyUnitAddress($idCompanyUnitAddress)
            ->filterByFkCompanyUnitAddressLabel($labelIds, Criteria::NOT_IN)
            ->delete();

        foreach ($labelNames as $labelName) {
            $relationEntity = SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery::create()
                ->filterByFkCompanyUnitAddress($idCompanyUnitAddress)
                ->filterByFkCompanyUnitAddressLabel($labelIdsIndexedByName[$labelName])
                ->findOneOrCreate();

            if ($relationEntity->isNew()) {
                $relationEntity->save();
            }
        }
    }
}
