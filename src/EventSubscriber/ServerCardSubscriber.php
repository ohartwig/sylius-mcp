<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\EventSubscriber;

use Koh\SyliusMcp\Controller\McpServerCardController;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Answers `GET <transport_path>/server-card` before the firewall.
 *
 * The card sits under the MCP endpoint's path, which an application protects
 * with a bearer-token firewall and an `access_control` rule for `^/_mcp`. The
 * card is public by design (SEP-2127; it holds no credentials and nothing
 * caller-specific), and a discovery client has no token yet — routing it
 * through that firewall would answer 401. So exactly this path, and only GET,
 * HEAD and the CORS preflight, is answered here, ahead of the firewall (8)
 * and the router (32). Everything else under the path is untouched.
 */
final class ServerCardSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly McpServerCardController $controller,
        private readonly string $transportPath = '/_mcp',
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 40]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->getPathInfo() !== rtrim($this->transportPath, '/').McpServerCardController::SUFFIX) {
            return;
        }

        $event->setResponse(match ($request->getMethod()) {
            'GET', 'HEAD' => ($this->controller)($request),
            'OPTIONS' => $this->controller->preflight(),
            default => new \Symfony\Component\HttpFoundation\Response('', 405, ['Allow' => 'GET, HEAD, OPTIONS']),
        });
    }
}
