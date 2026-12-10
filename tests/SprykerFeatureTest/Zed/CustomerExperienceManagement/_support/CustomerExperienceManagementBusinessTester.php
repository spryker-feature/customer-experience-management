<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\CustomerExperienceManagement;

use Codeception\Actor;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Company\Persistence\SpyCompany;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnit;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Orm\Zed\CompanyRole\Persistence\SpyCompanyRoleQuery;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddress;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddressQuery;
use Orm\Zed\CompanyUnitAddress\Persistence\SpyCompanyUnitAddressToCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\SpyCompanyUnitAddressLabelQuery;
use Orm\Zed\CompanyUnitAddressLabel\Persistence\SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementBusinessFactory;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementFacade;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementFacadeInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\DataExchange\CompanyBusinessUnitCsvSchemaPlugin;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementPersistenceFactory;
use SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementRepository;

/**
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method \Codeception\Lib\Friend haveFriend($name, $actorClass = null)
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementFacadeInterface getFacade()
 *
 * @SuppressWarnings(PHPMD)
 */
class CustomerExperienceManagementBusinessTester extends Actor
{
    use _generated\CustomerExperienceManagementBusinessTesterActions;

    public function haveCompanyNamed(string $name): CompanyTransfer
    {
        return $this->haveCompany([CompanyTransfer::NAME => $name]);
    }

    public function haveCompanyBusinessUnitNamed(CompanyTransfer $companyTransfer, string $name): CompanyBusinessUnitTransfer
    {
        return $this->haveCompanyBusinessUnit([
            CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyBusinessUnitTransfer::NAME => $name,
        ]);
    }

    public function getFacadeWithCustomerGroupMembershipCollectionMaxLimit(
        int $customerGroupMembershipCollectionMaxLimit
    ): CustomerExperienceManagementFacadeInterface {
        /** @var \SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementConfig $customerExperienceManagementConfig */
        $customerExperienceManagementConfig = $this->mockConfigMethod(
            'getCustomerGroupMembershipCollectionMaxLimit',
            $customerGroupMembershipCollectionMaxLimit,
        );
        $customerExperienceManagementRepository = (new CustomerExperienceManagementRepository())
            ->setFactory((new CustomerExperienceManagementPersistenceFactory())->setConfig($customerExperienceManagementConfig));

        return (new CustomerExperienceManagementFacade())->setRepository($customerExperienceManagementRepository);
    }

    public function getBusinessFactory(): CustomerExperienceManagementBusinessFactory
    {
        /** @var \SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementBusinessFactory $customerExperienceManagementBusinessFactory */
        $customerExperienceManagementBusinessFactory = $this->getFactory();

        return $customerExperienceManagementBusinessFactory;
    }

    public function resetCompanyBusinessUnitImportCaches(): void
    {
        foreach ($this->getBusinessFactory()->createCompanyBusinessUnitImportSteps() as $importStep) {
            if ($importStep instanceof CacheResettableImportStepInterface) {
                $importStep->resetCache();
            }
        }
    }

