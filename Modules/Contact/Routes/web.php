<?php

use Illuminate\Support\Facades\Route;
use Modules\Contact\Http\Controllers\ContactController;

Route::post('contact/add', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('module.contact.store');
