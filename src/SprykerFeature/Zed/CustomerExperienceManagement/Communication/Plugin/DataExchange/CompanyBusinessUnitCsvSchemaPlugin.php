<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\DataExchange;

use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportSchemaPluginInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Business\CustomerExperienceManagementFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\CustomerExperienceManagementConfig getConfig()
 * @method \SprykerFeature\Zed\CustomerExperienceManagement\Communication\CustomerExperienceManagementCommunicationFactory getFactory()
 */
class CompanyBusinessUnitCsvSchemaPlugin extends AbstractPlugin implements ImportSchemaPluginInterface, ExportSchemaPluginInterface
{
    protected const string TYPE = 'company-business-unit-csv-import';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getType(): string
    {
        return static::TYPE;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function getImportSteps(): array
    {
        return $this->getBusinessFactory()->createCompanyBusinessUnitImportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function getExportSteps(): array
    {
        return $this->getBusinessFactory()->createCompanyBusinessUnitExportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<int, array<string, string|bool>>
     */
    public function getSchema(): array
    {
        return [
            ['property_name_in_file' => 'Company Code', 'system_property_name' => 'company_code', 'is_required' => true],
            ['property_name_in_file' => 'Company Name', 'system_property_name' => 'company_name'],
            ['property_name_in_file' => 'Company Status', 'system_property_name' => 'company_status'],
            ['property_name_in_file' => 'Active', 'system_property_name' => 'company_is_active'],
            ['property_name_in_file' => 'Business Unit Code', 'system_property_name' => 'business_unit_code', 'is_required' => true],
            ['property_name_in_file' => 'Business Unit Name', 'system_property_name' => 'business_unit_name'],
            ['property_name_in_file' => 'Parent Business Unit Code', 'system_property_name' => 'parent_business_unit_code'],
            ['property_name_in_file' => 'Email', 'system_property_name' => 'email'],
            ['property_name_in_file' => 'Phone', 'system_property_name' => 'phone'],
            ['property_name_in_file' => 'External URL', 'system_property_name' => 'external_url'],
            ['property_name_in_file' => 'IBAN', 'system_property_name' => 'iban'],
            ['property_name_in_file' => 'BIC', 'system_property_name' => 'bic'],
            ['property_name_in_file' => 'Address Code ({n})', 'system_property_name' => 'address_code.{n}'],
            ['property_name_in_file' => 'Address Country ({n})', 'system_property_name' => 'address_country.{n}'],
            ['property_name_in_file' => 'Address Street ({n})', 'system_property_name' => 'address_street.{n}'],
            ['property_name_in_file' => 'Address Number ({n})', 'system_property_name' => 'address_number.{n}'],
            ['property_name_in_file' => 'Address Addition ({n})', 'system_property_name' => 'address_addition.{n}'],
            ['property_name_in_file' => 'Address Zip Code ({n})', 'system_property_name' => 'address_zip_code.{n}'],
            ['property_name_in_file' => 'Address City ({n})', 'system_property_name' => 'address_city.{n}'],
            ['property_name_in_file' => 'Address Comment ({n})', 'system_property_name' => 'address_comment.{n}'],
            ['property_name_in_file' => 'Address Labels ({n})', 'system_property_name' => 'address_labels.{n}'],
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getExportDataProvider(): ExportDataProviderInterface
    {
        return $this->getBusinessFactory()->createCompanyBusinessUnitExportDataProvider();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return $this->getBusinessFactory()->createCompanyBusinessUnitPlaceholderProvider();
    }
}
