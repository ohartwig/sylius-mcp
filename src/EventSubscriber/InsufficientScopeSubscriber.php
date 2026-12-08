<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\EventSubscriber;

use Koh\SyliusMcp\Security\ScopeChallenge;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Turns a tool call or resource read refused for a missing scope into the
 * HTTP answer MCP authorization 2026-07-28 asks for ("Runtime Insufficient
 * Scope Errors", RFC 6750 §3.1):
 *
 *     HTTP/1.1 403 Forbidden
 *     WWW-Authenticate: Bearer error="insufficient_scope", scope="mcp:write",
 *                       resource_metadata="https://shop/.well-known/oauth-protected-resource",
 *                       error_description="…"
 *
 * The JSON-RPC body stays as the handler wrote it, so a client that does not
 * step up still reads why. Every scope the request lacked is named in one
 * challenge. Only the transport path is touched, and only a 200 is changed:
 * an earlier refusal (origin, rate limit, 401) keeps its own status.
 */
final class InsufficientScopeSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ScopeChallenge $challenge,
        private readonly string $path = '/_mcp',
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onRequest', 256],
            // After the SDK's response exists, before the origin subscriber
            // (-64) rewrites CORS headers.
            KernelEvents::RESPONSE => ['onResponse', -32],
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->challenge->reset();
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->applies($event->getRequest())) {
            return;
        }

        $scopes = $this->challenge->required();
        $this->challenge->reset();
        $response = $event->getResponse();
        if ([] === $scopes || Response::HTTP_OK !== $response->getStatusCode()) {
            return;
        }

        $response->setStatusCode(Response::HTTP_FORBIDDEN);
        $response->headers->set('WWW-Authenticate', \sprintf(
            'Bearer error="insufficient_scope", scope="%s", resource_metadata="%s", error_description="%s"',
            implode(' ', $scopes),
            $event->getRequest()->getSchemeAndHttpHost().'/.well-known/oauth-protected-resource',
            'The access token lacks a scope this request needs.',
        ));
    }

    private function applies(Request $request): bool
    {
        return rtrim($request->getPathInfo(), '/') === rtrim($this->path, '/');
    }
}
