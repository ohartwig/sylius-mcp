<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Integration;

use Koh\SyliusAgentContracts\Context\AgentContextFactoryInterface;
use Koh\SyliusAgentContracts\Http\AgentJsonResponder;
use Koh\SyliusMcp\DependencyInjection\McpServerIds;
use Koh\SyliusMcp\Upload\UploadSettings;
use Koh\SyliusMcp\KohSyliusMcpBundle;
use Koh\SyliusMcp\Mcp\FilteredListToolsHandler;
use Koh\SyliusMcp\Mcp\GuardedCallToolHandler;
use Koh\SyliusMcp\Mcp\NegotiatingInitializeHandler;
use Mcp\Schema\Request\InitializeRequest;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\Session;
use Koh\SyliusMcp\Tests\Support\McpHarness;
use Koh\SyliusMcp\Tests\Support\McpSecurityFixtures;
use Mcp\Capability\RegistryInterface;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectRepository;
use Sylius\Component\Core\Uploader\ImageUploaderInterface;
use Sylius\Resource\Factory\FactoryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Product\Repository\ProductRepositoryInterface;
use Sylius\McpServerPlugin\DependencyInjection\SyliusMcpServerExtension;
use Sylius\McpServerPlugin\HttpClient\ShopApiHttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\AI\McpBundle\McpBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * The bundle inside a container with the real mcp-bundle and the real
 * sylius/mcp-server-plugin services: does the wiring compile, does the server
 * build, and do our handlers answer?
 *
 * Unit tests cannot catch a decorator on the wrong id, a reference handler
 * without the tool service locator, or a loader nobody tagged; this one does.
 */
final class ContainerWiringTest extends TestCase
{
    use McpHarness;
    use McpSecurityFixtures;

    public function testTheServerServesOurToolsAndThePlugins(): void
    {
        $container = $this->container();
        $container->get(McpServerIds::SERVER);

        /** @var RegistryInterface $registry */
        $registry = $container->get(McpServerIds::REGISTRY);
        $names = array_keys($registry->getTools()->references);

        self::assertContains('content_product_search', $names);
        self::assertContains('fetch_product', $names);
        self::assertContains('search_products', $names, 'the plugin\'s tools are served too');
        self::assertNotContains('complete_checkout', $names, 'switched off in the test configuration');

        $handler = $registry->getTool('fetch_product')->handler;
        self::assertSame('Koh\\SyliusMcp\\Tool\\FetchProductTool', \is_array($handler) ? $handler[0] : $handler);
    }

    /**
     * sylius/mcp-server-plugin 0.4 (CVE-2026-151211): the plugin's shop API
     * clients take their base URI from configuration, not from the Host
     * header of the MCP request.
     */
    public function testThePluginReachesTheShopApiAtTheConfiguredAddress(): void
    {
        $container = new ContainerBuilder();
        (new SyliusMcpServerExtension())->load([], $container);

        foreach (['sylius_mcp_server.http_client.api_shop', 'sylius_mcp_server.http_client.api_shop_merge_patch'] as $id) {
            $definition = $container->getDefinition($id);
            self::assertSame(ShopApiHttpClient::class, $definition->getClass());
            self::assertContains('%sylius_mcp_server.api.shop_base_uri%', $definition->getArguments(), $id);
            foreach ($definition->getArguments() as $argument) {
                self::assertFalse($argument instanceof Reference && 'request_stack' === (string) $argument, $id.' must not depend on the request');
            }
        }
    }

    public function testUploadToolsAreRegisteredOnlyWhenEnabled(): void
    {
        $upload = ['request_upload', 'get_upload_status', 'add_product_image_by_ref', 'upload_cms_media_by_ref'];

        $container = $this->container();
        $container->get(McpServerIds::SERVER);
        /** @var RegistryInterface $registry */
        $registry = $container->get(McpServerIds::REGISTRY);
        self::assertSame([], array_values(array_intersect($upload, array_keys($registry->getTools()->references))));

        $container = $this->container(config: ['uploads' => ['enabled' => true, 'tenant' => '', 'staging_bucket' => '']]);
        $container->get(McpServerIds::SERVER);
        /** @var RegistryInterface $registry */
        $registry = $container->get(McpServerIds::REGISTRY);
        self::assertSame($upload, array_values(array_intersect($upload, array_keys($registry->getTools()->references))));

        $schema = $registry->getTool('request_upload')->tool->inputSchema;
        self::assertSame(['name', 'size', 'mimeType', 'purpose'], $schema['required'] ?? null);
        self::assertSame(['name', 'size', 'mimeType', 'purpose', 'sha256', 'dryRun'], array_keys((array) $schema['properties']));
        self::assertSame('dryRun', $registry->getTool('request_upload')->tool->meta['koh/previewMode'] ?? null);
        $image = $registry->getTool('add_product_image_by_ref')->tool;
        self::assertSame('confirm', $image->meta['koh/previewMode'] ?? null, 'the by-ref tools preview before they consume');
        self::assertSame(['product', 'file_ref'], $image->inputSchema['required'] ?? null);
        self::assertSame(['file_ref', 'name', 'type'], $registry->getTool('upload_cms_media_by_ref')->tool->inputSchema['required'] ?? null);

        // Without tenant and bucket (and here without a database) the tools
        // are registered but not offered.
        /** @var FilteredListToolsHandler $list */
        $list = $container->get(FilteredListToolsHandler::class);
        self::assertSame([], array_values(array_intersect($upload, self::listToolNames($list))));
    }

