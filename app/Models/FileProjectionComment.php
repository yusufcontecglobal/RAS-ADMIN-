<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class FileProjectionComment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $guarded = ['id'];

    public function corporate()
    {
        //return $this->belongsTo(User::class);
        return $this->belongsTo(Corporate::class);
    }

    public function fileProjection()
    {
        //return $this->belongsTo(User::class);
        return $this->belongsTo(FileProjection::class, 'projection_id');
    }
}
