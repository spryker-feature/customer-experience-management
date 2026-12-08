<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Table;

use Orm\Zed\CustomerExperienceManagement\Persistence\Map\SpyCustomerGroupToProductListTableMap;
use Orm\Zed\ProductList\Persistence\Map\SpyProductListTableMap;
use Orm\Zed\ProductList\Persistence\SpyProductListQuery;
use Propel\Runtime\ActiveQuery\Criteria;

class AvailableProductListTable extends AbstractProductListAssignmentTable
{
    public const string SOURCE_TAB_NAME = 'available-product-lists';

    public const string SOURCE_TAB_TITLE = 'Available product lists';

    public const string DESTINATION_TAB_NAME = 'product-lists-to-be-assigned';

    public const string DESTINATION_TAB_TITLE = 'Product lists to be assigned';

    public const string DESTINATION_TABLE_ID = 'product-lists-to-be-assigned-table';

    /**
     * @var string
     */
    protected $baseUrl = '/customer-experience-management/available-product-list-table';

    /**
     * @var string
     */
    protected $tableIdentifier = 'available-product-list-table';

    protected function filterProductListQuery(SpyProductListQuery $productListQuery): SpyProductListQuery
    {
        if ($this->idCustomerGroup === null) {
            return $productListQuery;
        }

        $productListQuery
            ->addJoin(
                [SpyProductListTableMap::COL_ID_PRODUCT_LIST, $this->idCustomerGroup],
                [SpyCustomerGroupToProductListTableMap::COL_FK_PRODUCT_LIST, SpyCustomerGroupToProductListTableMap::COL_FK_CUSTOMER_GROUP],
                Criteria::LEFT_JOIN,
            )
            ->addAnd(SpyCustomerGroupToProductListTableMap::COL_FK_CUSTOMER_GROUP, null, Criteria::ISNULL);

        return $productListQuery;
    }
}
