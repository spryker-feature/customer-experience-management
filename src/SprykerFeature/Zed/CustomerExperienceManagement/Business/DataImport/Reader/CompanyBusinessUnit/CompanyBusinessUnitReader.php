<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\Map\SpyCompanyBusinessUnitTableMap;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUnitAddress\Persistence\Map\SpyCompanyUnitAddressTableMap;
use Orm\Zed\CompanyUnitAddress\Persistence\Map\SpyCompanyUnitAddressToCompanyBusinessUnitTableMap;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddressQuery;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddressToCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\Map\SpyCompanyUnitAddressLabelTableMap;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\Map\SpyCompanyUnitAddressLabelToCompanyUnitAddressTableMap;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\SpyCompanyUnitAddressLabelQuery;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery;
use Orm\Zed\Country\Persistence\Map\SpyCountryTableMap;
use Orm\Zed\Country\Persistence\SpyCountryQuery;
use Orm\Zed\Permission\Persistence\Map\SpyPermissionTableMap;
use Orm\Zed\Permission\Persistence\SpyPermissionQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\ActiveQuery\ModelCriteria;

class CompanyBusinessUnitReader implements CompanyBusinessUnitReaderInterface
{
    protected const string ALIAS_NUMBER_OF_ADDRESSES = 'numberOfAddresses';

    protected const int MIN_NUMBER_OF_ADDRESSES = 1;

