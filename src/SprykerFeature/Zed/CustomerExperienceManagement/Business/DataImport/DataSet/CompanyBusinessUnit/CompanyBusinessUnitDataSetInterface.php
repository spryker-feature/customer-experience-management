<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\CustomerExperienceManagement\Business\DataImport\DataSet\CompanyBusinessUnit;

interface CompanyBusinessUnitDataSetInterface
{
    public const string COLUMN_COMPANY_CODE = 'company_code';

    public const string COLUMN_COMPANY_NAME = 'company_name';

    public const string COLUMN_COMPANY_STATUS = 'company_status';

    public const string COLUMN_COMPANY_IS_ACTIVE = 'company_is_active';

    public const string COLUMN_BUSINESS_UNIT_CODE = 'business_unit_code';

    public const string COLUMN_BUSINESS_UNIT_NAME = 'business_unit_name';

    public const string COLUMN_PARENT_BUSINESS_UNIT_CODE = 'parent_business_unit_code';

    public const string COLUMN_EMAIL = 'email';

    public const string COLUMN_PHONE = 'phone';

    public const string COLUMN_EXTERNAL_URL = 'external_url';

    public const string COLUMN_IBAN = 'iban';

    public const string COLUMN_BIC = 'bic';

    public const string ADDRESS_FIELD_CODE = 'address_code';

    public const string ADDRESS_FIELD_COUNTRY = 'address_country';

    public const string ADDRESS_FIELD_STREET = 'address_street';

    public const string ADDRESS_FIELD_NUMBER = 'address_number';

    public const string ADDRESS_FIELD_ADDITION = 'address_addition';

    public const string ADDRESS_FIELD_ZIP_CODE = 'address_zip_code';

    public const string ADDRESS_FIELD_CITY = 'address_city';

    public const string ADDRESS_FIELD_COMMENT = 'address_comment';

    public const string ADDRESS_FIELD_LABELS = 'address_labels';

    public const array ADDRESS_FIELDS = [
        self::ADDRESS_FIELD_CODE,
        self::ADDRESS_FIELD_COUNTRY,
        self::ADDRESS_FIELD_STREET,
        self::ADDRESS_FIELD_NUMBER,
        self::ADDRESS_FIELD_ADDITION,
        self::ADDRESS_FIELD_ZIP_CODE,
        self::ADDRESS_FIELD_CITY,
        self::ADDRESS_FIELD_COMMENT,
        self::ADDRESS_FIELD_LABELS,
    ];

    public const array REQUIRED_ADDRESS_FIELDS = [
        self::ADDRESS_FIELD_COUNTRY,
        self::ADDRESS_FIELD_STREET,
        self::ADDRESS_FIELD_ZIP_CODE,
        self::ADDRESS_FIELD_CITY,
    ];

    public const array COMPANY_STATUSES = ['pending', 'approved', 'denied'];

    public const string FLAG_YES = 'yes';

    public const string FLAG_NO = 'no';

    public const string VALID_ROW_KEY_ID_COMPANY = 'idCompany';

    public const string VALID_ROW_KEY_COMPANY_CODE = 'companyCode';

    public const string VALID_ROW_KEY_PARENT = 'parent';
}
