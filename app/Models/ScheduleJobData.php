<?php

namespace App\Models;

use App\Models\Corporate;
use App\User;

class ScheduleJobData
{
    private $corporate;
    private $schedule;
    private $user;

    public function __construct(User $user, Corporate $corporate, $schedule)
    {
        $this->user = $user;
        $this->corporate = $corporate;
        $this->schedule = $schedule;
    }

    public function getUser() {
        return $this->user;
    }

    public function getCorporate() {
        return $this->corporate;
    }

    public function getSchedule() {
        return $this->schedule;
    }
}
