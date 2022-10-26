<?php

namespace App\Observers;

use App\Models\Individual;
use App\Services\CbsService;

class IndividualObserver
{

    /**
     * Handle the individual "created" event.
     *
     * @param  \App\Individual  $individual
     * @return void
     */
    public function created(Individual $individual)
    {
        CbsService::createIndividualStateTin($individual);
    }

    /**
     * Handle the individual "updated" event.
     *
     * @param  \App\Individual  $individual
     * @return void
     */
    public function updated(Individual $individual)
    {
        //
    }

    /**
     * Handle the individual "deleted" event.
     *
     * @param  \App\Individual  $individual
     * @return void
     */
    public function deleted(Individual $individual)
    {
        //
    }

    /**
     * Handle the individual "restored" event.
     *
     * @param  \App\Individual  $individual
     * @return void
     */
    public function restored(Individual $individual)
    {
        //
    }

    /**
     * Handle the individual "force deleted" event.
     *
     * @param  \App\Individual  $individual
     * @return void
     */
    public function forceDeleted(Individual $individual)
    {
        //
    }
}
