<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\StaffAhliPanelProvider;
use App\Providers\Filament\SuperadminPanelProvider;

return [
    AppServiceProvider::class,
    SuperadminPanelProvider::class,
    AdminPanelProvider::class,
    StaffAhliPanelProvider::class,
];
