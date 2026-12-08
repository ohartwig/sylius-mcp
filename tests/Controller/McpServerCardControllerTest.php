<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Controller;

use Koh\SyliusAgentContracts\Context\AgentContext;
use Koh\SyliusAgentContracts\Context\AgentContextFactoryInterface;
use Koh\SyliusAgentContracts\Http\AgentJsonResponder;
use Koh\SyliusMcp\Controller\McpServerCardController;
use Koh\SyliusMcp\EventSubscriber\ServerCardSubscriber;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * The server card per SEP-2127 (ext-server-card schema.ts, docs/discovery.md).
 */
#[CoversClass(McpServerCardController::class)]
#[CoversClass(ServerCardSubscriber::class)]
final class McpServerCardControllerTest extends TestCase
{
    public function testTheCardFollowsTheV1Schema(): void
    {
        $card = $this->card();

        self::assertSame('https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json', $card['$schema']);
        self::assertSame('com.example.shop/mcp', $card['name']);
        self::assertMatchesRegularExpression('#^[a-zA-Z0-9.-]+/[a-zA-Z0-9._-]+$#', $card['name']);
        self::assertSame('1.0.0', $card['version']);
        self::assertSame('MCP server of Example Shop', $card['description']);
        self::assertSame('Example Shop', $card['title']);
        self::assertSame('https://shop.example.com', $card['websiteUrl']);
        self::assertSame([[
            'type' => 'streamable-http',
            'url' => 'https://shop.example.com/_mcp',
            'supportedProtocolVersions' => ['2026-07-28', '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'],
        ]], $card['remotes']);
    }

    /** SEP-2127 excludes primitives and capabilities from the card. */
    public function testTheCardListsNoToolsOrCapabilities(): void
    {
        $card = $this->card();

        foreach (['tools', 'resources', 'prompts', 'capabilities', 'serverInfo', 'transport', 'authorization'] as $key) {
            self::assertArrayNotHasKey($key, $card);
        }
    }

    public function testTheServerVersionDescriptionAndRevisionsAreUsedWhenGiven(): void
    {
        $card = $this->card(new McpServerCardController(null, $this->factory(), new AgentJsonResponder(), '0.3.0', '/mcp', 'Catalogue and orders of the shop', ['2026-07-28']));

        self::assertSame('0.3.0', $card['version']);
        self::assertSame('Catalogue and orders of the shop', $card['description']);
        self::assertSame('https://shop.example.com/mcp', $card['remotes'][0]['url']);
        self::assertSame(['2026-07-28'], $card['remotes'][0]['supportedProtocolVersions']);
    }

    public function testLongTextsAreCutToTheSchemaLimits(): void
    {
        $card = $this->card(new McpServerCardController(null, $this->factory(str_repeat('Ä', 150)), new AgentJsonResponder(), description: str_repeat('x', 300)));

        self::assertSame(100, mb_strlen($card['title']));
        self::assertSame(100, mb_strlen($card['description']));
    }

    public function testAShopWithoutANameIsStillDescribed(): void
    {
        $card = $this->card(new McpServerCardController(null, $this->factory(null), new AgentJsonResponder()));

        self::assertSame('Shop', $card['title']);
    }

    public function testNamesAreReverseDns(): void
    {
        self::assertSame('com.example.shop/mcp', McpServerCardController::name('https://shop.example.com'));
        self::assertSame('de.xn--mller-kva/mcp', McpServerCardController::name('https://XN--MLLER-KVA.de:8443/'));
        self::assertSame('localhost/mcp', McpServerCardController::name('not a url'));
    }

