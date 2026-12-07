<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

/**
 * `koh_sylius_mcp.uploads` as the running application sees it, environment
 * variables resolved.
 *
 * The feature is on only when the bundle switch is on AND the tenant, the
 * staging bucket and the admin origin are set. Anything less is off, not
 * half on: a tenant that sets none of the environment variables gets no
 * upload tools and no upload page.
 */
final readonly class UploadSettings
{
    public function __construct(
        public bool $enabled = false,
        public string $tenant = '',
        public string $stagingBucket = '',
        public string $region = 'eu-north-1',
        public ?string $endpoint = null,
        public bool $pathStyle = false,
        public string $adminOrigin = '',
        public string $clamdHost = 'clamd.clamav.svc.cluster.local',
        public int $clamdPort = 3310,
        public float $clamdConnectTimeout = 5.0,
        public float $clamdReadTimeout = 30.0,
        /** @var array<string, int> UploadConfig keys (snake_case) the application overrides */
        public array $limits = [],
        // The role presigned upload URLs are signed with (koh/mcp-upload
        // WebIdentitySignerCredentialsProvider): PutObject under staging/
        // and nothing else. Required against AWS; optional with a local
        // endpoint, where static keys sign.
        public string $signerRoleArn = '',
    ) {
    }

    /**
     * @param array<string, mixed> $config the bundle's resolved `uploads` node
     */
    public static function fromConfig(array $config): self
    {
        $string = static fn (string $key, string $default = ''): string => \is_scalar($config[$key] ?? null) ? trim((string) $config[$key]) : $default;
        $endpoint = $string('endpoint');
        $limits = [];
        foreach (\is_array($config['limits'] ?? null) ? $config['limits'] : [] as $key => $value) {
            if (\is_string($key) && null !== $value && '' !== $value) {
                $limits[$key] = (int) $value;
            }
        }
        $clamd = \is_array($config['clamd'] ?? null) ? $config['clamd'] : [];

        return new self(
            enabled: (bool) ($config['enabled'] ?? false),
            tenant: $string('tenant'),
            stagingBucket: $string('staging_bucket'),
            region: $string('region', 'eu-north-1'),
            endpoint: '' === $endpoint ? null : $endpoint,
            pathStyle: filter_var($config['path_style'] ?? false, \FILTER_VALIDATE_BOOL),
            adminOrigin: rtrim($string('admin_origin'), '/'),
            clamdHost: \is_scalar($clamd['host'] ?? null) && '' !== trim((string) $clamd['host']) ? trim((string) $clamd['host']) : 'clamd.clamav.svc.cluster.local',
            clamdPort: \is_numeric($clamd['port'] ?? null) ? (int) $clamd['port'] : 3310,
            clamdConnectTimeout: \is_numeric($clamd['connect_timeout'] ?? null) ? (float) $clamd['connect_timeout'] : 5.0,
            clamdReadTimeout: \is_numeric($clamd['read_timeout'] ?? null) ? (float) $clamd['read_timeout'] : 30.0,
            limits: $limits,
            signerRoleArn: $string('signer_role_arn'),
        );
    }

    /** Switched on and every value the feature cannot work without is set. */
    public function isConfigured(): bool
    {
        return $this->enabled && '' !== $this->tenant && '' !== $this->stagingBucket && '' !== $this->adminOrigin;
    }

    public function browserUrlTemplate(): string
    {
        return $this->adminOrigin.UploadPaths::PAGE;
    }
}
