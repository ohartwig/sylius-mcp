<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

use AsyncAws\Core\Configuration;
use AsyncAws\Core\Credentials\ChainProvider;
use AsyncAws\S3\S3Client;
use Doctrine\DBAL\Connection;
use Koh\McpUpload\Caller;
use Koh\McpUpload\Policy\ToolPolicies;
use Koh\McpUpload\Policy\ToolPolicy;
use Koh\McpUpload\Scan\ClamdScanner;
use Koh\McpUpload\Scan\MalwareScanner;
use Koh\McpUpload\Storage\AsyncAws\AsyncAwsStagingStorage;
use Koh\McpUpload\Storage\Signing\AsyncAwsCredentialsProvider;
use Koh\McpUpload\Storage\Signing\RefreshingCredentialsProvider;
use Koh\McpUpload\Storage\Signing\SigningCredentialsProvider;
use Koh\McpUpload\Storage\Signing\WebIdentitySignerCredentialsProvider;
use Koh\McpUpload\Storage\StagingStorage;
use Koh\McpUpload\UploadConfig;
use Koh\McpUpload\UploadCore;
use Koh\SyliusMcp\Upload\Target\CmsMediaWriter;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * koh/mcp-upload, put together from this application's configuration.
 *
 * Built on first use and only when {@see UploadSettings::isConfigured()}:
 * a tenant that sets none of the environment variables never constructs an
 * S3 client. A configuration the core refuses (a tenant slug that is not a
 * slug, an admin origin that is not https) also leaves the feature off — it
 * is logged once per process, and nothing half-configured accepts a file.
 */
final class UploadRuntime
{
    private ?UploadCore $core = null;

    private bool $built = false;

    private ?ToolPolicies $policies = null;

    private readonly ClockInterface $clock;

    private readonly LoggerInterface $logger;

    public function __construct(
        private readonly UploadSettings $settings,
        private readonly ?Connection $connection,
        ?ClockInterface $clock = null,
        ?LoggerInterface $logger = null,
        private readonly ?TokenStorageInterface $tokenStorage = null,
        private readonly ?CmsMediaWriter $cmsMedia = null,
        // Tests hand in koh/mcp-upload's doubles; production builds the S3
        // staging storage and the clamd scanner from the settings.
        private readonly ?StagingStorage $storage = null,
        private readonly ?MalwareScanner $scanner = null,
    ) {
        $this->clock = $clock ?? new SystemClock();
        $this->logger = $logger ?? new NullLogger();
    }

    public function isEnabled(): bool
    {
        return null !== $this->core();
    }

    public function settings(): UploadSettings
    {
        return $this->settings;
    }

    public function core(): ?UploadCore
    {
        if ($this->built) {
            return $this->core;
        }
        $this->built = true;
        if (!$this->settings->isConfigured()) {
            return null;
        }
        if (null === $this->connection) {
            $this->logger->error('mcp-upload: file uploads stay off, there is no DBAL connection for the upload tables.');

            return null;
        }

        try {
            $config = UploadConfig::fromArray(['browser_url_template' => $this->settings->browserUrlTemplate(), ...$this->settings->limits]);
            new Caller('probe', $this->settings->tenant);

            $this->core = new UploadCore(
                $this->connection,
                $this->storage ?? $this->s3Storage($config),
                $this->scanner ?? new ClamdScanner(
                    $this->settings->clamdHost,
                    $this->settings->clamdPort,
                    $this->settings->clamdConnectTimeout,
                    $this->settings->clamdReadTimeout,
                ),
                $this->policies(),
                $config,
                $this->clock,
                $this->logger,
            );
        } catch (\InvalidArgumentException $e) {
            // The messages name the setting, never a credential or URL.
            $this->logger->error('mcp-upload: file uploads stay off, the configuration is invalid: {reason}', ['reason' => $e->getMessage()]);
            $this->core = null;
        }

        return $this->core;
    }

    /** The purposes this installation serves: product images always, CMS media when the application provides a writer. */
    public function policies(): ToolPolicies
    {
        return $this->policies ??= new ToolPolicies(
            UploadPurposes::productImage(),
            ...(null !== $this->cmsMedia ? [UploadPurposes::cmsMedia()] : []),
        );
    }

    public function policy(string $purpose): ?ToolPolicy
    {
        return $this->policies()->get($purpose);
    }

    public function hasCmsMedia(): bool
    {
        return null !== $this->cmsMedia;
    }

    public function cmsMedia(): ?CmsMediaWriter
    {
        return $this->cmsMedia;
    }

    /**
     * The signed-in administrator as koh/mcp-upload's caller: the admin
     * user's database id — stable, unlike a token or an e-mail address — and
     * this installation's tenant. Null for anyone else (no token, a shop
     * customer, the stdio console): uploads need an administrator the browser
     * page can ask to sign in.
     */
    public function caller(): ?Caller
    {
        $user = $this->tokenStorage?->getToken()?->getUser();
        if (!$user instanceof AdminUserInterface) {
            return null;
        }
        $id = $user->getId();
        if (!\is_int($id) && !(\is_string($id) && '' !== $id)) {
            return null;
        }

        try {
            return new Caller((string) $id, $this->settings->tenant);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The identity a presigned URL carries: the signer role, which may only
     * PutObject under staging/. Against AWS there is no fallback to the
     * application's role — without a signer role the feature stays off.
     * Only a local endpoint (MinIO, static keys) may sign with the default
     * chain.
     */
    private function signingCredentials(Configuration $configuration): SigningCredentialsProvider
    {
        if ('' !== $this->settings->signerRoleArn) {
            return new WebIdentitySignerCredentialsProvider($this->settings->signerRoleArn, $this->settings->region, null, null, $this->logger);
        }
        if (null === $this->settings->endpoint) {
            throw new \InvalidArgumentException('uploads.signer_role_arn (MCP_UPLOAD_SIGNER_ROLE_ARN) is required against AWS: upload URLs are signed only with the signer role.');
        }

        return new AsyncAwsCredentialsProvider(ChainProvider::createDefaultChain(null, $this->logger), $configuration);
    }

    private function s3Storage(UploadConfig $config): StagingStorage
    {
        $options = [Configuration::OPTION_REGION => $this->settings->region];
        if (null !== $this->settings->endpoint) {
            $options[Configuration::OPTION_ENDPOINT] = $this->settings->endpoint;
        }
        if ($this->settings->pathStyle) {
            $options[Configuration::OPTION_PATH_STYLE_ENDPOINT] = 'true';
        }

        // Signing gets its own provider without async-aws' CacheProvider, so
        // a refresh really fetches a new session (koh/mcp-upload README). The
        // S3 client below keeps the application's role for HEAD, copy, GET
        // and DELETE; only the URL is signed with the signer role.
        $signing = new RefreshingCredentialsProvider($this->signingCredentials(Configuration::create($options)), $this->clock);

        return new AsyncAwsStagingStorage(
            new S3Client($options, null, null, $this->logger),
            $this->settings->stagingBucket,
            $this->settings->region,
            $signing,
            $this->clock,
            $config->stagingPrefix,
            $this->settings->endpoint,
            $this->settings->pathStyle,
        );
    }
}
