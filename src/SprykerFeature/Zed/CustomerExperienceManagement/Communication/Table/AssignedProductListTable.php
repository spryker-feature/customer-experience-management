<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Communication\Table;

use Orm\Zed\ProductList\Persistence\SpyProductListQuery;
use Spryker\Zed\Gui\Communication\Table\TableConfiguration;

class AssignedProductListTable extends AbstractProductListAssignmentTable
{
    public const string SOURCE_TAB_NAME = 'assigned-product-lists';

    public const string SOURCE_TAB_TITLE = 'Assigned product lists';

    public const string DESTINATION_TAB_NAME = 'product-lists-to-be-de-assigned';

    public const string DESTINATION_TAB_TITLE = 'Product lists to be de-assigned';

    public const string DESTINATION_TABLE_ID = 'product-lists-to-be-de-assigned-table';

    /**
     * @var string
     */
    protected $baseUrl = '/customer-experience-management/assigned-product-list-table';

    /**
     * @var string
     */
    protected $tableIdentifier = 'assigned-product-list-table';

    /**
     * @return list<array<string, mixed>>
     */
    protected function prepareData(TableConfiguration $config): array
    {
        if ($this->idCustomerGroup === null) {
            return [];
        }

        return parent::prepareData($config);
    }

    protected function filterProductListQuery(SpyProductListQuery $productListQuery): SpyProductListQuery
    {
        $productListQuery
            ->useSpyCustomerGroupToProductListQuery()
                ->filterByFkCustomerGroup($this->idCustomerGroup)
            ->endUse();

        return $productListQuery;
    }
}
