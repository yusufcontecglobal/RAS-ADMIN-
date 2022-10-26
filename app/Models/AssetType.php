<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetType extends Model
{
    protected $fillable = [
        'name'
    ];

    public const LANDASSETTYPE = 'Land';
    public const BUILDINGASSETTYPE = 'Building';
    public const VEHICLEASSETTYPE = 'Vehicle';
    public const BUSINESSASSETTYPE = 'Business';
}
