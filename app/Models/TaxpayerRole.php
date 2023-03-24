<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxpayerRole extends Model
{
    protected $fillable = [
        'name',
        'assigned_id',
        'taxpayer_type_id',
        'asset_type_id',
    ];

    public const CORPORATE_BUSINESS_HEADQUARTERS_ASSIGNED_ID = 'T-A-01';
    public const FULL_TIME_EMPLOYEE_ASSIGNED_ID = 'T-A-03';

    public const CORPORATE_BUSINESS_HEADQUARTERS = 'Corporate Business Headquarters';
    public const CORPORATE_BUSINESS_BRANCH = 'Corporate Business Branch';
    public const FULL_TIME_EMPLOYEE = 'Full Time Employee';
    public const PART_TIME_EMPLOYEE = 'Part Time Employee';
    public const INDIVIDUAL_BUSINESS_HEADQUARTERS = 'Individual Business Headquarters';

    public const INDIVIDUAL_BUSINESS_BRANCH = 'Individual Business Branch';
    public const OWNER = 'Owner';
    public const TENANT = 'Tenant';

    public const ALL = [
       TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS,
       TaxpayerRole::CORPORATE_BUSINESS_BRANCH,
       TaxpayerRole::FULL_TIME_EMPLOYEE,
       TaxpayerRole::PART_TIME_EMPLOYEE,
       TaxpayerRole::INDIVIDUAL_BUSINESS_HEADQUARTERS,

       TaxpayerRole::INDIVIDUAL_BUSINESS_BRANCH,
       TaxpayerRole::OWNER,
       TaxpayerRole::TENANT,
    ];

    public function businesses() {
        return $this->hasMany(Business::class);
    }
    public const INDIVIDUALBUSINESSOWNER = "Main Business Owner";
    public const INDIVIDUALBRANCHBUSINESSOWNER = "Branch Business";
    public const INDIVIDUALLANDORBUILDINGOWNER = "Owner";
    public const INDIVIDUALASSETS =[
        TaxpayerRole::INDIVIDUALBRANCHBUSINESSOWNER,
        TaxpayerRole::INDIVIDUALLANDORBUILDINGOWNER,
        TaxpayerRole::INDIVIDUALBUSINESSOWNER,

    ];

}
