<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\ImportStep\CompanyBusinessUnit;

use Generated\Shared\Transfer\ImportStepErrorTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitReaderInterface;

abstract class AbstractCompanyBusinessUnitImportStep implements ImportStepInterface, CacheResettableImportStepInterface
{
    protected CompanyBusinessUnitReaderInterface $companyBusinessUnitReader;

    /**
     * @var array<string, int>|null
     */
    protected static ?array $countryIdsIndexedByIso2CodeCache = null;

    /**
     * @var array<string, int>|null
     */
    protected static ?array $labelIdsIndexedByNameCache = null;

    /**
     * @var array<string, int>|null
     */
    protected static ?array $permissionIdsIndexedByKeyCache = null;

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$countryIdsIndexedByIso2CodeCache = null;
        static::$labelIdsIndexedByNameCache = null;
        static::$permissionIdsIndexedByKeyCache = null;
    }

    /**
     * @return array<string, int>
     */
    protected function getCountryIdsIndexedByIso2Code(): array
    {
        if (static::$countryIdsIndexedByIso2CodeCache === null) {
            static::$countryIdsIndexedByIso2CodeCache = $this->companyBusinessUnitReader->getCountryIdsIndexedByIso2Code();
        }

        return static::$countryIdsIndexedByIso2CodeCache;
    }

    /**
     * @return array<string, int>
     */
    protected function getLabelIdsIndexedByName(): array
    {
        if (static::$labelIdsIndexedByNameCache === null) {
            static::$labelIdsIndexedByNameCache = $this->companyBusinessUnitReader->getCompanyUnitAddressLabelIdsIndexedByName();
        }

        return static::$labelIdsIndexedByNameCache;
    }

    /**
     * @return array<string, int>
     */
    protected function getPermissionIdsIndexedByKey(): array
    {
        if (static::$permissionIdsIndexedByKeyCache === null) {
            static::$permissionIdsIndexedByKeyCache = $this->companyBusinessUnitReader->getPermissionIdsIndexedByKey();
        }

        return static::$permissionIdsIndexedByKeyCache;
    }

    /**
     * @param array<string> $errorMessages
     */
    protected function addErrors(ImportStepResponseTransfer $importStepResponseTransfer, int $rowNumber, array $errorMessages): void
    {
        $importStepResponseTransfer->setIsSuccessful(false);

        foreach ($errorMessages as $errorMessage) {
            $importStepResponseTransfer->addError((new ImportStepErrorTransfer())->setCsvRowNumber($rowNumber)->setErrorMessage($errorMessage));
        }
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     *
     * @return array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer>
     */
    protected function indexCompanyBusinessUnitsByCode(array $companyBusinessUnitsIndexedById): array
    {
        $companyBusinessUnitsIndexedByCode = [];

        foreach ($companyBusinessUnitsIndexedById as $companyBusinessUnitTransfer) {
            $code = $companyBusinessUnitTransfer->getKey();

            if ($code !== null && $code !== '') {
                $companyBusinessUnitsIndexedByCode[$code] = $companyBusinessUnitTransfer;
            }
        }

        return $companyBusinessUnitsIndexedByCode;
    }
}
