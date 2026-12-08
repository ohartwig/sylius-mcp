<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Agent;

use Koh\SyliusAgentContracts\Context\AgentContext;
use Koh\SyliusAgentContracts\Model\AgentEndpoint;
use Koh\SyliusAgentContracts\Model\ApiCatalogEntry;
use Koh\SyliusAgentContracts\Model\LinkTarget;
use Koh\SyliusAgentContracts\Provider\AgentEndpointProviderInterface;
use Koh\SyliusAgentContracts\Provider\ApiCatalogEntryProviderInterface;
use Koh\SyliusMcp\Controller\McpServerCardController;

/**
 * Announces the server card (SEP-2127) to llms.txt, the RFC 9727 api-catalog
 * and — through the `mcp` endpoint — the AI Catalog at
 * /.well-known/ai-catalog.json, at its reserved location
 * `<transport_path>/server-card` with the media type
 * `application/mcp-server-card+json`.
 */
final class McpEndpointProvider implements AgentEndpointProviderInterface, ApiCatalogEntryProviderInterface
{
    public function __construct(private readonly string $transportPath = '/_mcp')
    {
    }

    public function getAgentEndpoints(AgentContext $context): iterable
    {
        yield new AgentEndpoint(
            path: $this->cardPath(),
            title: 'MCP server card',
            contentType: McpServerCardController::MEDIA_TYPE,
            rel: 'describedby',
            protocol: 'mcp',
            description: 'Identity, endpoint and protocol versions of the MCP server.',
        );
    }

    public function getApiCatalogEntries(AgentContext $context): iterable
    {
        yield new ApiCatalogEntry(
            anchor: $context->url($this->transportPath),
            serviceDesc: [new LinkTarget(
                $context->url($this->cardPath()),
                McpServerCardController::MEDIA_TYPE,
            )],
            title: 'MCP server',
        );
    }

    private function cardPath(): string
    {
        return rtrim($this->transportPath, '/').McpServerCardController::SUFFIX;
    }
}
