<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterDataSourceConfigurationTransfer;
use Spryker\Zed\Company\Business\CompanyFacadeInterface;
use Spryker\Zed\CompanyBusinessUnit\Business\CompanyBusinessUnitFacadeInterface;
use Spryker\Zed\CompanyRole\Business\CompanyRoleFacadeInterface;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use Spryker\Zed\CustomerGroup\Business\CustomerGroupFacadeInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use Spryker\Zed\DataImport\Business\DataImportFactoryTrait;
use Spryker\Zed\DataImport\Business\Model\DataImporterInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBroker;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetWriterInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Checker\ProductListDeleteChecker;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Checker\ProductListDeleteCheckerInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\DataProvider\CompanyBusinessUnit\CompanyBusinessUnitExportDataProvider;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\ExportStep\CompanyBusinessUnit\CompanyBusinessUnitCoreExportStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\ExportStep\CompanyBusinessUnit\CompanyUnitAddressExportStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\PlaceholderProvider\CompanyBusinessUnit\CompanyBusinessUnitPlaceholderProvider;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit\CompanyBusinessUnitValidationStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit\CompanyBusinessUnitWriteStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit\CompanyUnitAddressWriteStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReader;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReader;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\PredefinedCompanyRoleReader;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\PredefinedCompanyRoleReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step\CompanyBusinessUnitKeyToIdCompanyBusinessUnitStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step\CompanyKeyToIdCompanyStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step\CustomerGroupNameToIdCustomerGroupStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step\CustomerGroupWriterStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step\CustomerReferenceToIdCustomerStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step\ProductListKeyToIdProductListStep;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitCodeSpellingValidator;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitCodeSpellingValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitParentValidator;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitParentValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitValidator;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitValueFormatValidator;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyBusinessUnitValueFormatValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyUnitAddressValidator;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyUnitAddressValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyValidator;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit\CompanyValidatorInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyBusinessUnitWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyBusinessUnitWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyUnitAddressWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyUnitAddressWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CompanyBusinessUnit\CompanyWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CustomerGroupCompanyBusinessUnitDataSetWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CustomerGroupCompanyDataSetWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CustomerGroupCustomerDataSetWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Writer\CustomerGroupProductListDataSetWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Expander\CustomerGroupQueryJoinExpander;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Expander\CustomerGroupQueryJoinExpanderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Expander\CustomerProductListCollectionExpander;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Expander\CustomerProductListCollectionExpanderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Reader\AssignedEntityNameReader;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Reader\AssignedEntityNameReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Reader\CompanyUserCustomerGroupReader;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Reader\CompanyUserCustomerGroupReaderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Resolver\CompanyBusinessUnitAncestorResolver;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Resolver\CompanyBusinessUnitAncestorResolverInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer\CustomerGroupCompanyBusinessUnitRelationWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer\CustomerGroupCompanyBusinessUnitRelationWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer\CustomerGroupCompanyRelationWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer\CustomerGroupCompanyRelationWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer\CustomerGroupProductListRelationWriter;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\Writer\CustomerGroupProductListRelationWriterInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementDependencyProvider;

