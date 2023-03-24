<?php

namespace App\Observers;

use App\Models\Employee;
use App\Services\EmployeeService;
use App\Services\TimelineService;

class EmployeeObserver
{
    /**
     * Handle the models employee "created" event.
     *
     * @param  \App\Employee  $employee
     * @return void
     */
    public function created(Employee $employee)
    { 
       EmployeeService::createAccountForEmployee($employee);
       TimelineService::saveEmployeeCreated($employee->corporate);
       
       EmployeeService::linkNewEmployeeIndividualAccountToBusiness($employee);
    }

    /**
     * Handle the models employee "updated" event.
     *
     * @param  \App\Employee  $employee
     * @return void
     */
    public function updated(Employee $employee)
    {
        //
    }

    /**
     * Handle the models employee "deleted" event.
     *
     * @param  \App\Employee  $employee
     * @return void
     */
    public function deleted(Employee $employee)
    {
        //
    }

    /**
     * Handle the models employee "restored" event.
     *
     * @param  \App\Employee  $employee
     * @return void
     */
    public function restored(Employee $employee)
    {
        //
    }

    /**
     * Handle the models employee "force deleted" event.
     *
     * @param  \App\Employee  $employee
     * @return void
     */
    public function forceDeleted(Employee $employee)
    {
        //
    }
}
