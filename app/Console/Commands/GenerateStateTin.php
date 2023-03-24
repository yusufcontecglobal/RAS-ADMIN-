<?php

namespace App\Console\Commands;

use App\Models\Corporate;
use App\Models\Individual;
use App\Services\CbsService;
use Illuminate\Console\Command;

class GenerateStateTin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'statetin:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate state TIN from CBS';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        //THIS WAS COMMENTED WHEN NOWNOW CBS WAS INTEGRATED. NOWNOW CBS DOES NOT HAVE ENDPOINT FOR STATE TIN GENERATION.
        // if(!config('const.allow_generate_state_tin_from_cbs')) {
        //     dump('----------allow_generate_state_tin_from_cbs: 0-------------');
        //     return;
        // }

        // $corporates = Corporate::whereNull('state_tin')->orWhereNull('normalized_state_tin')->get();
        // $individuals = Individual::whereNull('state_tin')->orWhereNull('normalized_state_tin')->get();
        // $maxLen = $corporates->count() > $individuals->count() ? $corporates->count() : $individuals->count();

        // dump("----------GenerateStateTin: $maxLen -------------");

        // for($i = 0; $i < $maxLen; $i++) {
        //     if($i < $corporates->count()) {
        //         $corporate = $corporates[$i];
        //         dump('------- To Generate State TIN For: ' . $corporate->taxpayer_id);
        //         CbsService::createCorporateStateTin($corporate);
        //     }

        //     if($i < $individuals->count()) {
        //         $individual = $individuals[$i];
        //         dump('------- To Generate State TIN For: ' . $individual->taxpayer_id);
        //         CbsService::createIndividualStateTin($individual);
        //     }
        // }

        return 0;
    }
}
