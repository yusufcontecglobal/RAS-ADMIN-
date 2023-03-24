<?php

namespace App\Services;

use App\Models\AssetType;
use App\Models\AssetZone;
use App\Models\LandAllocationType;
use App\Models\LandOccupancy;
use App\Models\LandOwnership;
use App\Models\LandPurpose;
use App\Models\LGA;
use App\Models\Location;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\Models\Town;
use App\Models\Ward;
use App\Services\AppHttpUtils;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LandService
{
    public static function dependencies() {

        $taxpayerRoles = DB::table('taxpayer_roles')
         ->leftJoin('asset_types','asset_types.id','=','taxpayer_roles.asset_type_id')
         ->leftJoin('taxpayer_types','taxpayer_types.id','=','taxpayer_roles.taxpayer_type_id')
         ->select(
             'taxpayer_roles.id',
             'taxpayer_roles.name',
             'taxpayer_roles.taxpayer_type_id',
             'taxpayer_roles.asset_type_id',
             'taxpayer_types.name as taxpayer_type',
             'asset_types.name as asset_type_name'
         )->get();


        //  $assetType = AssetType::where(['name'=> AssetType::LANDASSETTYPE])->first();
        //     $taxpayerRoles = DB::table('taxpayer_roles')->where('asset_type_id','=',$assetType->id)
        //     ->leftJoin('taxpayer_types','taxpayer_types.id','taxpayer_roles.taxpayer_type_id')
        //     ->get(['taxpayer_roles.name','taxpayer_roles.id','taxpayer_types.name as taxpayer_type']);

        $data = [
            'wards'                     => Ward::select( 'id', 'name','town_id')->get(),
            'land_ownerships'           => LandOwnership::select( 'id', 'ownership')->get(),
            'land_purposes'             => LandPurpose::select( 'id', 'purpose')->get(),

            'taxpayer_roles'            => $taxpayerRoles,
            // 'taxpayer_roles'            => TaxpayerRole::select('id', 'name')->get(),
            'asset_types'               => AssetType::select('id', 'name')
                                            ->groupBy('name')->get(),
            'lgas'                      => LGA::select('name','id')->get(),
            'towns'                     => Town::select( 'id', 'name', 'lga_id')->get(),
            'land_allocation_type'      => LandAllocationType::select( 'id', 'land_allocation_type')->get(),
            'land_occupancy_type'       => LandOccupancy::select( 'id', 'occupancy')->get(),
            'land_zone_code'            => AssetZone::select( 'id', 'zone_code','zone_name','town_classification')->get(),
        ];

        return AppHttpUtils::responseStructure('OK', true, $data);
    }

}
