<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetTaxpayerRelation
{
    protected $fillable = [
        'taxpayer_type',
        'asset_type_name',
        'role_name',
        'assigned_id',
    ];

    public const DEFAULTS = [
        [
            'Corporate',
            'Business',
            'Corporate Business Headquarters',
            'T-A-01',
        ],
        [
            'Corporate',
            'Business',
            'Corporate Business Branch',
            'T-A-02',
        ],
        [
            'Individual',
            'Business',
            'Full Time Employee',
            'T-A-03',
        ],
        [
            'Individual',
            'Business',
            'Part Time Employee',
            'T-A-04',
        ],
        [
            'Individual',
            'Business',
            'Individual Business Headquarters',
            'T-A-05',
        ],
        [
            'Individual',
            'Business',
            'Individual Business Branch',
            'T-A-06',
        ],
        [
            'Corporate',
            'Building',
            'Owner',
            'T-A-07',
        ],
        [
            'Corporate',
            'Building',
            'Tenant',
            'T-A-08',
        ],
        [
            'Individual',
            'Building',
            'Owner',
            'T-A-09',
        ],
        [
            'Individual',
            'Building',
            'Tenant',
            'T-A-10',
        ],
        [
            'Corporate',
            'Land',
            'Owner',
            'T-A-11',
        ],
        [
            'Corporate',
            'Land',
            'Tenant',
            'T-A-12',
        ],
        [
            'Individual',
            'Land',
            'Owner',
            'T-A-13',
        ],
        [
            'Individual',
            'Land',
            'Tenant',
            'T-A-14',
        ],
        [
            'Corporate',
            'Vehicle',
            'Owner',
            'T-A-15',
        ],
        [
            'Individual',
            'Vehicle',
            'Owner',
            'T-A-16',
        ],
    ];

}
