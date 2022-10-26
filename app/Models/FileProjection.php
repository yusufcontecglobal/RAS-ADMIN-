<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class FileProjection extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        "projection_id",
        "annual_projection_id",
        "user_id",
        "taxpayer_id",
        "forwarded_to",
        "corporate_id",
        "employee_id",
        "created_by_app_id",
        "file_projection_status",
        "projection_year",
        "month",
        "date_forwarded",
        "due_date",
        "comment",
        "created_at",
        "updated_at",
        "nontaxable_income",
        "taxable_income",
        "tax_due",
        "gross_income",
        "business_id",
        "tax_office_id",
        "basic",
        "rent",
        "transport",
        "nhf",
        "nhis",
        "total_income",
    ];

    public function comments()
    {
        return $this->hasMany(FileProjectionComment::class, 'projection_id');
    }

    public function projection()
    {
        return $this->belongsTo(FileProjection::class, 'projection_id');
    }

    public function corporate()
    {
        return $this->belongsTo(Corporate::class);
    }

    public function businesses(){
        return $this->hasMany(Business::class,'business_id');
    }

}
