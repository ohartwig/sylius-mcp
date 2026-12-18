<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests;

use Doctrine\Persistence\ObjectRepository;
use Koh\SyliusMcp\Agent\McpEndpointProvider;
use Koh\SyliusMcp\Controller\McpServerCardController;
use Koh\SyliusMcp\DependencyInjection\McpServerIds;
use Koh\SyliusMcp\KohSyliusMcpBundle;
use Koh\SyliusMcp\Mcp\PolicyRegistry;
use Koh\SyliusMcp\Prompt\CataloguePrompts;
use Koh\SyliusMcp\Resource\CatalogueResources;
use Koh\SyliusMcp\Security\ToolAccessDecider;
use Koh\SyliusMcp\Tool\ContentAwareProductSearchTool;
use Koh\SyliusMcp\Tool\FetchProductTool;
use Koh\SyliusMcp\Write\DraftPolicy;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Product;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class KohSyliusMcpBundleTest extends TestCase
{
    /**
     * config/ sits at the package root, not under src/ -- getPath() has to
     * climb one directory further than the AbstractBundle default assumes.
     */
    public function testGetPathPointsAtThePackageRootNotSrc(): void
    {
        $path = (new KohSyliusMcpBundle())->getPath();

        self::assertSame(\dirname(__DIR__), $path);
        self::assertDirectoryExists($path.'/config');
        self::assertFileExists($path.'/config/services.php');
    }

    public function testLoadExtensionFallsBackToDefaultsWhenUnconfigured(): void
    {
        $container = $this->load([]);

        self::assertNull($container->getParameter('koh_sylius_mcp.version'), 'the card takes the MCP server\'s own version');
        self::assertSame('/_mcp', $container->getParameter('koh_sylius_mcp.transport_path'));
    }

    public function testLoadExtensionHonoursExplicitConfig(): void
    {
        $container = $this->load(['version' => '2.4.0', 'transport_path' => '/custom-mcp']);

        self::assertSame('2.4.0', $container->getParameter('koh_sylius_mcp.version'));
        self::assertSame('/custom-mcp', $container->getParameter('koh_sylius_mcp.transport_path'));
    }

    /**
     * loadExtension() imports config/services.php, which is where the
     * controller and the endpoint provider actually get wired up -- a bundle
     * that only sets parameters but never registers the services would leave
     * the MCP server card and llms.txt announcement dead in the container.
     */
    public function testLoadExtensionRegistersTheBundleServices(): void
    {
        $container = $this->load([]);

        self::assertTrue($container->hasDefinition(McpServerCardController::class));
        self::assertTrue($container->hasDefinition(McpEndpointProvider::class));
    }

    public function testTheAllowedHostsReachTheContainer(): void
    {
        self::assertSame(
            'shop.example.com, www.shop.example.com',
            $this->load(['allowed_hosts' => 'shop.example.com, www.shop.example.com'])->getParameter('koh_sylius_mcp.allowed_hosts'),
        );
    }

    public function testToolPolicyConfigurationReachesTheContainer(): void
    {
        $container = $this->load([
            'default_tool_class' => 'write',
            'tools' => ['complete_checkout' => ['enabled' => false], 'create_order' => ['class' => 'high_risk']],
        ]);

        self::assertSame('write', $container->getParameter('koh_sylius_mcp.default_tool_class'));
        self::assertSame(
            ['complete_checkout' => ['enabled' => false, 'roles' => []], 'create_order' => ['class' => 'high_risk', 'roles' => []]],
            $container->getParameter('koh_sylius_mcp.tools'),
        );
    }

    /** AUD-016-F01: no class_roles means no high-risk role, not the weakest one. */
    public function testF01HighRiskRolesHaveNoUsableDefault(): void
    {
        $roles = $this->load([])->getParameter('koh_sylius_mcp.class_roles');

        self::assertIsArray($roles);
        self::assertSame([ToolAccessDecider::HIGH_RISK_UNCONFIGURED], $roles['high_risk']);
        self::assertSame([ToolAccessDecider::DEFAULT_ROLE], $roles['read']);
        self::assertSame(
            ['ROLE_ADMIN_FULL'],
            $this->load(['class_roles' => ['high_risk' => ['ROLE_ADMIN_FULL']]])->getParameter('koh_sylius_mcp.class_roles')['high_risk'],
        );
    }

    /**
     * The processed config keeps an explicit null, so `refuse_live_product: ~`
     * reaches DraftPolicy and lifts the built-in rule; an absent key does not.
     */
    public function testANullDraftKeyLiftsTheBuiltInRuleThroughTheConfigTree(): void
    {
        $live = new Product();
        $live->setCode('MUG');
        $live->setEnabled(true);
        $products = $this->createStub(ObjectRepository::class);
        $products->method('findOneBy')->willReturn($live);

        $lifted = $this->load(['writes' => ['drafts' => ['update_product' => ['refuse_live_product' => null]]]]);
        $drafts = $lifted->getParameter('koh_sylius_mcp.writes.drafts');
        self::assertIsArray($drafts);
        self::assertArrayHasKey('refuse_live_product', $drafts['update_product']);
        self::assertNull($drafts['update_product']['refuse_live_product']);
        $policy = new DraftPolicy((bool) $lifted->getParameter('koh_sylius_mcp.writes.live'), $drafts, $products);
        self::assertNull($policy->before('update_product', ['code' => 'MUG'])->refusal);
        self::assertFalse($policy->before('create_article', ['publish' => true])->arguments['publish'], 'the other draft rules stay');

        $kept = $this->load(['writes' => ['drafts' => ['update_product' => ['force' => ['note' => 'agent']]]]]);
        $drafts = $kept->getParameter('koh_sylius_mcp.writes.drafts');
        self::assertIsArray($drafts);
        self::assertArrayNotHasKey('refuse_live_product', $drafts['update_product']);
        $policy = new DraftPolicy(false, $drafts, $products);
        self::assertNotNull($policy->before('update_product', ['code' => 'MUG'])->refusal);
    }

    public function testAnUnknownToolClassIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['tools' => ['create_order' => ['class' => 'harmless']]]);
    }

    /**
     * The policy registry only works as a decorator of the registry the
     * server builds from, and our tools, resources and prompts only exist
     * once the mcp-bundle's autoconfiguration tags them (ContainerWiringTest
     * checks they are served).
     */
    public function testThePolicyRegistryDecoratesTheServerRegistryAndTheElementsAreAutoconfigured(): void
    {
        $container = $this->load([]);

        self::assertSame(McpServerIds::REGISTRY, $container->getDefinition(PolicyRegistry::class)->getDecoratedService()[0] ?? null);
        foreach ([FetchProductTool::class, ContentAwareProductSearchTool::class, CatalogueResources::class, CataloguePrompts::class] as $id) {
            self::assertTrue($container->getDefinition($id)->isAutoconfigured(), $id);
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        $extension = (new KohSyliusMcpBundle())->getContainerExtension();
        self::assertNotNull($extension);

        $extension->load([$config], $container);

        return $container;
    }
}