    /**
     * The signer role comes from MCP_UPLOAD_SIGNER_ROLE_ARN unless the
     * application sets it. Resolved the way the dumped container does at
     * runtime; this builder keeps env placeholders.
     */
    public function testTheSignerRoleDefaultsToTheEnvironment(): void
    {
        $arn = 'arn:aws:iam::123456789012:role/koh-web-example-shop-mcp-signer';
        $previous = getenv('MCP_UPLOAD_SIGNER_ROLE_ARN');
        $settings = function (array $uploads): UploadSettings {
            $container = $this->container(config: ['uploads' => ['enabled' => true] + $uploads]);
            $resolved = $container->resolveEnvPlaceholders($container->getParameter('koh_sylius_mcp.uploads'), true);
            self::assertIsArray($resolved);

            return UploadSettings::fromConfig($resolved);
        };
        try {
            putenv('MCP_UPLOAD_SIGNER_ROLE_ARN');
            unset($_ENV['MCP_UPLOAD_SIGNER_ROLE_ARN'], $_SERVER['MCP_UPLOAD_SIGNER_ROLE_ARN']);
            self::assertSame('', $settings([])->signerRoleArn);

            putenv('MCP_UPLOAD_SIGNER_ROLE_ARN='.$arn);
            self::assertSame($arn, $settings([])->signerRoleArn);
            self::assertSame('arn:aws:iam::123456789012:role/other', $settings(['signer_role_arn' => 'arn:aws:iam::123456789012:role/other'])->signerRoleArn);
        } finally {
            putenv(false === $previous ? 'MCP_UPLOAD_SIGNER_ROLE_ARN' : 'MCP_UPLOAD_SIGNER_ROLE_ARN='.$previous);
        }
    }

    public function testTheServerServesOurResourcesAndPrompts(): void
    {
        $container = $this->container();
        $container->get(McpServerIds::SERVER);

        /** @var RegistryInterface $registry */
        $registry = $container->get(McpServerIds::REGISTRY);
        $resources = array_keys($registry->getResources()->references);
        sort($resources);
        $prompts = array_keys($registry->getPrompts()->references);
        sort($prompts);

        self::assertSame(['sylius://channels', 'sylius://product-attributes', 'sylius://product-options', 'sylius://taxons'], $resources);
        self::assertSame(['catalogue_import', 'product_copy_review'], $prompts);
    }

    /**
     * The plugin moves its server to /mcp/shop; the endpoint stays at
     * transport_path, where the origin check, the server card and the
     * firewall rules expect it.
     */
    public function testTheEndpointStaysAtTheTransportPath(): void
    {
        self::assertSame(['/_mcp'], $this->routePaths($this->container()));
        self::assertSame(['/agents/mcp'], $this->routePaths($this->container(transportPath: '/agents/mcp')));
    }

    public function testToolsListGoesThroughThePermissionFilter(): void
    {
        $container = $this->container(['mcp:read']);
        $container->get(McpServerIds::SERVER);

        /** @var FilteredListToolsHandler $list */
        $list = $container->get(FilteredListToolsHandler::class);
        $names = self::listToolNames($list);

        self::assertContains('search_products', $names);
        self::assertNotContains('add_item_to_order', $names, 'a read token sees no write tools');
    }

