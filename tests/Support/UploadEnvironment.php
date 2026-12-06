<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Support;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\Persistence\ObjectRepository;
use Koh\McpUpload\Finalize\VerifiedUpload;
use Koh\McpUpload\Schema\UploadSchema;
use Koh\McpUpload\Testing\FakeMalwareScanner;
use Koh\McpUpload\Testing\FrozenClock;
use Koh\McpUpload\Testing\InMemoryStagingStorage;
use Koh\SyliusMcp\Mcp\FilteredListToolsHandler;
use Koh\SyliusMcp\Mcp\GuardedCallToolHandler;
use Koh\SyliusMcp\Mcp\PolicyRegistry;
use Koh\SyliusMcp\Policy\ToolPolicyProvider;
use Koh\SyliusMcp\Security\McpCallerResolver;
use Koh\SyliusMcp\Security\McpTokenAttributes;
use Koh\SyliusMcp\Security\ToolAccessDecider;
use Koh\SyliusMcp\Tool\Upload\AddProductImageByRefTool;
use Koh\SyliusMcp\Tool\Upload\GetUploadStatusTool;
use Koh\SyliusMcp\Tool\Upload\RequestUploadTool;
use Koh\SyliusMcp\Tool\Upload\UploadCmsMediaByRefTool;
use Koh\SyliusMcp\Audit\ToolCallAuditor;
use Koh\SyliusMcp\Output\UntrustedContentMarker;
use Koh\SyliusMcp\Upload\Target\CmsMediaWriter;
use Koh\SyliusMcp\Upload\Target\ProductImageWriter;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadSettings;
use Koh\SyliusMcp\Upload\UploadToolAvailability;
use Koh\SyliusMcp\Upload\UploadWritePreview;
use Koh\SyliusMcp\Write\ConfirmationTokens;
use Koh\SyliusMcp\Write\DraftPolicy;
use Koh\SyliusMcp\Write\WriteGate;
use Mcp\Capability\Discovery\DocBlockParser;
use Mcp\Capability\Discovery\SchemaGenerator;
use Mcp\Capability\Registry;
use Mcp\Capability\Registry\ReferenceHandler;
use Mcp\Schema\Tool;
use Mcp\Server\Handler\Request\CallToolHandler;
use Sylius\Component\Core\Model\AdminUser;
use Sylius\Component\Core\Model\Product;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * The upload tools wired the way the bundle wires them — policy registry,
 * guarded call handler, write gate, koh/mcp-upload's core on a SQLite
 * database — with the core's own doubles for the bucket and clamd, and
 * recording target writers instead of Sylius' storages.
 */
final class UploadEnvironment
{
    public const TENANT = 'example-shop';

    public const ADMIN = 7;

    public readonly Connection $db;

    public readonly FrozenClock $clock;

    public readonly InMemoryStagingStorage $storage;

    public readonly FakeMalwareScanner $scanner;

    public readonly MemoryLogger $logger;

    public readonly TokenStorage $tokens;

    public readonly UploadRuntime $runtime;

    public readonly PolicyRegistry $registry;

    /** @var list<string> roles the signed-in administrator holds */
    public array $granted = ['ROLE_ADMINISTRATION_ACCESS', 'ROLE_ADMIN_FULL'];

    /** @var array<string, Product> */
    public array $products = [];

    /** @var list<array{product: string, type: string|null, mime: string, bytes: string}> */
    public array $images = [];

    /** @var list<array{name: string, type: string, mime: string, bytes: string}> */
    public array $media = [];

    /** Called from the product image writer's check() — for the concurrency test. */
    public ?\Closure $onCheck = null;

    public function __construct(bool $configured = true, bool $cms = true)
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        foreach (UploadSchema::toSql($this->db->getDatabasePlatform()) as $sql) {
            $this->db->executeStatement($sql);
        }
        $this->clock = new FrozenClock();
        $this->storage = new InMemoryStagingStorage($this->clock);
        $this->scanner = new FakeMalwareScanner();
        $this->logger = new MemoryLogger();
        $this->tokens = new TokenStorage();
        $this->signIn(self::ADMIN);

        $draft = new Product();
        $draft->setCode('MUG');
        $draft->setCurrentLocale('en_US');
        $draft->setFallbackLocale('en_US');
        $draft->setName('Mug');
        $draft->setEnabled(false);
        $live = new Product();
        $live->setCode('LIVE');
        $live->setCurrentLocale('en_US');
        $live->setFallbackLocale('en_US');
        $live->setName('Live product');
        $live->setEnabled(true);
        $this->products = ['MUG' => $draft, 'LIVE' => $live];

        $this->runtime = new UploadRuntime(
            new UploadSettings(
                enabled: true,
                tenant: $configured ? self::TENANT : '',
                stagingBucket: 'koh-web-example-shop-mcp-staging',
                adminOrigin: 'https://admin.shop.example.com',
            ),
            $this->db,
            $this->clock,
            $this->logger,
            $this->tokens,
            $cms ? $this->cmsWriter() : null,
            $this->storage,
            $this->scanner,
        );

