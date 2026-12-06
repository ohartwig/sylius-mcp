<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Upload;

use Doctrine\DBAL\DriverManager;
use Koh\SyliusMcp\Tests\Support\MemoryLogger;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Off unless every value is set: nothing half-configured accepts a file. */
final class UploadSettingsTest extends TestCase
{
    /** @param array<string, mixed> $config */
    #[DataProvider('incomplete')]
    public function testAnIncompleteConfigurationIsOff(array $config): void
    {
        self::assertFalse(UploadSettings::fromConfig($config)->isConfigured());
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function incomplete(): iterable
    {
        $full = ['enabled' => true, 'tenant' => 'example-shop', 'staging_bucket' => 'koh-web-example-shop-mcp-staging', 'admin_origin' => 'https://admin.example.com'];

        yield 'switched off' => [['enabled' => false] + $full];
        yield 'no tenant (environment variable unset)' => [['tenant' => ''] + $full];
        yield 'no bucket' => [['staging_bucket' => '  '] + $full];
        yield 'no admin origin' => [['admin_origin' => ''] + $full];
    }

    public function testACompleteConfigurationIsOnAndPointsTheBrowserAtTheAdmin(): void
    {
        $settings = UploadSettings::fromConfig([
            'enabled' => true,
            'tenant' => 'example-shop',
            'staging_bucket' => 'koh-web-example-shop-mcp-staging',
            'admin_origin' => 'https://admin.example.com/',
            'endpoint' => '',
            'clamd' => ['host' => 'clamd.test', 'port' => '3311'],
            'limits' => ['max_file_size' => '1048576', 'rate_limit_window' => null],
        ]);

        self::assertTrue($settings->isConfigured());
        self::assertSame('https://admin.example.com/admin/mcp/upload/{ticket}', $settings->browserUrlTemplate());
        self::assertNull($settings->endpoint);
        self::assertSame(['clamd.test', 3311], [$settings->clamdHost, $settings->clamdPort]);
        self::assertSame(['max_file_size' => 1048576], $settings->limits);
    }

    /** Values the core refuses leave the feature off and say why, once. */
    public function testAnInvalidConfigurationStaysOffAndIsLogged(): void
    {
        $logger = new MemoryLogger();
        $runtime = new UploadRuntime(
            new UploadSettings(enabled: true, tenant: 'Not A Slug', stagingBucket: 'koh-web-x-mcp-staging', adminOrigin: 'https://admin.example.com'),
            DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]),
            logger: $logger,
        );

        self::assertFalse($runtime->isEnabled());
        self::assertFalse($runtime->isEnabled());
        self::assertCount(1, $logger->records);
        self::assertStringContainsString('stay off', $logger->records[0]['message']);
    }

    public function testAnHttpAdminOriginIsRefused(): void
    {
        $runtime = new UploadRuntime(
            new UploadSettings(enabled: true, tenant: 'example-shop', stagingBucket: 'koh-web-x-mcp-staging', adminOrigin: 'http://admin.example.com'),
            DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]),
        );

        self::assertFalse($runtime->isEnabled());
    }
}
