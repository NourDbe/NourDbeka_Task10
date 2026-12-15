<?php

use Illuminate\Support\Facades\Route;
use Modules\Registrations\Http\Controllers\RegistrationsController;

Route::resource('registrations', RegistrationsController::class)->names('registrations');
