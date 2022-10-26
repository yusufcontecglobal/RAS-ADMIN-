<?php
namespace App\Contracts;

use App\Http\Requests\GetProjectionsRequest;
use App\Http\Requests\StoreAnnualProjectionRequest;
use Illuminate\Http\Request;

interface IAnnualProjectionRepo {
    public function store(StoreAnnualProjectionRequest $request);
    public function getProjections(Request $request);
}