<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\Step;

use Orm\Zed\ProductList\Persistence\Map\SpyProductListTableMap;
use Orm\Zed\ProductList\Persistence\SpyProductListQuery;
use Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException;
use Spryker\Zed\DataImport\Business\Exception\InvalidDataException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CustomerGroupMembershipDataSetInterface;

class ProductListKeyToIdProductListStep implements DataImportStepInterface
{
    protected const int CACHE_SIZE = 1000;

    protected const string ERROR_MESSAGE_PRODUCT_LIST_KEY_EMPTY = 'The product list key is empty.';

    protected const string ERROR_MESSAGE_PRODUCT_LIST_NOT_FOUND = 'Product list with key "%s" was not found.';

    /**
     * @var array<string, int>
     */
    protected array $idProductListCache = [];

    public function execute(DataSetInterface $dataSet): void
    {
        $productListKey = (string)$dataSet[CustomerGroupMembershipDataSetInterface::COLUMN_PRODUCT_LIST_KEY];

        if ($productListKey === '') {
            throw new InvalidDataException(static::ERROR_MESSAGE_PRODUCT_LIST_KEY_EMPTY);
        }

        if (!isset($this->idProductListCache[$productListKey])) {
            $this->clearCacheIfLimitReached();
            $this->idProductListCache[$productListKey] = $this->getIdProductListByKey($productListKey);
        }

        $dataSet[CustomerGroupMembershipDataSetInterface::KEY_ID_PRODUCT_LIST] = $this->idProductListCache[$productListKey];
    }

    protected function getIdProductListByKey(string $productListKey): int
    {
        $productListIds = SpyProductListQuery::create()
            ->filterByKey($productListKey)
            ->select([SpyProductListTableMap::COL_ID_PRODUCT_LIST])
            ->limit(1)
            ->find()
            ->getData();

        if ($productListIds === []) {
            throw new EntityNotFoundException(sprintf(static::ERROR_MESSAGE_PRODUCT_LIST_NOT_FOUND, $productListKey));
        }

        return (int)$productListIds[0];
    }

    protected function clearCacheIfLimitReached(): void
    {
        if (count($this->idProductListCache) >= static::CACHE_SIZE) {
            $this->idProductListCache = [];
        }
    }
}
