<?php


namespace App\Services;

use App\Models\ScheduledTask;
use Carbon\Carbon;

final class ScheduledTaskUtils {
    /**
     * 
     * Save the result of scheduled task.
     */
    public static function saveTaskResult(string $signature, string $description, bool $status) {

        $scheduledTask = ScheduledTask::where('signature', $signature,)->first();
        
        if($scheduledTask) {

            $retryCount = 0;
            if($scheduledTask->status == 0) {
                $retryCount = $scheduledTask->retry_count + 1;
            }
            
            $scheduledTask->update([
                'description' => $description,
                'status' => $status,
                'retry_count' => $retryCount,
                'last_retried_at' => Carbon::now(),
            ]);
            
        } else {
            ScheduledTask::create([
                'signature' => $signature,
                'description' => $description,
                'status' => $status,
                'retry_count' => 0,
                'last_retried_at' => Carbon::now(),
            ]);
        }
    }
}

