<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataExport\PlaceholderProvider\CompanyBusinessUnit;

use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;

class CompanyBusinessUnitPlaceholderProvider implements ColumnPlaceholderProviderInterface
{
    protected const string PLACEHOLDER_NUMBER = 'n';

    protected const int FIRST_ADDRESS_NUMBER = 1;

    public function __construct(
        protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, array<string>>
     */
    public function getPlaceholderValues(): array
    {
        return [
            static::PLACEHOLDER_NUMBER => array_map(
                static fn (int $number): string => (string)$number,
                range(static::FIRST_ADDRESS_NUMBER, $this->companyBusinessUnitReader->getMaxNumberOfAddressesPerCompanyBusinessUnit()),
            ),
        ];
    }
}
