<?php

use App\Http\Controllers\Central\CenterRegistrationController;
use Illuminate\Support\Facades\Route;

/*
| Central API: things that happen before a center exists.
| Center-specific routes live in routes/tenant.php.
*/

Route::post('centers', CenterRegistrationController::class)->middleware('throttle:signup');