/**
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementEntityManagerInterface getEntityManager()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Persistence\CustomerExperienceManagementRepositoryInterface getRepository()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementConfig getConfig()
 *
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
class CustomerExperienceManagementBusinessFactory extends AbstractBusinessFactory
{
    use DataImportFactoryTrait;

    public function createCustomerGroupCompanyRelationWriter(): CustomerGroupCompanyRelationWriterInterface
    {
        return new CustomerGroupCompanyRelationWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerGroupCompanyBusinessUnitRelationWriter(): CustomerGroupCompanyBusinessUnitRelationWriterInterface
    {
        return new CustomerGroupCompanyBusinessUnitRelationWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerGroupProductListRelationWriter(): CustomerGroupProductListRelationWriterInterface
    {
        return new CustomerGroupProductListRelationWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerProductListCollectionExpander(): CustomerProductListCollectionExpanderInterface
    {
        return new CustomerProductListCollectionExpander(
            $this->getCustomerGroupFacade(),
            $this->getRepository(),
        );
    }

    public function createProductListDeleteChecker(): ProductListDeleteCheckerInterface
    {
        return new ProductListDeleteChecker($this->getRepository());
    }

    public function createCompanyUserCustomerGroupReader(): CompanyUserCustomerGroupReaderInterface
    {
        return new CompanyUserCustomerGroupReader(
            $this->getRepository(),
            $this->createCompanyBusinessUnitAncestorResolver(),
        );
    }

    public function createCompanyBusinessUnitAncestorResolver(): CompanyBusinessUnitAncestorResolverInterface
    {
        return new CompanyBusinessUnitAncestorResolver();
    }

    public function getCustomerGroupDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface $dataImporter */
        $dataImporter = $this->getCsvDataImporter(
            $this->getConfig()->getCustomerGroupDataImporterConfiguration(),
            $dataImporterConfigurationTransfer,
        );

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createTransactionAwareDataSetStepBroker();
        $dataSetStepBroker->addStep($this->createCustomerGroupWriterStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);

        return $dataImporter;
    }

    public function getCustomerGroupCompanyDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface&\Spryker\Zed\DataImport\Business\Model\DataImporterDataSetWriterAwareInterface $dataImporter */
        $dataImporter = $this->getCsvDataImporterWriterAware(
            $this->getConfig()->getCustomerGroupCompanyDataImporterConfiguration(),
            $dataImporterConfigurationTransfer,
        );

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createDataSetStepBroker();
        $dataSetStepBroker
            ->addStep($this->createCustomerGroupNameToIdCustomerGroupStep())
            ->addStep($this->createCompanyKeyToIdCompanyStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);
        $dataImporter->setDataSetWriter($this->createCustomerGroupCompanyDataSetWriter());

        return $dataImporter;
    }

    public function getCustomerGroupCompanyBusinessUnitDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface&\Spryker\Zed\DataImport\Business\Model\DataImporterDataSetWriterAwareInterface $dataImporter */
        $dataImporter = $this->getCsvDataImporterWriterAware(
            $this->getConfig()->getCustomerGroupCompanyBusinessUnitDataImporterConfiguration(),
            $dataImporterConfigurationTransfer,
        );

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createDataSetStepBroker();
        $dataSetStepBroker
            ->addStep($this->createCustomerGroupNameToIdCustomerGroupStep())
            ->addStep($this->createCompanyBusinessUnitKeyToIdCompanyBusinessUnitStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);
        $dataImporter->setDataSetWriter($this->createCustomerGroupCompanyBusinessUnitDataSetWriter());

        return $dataImporter;
    }

    public function getCustomerGroupProductListDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface&\Spryker\Zed\DataImport\Business\Model\DataImporterDataSetWriterAwareInterface $dataImporter */
        $dataImporter = $this->getCsvDataImporterWriterAware(
            $this->getConfig()->getCustomerGroupProductListDataImporterConfiguration(),
            $dataImporterConfigurationTransfer,
        );

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createDataSetStepBroker();
        $dataSetStepBroker
            ->addStep($this->createCustomerGroupNameToIdCustomerGroupStep())
            ->addStep($this->createProductListKeyToIdProductListStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);
        $dataImporter->setDataSetWriter($this->createCustomerGroupProductListDataSetWriter());

        return $dataImporter;
    }

    public function getCustomerGroupCustomerDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface&\Spryker\Zed\DataImport\Business\Model\DataImporterDataSetWriterAwareInterface $dataImporter */
        $dataImporter = $this->getCsvDataImporterWriterAware(
            $this->getConfig()->getCustomerGroupCustomerDataImporterConfiguration(),
            $dataImporterConfigurationTransfer,
        );

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createDataSetStepBroker();
        $dataSetStepBroker
            ->addStep($this->createCustomerGroupNameToIdCustomerGroupStep())
            ->addStep($this->createCustomerReferenceToIdCustomerStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);
        $dataImporter->setDataSetWriter($this->createCustomerGroupCustomerDataSetWriter());

        return $dataImporter;
    }

    public function getCsvDataImporter(
        DataImporterDataSourceConfigurationTransfer $dataImporterDataSourceConfigurationTransfer,
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        return $dataImporterConfigurationTransfer?->getReaderConfiguration() !== null
            ? $this->getDataImportFactory()->getCsvDataImporterFromConfig($dataImporterConfigurationTransfer)
            : $this->getCsvDataImporterFromConfig($dataImporterDataSourceConfigurationTransfer);
    }

    public function getCsvDataImporterWriterAware(
        DataImporterDataSourceConfigurationTransfer $dataImporterDataSourceConfigurationTransfer,
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface $dataImporter */
        $dataImporter = $this->getDataImportFactory()->getCsvDataImporterWriterAwareFromConfig(
            $dataImporterConfigurationTransfer?->getReaderConfiguration() !== null
                ? $dataImporterConfigurationTransfer
                : $this->buildImporterConfiguration($dataImporterDataSourceConfigurationTransfer),
        );

        return $dataImporter;
    }

    public function createDataSetStepBroker(): DataSetStepBrokerInterface
    {
        return new DataSetStepBroker();
    }

    public function createCustomerGroupWriterStep(): DataImportStepInterface
    {
        return new CustomerGroupWriterStep();
    }

    public function createCustomerGroupNameToIdCustomerGroupStep(): DataImportStepInterface
    {
        return new CustomerGroupNameToIdCustomerGroupStep();
    }

    public function createCompanyKeyToIdCompanyStep(): DataImportStepInterface
    {
        return new CompanyKeyToIdCompanyStep();
    }

    public function createProductListKeyToIdProductListStep(): DataImportStepInterface
    {
        return new ProductListKeyToIdProductListStep();
    }

    public function createCompanyBusinessUnitKeyToIdCompanyBusinessUnitStep(): DataImportStepInterface
    {
        return new CompanyBusinessUnitKeyToIdCompanyBusinessUnitStep();
    }

    public function createCustomerReferenceToIdCustomerStep(): DataImportStepInterface
    {
        return new CustomerReferenceToIdCustomerStep();
    }

    public function createCustomerGroupCompanyDataSetWriter(): DataSetWriterInterface
    {
        return new CustomerGroupCompanyDataSetWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerGroupProductListDataSetWriter(): DataSetWriterInterface
    {
        return new CustomerGroupProductListDataSetWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerGroupCompanyBusinessUnitDataSetWriter(): DataSetWriterInterface
    {
        return new CustomerGroupCompanyBusinessUnitDataSetWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerGroupCustomerDataSetWriter(): DataSetWriterInterface
    {
        return new CustomerGroupCustomerDataSetWriter(
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createCustomerGroupQueryJoinExpander(): CustomerGroupQueryJoinExpanderInterface
    {
        return new CustomerGroupQueryJoinExpander();
    }

    public function createAssignedEntityNameReader(): AssignedEntityNameReaderInterface
    {
        return new AssignedEntityNameReader(
            $this->getCustomerFacade(),
            $this->getCompanyFacade(),
            $this->getCompanyBusinessUnitFacade(),
        );
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function createCompanyBusinessUnitImportSteps(): array
    {
        return [
            $this->createCompanyBusinessUnitValidationStep(),
            $this->createCompanyBusinessUnitWriteStep(),
            $this->createCompanyUnitAddressWriteStep(),
        ];
    }

    public function createCompanyBusinessUnitValidationStep(): ImportStepInterface
    {
        return new CompanyBusinessUnitValidationStep(
            $this->createCompanyBusinessUnitReader(),
            $this->createCompanyBusinessUnitRowReader(),
            $this->createCompanyValidator(),
            $this->createCompanyBusinessUnitValidator(),
            $this->createCompanyBusinessUnitParentValidator(),
            $this->createCompanyUnitAddressValidator(),
            $this->createCompanyBusinessUnitCodeSpellingValidator(),
        );
    }

    public function createCompanyBusinessUnitWriteStep(): ImportStepInterface
    {
        return new CompanyBusinessUnitWriteStep(
            $this->createCompanyBusinessUnitReader(),
            $this->createCompanyBusinessUnitRowReader(),
            $this->createCompanyWriter(),
            $this->createCompanyBusinessUnitWriter(),
            $this->createPredefinedCompanyRoleReader(),
        );
    }

    public function createCompanyUnitAddressWriteStep(): ImportStepInterface
    {
        return new CompanyUnitAddressWriteStep(
            $this->createCompanyBusinessUnitReader(),
            $this->createCompanyBusinessUnitRowReader(),
            $this->createCompanyUnitAddressWriter(),
        );
    }

    public function createCompanyBusinessUnitReader(): CompanyBusinessUnitReaderInterface
    {
        return new CompanyBusinessUnitReader();
    }

    public function createCompanyBusinessUnitRowReader(): CompanyBusinessUnitRowReaderInterface
    {
        return new CompanyBusinessUnitRowReader();
    }

    public function createCompanyValidator(): CompanyValidatorInterface
    {
        return new CompanyValidator($this->createCompanyBusinessUnitRowReader(), $this->createCompanyBusinessUnitValueFormatValidator());
    }

    public function createCompanyBusinessUnitValidator(): CompanyBusinessUnitValidatorInterface
    {
        return new CompanyBusinessUnitValidator($this->createCompanyBusinessUnitRowReader(), $this->createCompanyBusinessUnitValueFormatValidator());
    }

    public function createCompanyBusinessUnitParentValidator(): CompanyBusinessUnitParentValidatorInterface
    {
        return new CompanyBusinessUnitParentValidator($this->createCompanyBusinessUnitRowReader(), $this->createCompanyBusinessUnitValueFormatValidator());
    }

    public function createCompanyUnitAddressValidator(): CompanyUnitAddressValidatorInterface
    {
        return new CompanyUnitAddressValidator($this->createCompanyBusinessUnitRowReader(), $this->createCompanyBusinessUnitValueFormatValidator());
    }

    public function createCompanyBusinessUnitValueFormatValidator(): CompanyBusinessUnitValueFormatValidatorInterface
    {
        return new CompanyBusinessUnitValueFormatValidator($this->createCompanyBusinessUnitRowReader());
    }

    public function createCompanyBusinessUnitCodeSpellingValidator(): CompanyBusinessUnitCodeSpellingValidatorInterface
    {
        return new CompanyBusinessUnitCodeSpellingValidator($this->createCompanyBusinessUnitRowReader(), $this->createCompanyBusinessUnitValueFormatValidator());
    }

    public function createCompanyWriter(): CompanyWriterInterface
    {
        return new CompanyWriter($this->createCompanyBusinessUnitRowReader());
    }

    public function createPredefinedCompanyRoleReader(): PredefinedCompanyRoleReaderInterface
    {
        return new PredefinedCompanyRoleReader($this->getConfig(), $this->getCompanyRoleFacade());
    }

    public function createCompanyBusinessUnitWriter(): CompanyBusinessUnitWriterInterface
    {
        return new CompanyBusinessUnitWriter($this->createCompanyBusinessUnitRowReader());
    }

    public function createCompanyUnitAddressWriter(): CompanyUnitAddressWriterInterface
    {
        return new CompanyUnitAddressWriter($this->createCompanyBusinessUnitRowReader());
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function createCompanyBusinessUnitExportSteps(): array
    {
        return [
            $this->createCompanyBusinessUnitCoreExportStep(),
            $this->createCompanyUnitAddressExportStep(),
        ];
    }

    public function createCompanyBusinessUnitCoreExportStep(): ExportStepInterface
    {
        return new CompanyBusinessUnitCoreExportStep($this->createCompanyBusinessUnitReader());
    }

    public function createCompanyUnitAddressExportStep(): ExportStepInterface
    {
        return new CompanyUnitAddressExportStep($this->createCompanyBusinessUnitReader());
    }

    public function createCompanyBusinessUnitExportDataProvider(): ExportDataProviderInterface
    {
        return new CompanyBusinessUnitExportDataProvider($this->createCompanyBusinessUnitReader());
    }

    public function createCompanyBusinessUnitPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return new CompanyBusinessUnitPlaceholderProvider($this->createCompanyBusinessUnitReader());
    }

    public function getCustomerGroupFacade(): CustomerGroupFacadeInterface
    {
        return $this->getProvidedDependency(CustomerExperienceManagementDependencyProvider::FACADE_CUSTOMER_GROUP);
    }

    public function getCustomerFacade(): CustomerFacadeInterface
    {
        return $this->getProvidedDependency(CustomerExperienceManagementDependencyProvider::FACADE_CUSTOMER);
    }

    public function getCompanyFacade(): CompanyFacadeInterface
    {
        return $this->getProvidedDependency(CustomerExperienceManagementDependencyProvider::FACADE_COMPANY);
    }

    public function getCompanyBusinessUnitFacade(): CompanyBusinessUnitFacadeInterface
    {
        return $this->getProvidedDependency(CustomerExperienceManagementDependencyProvider::FACADE_COMPANY_BUSINESS_UNIT);
    }

    public function getCompanyRoleFacade(): CompanyRoleFacadeInterface
    {
        return $this->getProvidedDependency(CustomerExperienceManagementDependencyProvider::FACADE_COMPANY_ROLE);
    }
}
