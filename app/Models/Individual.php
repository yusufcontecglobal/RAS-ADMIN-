<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Individual extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $guarded = ['id'];
    
    public const IDENTIFICATION_TYPE_BVN = 1;
    public const IDENTIFICATION_TYPE_JTB_TIN = 2;
    public const IDENTIFICATION_TYPE_NIN = 3;
    public const IDENTIFICATION_TYPE_PHONE = 4;
    
    public function user() {
        return $this->hasMany(User::class);
    }

    public function employee() {
        return Employee::where('taxpayer_id', $this->taxpayer_id)->first();
    }

    public function fullName() {
        return $this->first_name . ' ' . $this->surname;
    }

    public static function individualExistsInOurSystem($data) {
        $individual = null;
        $query = [];
        $individual = Individual::where($query);
        if ($data['bvn']) {
            $individual->orWhere([['bvn', '=', $data['bvn']]]);
        } if ($data['phone']) {
            $individual->orWhere([['phone', '=', $data['phone']]]);
        } if ($data['nin']) {
            $individual->orWhere([['nin', '=', $data['nin']]]);
        } if ($data['tin']) {
            $individual->orWhere([['tin', '=', $data['tin']]]);
        } 
        if ($data['email']){
            $individual->orWhere([['email', '=', $data['email']]]);
        }if ($data['taxpayer_id']){
            $individual->orWhere([['taxpayer_id', '=', $data['taxpayer_id']]]);
        }

        return $individual->first();
    }

}
