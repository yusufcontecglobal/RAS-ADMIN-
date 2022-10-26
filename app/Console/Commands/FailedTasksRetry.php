<?php

namespace App\Console\Commands;

use App\Models\ScheduledTask;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class FailedTasksRetry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'task:retry-failed';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry failed tasks.';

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

        $responseData = [];

        $tasks = ScheduledTask::where('status', 0)->get();

        if ($tasks && $tasks->count() > 0) {
            foreach($tasks as $task) {
                Artisan::call($task->signature);
                $responseData[] = [
                    $task->signature,
                    Artisan::output()
                ];
            }
        }
        
        $responseMessage = $tasks->count() . ' Failed tasks retried.';
        $res = AppHttpUtils::responseStructure($responseMessage, true, $responseData);
        write_log(LogUtils::getLogData(new Request(), $res, 'FailedTasksRetry'));

        $this->info($responseMessage);

        return 0;
    }
}
