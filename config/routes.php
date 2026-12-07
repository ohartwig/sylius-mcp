<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

use Koh\SyliusMcp\Controller\McpServerCardController;
use Koh\SyliusMcp\Upload\Page\UploadPageController;
use Koh\SyliusMcp\Upload\UploadPaths;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('koh_mcp_server_card', '/.well-known/mcp/server-card.json')
        ->controller(McpServerCardController::class)
        ->methods(['GET', 'HEAD']);

    // The browser upload page of koh/mcp-upload (Path B). Under /admin so the
    // admin firewall covers it; answers 404 while uploads are off. A shop with
    // a customised admin path overrides this route in the application.
    $routes->add(UploadPaths::ROUTE, UploadPaths::PAGE)
        ->controller(UploadPageController::class)
        ->requirements(['ticket' => '[A-Za-z0-9_-]{16,64}'])
        ->methods(['GET']);
};
