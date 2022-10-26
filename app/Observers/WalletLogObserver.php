<?php

namespace App\Observers;

use App\Models\WalletLog;

class WalletLogObserver
{
    /**
     * Handle the wallet log "created" event.
     *
     * @param  \App\Models\WalletLog  $walletLog
     * @return void
     */
    public function created(WalletLog $walletLog)
    {
        $wallet = $walletLog->wallet;
        if($walletLog->status === WalletLog::TAX_CREDIT) {
            $wallet->total_amount_in = $wallet->total_amount_in + $walletLog->amount;
        } else {
            $wallet->total_amount_out = $wallet->total_amount_out - $walletLog->amount;
        }
        $wallet->save();
    }

    /**
     * Handle the wallet log "updated" event.
     *
     * @param  \App\Models\WalletLog  $walletLog
     * @return void
     */
    public function updated(WalletLog $walletLog)
    {
        //
    }

    /**
     * Handle the wallet log "deleted" event.
     *
     * @param  \App\Models\WalletLog  $walletLog
     * @return void
     */
    public function deleted(WalletLog $walletLog)
    {
        //
    }

    /**
     * Handle the wallet log "restored" event.
     *
     * @param  \App\Models\WalletLog  $walletLog
     * @return void
     */
    public function restored(WalletLog $walletLog)
    {
        //
    }

    /**
     * Handle the wallet log "force deleted" event.
     *
     * @param  \App\Models\WalletLog  $walletLog
     * @return void
     */
    public function forceDeleted(WalletLog $walletLog)
    {
        //
    }
}