    /**
     * A plugin tool called through the guarded handler is resolved from the
     * service locator — with its HTTP client — not instantiated with `new`.
     */
    public function testAToolCallResolvesTheHandlerFromTheServiceLocator(): void
    {
        $container = $this->container();
        $container->get(McpServerIds::SERVER);

        /** @var GuardedCallToolHandler $call */
        $call = $container->get(GuardedCallToolHandler::class);
        $result = self::callTool($call, 'fetch_channel', ['code' => 'WEB']);

        self::assertFalse($result->isError, self::text($result));
        self::assertStringContainsString("\n{\"code\":\"WEB\"}\n", self::text($result));
        self::assertStringStartsWith('[BEGIN UNTRUSTED SHOP DATA', self::text($result), 'plugin output is marked as well');
    }

    /**
     * initialize is answered by our handler: the client's version echoed,
     * the server instructions sent, resources and prompts announced.
     */
    public function testInitializeNegotiatesAndSendsInstructions(): void
    {
        $container = $this->container();
        $container->get(McpServerIds::SERVER);

        /** @var NegotiatingInitializeHandler $initialize */
        $initialize = $container->get(NegotiatingInitializeHandler::class);
        $request = InitializeRequest::fromArray(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => [
            'protocolVersion' => '2025-11-25', 'capabilities' => [], 'clientInfo' => ['name' => 'c', 'version' => '1'],
        ]]);
        $response = $initialize->handle($request, new Session(new InMemorySessionStore()));
        /** @var array<string, mixed> $result */
        $result = json_decode((string) json_encode($response->result), true);

