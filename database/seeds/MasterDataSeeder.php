<?php

namespace Database\Seeders;

use App\Http\Controllers\ConfigController;
use App\Http\Controllers\LGATownWardController;
use App\Http\Controllers\MDAsMasterDataController;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // (new ConfigController())->setUp(new Request);
        // (new LGATownWardController)->store(new Request);
        // (new MDAsMasterDataController)->mdaSetp(new Request);
        // (new ConfigController)->setupForOtherMasterData(new Request);
        (new ConfigController)->setUpPostalCodes(new Request);
    }
}
