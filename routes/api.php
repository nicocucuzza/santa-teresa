<?php

use App\Http\Controllers\Api\PricingSimulationController;
use Illuminate\Support\Facades\Route;

Route::post('/pricing/simulate', PricingSimulationController::class);