        $policies = new ToolPolicyProvider();
        $this->registry = new PolicyRegistry(new Registry(), $policies);
        $generator = new SchemaGenerator(new DocBlockParser());
        $tools = [
            'request_upload' => new RequestUploadTool($this->runtime, $policies, $this->decider(), $this->callers()),
            'get_upload_status' => new GetUploadStatusTool($this->runtime),
            'add_product_image_by_ref' => new AddProductImageByRefTool($this->runtime, $this->imageWriter()),
            'upload_cms_media_by_ref' => new UploadCmsMediaByRefTool($this->runtime),
        ];
        foreach ($tools as $name => $tool) {
            $method = new \ReflectionMethod($tool, '__invoke');
            $this->registry->registerTool(new Tool($name, null, $generator->generate($method), $name, null), [$tool, '__invoke']);
        }
    }

    public function signIn(int $adminId): void
    {
        $user = new AdminUser();
        (new \ReflectionProperty(AdminUser::class, 'id'))->setValue($user, $adminId);
        $user->setUsername('admin'.$adminId);
        $user->setEmail('admin'.$adminId.'@example.com');
        $user->setLocaleCode('en_US');
        $token = new UsernamePasswordToken($user, 'mcp', ['ROLE_ADMINISTRATION_ACCESS']);
        $token->setAttribute(McpTokenAttributes::SCOPES, ['mcp:read', 'mcp:write']);
        $this->tokens->setToken($token);
    }

    public function handler(): GuardedCallToolHandler
    {
        $policies = new ToolPolicyProvider();
        $products = $this->productRepository();

        return new GuardedCallToolHandler(
            $this->registry,
            new CallToolHandler($this->registry, new ReferenceHandler()),
            $policies,
            $this->decider(),
            $this->callers(),
            new UntrustedContentMarker(),
            new ToolCallAuditor($this->logger),
            new WriteGate(new DraftPolicy(false, [], $products), new ConfirmationTokens('secret'), [new UploadWritePreview($this->runtime, $products)]),
            $this->logger,
            [new UploadToolAvailability($this->runtime)],
        );
    }

    public function lister(): FilteredListToolsHandler
    {
        return new FilteredListToolsHandler($this->registry, new ToolPolicyProvider(), $this->decider(), $this->callers(), [new UploadToolAvailability($this->runtime)]);
    }

    /** The PUT a client makes with the URL and headers from request_upload. */
    public function put(array $structured, string $bytes): int
    {
        /** @var array{url: string, headers: array<string, string>} $upload */
        $upload = $structured['upload'];

        return $this->storage->put($upload['url'], $upload['headers'], $bytes);
    }

    public function decider(): ToolAccessDecider
    {
        $env = $this;
        $checker = new class($env) implements AuthorizationCheckerInterface {
            public function __construct(private readonly UploadEnvironment $env)
            {
            }

            public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
            {
                return \in_array($attribute, $this->env->granted, true);
            }
        };

        // request_upload is open to order managers here, so that the
        // pre-check for the target tool is what refuses them.
        return new ToolAccessDecider(
            $checker,
            ['write' => ['ROLE_ADMIN_FULL'], 'high_risk' => ['ROLE_ADMIN_FULL']],
            ['request_upload' => ['roles' => ['ROLE_ORDER_MANAGEMENT', 'ROLE_ADMIN_FULL']]],
        );
    }

    private function callers(): McpCallerResolver
    {
        $requests = new RequestStack();
        $requests->push(Request::create('https://shop.example.com/_mcp', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']));

        return new McpCallerResolver($this->tokens, $requests, consoleIsOperator: false);
    }

    /** @return ObjectRepository<Product> */
    private function productRepository(): ObjectRepository
    {
        $env = $this;

        return new class($env) implements ObjectRepository {
            public function __construct(private readonly UploadEnvironment $env)
            {
            }

            public function findOneBy(array $criteria): ?object
            {
                $code = $criteria['code'] ?? '';

                return \is_string($code) ? ($this->env->products[$code] ?? null) : null;
            }

            public function find($id): ?object
            {
                return null;
            }

            public function findAll(): array
            {
                return array_values($this->env->products);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return [];
            }

            public function getClassName(): string
            {
                return Product::class;
            }
        };
    }

    private function imageWriter(): ProductImageWriter
    {
        $env = $this;

        return new class($env) implements ProductImageWriter {
            public function __construct(private readonly UploadEnvironment $env)
            {
            }

            public function check(string $productCode, ?string $type): ?string
            {
                if (null !== $this->env->onCheck) {
                    ($this->env->onCheck)();
                }

                return isset($this->env->products[$productCode]) ? null : \sprintf('There is no product with the code "%s".', $productCode);
            }

            public function add(string $productCode, ?string $type, VerifiedUpload $upload, \SplFileInfo $file): array
            {
                $this->env->images[] = ['product' => $productCode, 'type' => $type, 'mime' => $upload->mimeType, 'bytes' => (string) file_get_contents($file->getPathname())];

                return ['product' => $productCode, 'image' => ['id' => \count($this->env->images), 'type' => $type, 'path' => 'ab/cd/'.$file->getFilename()]];
            }
        };
    }

    private function cmsWriter(): CmsMediaWriter
    {
        $env = $this;

        return new class($env) implements CmsMediaWriter {
            public function __construct(private readonly UploadEnvironment $env)
            {
            }

            public function check(string $name, string $type, VerifiedUpload $upload): ?string
            {
                return null;
            }

            public function store(string $name, string $type, VerifiedUpload $upload, \SplFileInfo $file): array
            {
                $this->env->media[] = ['name' => $name, 'type' => $type, 'mime' => $upload->mimeType, 'bytes' => (string) file_get_contents($file->getPathname())];

                return ['media' => ['code' => 'media-'.\count($this->env->media), 'type' => $type]];
            }
        };
    }
}
