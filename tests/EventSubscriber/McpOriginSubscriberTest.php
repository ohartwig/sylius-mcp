<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\EventSubscriber;

use Koh\SyliusMcp\EventSubscriber\McpOriginSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class McpOriginSubscriberTest extends TestCase
{
    /** Server-side clients send no Origin; they are not what DNS rebinding abuses. */
    public function testARequestWithoutOriginPasses(): void
    {
        self::assertNull($this->request('/_mcp', null)->getResponse());
    }

    public function testAForeignOriginIsRefusedBeforeTheFirewall(): void
    {
        $response = $this->request('/_mcp', 'https://evil.example')->getResponse();

        self::assertSame(403, $response?->getStatusCode());
    }

    public function testTheShopItselfAndListedOriginsPass(): void
    {
        self::assertNull($this->request('/_mcp', 'https://shop.example.com')->getResponse());
        self::assertNull($this->request('/_mcp', 'https://claude.ai')->getResponse());
    }

    public function testOtherPathsAreNotTouched(): void
    {
        self::assertNull($this->request('/products', 'https://evil.example')->getResponse());
    }

    /** The SDK's wildcard never leaves the server. */
    public function testTheWildcardIsReplacedOrRemoved(): void
    {
        self::assertSame('https://claude.ai', $this->respond('https://claude.ai')->headers->get('Access-Control-Allow-Origin'));
        self::assertStringContainsString('Origin', (string) $this->respond('https://claude.ai')->headers->get('Vary'));
        self::assertFalse($this->respond(null)->headers->has('Access-Control-Allow-Origin'));
        self::assertFalse($this->respond('https://evil.example')->headers->has('Access-Control-Allow-Origin'));
    }

    /** DNS rebinding: the page's Origin and Host are the same foreign name. */
    public function testARequestForAForeignHostIsRefusedWhenHostsAreSet(): void
    {
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost('rebind.evil.example', 'https://rebind.evil.example'), HttpKernelInterface::MAIN_REQUEST);
        $this->bound()->onRequest($event);

        self::assertSame(421, $event->getResponse()?->getStatusCode());
    }

    public function testAForeignHostIsRefusedWithoutOriginToo(): void
    {
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost('rebind.evil.example', null), HttpKernelInterface::MAIN_REQUEST);
        $this->bound()->onRequest($event);

        self::assertSame(421, $event->getResponse()?->getStatusCode());
    }

    public function testTheShopHostAndLoopbackPass(): void
    {
        foreach (['shop.example.com', 'SHOP.example.com', 'www.shop.example.com', 'localhost', '127.0.0.1'] as $host) {
            $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost($host, null), HttpKernelInterface::MAIN_REQUEST);
            $this->bound()->onRequest($event);

            self::assertNull($event->getResponse(), $host);
        }
    }

    public function testAHostCheckDoesNotTouchOtherPaths(): void
    {
        $request = Request::create('https://rebind.evil.example/products', 'GET');
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $this->bound()->onRequest($event);

        self::assertNull($event->getResponse());
    }

    /** The 421 wins over the Origin check: a foreign Origin must not turn it into a 403. */
    public function testAForeignHostWithAForeignOriginStaysMisdirected(): void
    {
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost('rebind.evil.example', 'https://evil.example'), HttpKernelInterface::MAIN_REQUEST);
        $this->bound()->onRequest($event);

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame(421, $response->getStatusCode());
        self::assertSame(
            ['error' => 'misdirected_request', 'error_description' => 'The MCP endpoint does not answer for this host.'],
            json_decode((string) $response->getContent(), true),
        );
    }

    /** Commas, spaces, tabs and line breaks all separate; case does not matter. */
    public function testTheHostListIsSplitOnAnySeparatorAndLowerCased(): void
    {
        $subscriber = new McpOriginSubscriber('/_mcp', [], "SHOP.example.com www.shop.example.com\tadmin.example.com\napi.example.com\r\n,,");
        foreach (['shop.example.com', 'www.shop.example.com', 'admin.example.com', 'api.example.com'] as $host) {
            $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost($host, null), HttpKernelInterface::MAIN_REQUEST);
            $subscriber->onRequest($event);

            self::assertNull($event->getResponse(), $host);
        }

        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost('other.example.com', null), HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onRequest($event);
        self::assertSame(421, $event->getResponse()?->getStatusCode());
    }

    /** Unset: the Origin check alone, as before. */
    public function testWithoutHostsAnyHostPasses(): void
    {
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->forHost('rebind.evil.example', null), HttpKernelInterface::MAIN_REQUEST);
        $this->subscriber()->onRequest($event);

        self::assertNull($event->getResponse());
    }

    private function bound(): McpOriginSubscriber
    {
        return new McpOriginSubscriber('/_mcp', ['https://claude.ai'], 'shop.example.com, www.shop.example.com');
    }

    private function forHost(string $host, ?string $origin): Request
    {
        $request = Request::create('https://'.$host.'/_mcp', 'POST');
        if (null !== $origin) {
            $request->headers->set('Origin', $origin);
        }

        return $request;
    }

    private function subscriber(): McpOriginSubscriber
    {
        return new McpOriginSubscriber('/_mcp', ['https://claude.ai']);
    }

    private function request(string $path, ?string $origin): RequestEvent
    {
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $this->make($path, $origin), HttpKernelInterface::MAIN_REQUEST);
        $this->subscriber()->onRequest($event);

        return $event;
    }

    private function respond(?string $origin): Response
    {
        $response = new Response('', 200, ['Access-Control-Allow-Origin' => '*']);
        $this->subscriber()->onResponse(new ResponseEvent($this->createStub(HttpKernelInterface::class), $this->make('/_mcp', $origin), HttpKernelInterface::MAIN_REQUEST, $response));

        return $response;
    }

    private function make(string $path, ?string $origin): Request
    {
        $request = Request::create('https://shop.example.com'.$path, 'POST');
        if (null !== $origin) {
            $request->headers->set('Origin', $origin);
        }

        return $request;
    }
}
