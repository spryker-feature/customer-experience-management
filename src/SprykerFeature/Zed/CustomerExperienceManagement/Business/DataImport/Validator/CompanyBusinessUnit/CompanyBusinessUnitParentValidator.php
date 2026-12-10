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

class CompanyBusinessUnitParentValidator implements CompanyBusinessUnitParentValidatorInterface
{
    protected const string TREE_KEY_PREFIX_ID = 'id:';

    protected const string TREE_KEY_PREFIX_CODE = 'code:';

    public function __construct(
        protected CompanyBusinessUnitRowReaderInterface $companyBusinessUnitRowReader,
        protected CompanyBusinessUnitValueFormatValidatorInterface $companyBusinessUnitValueFormatValidator,
    ) {
    }

    /**
     * @param array<string, string> $row
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string> $companyCodesIndexedByValidBusinessUnitCode
     * @param array<string, string|null> $parentTreeKeysIndexedByTreeKey
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    public function validateParent(
        array $row,
        ?CompanyTransfer $companyTransfer,
        array $companyBusinessUnitsIndexedById,
        array $companyBusinessUnitsIndexedByCode,
        array $companyCodesIndexedByValidBusinessUnitCode,
        array $parentTreeKeysIndexedByTreeKey,
        array $propertyNamesInFile
    ): array {
        $businessUnitCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_BUSINESS_UNIT_CODE);
        $parentCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE);

        if ($parentCode === '') {
            return $this->findRemovedParentWithoutCodeErrors($row, $businessUnitCode, $companyBusinessUnitsIndexedById, $companyBusinessUnitsIndexedByCode, $propertyNamesInFile);
        }

        $parentCompanyBusinessUnitTransfer = $companyBusinessUnitsIndexedByCode[$parentCode] ?? null;

        if ($parentCompanyBusinessUnitTransfer === null && !isset($companyCodesIndexedByValidBusinessUnitCode[$parentCode])) {
            return [$this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $parentCode,
                CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE,
                'the business unit does not exist in the shop or above in the file',
                'an existing business unit code',
                $propertyNamesInFile,
            )];
        }

        if (!$this->companyBusinessUnitRowReader->isOwnedByCompanyOfRow($row, $parentCode, $companyTransfer, $parentCompanyBusinessUnitTransfer?->getFkCompany(), $companyCodesIndexedByValidBusinessUnitCode)) {
            return [$this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $parentCode,
                CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE,
                'the parent business unit belongs to another company',
                'a business unit code of the same company',
                $propertyNamesInFile,
            )];
        }

        $treeKey = $this->getTreeKey($businessUnitCode, $companyBusinessUnitsIndexedByCode);
        $parentTreeKey = $this->getTreeKey($parentCode, $companyBusinessUnitsIndexedByCode);

        if ($this->isInSubtree($parentTreeKey, $treeKey, $parentTreeKeysIndexedByTreeKey)) {
            return [$this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
                $parentCode,
                CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE,
                'the business unit would become its own ancestor',
                'a business unit that is not the business unit itself or one of its children',
                $propertyNamesInFile,
            )];
        }

        return [];
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     *
     * @return array<string, string|null>
     */
    public function getParentTreeKeysIndexedByTreeKey(array $companyBusinessUnitsIndexedById): array
    {
        $parentTreeKeysIndexedByTreeKey = [];

        foreach ($companyBusinessUnitsIndexedById as $idCompanyBusinessUnit => $companyBusinessUnitTransfer) {
            $idParentCompanyBusinessUnit = $companyBusinessUnitTransfer->getFkParentCompanyBusinessUnit();
            $treeKey = static::TREE_KEY_PREFIX_ID . $idCompanyBusinessUnit;
            $parentTreeKeysIndexedByTreeKey[$treeKey] = $idParentCompanyBusinessUnit === null ? null : static::TREE_KEY_PREFIX_ID . $idParentCompanyBusinessUnit;
        }

        return $parentTreeKeysIndexedByTreeKey;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string|null> $parentTreeKeysIndexedByTreeKey
     *
     * @return array<string, string|null>
     */
    public function registerParentTreeKey(
        array $row,
        string $businessUnitCode,
        bool $isNewBusinessUnit,
        array $companyBusinessUnitsIndexedByCode,
        array $parentTreeKeysIndexedByTreeKey
    ): array {
        $treeKey = $this->getTreeKey($businessUnitCode, $companyBusinessUnitsIndexedByCode);
        $parentCode = $this->companyBusinessUnitRowReader->getCellValue($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE);
        $hasParentColumn = $this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE);

        if ($parentCode !== '') {
            $parentTreeKeysIndexedByTreeKey[$treeKey] = $this->getTreeKey($parentCode, $companyBusinessUnitsIndexedByCode);
        }

        if ($parentCode === '' && ($isNewBusinessUnit || $hasParentColumn)) {
            $parentTreeKeysIndexedByTreeKey[$treeKey] = null;
        }

        return $parentTreeKeysIndexedByTreeKey;
    }

