<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Agent;

use Koh\SyliusAgentContracts\Context\AgentContext;
use Koh\SyliusMcp\Agent\McpEndpointProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ChannelInterface;

final class McpEndpointProviderTest extends TestCase
{
    public function testGetAgentEndpointsAdvertisesTheServerCard(): void
    {
        $endpoints = iterator_to_array((new McpEndpointProvider())->getAgentEndpoints($this->context()));

        self::assertCount(1, $endpoints);

        $endpoint = $endpoints[0];
        // SEP-2127: the reserved location <streamable-http-url>/server-card.
        self::assertSame('/_mcp/server-card', $endpoint->path);
        self::assertSame('application/mcp-server-card+json', $endpoint->contentType);
        self::assertSame('MCP server card', $endpoint->title);
        self::assertSame('describedby', $endpoint->rel);
        self::assertSame('mcp', $endpoint->protocol);
        self::assertSame('Identity, endpoint and protocol versions of the MCP server.', $endpoint->description);
    }

    public function testGetApiCatalogEntriesAnchorsAtTheDefaultTransportPath(): void
    {
        $entry = iterator_to_array(
            (new McpEndpointProvider())->getApiCatalogEntries($this->context('https://shop.example.com')),
        )[0];

        self::assertSame('https://shop.example.com/_mcp', $entry->anchor);
        self::assertSame('MCP server', $entry->title);
        self::assertCount(1, $entry->serviceDesc);
        self::assertSame(
            'https://shop.example.com/_mcp/server-card',
            $entry->serviceDesc[0]->href,
        );
        self::assertSame('application/mcp-server-card+json', $entry->serviceDesc[0]->type);
    }

    /**
     * The transport path is configurable, and the card lives under it
     * (<streamable-http-url>/server-card), so both follow it.
     */
    public function testACustomTransportPathMovesTheAnchorAndTheServerCard(): void
    {
        $provider = new McpEndpointProvider('/custom-mcp');

        $entry = iterator_to_array($provider->getApiCatalogEntries($this->context('https://shop.example.com')))[0];

        self::assertSame('https://shop.example.com/custom-mcp', $entry->anchor);
        self::assertSame(
            'https://shop.example.com/custom-mcp/server-card',
            $entry->serviceDesc[0]->href,
        );
        self::assertSame('/custom-mcp/server-card', iterator_to_array($provider->getAgentEndpoints($this->context()))[0]->path);
    }

    private function context(string $baseUrl = 'https://shop.example.com'): AgentContext
    {
        $channel = $this->createMock(ChannelInterface::class);
        $channel->method('getCode')->willReturn('WEB_DE');

        return new AgentContext($channel, $baseUrl, 'de_DE', ['de_DE']);
    }
}
