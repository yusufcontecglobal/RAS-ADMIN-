<?php

namespace App\Services;

use App\Models\AssetType;
use App\Models\BusinessMobility;
use App\Models\BusinessOperation;
use App\Models\BusinessPremise;
use App\Models\BusinessSize;
use App\Models\BusinessStatus;
use App\Models\BusinessType;
use App\Models\IndustrySector;
use App\Models\IndustrySubsector;
use App\Models\LGA;
use App\Models\Location;
use App\Models\TaxpayerRole;
use App\Models\Town;
use App\Models\Ward;
use App\Services\AppHttpUtils;

class BusinessService
{
    public static function dependencies() {

        $data = [
            'business_statuses'         => BusinessStatus::ALL,
            'business_operations'         => BusinessOperation::all(['name','id']),
            'business_types'            => BusinessType::all(['name','id']),
            'business_mobilities'       => BusinessMobility::all(['name','id','business_type_id']),
            'taxpayer_roles'            => TaxpayerRole::select('id', 'name')->get(),
            'asset_types'               => AssetType::select('id', 'name')
                                            ->orderBy('name', 'asc')
                                            ->get(),
            'industry_sectors'          => IndustrySector::select('id', 'name','business_mobility_id')->get(),
            'industry_subsectors'       => IndustrySubsector::select(
                'id', 
                'name', 
                'industry_sector_id'
            )->get(),
            // 'lgas'                      => Location::groupBy('lga')
            'lgas'                      => LGA::select(
                'name','id'
            )->get(),
            
            'towns'                     => Town::select( 'id',   'name',   'lga_id')->get(),
            // 'towns'                     => Location::select(
            //     'id', 
            //     'town', 
            //     'lga'
            // )->get(),

            'wards'            => Ward::select('id', 'name','town_id')->get(),
            'business_sizes'            =>BusinessSize::ALL,
            'premises' => BusinessPremise::all(['name'])
        ];

        return AppHttpUtils::responseStructure('OK', true, $data);
    }
}
