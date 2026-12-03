<?php

use Illuminate\Support\Facades\Route;

/*
| The React app. Every non-API URL returns the same page and React Router
| takes it from there (/students, /groups/5, ...).
*/
Route::view('/{any?}', 'app')->where('any', '^(?!api(/|$)|up$).*$');
