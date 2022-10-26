<?php

namespace App\Models;

use App\Services\EmployeeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Employee extends Model implements Auditable, IScheduleRecord
{
    use SoftDeletes, \OwenIt\Auditing\Auditable;
    
    protected $fillable = [
        'corporate_id',
        'business_id',
        'status',
        'nin',
        'tin',
        'bvn',
        'nhis',
        'nhf',
        'taxpayer_id',
        "basic",
        'title',
        'designation',
        'first_name',
        'last_name',
        'other_name',
        'email',
        'phone',
        
        'gross_income',
        'pension',
        'rent',
        'transport',
        'start_month',
        'nationality',
        'zip_code',
        'home_address',

        'cra',
        'total_income',
        'life_assurance',
        'state_code', 
        'lga_code',
        'state_tin',
        'normalized_state_tin',
    ];



    /**
     * relation ship with Corporate
     */
    public function corporate()
    {
        return $this->belongsTo(Corporate::class);
    }

    public function record()
    {
        return $this;
    }
    
    public static function defaultMonths() {
        return [
            'january' => '01',
            'february'=> '02',
            'march' => '03',
            'april' => '04',
            'may' => '05',
            'june' => '06',
            'july' => '07',
            'august' => '08',
            'september' => '09',
            'october' => '10',
            'november' => '11',
            'december' => '12',
        ];
    }

    public function business(){
        return $this->belongsTo(Business::class);
    }

}
