<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $fillable = [
        'individual_id', 
        'corporate_id',
    ];

    public function walletLogs() {
        return $this->hasMany(WalletLog::class);
    }

    public function corporate() {
        return $this->belongsTo(Corporate::class);
    }

    public function individual() {
        return $this->belongsTo(Individual::class);
    }
}
