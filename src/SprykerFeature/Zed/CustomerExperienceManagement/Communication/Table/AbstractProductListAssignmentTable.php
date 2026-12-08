<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Table;

use Orm\Zed\ProductList\Persistence\Map\SpyProductListTableMap;
use Orm\Zed\ProductList\Persistence\SpyProductListQuery;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use Propel\Runtime\Collection\ObjectCollection;
use Spryker\Zed\Gui\Communication\Table\TableConfiguration;

abstract class AbstractProductListAssignmentTable extends AbstractCustomerGroupAssignmentTable
{
    public const array DESTINATION_TABLE_COLUMN_TITLES = [
        self::TITLE_ID,
        self::TITLE_PRODUCT_LIST,
        self::TITLE_TYPE,
    ];

    protected const string COL_ID_PRODUCT_LIST = 'id_product_list';

    protected const string COL_TITLE = 'title';

    protected const string COL_TYPE = 'type';

    protected const string TITLE_PRODUCT_LIST = 'Title';

    protected const string TITLE_TYPE = 'Type';

    /**
     * @param list<\SprykerFeature\Zed\CustomerExperienceManagement\Communication\Expander\CustomerGroupAssignmentTableExpanderInterface> $customerGroupAssignmentTableExpanders
     */
    public function __construct(
        protected SpyProductListQuery $productListQuery,
        ?int $idCustomerGroup,
        array $customerGroupAssignmentTableExpanders = []
    ) {
        parent::__construct($idCustomerGroup, $customerGroupAssignmentTableExpanders);
    }

    abstract protected function filterProductListQuery(SpyProductListQuery $productListQuery): SpyProductListQuery;

    protected function configureColumns(TableConfiguration $config): TableConfiguration
    {
        $config->setHeader([
            static::COL_ID_PRODUCT_LIST => static::TITLE_ID,
            static::COL_TITLE => static::TITLE_PRODUCT_LIST,
            static::COL_TYPE => static::TITLE_TYPE,
        ]);

        $config->setSortable([static::COL_ID_PRODUCT_LIST, static::COL_TITLE, static::COL_TYPE]);
        $config->setSearchable([SpyProductListTableMap::COL_TITLE]);
        $config->setDefaultSortField(static::COL_TITLE, TableConfiguration::SORT_ASC);

        return $config;
    }

    protected function prepareQuery(): ModelCriteria
    {
        return $this->filterProductListQuery($this->productListQuery)
            ->withColumn(SpyProductListTableMap::COL_ID_PRODUCT_LIST, static::COL_ID_PRODUCT_LIST)
            ->withColumn(SpyProductListTableMap::COL_TITLE, static::COL_TITLE)
            ->withColumn(SpyProductListTableMap::COL_TYPE, static::COL_TYPE);
    }

    // phpcs:disable SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- the parent declares $returnRawResults without a type, so the override cannot add one.

    /**
     * @param bool $returnRawResults
     *
     * @return \Propel\Runtime\Collection\ObjectCollection|array<mixed>
     */
    protected function runQuery(ModelCriteria $query, TableConfiguration $config, $returnRawResults = false): ObjectCollection|array
    {
        return parent::runQuery($this->addIdProductListTieBreak($query, $config), $config, $returnRawResults);
    }

    // phpcs:enable

    protected function addIdProductListTieBreak(ModelCriteria $query, TableConfiguration $config): ModelCriteria
    {
        $orders = $this->getOrders($config);

        if ($orders === []) {
            return $query;
        }

        // Titles repeat and Type has two values: without the ID after the selected column, rows that tie on it move between pages.
        // The parent appends the selected column again after the ID, which changes nothing.
        return $query
            ->orderBy($this->getOrderByColumn($query, $config, $orders), $orders[0][static::SORT_BY_DIRECTION])
            ->orderBy(SpyProductListTableMap::COL_ID_PRODUCT_LIST);
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return array<string, mixed>
     */
    protected function formatRow(array $item): array
    {
        return [
            static::COL_ID_PRODUCT_LIST => $item[static::COL_ID_PRODUCT_LIST],
            static::COL_TITLE => $item[static::COL_TITLE],
            static::COL_TYPE => $this->getProductListType($item[static::COL_TYPE]),
        ];
    }

    protected function getIdColumn(): string
    {
        return static::COL_ID_PRODUCT_LIST;
    }

    protected function getProductListType(mixed $type): string
    {
        return SpyProductListTableMap::getValueSet(SpyProductListTableMap::COL_TYPE)[(int)$type];
    }
}