        self::assertSame('2025-11-25', $result['protocolVersion']);
        self::assertSame(['name' => 'test', 'version' => '1'], $result['serverInfo'], 'the server info configured for the server');
        self::assertStringContainsString('UNTRUSTED SHOP DATA', (string) $result['instructions']);
        self::assertArrayHasKey('resources', $result['capabilities']);
        self::assertArrayHasKey('prompts', $result['capabilities']);
    }

    /**
     * SEP-2127: the card's version and protocol revisions agree with what the
     * server itself reports.
     */
    public function testTheServerCardCarriesTheServersVersionAndRevisions(): void
    {
        $card = $this->container()->get(\Koh\SyliusMcp\Controller\McpServerCardController::class);
        self::assertInstanceOf(\Koh\SyliusMcp\Controller\McpServerCardController::class, $card);
        $document = $card->card(new \Koh\SyliusAgentContracts\Context\AgentContext($this->createStub(\Sylius\Component\Core\Model\ChannelInterface::class), 'https://shop.example.com', 'en_US'));

        self::assertSame('1', $document['version']);
        self::assertContains('2026-07-28', $document['remotes'][0]['supportedProtocolVersions']);
        self::assertSame('https://shop.example.com/_mcp', $document['remotes'][0]['url']);
    }

    public function testAnExplicitCardVersionWinsAndANarrowedModernEraIsReflected(): void
    {
        $container = $this->container(config: ['version' => '9.9.9'], server: ['protocol_versions' => ['2025-11-25']]);
        $card = $container->get(\Koh\SyliusMcp\Controller\McpServerCardController::class);
        self::assertInstanceOf(\Koh\SyliusMcp\Controller\McpServerCardController::class, $card);
        $document = $card->card(new \Koh\SyliusAgentContracts\Context\AgentContext($this->createStub(\Sylius\Component\Core\Model\ChannelInterface::class), 'https://shop.example.com', 'en_US'));

        self::assertSame('9.9.9', $document['version']);
        self::assertNotContains('2026-07-28', $document['remotes'][0]['supportedProtocolVersions']);
    }

    public function testAListedModernRevisionIsReflected(): void
    {
        $card = $this->container(server: ['protocol_versions' => ['2026-07-28']])->get(\Koh\SyliusMcp\Controller\McpServerCardController::class);
        self::assertInstanceOf(\Koh\SyliusMcp\Controller\McpServerCardController::class, $card);
        $document = $card->card(new \Koh\SyliusAgentContracts\Context\AgentContext($this->createStub(\Sylius\Component\Core\Model\ChannelInterface::class), 'https://shop.example.com', 'en_US'));

        self::assertSame('2026-07-28', $document['remotes'][0]['supportedProtocolVersions'][0]);
    }

    /** @return list<string> */
    private function routePaths(ContainerBuilder $container): array
    {
        /** @var list<array{path: string}> $routes */
        $routes = $container->getDefinition('mcp.server.route_loader')->getArgument(0);

        return array_column($routes, 'path');
    }

    /**
     * @param list<string>         $scopes
     * @param array<string, mixed> $config more koh_sylius_mcp configuration
     */
    private function container(array $scopes = ['mcp'], ?string $transportPath = null, array $config = [], array $server = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.project_dir', sys_get_temp_dir());
        $container->setParameter('kernel.cache_dir', sys_get_temp_dir().'/koh-mcp-test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir().'/koh-mcp-test');
        $container->setParameter('kernel.secret', 'test-secret');
        // What the plugin's config/config.yaml sets (0.4+): the shop API is
        // reached at a configured address, never at the request's Host.
        $container->setParameter('sylius_mcp_server.api.shop_base_uri', 'https://shop.example.com/api/v2/shop/');
        $container->setParameter('sylius_mcp_server.shop_url', '');
        $container->setParameter('sylius_mcp_server.http_client.private_network_allowed_hosts', []);

        $synthetic = $this->syntheticServices($scopes);
        foreach (array_keys($synthetic) as $id) {
            $container->register($id)->setSynthetic(true)->setPublic(true);
        }

        foreach ([new McpBundle(), new KohSyliusMcpBundle()] as $bundle) {
            $extension = $bundle->getContainerExtension();
            self::assertNotNull($extension);
            $container->registerExtension($extension);
            $bundle->build($container);
        }
        // What the plugin's config/config.yaml sets for its server.
        $container->loadFromExtension('mcp', ['servers' => [McpServerIds::NAME => [
            'name' => 'test',
            'version' => '1',
            'transports' => ['http' => true, 'stdio' => false],
            'http' => ['path' => '/mcp/shop'],
            'registry' => ['tools' => ['Sylius\\McpServerPlugin\\Tool\\']],
        ] + $server]]);
        $container->loadFromExtension('koh_sylius_mcp', ['tools' => ['complete_checkout' => ['enabled' => false]]]);
        if (null !== $transportPath) {
            $container->loadFromExtension('koh_sylius_mcp', ['transport_path' => $transportPath]);
        }
        if ([] !== $config) {
            $container->loadFromExtension('koh_sylius_mcp', $config);
        }
        (new SyliusMcpServerExtension())->load([], $container);

        $container->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                foreach ([McpServerIds::SERVER, McpServerIds::REGISTRY, FilteredListToolsHandler::class, GuardedCallToolHandler::class, NegotiatingInitializeHandler::class, 'mcp.server.route_loader'] as $id) {
                    $container->findDefinition($id)->setPublic(true);
                }
                $container->getAlias(McpServerIds::REGISTRY)->setPublic(true);
            }
        }, PassConfig::TYPE_BEFORE_REMOVING);
        $container->compile();

        foreach ($synthetic as $id => $service) {
            $container->set($id, $service);
        }

        return $container;
    }

    /**
     * @param list<string> $scopes
     *
     * @return array<string, object>
     */
    private function syntheticServices(array $scopes): array
    {
        [$storage, $requests] = self::securityState(scopes: $scopes);

        // A real mock client, not a stub: from sylius/mcp-server-plugin 0.4 the
        // shop API client streams the inner client's responses (AsyncResponse),
        // which a stubbed HttpClientInterface cannot serve.
        $http = new MockHttpClient(
            static fn (): MockResponse => new MockResponse('{"code":"WEB"}'),
            'https://shop.example.com/api/v2/shop/',
        );

        return [
            'logger' => new NullLogger(),
            'event_dispatcher' => new EventDispatcher(),
            'request_stack' => $requests,
            'security.token_storage' => $storage,
            'security.authorization_checker' => self::checker(['ROLE_ADMINISTRATION_ACCESS']),
            'sylius.repository.product' => $this->createStub(ProductRepositoryInterface::class),
            'sylius.factory.product_image' => $this->createStub(FactoryInterface::class),
            'sylius.uploader.image' => $this->createStub(ImageUploaderInterface::class),
            'sylius.manager.product' => $this->createStub(ObjectManager::class),
            'sylius.repository.channel' => $this->createStub(ObjectRepository::class),
            'sylius.repository.taxon' => $this->createStub(ObjectRepository::class),
            'sylius.repository.order' => $this->createStub(ObjectRepository::class),
            'sylius.repository.product_attribute' => $this->createStub(ObjectRepository::class),
            'sylius.repository.product_option' => $this->createStub(ObjectRepository::class),
            'sylius.context.channel' => $this->createStub(ChannelContextInterface::class),
            AgentContextFactoryInterface::class => $this->createStub(AgentContextFactoryInterface::class),
            AgentJsonResponder::class => new AgentJsonResponder(),
            'sylius_mcp_server.http_client.api_shop.base' => $http,
            'sylius_mcp_server.http_client.api_shop_merge_patch.base' => $http,
        ];
    }
}
