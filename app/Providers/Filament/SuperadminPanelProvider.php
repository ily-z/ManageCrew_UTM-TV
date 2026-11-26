<?php

namespace App\Providers\Filament;

class SuperadminPanelProvider extends BaseRedaksiPanelProvider
{
    protected string $panelId = 'superadmin';

    protected string $panelPath = 'superadmin';

    protected bool $isDefault = true;
}
