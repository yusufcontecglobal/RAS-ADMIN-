<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MDATypes extends Model
{
    use HasFactory;

    protected $guarded =['id'];

    public static function revenueItems()
    {
        return ['mda','revenue_head','revenue_subhead','revenue_subhead_item','mda_assessment'];
    }

    public const MDA = "mda";
    public const REVENUEHEAD = "revenue_head";
    public const REVENUESUBHEAD = "revenue_subhead";
    public const REVENUESUBHEADITEM = "revenue_subhead_item";
    public const MDAASSESSMENT = "mda_assessment";
    public const ACTIVEITEM = 'active';
    public const INACTIVEITEM = 'inactive';
    public const CORPORATETAXPAYER = 'CORPORATE';
    public const INDIVIDUALTAXPAYER = 'INDIVIDUAL';
    public const ADMINPORTAL = 'admin portal';
    public const SELFPORTAL = 'self portal';
    public const FIXCOMPUTATIONTYPE = "Fixed";
    public const VARAIBLECOMPUTATIONTYPE = "Variable";
    public const HYBRIDCOMPUTATIONTYPE = "Hybrid";
    public const ITEMANDMDA = "mda_item";
}
