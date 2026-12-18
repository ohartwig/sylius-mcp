<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp;

use Koh\SyliusMcp\DependencyInjection\AuditChannelHandlerPass;
use Koh\SyliusMcp\DependencyInjection\McpReferenceContainerPass;
use Koh\SyliusMcp\DependencyInjection\McpServerIds;
use Koh\SyliusMcp\Mcp\ServerInstructions;
use Koh\SyliusMcp\Policy\ToolClass;
use Koh\SyliusMcp\Security\ToolAccessDecider;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * MCP tools for Sylius, plus the SEP-1649 server card.
 */
final class KohSyliusMcpBundle extends AbstractBundle
{
    protected string $extensionAlias = 'koh_sylius_mcp';

    /** config/ sits at the package root, not under src/. */
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('version')->defaultNull()->info('Version on the server card. null: the MCP server\'s own version (mcp.servers.<name>.version), the one initialize and server/discover report.')->end()
                ->scalarNode('transport_path')
                    ->defaultValue('/_mcp')
                    ->info('Where the MCP server listens. Also sets mcp.servers.sylius_shop.http.path, the route of the plugin\'s server.')
                ->end()
                ->arrayNode('allowed_origins')
                    ->info('Browser origins (scheme://host[:port]) allowed to call the MCP endpoint besides the shop itself. Requests without Origin (server-side clients) are not affected.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue([])
                ->end()
                ->scalarNode('allowed_hosts')
                    ->defaultValue('%env(string:default::SYLIUS_DOMAIN)%')
                    ->info('Host names the MCP endpoint answers for, separated by commas or spaces (loopback always passes). Default: SYLIUS_DOMAIN, the shop\'s public host. Empty: no Host check, only the Origin check. Guards against DNS rebinding, since http.allowed_hosts of the MCP SDK is off.')
                ->end()
                ->enumNode('default_tool_class')
                    ->values(array_map(static fn (ToolClass $class): string => $class->value, ToolClass::cases()))
                    ->defaultValue(ToolClass::HighRisk->value)
                    ->info('Risk class of a tool that is neither built in nor listed under tools.')
                ->end()
                ->arrayNode('writes')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('live')
                            ->defaultFalse()
                            ->info('false: write tools with a draft rule keep their changes off the storefront (products disabled, articles unpublished, live products refused). A person publishes in the admin.')
                        ->end()
                        ->booleanNode('confirm_high_risk')
                            ->defaultTrue()
                            ->info('High-risk tools need a preview and then the confirm token from it. A tool can override this with tools.<name>.confirm.')
                        ->end()
                        ->integerNode('confirmation_ttl')
                            ->min(30)
                            ->max(3600)
                            ->defaultValue(300)
                            ->info('Seconds a confirm token stays valid.')
                        ->end()
                        ->arrayNode('drafts')
                            ->info('Draft rules per tool, merged over the built-in ones (create_product, import_product, update_product, create_article, update_article, add_product_image_by_ref). A key left out keeps the built-in value; ~ (null) for disable_created_product or refuse_live_product removes that built-in rule for the tool.')
                            ->useAttributeAsKey('tool')
                            ->arrayPrototype()
                                ->children()
                                    ->arrayNode('force')->info('Arguments set to these values.')->useAttributeAsKey('name')->variablePrototype()->end()->end()
                                    ->arrayNode('refuse')->info('Calls with these argument values are refused.')->useAttributeAsKey('name')->variablePrototype()->end()->end()
                                    ->scalarNode('disable_created_product')->info('Argument naming the product code to disable after status "created".')->end()
                                    ->scalarNode('refuse_live_product')->info('Argument naming a product code; the call is refused while that product is enabled.')->end()
                                ->end()
                            ->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('uploads')
                    ->info('File uploads via MCP (koh/mcp-upload, Path B): request_upload, get_upload_status, add_product_image_by_ref, upload_cms_media_by_ref and the browser upload page under /admin/mcp/upload/{ticket}. Off unless enabled AND tenant, staging_bucket and admin_origin are set — environment variables may leave them empty to keep it off.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->info('Registers the upload tools. They are offered only once tenant, staging_bucket and admin_origin are set.')->end()
                        ->scalarNode('tenant')->defaultValue('')->info('Tenant slug the uploads are bound to (lowercase, e.g. "example-shop"); part of every staging key.')->end()
                        ->scalarNode('staging_bucket')->defaultValue('')->info('Staging bucket of this tenant, e.g. koh-web-<tenant>-mcp-staging. Never the media bucket.')->end()
                        ->scalarNode('region')->defaultValue('eu-north-1')->end()
                        ->scalarNode('endpoint')->defaultValue('')->info('S3-compatible endpoint for local development; empty for AWS.')->end()
                        ->scalarNode('path_style')->defaultValue(false)->info('Path-style bucket addressing (local S3 emulators).')->end()
                        ->scalarNode('signer_role_arn')->defaultValue('%env(default::MCP_UPLOAD_SIGNER_ROLE_ARN)%')->info('IAM role the presigned upload URLs are signed with (e.g. arn:aws:iam::<account>:role/koh-web-<tenant>-mcp-signer): PutObject under staging/ only, entered with the pod\'s web identity token. Required against AWS — without it uploads stay off; optional with a local endpoint. Defaults to MCP_UPLOAD_SIGNER_ROLE_ARN.')->end()
                        ->scalarNode('admin_origin')->defaultValue('')->info('https://host of the admin, where the browser upload page runs and from which the staging bucket accepts browser PUTs (CORS).')->end()
                        ->scalarNode('dbal_connection')->defaultValue('doctrine.dbal.default_connection')->info('Service id of the DBAL connection holding mcp_upload_intent and mcp_upload_audit.')->end()
                        ->arrayNode('clamd')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('host')->defaultValue('clamd.clamav.svc.cluster.local')->end()
                                ->scalarNode('port')->defaultValue(3310)->end()
                                ->scalarNode('connect_timeout')->defaultValue(5.0)->end()
                                ->scalarNode('read_timeout')->defaultValue(30.0)->end()
                            ->end()
                        ->end()
                        ->arrayNode('limits')
                            ->info('koh/mcp-upload UploadConfig overrides in bytes / seconds (max_file_size, tenant_staging_quota, user_staging_quota, rate_limit_max_intents, rate_limit_window, intent_ttl, upload_url_ttl, browser_ticket_ttl, intent_retention). Left out: the platform defaults (25 MiB, 1 GiB per tenant, 200 MiB per user, 30 per 10 minutes).')
                            ->useAttributeAsKey('name')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('audit')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('argument_max_length')
                            ->min(16)
                            ->defaultValue(200)
                            ->info('Strings in logged tool arguments are cut to this many characters.')
                        ->end()
                        ->booleanNode('require_handler')
                            ->defaultFalse()
                            ->info('Fail the container build when no monolog handler names the koh_mcp_audit channel. Without it the build only logs the problem and the auditor warns once per process on stderr.')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('class_roles')
                    ->info('Roles of which the administrator needs one, per tool class. The scope check (mcp:read / mcp:write) applies on top.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('read')->requiresAtLeastOneElement()->scalarPrototype()->cannotBeEmpty()->end()->defaultValue([ToolAccessDecider::DEFAULT_ROLE])->end()
                        ->arrayNode('write')->requiresAtLeastOneElement()->scalarPrototype()->cannotBeEmpty()->end()->defaultValue([ToolAccessDecider::DEFAULT_ROLE])->end()
                        ->arrayNode('high_risk')
                            ->info('No default: until this names the roles (e.g. [ROLE_ADMIN_FULL]) high-risk tools are refused. Every administrator holds ROLE_ADMINISTRATION_ACCESS, so it is not a safe default here.')
                            ->requiresAtLeastOneElement()->scalarPrototype()->cannotBeEmpty()->end()
                            ->defaultValue([ToolAccessDecider::HIGH_RISK_UNCONFIGURED])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('tools')
                    ->info('Per-tool policy, keyed by tool name. Applies to every tool the server registers: ours, sylius/mcp-server-plugin\'s and the application\'s.')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->booleanNode('enabled')->info('false removes the tool from the server entirely.')->end()
                            ->enumNode('class')
                                ->values(array_map(static fn (ToolClass $class): string => $class->value, ToolClass::cases()))
                                ->info('read, write (state customers do not see yet) or high_risk.')
                            ->end()
                            ->booleanNode('idempotent')->info('idempotentHint for write tools.')->end()
                            ->booleanNode('destructive')->info('destructiveHint for write tools.')->end()
                            ->booleanNode('untrusted')->info('The result carries text from editors, importers or customers.')->end()
                            ->booleanNode('confirm')->info('A call needs a preview and then the confirm token from it. Default: true for high_risk tools.')->end()
                            ->arrayNode('roles')
                                ->info('Roles of which the administrator needs one to call this tool. Replaces the class roles.')
                                ->scalarPrototype()->cannotBeEmpty()->end()
                            ->end()
                        ->end()
                    ->end()
                    ->defaultValue([])
                ->end()
            ->end();
    }

    /**
     * Puts this package onto sylius/mcp-server-plugin's MCP server
     * (`mcp.servers.sylius_shop`, see McpServerIds).
     *
     * Prepended, so the application's configuration wins:
     *  - `registry`: this package's tools, resources and prompts. Since
     *    mcp-bundle 0.13 a server only serves the element services its
     *    registry lists; the plugin lists only its own tools.
     *  - `instructions`: the server instructions.
     *  - `http.allowed_hosts: false`: the SDK's DNS rebinding check admits
     *    localhost only unless told otherwise, which would refuse every
     *    request to a real shop host, and its list is fixed at compile time
     *    while the shop host is known only per environment.
     *    McpOriginSubscriber does both checks instead, at runtime: the Host
     *    against `koh_sylius_mcp.allowed_hosts` (default SYLIUS_DOMAIN) and
     *    the Origin of browser requests against the shop and
     *    `allowed_origins`.
     *
     * Appended, so it wins over the plugin's `/mcp/shop`: `http.path` from
     * `koh_sylius_mcp.transport_path` (default `/_mcp`). The endpoint stays
     * where it was, where McpOriginSubscriber, the server card and the
     * applications' firewall rules expect it.
     */
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if (!$builder->hasExtension('mcp')) {
            return;
        }

        $builder->prependExtensionConfig('mcp', ['servers' => [McpServerIds::NAME => [
            'instructions' => ServerInstructions::TEXT,
            'http' => ['allowed_hosts' => false],
            'registry' => [
                'tools' => ['Koh\\SyliusMcp\\Tool\\'],
                'resources' => ['Koh\\SyliusMcp\\Resource\\'],
                'prompts' => ['Koh\\SyliusMcp\\Prompt\\'],
            ],
        ]]]);

        $path = '/_mcp';
        foreach ($builder->getExtensionConfig('koh_sylius_mcp') as $config) {
            if (\is_string($config['transport_path'] ?? null)) {
                $path = $config['transport_path'];
            }
        }
        $container->extension('mcp', ['servers' => [McpServerIds::NAME => ['http' => ['path' => $path]]]]);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // After the mcp-bundle's McpPass (priority 0), which creates the
        // service locator this pass hands on.
        $container->addCompilerPass(new McpReferenceContainerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -10);
        $container->addCompilerPass(new AuditChannelHandlerPass());
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->setParameter('koh_sylius_mcp.version', isset($config['version']) ? (string) $config['version'] : null);
        $builder->setParameter('koh_sylius_mcp.transport_path', (string) ($config['transport_path'] ?? '/_mcp'));
        $builder->setParameter('koh_sylius_mcp.allowed_origins', array_values($config['allowed_origins'] ?? []));
        $builder->setParameter('koh_sylius_mcp.allowed_hosts', (string) ($config['allowed_hosts'] ?? ''));
        $builder->setParameter('koh_sylius_mcp.default_tool_class', (string) ($config['default_tool_class'] ?? ToolClass::HighRisk->value));
        $builder->setParameter('koh_sylius_mcp.tools', $config['tools'] ?? []);
        $builder->setParameter('koh_sylius_mcp.class_roles', $config['class_roles'] ?? []);
        $builder->setParameter('koh_sylius_mcp.writes.live', (bool) ($config['writes']['live'] ?? false));
        $builder->setParameter('koh_sylius_mcp.writes.confirm_high_risk', (bool) ($config['writes']['confirm_high_risk'] ?? true));
        $builder->setParameter('koh_sylius_mcp.writes.confirmation_ttl', (int) ($config['writes']['confirmation_ttl'] ?? 300));
        $builder->setParameter('koh_sylius_mcp.writes.drafts', $config['writes']['drafts'] ?? []);
        $builder->setParameter('koh_sylius_mcp.audit.argument_max_length', (int) ($config['audit']['argument_max_length'] ?? 200));
        $uploads = \is_array($config['uploads'] ?? null) ? $config['uploads'] : [];
        $uploadsEnabled = true === ($uploads['enabled'] ?? false);
        $uploadsConnection = \is_string($uploads['dbal_connection'] ?? null) ? $uploads['dbal_connection'] : 'doctrine.dbal.default_connection';
        $builder->setParameter('koh_sylius_mcp.uploads', $uploads);
        $builder->setParameter(AuditChannelHandlerPass::REQUIRE_PARAMETER, (bool) ($config['audit']['require_handler'] ?? false));
        // Until AuditChannelHandlerPass has looked at the monolog handlers.
        $builder->setParameter(AuditChannelHandlerPass::UNROUTED_PARAMETER, false);

        $container->import(\dirname(__DIR__).'/config/services.php');

        $builder->getDefinition(UploadRuntime::class)->replaceArgument(1, new Reference($uploadsConnection, ContainerInterface::NULL_ON_INVALID_REFERENCE));
        if ($uploadsEnabled) {
            $container->import(\dirname(__DIR__).'/config/services_uploads.php');
        }
    }
}
