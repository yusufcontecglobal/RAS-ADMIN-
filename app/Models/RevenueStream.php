<?php

namespace App\Models;

class RevenueStream
{
    public const PAYE = 1;
    public const DIRECT_ASSESSMENT = 3; // Yes, 3 used from the onset for some reason later rectified
    public const WITHHOLDINGTAXASSESSMENT = 2;
    public const STAMPDUTYASSESSMENT = 4;
    public const CAPITALGAINASSESSMENT = 5;
    public const LANDUSECHARGEASSESSMENT = 7;
    public const BUSINESSPREMISEASSESSMENT = 8;
    public const MDAASSESSMENT = 9;
    public const REASSESSMENT = 10;
}
