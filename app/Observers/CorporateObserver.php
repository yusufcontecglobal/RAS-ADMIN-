<?php

namespace App\Observers;

use App\Models\Corporate;
use App\Services\CbsService;
use App\Services\JTBTINGenerationService;
use App\Services\UserService;

class CorporateObserver
{
    /**
     * Handle events after all transactions are committed.
     *
     * @var bool
     */
    public $afterCommit = true;

    /**
     * Handle the corporate "created" event.
     *
     * @param  \App\Corporate  $corporate
     * @return void
     */
    public function created(Corporate $corporate)
    {
        // CbsService::createCorporateStateTin($corporate);
        // JTBTINGenerationService::updateCorporateJTBTINRecords($corporate);
    }

    /**
     * Handle the corporate "updated" event.
     *
     * @param  \App\Corporate  $corporate
     * @return void
     */
    public function updated(Corporate $corporate)
    {
        //
    }

    /**
     * Handle the corporate "deleted" event.
     *
     * @param  \App\Corporate  $corporate
     * @return void
     */
    public function deleted(Corporate $corporate)
    {
        //
    }

    /**
     * Handle the corporate "restored" event.
     *
     * @param  \App\Corporate  $corporate
     * @return void
     */
    public function restored(Corporate $corporate)
    {
        //
    }

    /**
     * Handle the corporate "force deleted" event.
     *
     * @param  \App\Corporate  $corporate
     * @return void
     */
    public function forceDeleted(Corporate $corporate)
    {
        //
    }
}