    /**
     * {@inheritDoc}
     *
     * @param array<string> $companyCodes
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyTransfer>
     */
    public function getCompaniesIndexedByCode(array $companyCodes): array
    {
        if ($companyCodes === []) {
            return [];
        }

        $companyRows = SpyCompanyQuery::create()
            ->where('LOWER(SpyCompany.Key) IN ?', $this->lowerCaseCodes($companyCodes))
            ->orderBy(SpyCompanyTableMap::COL_ID_COMPANY)
            ->select([
                SpyCompanyTableMap::COL_ID_COMPANY,
                SpyCompanyTableMap::COL_KEY,
                SpyCompanyTableMap::COL_NAME,
                SpyCompanyTableMap::COL_STATUS,
                SpyCompanyTableMap::COL_IS_ACTIVE,
            ])
            ->find();
        $companiesIndexedByCode = [];

        foreach ($companyRows as $companyRow) {
            $companiesIndexedByCode[(string)$companyRow[SpyCompanyTableMap::COL_KEY]] ??= $this->mapCompanyRowToCompanyTransfer($companyRow);
        }

        return $companiesIndexedByCode;
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string> $businessUnitCodes
     * @param array<int> $companyIds
     *
     * @return array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    public function getCompanyBusinessUnitsIndexedById(array $businessUnitCodes, array $companyIds): array
    {
        if ($businessUnitCodes === [] && $companyIds === []) {
            return [];
        }

        $query = SpyCompanyBusinessUnitQuery::create();

        if ($businessUnitCodes !== []) {
            $query->where('LOWER(SpyCompanyBusinessUnit.Key) IN ?', $this->lowerCaseCodes($businessUnitCodes));
        }

        if ($businessUnitCodes !== [] && $companyIds !== []) {
            $query->_or();
        }

        if ($companyIds !== []) {
            $query->filterByFkCompany_In($companyIds);
        }

        return $this->readCompanyBusinessUnitsIndexedById($query);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string> $addressCodes
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer>
     */
    public function getCompanyUnitAddressesIndexedByCode(array $addressCodes): array
    {
        if ($addressCodes === []) {
            return [];
        }

        $addressRows = SpyCompanyUnitAddressQuery::create()
            ->where('LOWER(SpyCompanyUnitAddress.Key) IN ?', $this->lowerCaseCodes($addressCodes))
            ->select([
                SpyCompanyUnitAddressTableMap::COL_ID_COMPANY_UNIT_ADDRESS,
                SpyCompanyUnitAddressTableMap::COL_KEY,
                SpyCompanyUnitAddressTableMap::COL_FK_COMPANY,
            ])
            ->find();
        $addressesIndexedByCode = [];

        foreach ($addressRows as $addressRow) {
            $addressCode = (string)$addressRow[SpyCompanyUnitAddressTableMap::COL_KEY];
            $idCompany = $addressRow[SpyCompanyUnitAddressTableMap::COL_FK_COMPANY];
            $addressesIndexedByCode[$addressCode] = (new CompanyUnitAddressTransfer())
                ->setIdCompanyUnitAddress((int)$addressRow[SpyCompanyUnitAddressTableMap::COL_ID_COMPANY_UNIT_ADDRESS])
                ->setKey($addressCode)
                ->setFkCompany($idCompany === null ? null : (int)$idCompany);
        }

        return $addressesIndexedByCode;
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, int>
     */
    public function getCountryIdsIndexedByIso2Code(): array
    {
        return $this->readIdsIndexedByName(
            SpyCountryQuery::create()->select([SpyCountryTableMap::COL_ID_COUNTRY, SpyCountryTableMap::COL_ISO2_CODE]),
            SpyCountryTableMap::COL_ISO2_CODE,
            SpyCountryTableMap::COL_ID_COUNTRY,
        );
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, int>
     */
    public function getCompanyUnitAddressLabelIdsIndexedByName(): array
    {
        return $this->readIdsIndexedByName(
            SpyCompanyUnitAddressLabelQuery::create()->select([
                SpyCompanyUnitAddressLabelTableMap::COL_ID_COMPANY_UNIT_ADDRESS_LABEL,
                SpyCompanyUnitAddressLabelTableMap::COL_NAME,
            ]),
            SpyCompanyUnitAddressLabelTableMap::COL_NAME,
            SpyCompanyUnitAddressLabelTableMap::COL_ID_COMPANY_UNIT_ADDRESS_LABEL,
        );
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, int>
     */
    public function getPermissionIdsIndexedByKey(): array
    {
        return $this->readIdsIndexedByName(
            SpyPermissionQuery::create()->select([SpyPermissionTableMap::COL_ID_PERMISSION, SpyPermissionTableMap::COL_KEY]),
            SpyPermissionTableMap::COL_KEY,
            SpyPermissionTableMap::COL_ID_PERMISSION,
        );
    }

    /**
     * {@inheritDoc}
     *
     * @return array<int, int|null>
     */
    public function getParentCompanyBusinessUnitIdsIndexedByIdCompanyBusinessUnit(): array
    {
        $businessUnitRows = SpyCompanyBusinessUnitQuery::create()
            ->select([
                SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT,
                SpyCompanyBusinessUnitTableMap::COL_FK_PARENT_COMPANY_BUSINESS_UNIT,
            ])
            ->find();
        $parentIdsIndexedById = [];

        foreach ($businessUnitRows as $businessUnitRow) {
            $idCompanyBusinessUnit = (int)$businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT];
            $idParent = $businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_FK_PARENT_COMPANY_BUSINESS_UNIT];
            $parentIdsIndexedById[$idCompanyBusinessUnit] = $idParent === null ? null : (int)$idParent;
        }

        return $parentIdsIndexedById;
    }

    /**
     * {@inheritDoc}
     *
     * @param array<int> $companyBusinessUnitIds
     *
     * @return array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    public function getCompanyBusinessUnitsWithCompanyIndexedById(array $companyBusinessUnitIds): array
    {
        if ($companyBusinessUnitIds === []) {
            return [];
        }

        $companyBusinessUnitQuery = SpyCompanyBusinessUnitQuery::create()->filterByIdCompanyBusinessUnit_In($companyBusinessUnitIds);
        $companyBusinessUnitsIndexedById = $this->readCompanyBusinessUnitsIndexedById($companyBusinessUnitQuery);
        $parentIds = [];
        $companyIds = [];

        foreach ($companyBusinessUnitsIndexedById as $companyBusinessUnitTransfer) {
            $parentIds[] = $companyBusinessUnitTransfer->getFkParentCompanyBusinessUnit();
            $companyIds[] = $companyBusinessUnitTransfer->getFkCompanyOrFail();
        }

        $parentQuery = SpyCompanyBusinessUnitQuery::create()->filterByIdCompanyBusinessUnit_In(array_values(array_unique(array_filter($parentIds))));
        $parentsIndexedById = $this->readCompanyBusinessUnitsIndexedById($parentQuery);
        $companiesIndexedById = $this->readCompaniesIndexedById(array_values(array_unique($companyIds)));

        foreach ($companyBusinessUnitsIndexedById as $companyBusinessUnitTransfer) {
            $idParent = $companyBusinessUnitTransfer->getFkParentCompanyBusinessUnit() ?? 0;
            $companyBusinessUnitTransfer
                ->setCompany($companiesIndexedById[$companyBusinessUnitTransfer->getFkCompanyOrFail()] ?? null)
                ->setParentCompanyBusinessUnit($parentsIndexedById[$idParent] ?? null);
        }

        return $companyBusinessUnitsIndexedById;
    }

    /**
     * {@inheritDoc}
     *
     * @param array<int> $companyBusinessUnitIds
     *
     * @return array<int, array<\Generated\Shared\Transfer\CompanyUnitAddressTransfer>>
     */
    public function getCompanyUnitAddressesGroupedByIdCompanyBusinessUnit(array $companyBusinessUnitIds): array
    {
        if ($companyBusinessUnitIds === []) {
            return [];
        }

        $addressRows = SpyCompanyUnitAddressToCompanyBusinessUnitQuery::create()
            ->filterByFkCompanyBusinessUnit_In($companyBusinessUnitIds)
            ->joinCompanyUnitAddress()
            ->useCompanyUnitAddressQuery()
                ->joinCountry()
            ->endUse()
            ->orderBy(SpyCompanyUnitAddressToCompanyBusinessUnitTableMap::COL_ID_COMPANY_UNIT_ADDRESS_TO_COMPANY_BUSINESS_UNIT)
            ->select([
                SpyCompanyUnitAddressToCompanyBusinessUnitTableMap::COL_FK_COMPANY_BUSINESS_UNIT,
                SpyCompanyUnitAddressTableMap::COL_ID_COMPANY_UNIT_ADDRESS,
                SpyCompanyUnitAddressTableMap::COL_KEY,
                SpyCompanyUnitAddressTableMap::COL_ADDRESS1,
                SpyCompanyUnitAddressTableMap::COL_ADDRESS2,
                SpyCompanyUnitAddressTableMap::COL_ADDRESS3,
                SpyCompanyUnitAddressTableMap::COL_ZIP_CODE,
                SpyCompanyUnitAddressTableMap::COL_CITY,
                SpyCompanyUnitAddressTableMap::COL_COMMENT,
                SpyCountryTableMap::COL_ISO2_CODE,
            ])
            ->find();
        $addressesGroupedByIdCompanyBusinessUnit = [];

        foreach ($addressRows as $addressRow) {
            $idCompanyBusinessUnit = (int)$addressRow[SpyCompanyUnitAddressToCompanyBusinessUnitTableMap::COL_FK_COMPANY_BUSINESS_UNIT];
            $addressesGroupedByIdCompanyBusinessUnit[$idCompanyBusinessUnit][] = (new CompanyUnitAddressTransfer())
                ->setIdCompanyUnitAddress((int)$addressRow[SpyCompanyUnitAddressTableMap::COL_ID_COMPANY_UNIT_ADDRESS])
                ->setKey($addressRow[SpyCompanyUnitAddressTableMap::COL_KEY])
                ->setAddress1($addressRow[SpyCompanyUnitAddressTableMap::COL_ADDRESS1])
                ->setAddress2($addressRow[SpyCompanyUnitAddressTableMap::COL_ADDRESS2])
                ->setAddress3($addressRow[SpyCompanyUnitAddressTableMap::COL_ADDRESS3])
                ->setZipCode($addressRow[SpyCompanyUnitAddressTableMap::COL_ZIP_CODE])
                ->setCity($addressRow[SpyCompanyUnitAddressTableMap::COL_CITY])
                ->setComment($addressRow[SpyCompanyUnitAddressTableMap::COL_COMMENT])
                ->setIso2Code($addressRow[SpyCountryTableMap::COL_ISO2_CODE]);
        }

        return $addressesGroupedByIdCompanyBusinessUnit;
    }

    /**
     * {@inheritDoc}
     *
     * @param array<int> $companyUnitAddressIds
     *
     * @return array<int, array<string>>
     */
    public function getLabelNamesGroupedByIdCompanyUnitAddress(array $companyUnitAddressIds): array
    {
        if ($companyUnitAddressIds === []) {
            return [];
        }

        $labelRows = SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery::create()
            ->filterByFkCompanyUnitAddress_In($companyUnitAddressIds)
            ->joinCompanyUnitAddressLabel()
            ->orderBy(SpyCompanyUnitAddressLabelTableMap::COL_NAME)
            ->select([
                SpyCompanyUnitAddressLabelToCompanyUnitAddressTableMap::COL_FK_COMPANY_UNIT_ADDRESS,
                SpyCompanyUnitAddressLabelTableMap::COL_NAME,
            ])
            ->find();
        $labelNamesGroupedByIdAddress = [];

        foreach ($labelRows as $labelRow) {
            $idCompanyUnitAddress = (int)$labelRow[SpyCompanyUnitAddressLabelToCompanyUnitAddressTableMap::COL_FK_COMPANY_UNIT_ADDRESS];
            $labelNamesGroupedByIdAddress[$idCompanyUnitAddress][] = (string)$labelRow[SpyCompanyUnitAddressLabelTableMap::COL_NAME];
        }

        return $labelNamesGroupedByIdAddress;
    }

    public function getMaxNumberOfAddressesPerCompanyBusinessUnit(): int
    {
        /** @var string|int|null $numberOfAddresses */
        $numberOfAddresses = SpyCompanyUnitAddressToCompanyBusinessUnitQuery::create()
            ->groupBy(SpyCompanyUnitAddressToCompanyBusinessUnitTableMap::COL_FK_COMPANY_BUSINESS_UNIT)
            ->withColumn(
                sprintf('COUNT(%s)', SpyCompanyUnitAddressToCompanyBusinessUnitTableMap::COL_ID_COMPANY_UNIT_ADDRESS_TO_COMPANY_BUSINESS_UNIT),
                static::ALIAS_NUMBER_OF_ADDRESSES,
            )
            ->select([static::ALIAS_NUMBER_OF_ADDRESSES])
            ->orderBy(static::ALIAS_NUMBER_OF_ADDRESSES, Criteria::DESC)
            ->findOne();

        return max(static::MIN_NUMBER_OF_ADDRESSES, (int)$numberOfAddresses);
    }

    /**
     * @return array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    protected function readCompanyBusinessUnitsIndexedById(SpyCompanyBusinessUnitQuery $query): array
    {
        $businessUnitRows = $query
            ->select([
                SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT,
                SpyCompanyBusinessUnitTableMap::COL_KEY,
                SpyCompanyBusinessUnitTableMap::COL_NAME,
                SpyCompanyBusinessUnitTableMap::COL_FK_COMPANY,
                SpyCompanyBusinessUnitTableMap::COL_FK_PARENT_COMPANY_BUSINESS_UNIT,
                SpyCompanyBusinessUnitTableMap::COL_EMAIL,
                SpyCompanyBusinessUnitTableMap::COL_PHONE,
                SpyCompanyBusinessUnitTableMap::COL_EXTERNAL_URL,
                SpyCompanyBusinessUnitTableMap::COL_IBAN,
                SpyCompanyBusinessUnitTableMap::COL_BIC,
            ])
            ->find();
        $companyBusinessUnitsIndexedById = [];

        foreach ($businessUnitRows as $businessUnitRow) {
            $idCompanyBusinessUnit = (int)$businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT];
            $idParent = $businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_FK_PARENT_COMPANY_BUSINESS_UNIT];
            $companyBusinessUnitsIndexedById[$idCompanyBusinessUnit] = (new CompanyBusinessUnitTransfer())
                ->setIdCompanyBusinessUnit($idCompanyBusinessUnit)
                ->setKey($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_KEY])
                ->setName($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_NAME])
                ->setFkCompany((int)$businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_FK_COMPANY])
                ->setFkParentCompanyBusinessUnit($idParent === null ? null : (int)$idParent)
                ->setEmail($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_EMAIL])
                ->setPhone($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_PHONE])
                ->setExternalUrl($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_EXTERNAL_URL])
                ->setIban($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_IBAN])
                ->setBic($businessUnitRow[SpyCompanyBusinessUnitTableMap::COL_BIC]);
        }

        return $companyBusinessUnitsIndexedById;
    }

    /**
     * @param array<int> $companyIds
     *
     * @return array<int, \Generated\Shared\Transfer\CompanyTransfer>
     */
    protected function readCompaniesIndexedById(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        $companyRows = SpyCompanyQuery::create()
            ->filterByIdCompany_In($companyIds)
            ->select([
                SpyCompanyTableMap::COL_ID_COMPANY,
                SpyCompanyTableMap::COL_KEY,
                SpyCompanyTableMap::COL_NAME,
                SpyCompanyTableMap::COL_STATUS,
                SpyCompanyTableMap::COL_IS_ACTIVE,
            ])
            ->find();
        $companiesIndexedById = [];

        foreach ($companyRows as $companyRow) {
            $companiesIndexedById[(int)$companyRow[SpyCompanyTableMap::COL_ID_COMPANY]] = $this->mapCompanyRowToCompanyTransfer($companyRow);
        }

        return $companiesIndexedById;
    }

    /**
     * @param array<string, mixed> $companyRow
     */
    protected function mapCompanyRowToCompanyTransfer(array $companyRow): CompanyTransfer
    {
        return (new CompanyTransfer())
            ->setIdCompany((int)$companyRow[SpyCompanyTableMap::COL_ID_COMPANY])
            ->setKey($companyRow[SpyCompanyTableMap::COL_KEY])
            ->setName($companyRow[SpyCompanyTableMap::COL_NAME])
            ->setStatus(SpyCompanyTableMap::getValueSet(SpyCompanyTableMap::COL_STATUS)[(int)$companyRow[SpyCompanyTableMap::COL_STATUS]] ?? null)
            ->setIsActive((bool)$companyRow[SpyCompanyTableMap::COL_IS_ACTIVE]);
    }

    /**
     * @return array<string, int>
     */
    protected function readIdsIndexedByName(ModelCriteria $query, string $nameColumn, string $idColumn): array
    {
        $idsIndexedByName = [];

        foreach ($query->find() as $row) {
            $idsIndexedByName[(string)$row[$nameColumn]] = (int)$row[$idColumn];
        }

        return $idsIndexedByName;
    }

    /**
     * @param array<string> $codes
     *
     * @return array<string>
     */
    protected function lowerCaseCodes(array $codes): array
    {
        return array_values(array_unique(array_map(mb_strtolower(...), $codes)));
    }
}
