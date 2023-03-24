<?php

namespace App\Models;

class ScheduleJobDataList
{
    private $data = [];

    public function __construct() {}

    public function addItem(ScheduleJobData $scheduleJobData) {
        $this->data[] = $scheduleJobData;
    }

    public function getData() {
        return $this->data;
    }
}
