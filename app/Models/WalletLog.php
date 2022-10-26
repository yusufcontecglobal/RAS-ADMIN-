<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletLog extends Model
{
    public const TAX_CREDIT = 'Tax Credit';
    public const SETTLEMENT = 'Settlement';
    public const STATUSES = [self::TAX_CREDIT, self::SETTLEMENT];

    protected $fillable = [
        'amount',
        'purpose',
        'status',
        'wallet_id',
    ];

    public function wallet() {
        return $this->belongsTo(Wallet::class);
    }
}
