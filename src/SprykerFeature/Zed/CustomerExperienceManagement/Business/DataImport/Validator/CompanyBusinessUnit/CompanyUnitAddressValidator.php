<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Validator\CompanyBusinessUnit;

use Generated\Shared\Transfer\CompanyTransfer;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit\CompanyBusinessUnitDataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Reader\CompanyBusinessUnit\CompanyBusinessUnitRowReaderInterface;

class CompanyUnitAddressValidator implements CompanyUnitAddressValidatorInterface
{
    protected const int ADDRESS_FIELD_MAX_LENGTH = 255;

    protected const int ZIP_CODE_MAX_LENGTH = 10;

    public function __construct(
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyBusinessUnitValueFormatValidatorInterface $companyBusinessUnitValueFormatValidator,
    ) {
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyUnitAddressTransfer> $addressesIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidAddressCode
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, int> $labelIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateAddresses(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $addressesIndexedByCode,
        array $companyCodesIndexedByValidAddressCode,
        array $countryIdsIndexedByIso2Code,
        array $labelIdsIndexedByName,
        array $propertyNamesInFile
    ): array {
        $addressCellsIndexedBySlot = $this->companyBusinessUnitRowReader->getAddressCellsIndexedBySlot($row);
        $errorMessages = [];

        foreach ($addressCellsIndexedBySlot as $slot => $addressCells) {
            $addressCode = $addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE] ?? '';
            $addressTransfer = $addressesIndexedByCode[$addressCode] ?? null;

            if ($addressCode !== '' && !$this->companyBusinessUnitRowReader->isOwnedByCompanyOfRow($row, $addressCode, $companyTransfer, $addressTransfer?->getFkCompany(), $companyCodesIndexedByValidAddressCode)) {
                $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                    $addressCode,
                    $this->companyBusinessUnitRowReader->getAddressColumn(CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE, (string)$slot),
                    'the address belongs to another company',
                    'an address code of this company or a new one',
                    $propertyNamesInFile,
                );

                continue;
            }

            $isNewAddress = $addressTransfer === null && !isset($companyCodesIndexedByValidAddressCode[$addressCode]);
            $addressErrorMessages = $this->validateAddress(
                $addressCells,
                (string)$slot,
                $isNewAddress,
                $countryIdsIndexedByIso2Code,
                $labelIdsIndexedByName,
                $propertyNamesInFile,
            );
            $errorMessages = [...$errorMessages, ...$addressErrorMessages];
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $addressCells
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, int> $labelIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function validateAddress(
        array $addressCells,
        string $slot,
        bool $isNewAddress,
        array $countryIdsIndexedByIso2Code,
        array $labelIdsIndexedByName,
        array $propertyNamesInFile
    ): array {
        $addressCode = $addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE] ?? '';
        $addressCodeColumn = $this->companyBusinessUnitRowReader->getAddressColumn(CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE, $slot);
        $hasAddressDetails = $this->companyBusinessUnitRowReader->hasAddressDetails($addressCells);
        $hasLabels = ($addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS] ?? '') !== '';

        if ($addressCode === '' && ($hasAddressDetails || $hasLabels)) {
            return [$this->companyBusinessUnitValueFormatValidator->createRequiredValueErrorMessage($addressCodeColumn, $propertyNamesInFile)];
        }

        if ($addressCode === '') {
            return [];
        }

        $errorMessages = $this->companyBusinessUnitValueFormatValidator->findTooLongValueErrors($addressCode, $addressCodeColumn, CompanyBusinessUnitValueFormatValidatorInterface::CODE_MAX_LENGTH, $propertyNamesInFile);

        if ($isNewAddress && !$hasAddressDetails) {
            $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $addressCode,
                $addressCodeColumn,
                'the address does not exist in the company',
                'the code of an existing address of the company, or the address fields of a new address',
                $propertyNamesInFile,
            );
        }

        if ($hasAddressDetails) {
            $addressFieldErrorMessages = $this->findAddressFieldErrors($addressCells, $slot, $isNewAddress, $countryIdsIndexedByIso2Code, $propertyNamesInFile);
            $errorMessages = [...$errorMessages, ...$addressFieldErrorMessages];
        }

        $labelErrorMessages = $this->findLabelErrors($addressCells, $slot, $labelIdsIndexedByName, $propertyNamesInFile);

        return [...$errorMessages, ...$labelErrorMessages];
    }

    /**
     * @param array<string, string> $addressCells
     * @param array<string, int> $labelIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findLabelErrors(array $addressCells, string $slot, array $labelIdsIndexedByName, array $propertyNamesInFile): array
    {
        $labelNames = $this->companyBusinessUnitRowReader->getCellValues($addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS] ?? '');
        $labelsColumn = $this->companyBusinessUnitRowReader->getAddressColumn(CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS, $slot);
        $errorMessages = [];

        foreach ($labelNames as $labelName) {
            if (!isset($labelIdsIndexedByName[$labelName])) {
                $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                    $labelName,
                    $labelsColumn,
                    'the address label does not exist',
                    'the names of existing address labels, separated by semicolons',
                    $propertyNamesInFile,
                );
            }
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $addressCells
     * @param array<string, int> $countryIdsIndexedByIso2Code
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findAddressFieldErrors(
        array $addressCells,
        string $slot,
        bool $isNewAddress,
        array $countryIdsIndexedByIso2Code,
        array $propertyNamesInFile
    ): array {
        $errorMessages = [];

        foreach (CompanyBusinessUnitDataSetInterface::REQUIRED_ADDRESS_FIELDS as $field) {
            if (($isNewAddress || array_key_exists($field, $addressCells)) && ($addressCells[$field] ?? '') === '') {
                $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createRequiredValueErrorMessage($this->companyBusinessUnitRowReader->getAddressColumn($field, $slot), $propertyNamesInFile);
            }
        }

        $country = $addressCells[CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_COUNTRY] ?? '';

        if ($country !== '' && !isset($countryIdsIndexedByIso2Code[strtoupper($country)])) {
            $errorMessages[] = $this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $country,
                $this->companyBusinessUnitRowReader->getAddressColumn(CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_COUNTRY, $slot),
                'the country is unknown',
                'the ISO-2 code of an existing country, for example DE',
                $propertyNamesInFile,
            );
        }

        $tooLongValueErrorMessages = $this->findTooLongAddressValueErrors($addressCells, $slot, $propertyNamesInFile);

        return [...$errorMessages, ...$tooLongValueErrorMessages];
    }

    /**
     * @param array<string, string> $addressCells
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findTooLongAddressValueErrors(array $addressCells, string $slot, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($addressCells as $field => $value) {
            if ($field === CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_CODE || $field === CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_LABELS) {
                continue;
            }

            $maxLength = $field === CompanyBusinessUnitDataSetInterface::ADDRESS_FIELD_ZIP_CODE ? static::ZIP_CODE_MAX_LENGTH : static::ADDRESS_FIELD_MAX_LENGTH;
            $column = $this->companyBusinessUnitRowReader->getAddressColumn($field, $slot);
            $errorMessages = [...$errorMessages, ...$this->companyBusinessUnitValueFormatValidator->findTooLongValueErrors($value, $column, $maxLength, $propertyNamesInFile)];
        }

        return $errorMessages;
    }
}
