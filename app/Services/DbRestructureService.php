<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Corporate;
use App\Models\Employee;

class DbRestructureService {

    /**
     * 
     * Checks Corporates in the DB and create one Business for the corporate.
     * 
     * This should be done ONLY as part of DB restructuring, not for subsequent corporates that will be added!
     * 
     * following DB structure changes, Employee now belong to Business, no more Corporate
     * 
     * PAYE is also based on the Business's employees
     */
    public static function createBusinessForEachCorporate() {

        $corporates = Corporate::all();

        $count = 0;
        foreach($corporates as $corporate) {

            Business::create([

            ]);

            $count++;
        }

        dump(['createBusinessForEachCorporate' => $count]);

    }

    private function mapCorporateEmployeesToTheDefaultBusinessForTheCorporate(Corporate $corporate, Business $business) {

        $result = Employee::where('corporate_id', $corporate->id)->update([
            'business_id' => $business->id,
        ]);

        dump(['mapCorporateEmployeesToTheDefaultBusinessForTheCorporate' => $result]);
    }
}