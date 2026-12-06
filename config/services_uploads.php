<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

use Koh\SyliusMcp\Tool\Upload\AddProductImageByRefTool;
use Koh\SyliusMcp\Tool\Upload\GetUploadStatusTool;
use Koh\SyliusMcp\Tool\Upload\RequestUploadTool;
use Koh\SyliusMcp\Tool\Upload\UploadCmsMediaByRefTool;
use Koh\SyliusMcp\Upload\Target\ProductImageWriter;
use Koh\SyliusMcp\Upload\Target\SyliusProductImageWriter;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadWritePreview;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/*
 * The upload tools, loaded only with `koh_sylius_mcp.uploads.enabled: true`.
 * Their #[McpTool] attributes tag them through autoconfiguration, like the
 * other tools of this package. Whether they are offered at runtime is
 * UploadToolAvailability's call (tenant, bucket and admin origin set).
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(RequestUploadTool::class);
    $services->set(GetUploadStatusTool::class);
    $services->set(AddProductImageByRefTool::class);
    // Offered only when the application aliases CmsMediaWriter.
    $services->set(UploadCmsMediaByRefTool::class);

    // Sylius' own image path; an application overrides the alias.
    $services->set(SyliusProductImageWriter::class)
        ->args([
            service('sylius.repository.product'),
            service('sylius.factory.product_image'),
            service('sylius.uploader.image'),
            service('sylius.manager.product'),
        ]);
    $services->alias(ProductImageWriter::class, SyliusProductImageWriter::class);

    $services->set(UploadWritePreview::class)
        ->args([
            service(UploadRuntime::class),
            service('sylius.repository.product')->nullOnInvalid(),
        ])
        ->tag('koh_sylius_mcp.tool_preview');
};
