<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Company\Persistence\SpyCompany;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyRole\Persistence\SpyCompanyRole;
use Orm\Zed\CompanyRole\Persistence\SpyCompanyRoleToPermission;
use Spryker\Zed\Company\Dependency\CompanyEvents;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyWriter implements CompanyWriterInterface
{
    use TransactionTrait;

    protected const string EVENT_ENTITY_SPY_COMPANY_CREATE = 'Entity.spy_company.create';

    protected const string PERMISSION_CONFIGURATION_DEFAULT = '[]';

    public function __construct(protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader)
    {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, string> $row
     * @param array<string, int> $permissionIdsIndexedByKey
     * @param array<\Generated\Shared\Transfer\CompanyRoleTransfer> $companyRoleTransfers
     */
    public function saveCompany(
        array $row,
        array $permissionIdsIndexedByKey,
        array $companyRoleTransfers,
        ImportStepResponseTransfer $importStepResponseTransfer,
        ?CompanyTransfer $companyTransfer
    ): CompanyTransfer {
        return $this->getTransactionHandler()->handleTransaction(
            fn (): CompanyTransfer => $this->executeSaveCompanyTransaction($row, $permissionIdsIndexedByKey, $companyRoleTransfers, $importStepResponseTransfer, $companyTransfer),
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $permissionIdsIndexedByKey
     * @param array<\Generated\Shared\Transfer\CompanyRoleTransfer> $companyRoleTransfers
     */
    protected function executeSaveCompanyTransaction(
        array $row,
        array $permissionIdsIndexedByKey,
        array $companyRoleTransfers,
        ImportStepResponseTransfer $importStepResponseTransfer,
        ?CompanyTransfer $companyTransfer
    ): CompanyTransfer {
        $companyEntity = $companyTransfer === null
            ? new SpyCompany()
            : SpyCompanyQuery::create()->filterByIdCompany($companyTransfer->getIdCompanyOrFail())->findOneOrCreate();
        $isNewCompany = $companyEntity->isNew();

        if ($isNewCompany) {
            $companyEntity->setKey($this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_CODE));
        }

        $this->mapRowToCompanyEntity($row, $companyEntity);
        $isModified = $companyEntity->isModified();
        $companyEntity->save();

        if ($isNewCompany) {
            $this->createPredefinedCompanyRoles($companyEntity->getIdCompany(), $permissionIdsIndexedByKey, $companyRoleTransfers);
        }

        if ($isModified) {
            $importStepResponseTransfer->addPublishEvent((new ImportPublishEventTransfer())
                ->setEventName($isNewCompany ? static::EVENT_ENTITY_SPY_COMPANY_CREATE : CompanyEvents::ENTITY_SPY_COMPANY_UPDATE)
                ->setEntityId($companyEntity->getIdCompany()));
        }

        return (new CompanyTransfer())
            ->setIdCompany($companyEntity->getIdCompany())
            ->setKey($companyEntity->getKey())
            ->setName($companyEntity->getName())
            ->setStatus($companyEntity->getStatus())
            ->setIsActive($companyEntity->getIsActive());
    }

    /**
     * @param array<string, string> $row
     */
    protected function mapRowToCompanyEntity(array $row, SpyCompany $companyEntity): void
    {
        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_NAME)) {
            $companyEntity->setName($this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_NAME));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_STATUS)) {
            $status = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_STATUS);
            $companyEntity->setStatus(strtolower($status));
        }

        if ($this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_IS_ACTIVE)) {
            $isActive = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_COMPANY_IS_ACTIVE);
            $companyEntity->setIsActive(strtolower($isActive) === CompanyBusinessUnitDataSetInterface::FLAG_YES);
        }
    }

    /**
     * @param array<string, int> $permissionIdsIndexedByKey
     * @param array<\Generated\Shared\Transfer\CompanyRoleTransfer> $companyRoleTransfers
     */
    protected function createPredefinedCompanyRoles(int $idCompany, array $permissionIdsIndexedByKey, array $companyRoleTransfers): void
    {
        foreach ($companyRoleTransfers as $companyRoleTransfer) {
            $companyRoleEntity = (new SpyCompanyRole())
                ->setFkCompany($idCompany)
                ->setName($companyRoleTransfer->getNameOrFail())
                ->setIsDefault((bool)$companyRoleTransfer->getIsDefault());
            $companyRoleEntity->save();

            foreach ($companyRoleTransfer->getPermissionCollection()?->getPermissions() ?? [] as $permissionTransfer) {
                $idPermission = $permissionIdsIndexedByKey[$permissionTransfer->getKeyOrFail()] ?? null;

                if ($idPermission === null) {
                    continue;
                }

                (new SpyCompanyRoleToPermission())
                    ->setFkCompanyRole($companyRoleEntity->getIdCompanyRole())
                    ->setFkPermission($idPermission)
                    ->setConfiguration(static::PERMISSION_CONFIGURATION_DEFAULT)
                    ->save();
            }
        }
    }
}
