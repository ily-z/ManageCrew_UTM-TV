<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;

class SuperadminPanelProvider extends BaseRedaksiPanelProvider
{
    protected string $panelId = 'superadmin';

    protected string $panelPath = 'superadmin';

    protected bool $isDefault = true;

    protected string $dashboardPage = Dashboard::class;
}
