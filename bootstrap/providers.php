<?php

use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\FortifyResponseServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\ViewServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
    FortifyResponseServiceProvider::class,
    FortifyServiceProvider::class,
    ViewServiceProvider::class,
];