    public function testItIsServedAsAServerCardPubliclyCacheableAndCrossOrigin(): void
    {
        $response = $this->controller()(Request::create('https://shop.example.com/_mcp/server-card'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('application/mcp-server-card+json', (string) $response->headers->get('Content-Type'));
        self::assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        self::assertSame('GET', $response->headers->get('Access-Control-Allow-Methods'));
        self::assertSame('ETag', $response->headers->get('Access-Control-Expose-Headers'));
        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertSame(3600, $response->getMaxAge());
        self::assertNotNull($response->getEtag());
        self::assertFalse($response->headers->has('Link'), 'the canonical location needs no pointer to itself');
    }

    public function testAMatchingEtagIsAnswered304(): void
    {
        $etag = (string) $this->controller()(Request::create('https://shop.example.com/_mcp/server-card'))->getEtag();
        $request = Request::create('https://shop.example.com/_mcp/server-card');
        $request->headers->set('If-None-Match', $etag);

        self::assertSame(304, $this->controller()($request)->getStatusCode());
    }

    /** The former location answers with the same card and names the canonical one. */
    public function testTheWellKnownAliasPointsAtTheCanonicalCard(): void
    {
        $response = $this->controller()(Request::create('https://shop.example.com/.well-known/mcp/server-card.json'));

        self::assertSame('<https://shop.example.com/_mcp/server-card>; rel="canonical"', $response->headers->get('Link'));
    }

    public function testThePreflightAllowsIfNoneMatch(): void
    {
        $response = $this->controller()->preflight();

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        self::assertStringContainsString('If-None-Match', (string) $response->headers->get('Access-Control-Allow-Headers'));
    }

    /** The card is public; the bearer firewall over /_mcp must not answer it with 401. */
    public function testTheSubscriberAnswersTheCardPathBeforeTheFirewall(): void
    {
        self::assertGreaterThan(8, ServerCardSubscriber::getSubscribedEvents()['kernel.request'][1]);

        $get = $this->dispatch(Request::create('https://shop.example.com/_mcp/server-card'));
        self::assertSame(200, $get?->getStatusCode());

        $head = $this->dispatch(Request::create('https://shop.example.com/_mcp/server-card', 'HEAD'));
        self::assertSame(200, $head?->getStatusCode());

        $options = $this->dispatch(Request::create('https://shop.example.com/_mcp/server-card', 'OPTIONS'));
        self::assertSame(204, $options?->getStatusCode());

        $post = $this->dispatch(Request::create('https://shop.example.com/_mcp/server-card', 'POST'));
        self::assertSame(405, $post?->getStatusCode());
    }

    public function testTheSubscriberLeavesEverythingElseToTheFirewall(): void
    {
        foreach (['/_mcp', '/_mcp/server-card/x', '/_mcp/server-cards', '/other/server-card'] as $path) {
            self::assertNull($this->dispatch(Request::create('https://shop.example.com'.$path)), $path);
        }

        $subscriber = new ServerCardSubscriber($this->controller());
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), Request::create('/_mcp/server-card'), HttpKernelInterface::SUB_REQUEST);
        $subscriber->onRequest($event);
        self::assertNull($event->getResponse());
    }

    private function dispatch(Request $request): ?Response
    {
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        (new ServerCardSubscriber($this->controller(), '/_mcp/'))->onRequest($event);

        return $event->getResponse();
    }

    private function controller(): McpServerCardController
    {
        return new McpServerCardController(null, $this->factory(), new AgentJsonResponder());
    }

    private function factory(?string $name = 'Example Shop'): AgentContextFactoryInterface
    {
        $channel = $this->createStub(ChannelInterface::class);
        $channel->method('getCode')->willReturn('WEB_DE');
        $channel->method('getName')->willReturn($name);

        $factory = $this->createStub(AgentContextFactoryInterface::class);
        $factory->method('create')->willReturn(new AgentContext($channel, 'https://shop.example.com', 'de_DE', ['de_DE']));

        return $factory;
    }

    /** @return array<string, mixed> */
    private function card(?McpServerCardController $controller = null): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) ($controller ?? $this->controller())(Request::create('https://shop.example.com/_mcp/server-card'))->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
