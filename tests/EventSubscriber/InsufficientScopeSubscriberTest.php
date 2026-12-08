<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\EventSubscriber;

use Koh\SyliusMcp\EventSubscriber\InsufficientScopeSubscriber;
use Koh\SyliusMcp\Security\ScopeChallenge;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * MCP authorization 2026-07-28, "Runtime Insufficient Scope Errors": 403 with
 * a Bearer challenge naming every missing scope.
 */
#[CoversClass(InsufficientScopeSubscriber::class)]
#[CoversClass(ScopeChallenge::class)]
final class InsufficientScopeSubscriberTest extends TestCase
{
    public function testAMissingScopeBecomesA403Challenge(): void
    {
        $challenge = new ScopeChallenge();
        $challenge->require('mcp:write');

        $response = $this->respond($challenge, Request::create('https://shop.example/_mcp', 'POST'), new Response('{"jsonrpc":"2.0"}'));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame(
            'Bearer error="insufficient_scope", scope="mcp:write", resource_metadata="https://shop.example/.well-known/oauth-protected-resource", error_description="The access token lacks a scope this request needs."',
            $response->headers->get('WWW-Authenticate'),
        );
        self::assertSame('{"jsonrpc":"2.0"}', $response->getContent(), 'the JSON-RPC answer stays');
        self::assertSame([], $challenge->required(), 'nothing carries over to the next request');
    }

    public function testEveryMissingScopeIsNamedOnce(): void
    {
        $challenge = new ScopeChallenge();
        $challenge->require('mcp:read');
        $challenge->require('mcp:write', 'mcp:read', '');

        $response = $this->respond($challenge, Request::create('https://shop.example/_mcp/', 'POST'), new Response());

        self::assertStringContainsString('scope="mcp:read mcp:write"', (string) $response->headers->get('WWW-Authenticate'));
    }

    public function testNothingMissingLeavesTheResponseAlone(): void
    {
        $response = $this->respond(new ScopeChallenge(), Request::create('https://shop.example/_mcp', 'POST'), new Response());

        self::assertSame(200, $response->getStatusCode());
        self::assertFalse($response->headers->has('WWW-Authenticate'));
    }

    public function testOtherPathsAndOtherStatusesAreNotTouched(): void
    {
        foreach ([[Request::create('https://shop.example/api', 'POST'), 200], [Request::create('https://shop.example/_mcp', 'POST'), 429]] as [$request, $status]) {
            $challenge = new ScopeChallenge();
            $challenge->require('mcp:write');

            $response = $this->respond($challenge, $request, new Response('', $status));

            self::assertSame($status, $response->getStatusCode());
            self::assertFalse($response->headers->has('WWW-Authenticate'));
        }
    }

    public function testSubRequestsAreIgnored(): void
    {
        $challenge = new ScopeChallenge();
        $challenge->require('mcp:write');
        $subscriber = new InsufficientScopeSubscriber($challenge, '/_mcp');
        $kernel = $this->createStub(HttpKernelInterface::class);

        $subscriber->onRequest(new RequestEvent($kernel, Request::create('/_mcp'), HttpKernelInterface::SUB_REQUEST));
        $response = new Response();
        $subscriber->onResponse(new ResponseEvent($kernel, Request::create('/_mcp'), HttpKernelInterface::SUB_REQUEST, $response));

        self::assertSame(['mcp:write'], $challenge->required());
        self::assertSame(200, $response->getStatusCode());
    }

    /** A worker process serves many requests; the state of one must not reach the next. */
    public function testAStaleChallengeIsClearedWhenTheNextRequestStarts(): void
    {
        $challenge = new ScopeChallenge();
        $challenge->require('mcp:write');
        $subscriber = new InsufficientScopeSubscriber($challenge);

        $subscriber->onRequest(new RequestEvent($this->createStub(HttpKernelInterface::class), Request::create('/_mcp'), HttpKernelInterface::MAIN_REQUEST));

        self::assertSame([], $challenge->required());
    }

    public function testItRunsBeforeTheFirewallAndBeforeTheOriginSubscriberRewritesHeaders(): void
    {
        $events = InsufficientScopeSubscriber::getSubscribedEvents();

        self::assertGreaterThan(8, $events['kernel.request'][1]);
        self::assertGreaterThan(-64, $events['kernel.response'][1]);
    }

    private function respond(ScopeChallenge $challenge, Request $request, Response $response): Response
    {
        $subscriber = new InsufficientScopeSubscriber($challenge, '/_mcp');
        $subscriber->onResponse(new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        return $response;
    }
}
