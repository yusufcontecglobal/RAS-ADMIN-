<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetTaxpayer extends Model
{
    protected $table = 'asset_taxpayer';

    protected $fillable = [
        'taxpayer_role_id',
        'business_id',
        'land_id',
        'building_id',
        'vehicle_id',
        'individual_id',
        'corporate_id',
    ];

    public const TAXPAYER_ACTIVE = 'active';
    public const TAXPAYER_INACTIVE = 'inactive';
    public const ASSET_ACTIVE_STATUSES = [self::TAXPAYER_ACTIVE, self::TAXPAYER_INACTIVE];

    public const ASSET_LINKING_STATUS_LINKED = 'linked';
    public const ASSET_LINKING_STATUS_UNLINKED = 'unlinked';
    public const ASSET_LINKING_STATUSES = [self::ASSET_LINKING_STATUS_LINKED, self::ASSET_LINKING_STATUS_UNLINKED];

    public function corporates() {
        return $this->hasMany(Corporate::class);
    }

    public function individuals() {
        return $this->hasMany(Individual::class);
    }

    public function businesses() {
        return $this->hasMany(Business::class);
    }

    public function taxpayerRole() {
        return $this->belongsTo(TaxpayerRole::class);
    }
}
