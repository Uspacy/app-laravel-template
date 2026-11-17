<?php

use App\Enums\Integration;
use App\Models\Portal;
use App\Support\PortalContext;

if (! function_exists('portal')) {
    function portal(): Portal
    {
        return \app(PortalContext::class)->get();
    }
}

if (! function_exists('integration')) {
    /**
     * Integration of the current route, set as route metadata in bootstrap/app.php.
     */
    function integration(): Integration
    {
        $code = \request()->route()?->getMetadata('integration');

        if (! is_string($code)) {
            throw new LogicException('Current route does not belong to an integration');
        }

        return Integration::from($code);
    }
}