    /**
     * @return array{0: array<int, array<string, string>>, 1: array<string, string>}
     */
    public function loadCompanyBusinessUnitFixture(string $fileName): array
    {
        $handle = fopen(codecept_data_dir($fileName), 'r');
        $this->assertNotFalse($handle);
        $headers = fgetcsv($handle, null, ',', '"', '\\');
        $this->assertIsArray($headers);
        $rowsIndexedByHeader = [];
        $rowNumber = 1;

        while (($rawRow = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $rowNumber++;
            $rowsIndexedByHeader[$rowNumber] = array_combine(array_map(static fn (mixed $header): string => (string)$header, $headers), array_map(static fn (mixed $value): string => (string)$value, $rawRow));
        }

        fclose($handle);

        return $this->mapCompanyBusinessUnitRows($rowsIndexedByHeader);
    }

    /**
     * @param array<int, array<string, string>> $rowsIndexedByHeader
     *
     * @return array{0: array<int, array<string, string>>, 1: array<string, string>}
     */
    public function mapCompanyBusinessUnitRows(array $rowsIndexedByHeader): array
    {
        $rows = [];
        $propertyNamesInFile = [];

        foreach ($rowsIndexedByHeader as $rowNumber => $rowIndexedByHeader) {
            foreach ($rowIndexedByHeader as $header => $value) {
                $systemName = $this->mapCompanyBusinessUnitHeader($header);
                $rows[$rowNumber][$systemName] = $value;
                $propertyNamesInFile[$systemName] = $header;
            }
        }

        return [$rows, $propertyNamesInFile];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     */
    public function createCompanyBusinessUnitImportStepRequest(array $rows, array $propertyNamesInFile): ImportStepRequestTransfer
    {
        return (new ImportStepRequestTransfer())
            ->setImportType((new CompanyBusinessUnitCsvSchemaPlugin())->getType())
            ->setRows($rows)
            ->setPropertyNamesInFile($propertyNamesInFile);
    }

    public function haveCompanyUnitAddressLabel(string $name): void
    {
        $labelEntity = SpyCompanyUnitAddressLabelQuery::create()->filterByName($name)->findOneOrCreate();

        if ($labelEntity->isNew()) {
            $labelEntity->save();
        }
    }

    public function findCompanyEntityByKey(string $key): ?SpyCompany
    {
        return SpyCompanyQuery::create()->filterByKey($key)->findOne();
    }

    public function findCompanyBusinessUnitEntityByKey(string $key): ?SpyCompanyBusinessUnit
    {
        return SpyCompanyBusinessUnitQuery::create()->filterByKey($key)->findOne();
    }

    public function findCompanyUnitAddressEntityByKey(string $key): ?SpyCompanyUnitAddress
    {
        return SpyCompanyUnitAddressQuery::create()->filterByKey($key)->findOne();
    }

    /**
     * @return array<string>
     */
    public function getCompanyUnitAddressCodesOfCompanyBusinessUnit(string $businessUnitKey): array
    {
        $addressCodes = [];
        $relationEntities = SpyCompanyUnitAddressToCompanyBusinessUnitQuery::create()
            ->useCompanyBusinessUnitQuery()
                ->filterByKey($businessUnitKey)
            ->endUse()
            ->find();

        foreach ($relationEntities as $relationEntity) {
            $addressCodes[] = (string)$relationEntity->getCompanyUnitAddress()->getKey();
        }

        sort($addressCodes);

        return $addressCodes;
    }

    /**
     * @return array<string>
     */
    public function getLabelNamesOfCompanyUnitAddress(string $addressKey): array
    {
        $labelNames = [];
        $relationEntities = SpyCompanyUnitAddressLabelToCompanyUnitAddressQuery::create()
            ->useCompanyUnitAddressQuery()
                ->filterByKey($addressKey)
            ->endUse()
            ->find();

        foreach ($relationEntities as $relationEntity) {
            $labelNames[] = (string)$relationEntity->getCompanyUnitAddressLabel()->getName();
        }

        sort($labelNames);

        return $labelNames;
    }

    /**
     * @return array<string, bool>
     */
    public function getCompanyRoleDefaultFlagsIndexedByName(string $companyKey): array
    {
        $defaultFlagsIndexedByName = [];
        $companyRoleEntities = SpyCompanyRoleQuery::create()
            ->useCompanyQuery()
                ->filterByKey($companyKey)
            ->endUse()
            ->find();

        foreach ($companyRoleEntities as $companyRoleEntity) {
            $defaultFlagsIndexedByName[$companyRoleEntity->getName()] = $companyRoleEntity->getIsDefault();
        }

        return $defaultFlagsIndexedByName;
    }

    protected function mapCompanyBusinessUnitHeader(string $header): string
    {
        foreach ((new CompanyBusinessUnitCsvSchemaPlugin())->getSchema() as $schemaEntry) {
            $headerPattern = sprintf('/^%s$/', str_replace(preg_quote('{n}', '/'), '(\\d+)', preg_quote((string)$schemaEntry['property_name_in_file'], '/')));

            if (preg_match($headerPattern, $header, $matches)) {
                return str_replace('{n}', $matches[1] ?? '', (string)$schemaEntry['system_property_name']);
            }
        }

        return $header;
    }
}
