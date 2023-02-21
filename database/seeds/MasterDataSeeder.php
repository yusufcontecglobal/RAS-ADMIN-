<?php

namespace Database\Seeders;

use App\Http\Controllers\ConfigController;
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
        $config = new ConfigController();
        $request = new Request();
        $config->setUp($request);
        return;
    }
}
