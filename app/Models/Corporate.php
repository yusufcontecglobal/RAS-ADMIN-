<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Corporate extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    
    public const IDENTIFICATION_TYPE_CAC = 1;
    public const IDENTIFICATION_TYPE_JTB_TIN = 2;
    public const IDENTIFICATION_TYPE_PHONE = 3;
    
    protected $fillable = [
        'cac_number', 'company_name',  'tin', 'taxpayer_id', 'phone', 'status',
        'phone_2', 'email', 'email_2', 'industry_sector_id', 'created_by_app_id',
        'tax_office_id', 'contact_address', 'corporate_logo', 'has_valid_email',
        'parent_taxpayer_id', 'company_type_id', 'state_code', 'lga_code',
        // 'economic_activity_id',
        'state_tin',
        'normalized_state_tin',
    ];

    /**
     * relation ship with User
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * relation ship with Employee
     */
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function taxOffice()
    {
        return $this->belongsTo(TaxOffice::class);
    }
    public function industrySector()
    {
        return $this->belongsTo(IndustrySector::class,'industry_sector_id','id');
    }

    public function monthlyScheduleComments()
    {
        return $this->hasMany(MonthlyScheduleComment::class);
    }

    public function assetTaxpayer() {
       
        return $this->belongsToMany(AssetTaxpayer::class);
    }
}