    /**
     * @param array<string, string> $row
     * @param array<int, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedById
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findRemovedParentWithoutCodeErrors(
        array $row,
        string $businessUnitCode,
        array $companyBusinessUnitsIndexedById,
        array $companyBusinessUnitsIndexedByCode,
        array $propertyNamesInFile
    ): array {
        if (!$this->companyBusinessUnitRowReader->hasColumn($row, CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE)) {
            return [];
        }

        $idStoredParentCompanyBusinessUnit = ($companyBusinessUnitsIndexedByCode[$businessUnitCode] ?? null)?->getFkParentCompanyBusinessUnit();

        if ($idStoredParentCompanyBusinessUnit === null) {
            return [];
        }

        $storedParentCompanyBusinessUnitTransfer = $companyBusinessUnitsIndexedById[$idStoredParentCompanyBusinessUnit] ?? null;

        if ($storedParentCompanyBusinessUnitTransfer === null || (string)$storedParentCompanyBusinessUnitTransfer->getKey() !== '') {
            return [];
        }

        return [$this->companyBusinessUnitValueFormatValidator->createInvalidValueErrorMessage(
            '',
            CompanyBusinessUnitDataSetInterface::COLUMN_PARENT_BUSINESS_UNIT_CODE,
            sprintf('the stored parent business unit \'%s\' has no code, so an empty cell would remove it', $storedParentCompanyBusinessUnitTransfer->getName()),
            'the code of the parent business unit, or remove the column to keep the stored parent',
            $propertyNamesInFile,
        )];
    }

    /**
     * @param array<string, string|null> $parentTreeKeysIndexedByTreeKey
     */
    protected function isInSubtree(string $candidateTreeKey, string $treeKey, array $parentTreeKeysIndexedByTreeKey): bool
    {
        $visitedTreeKeys = [];
        $currentTreeKey = $candidateTreeKey;

        while ($currentTreeKey !== null && !isset($visitedTreeKeys[$currentTreeKey])) {
            if ($currentTreeKey === $treeKey) {
                return true;
            }

            $visitedTreeKeys[$currentTreeKey] = true;
            $currentTreeKey = $parentTreeKeysIndexedByTreeKey[$currentTreeKey] ?? null;
        }

        return false;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CompanyBusinessUnitTransfer> $companyBusinessUnitsIndexedByCode
     */
    protected function getTreeKey(string $businessUnitCode, array $companyBusinessUnitsIndexedByCode): string
    {
        $idCompanyBusinessUnit = ($companyBusinessUnitsIndexedByCode[$businessUnitCode] ?? null)?->getIdCompanyBusinessUnit();

        if ($idCompanyBusinessUnit === null) {
            return static::TREE_KEY_PREFIX_CODE . $businessUnitCode;
        }

        return static::TREE_KEY_PREFIX_ID . $idCompanyBusinessUnit;
    }
}
