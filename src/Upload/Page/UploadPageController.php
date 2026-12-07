<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload\Page;

use Koh\McpUpload\Error\UploadError;
use Koh\McpUpload\PathB\BrowserUpload;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * GET /admin/mcp/upload/{ticket}: the browser side of Path B.
 *
 * Behind the admin firewall, so a visitor who is not signed in is sent to the
 * login first and comes back here. The ticket is redeemed only for the
 * administrator the upload belongs to; anyone else — and a second visit —
 * sees the same "not available" page, and a stranger's visit does not use
 * the ticket up (koh/mcp-upload). The page is rendered once and never
 * redirects to itself.
 */
final class UploadPageController
{
    public function __construct(
        private readonly UploadRuntime $runtime,
        private readonly UploadPageRenderer $renderer = new UploadPageRenderer(),
        private readonly ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    public function __invoke(Request $request, string $ticket): Response
    {
        $core = $this->runtime->core();
        if (null === $core) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        $language = $this->language($request);
        $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $caller = $this->runtime->caller();
        $page = null === $caller ? UploadError::notFound() : $core->browserUpload->redeem($ticket, $caller);

        if ($page instanceof UploadError) {
            return $this->respond($this->renderer->error($language, $nonce), Response::HTTP_NOT_FOUND, [
                'Content-Security-Policy' => "default-src 'none'; style-src 'nonce-".$nonce."'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'",
                'Referrer-Policy' => 'no-referrer',
                'X-Frame-Options' => 'DENY',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store',
            ]);
        }

        return $this->respond(
            $this->renderer->page($page, $language, $nonce),
            Response::HTTP_OK,
            BrowserUpload::securityHeaders(self::origin($page->upload->url), $nonce),
        );
    }

    /** @param array<string, string> $headers */
    private function respond(string $html, int $status, array $headers): Response
    {
        $response = new Response($html, $status, [
            ...$headers,
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
        // The admin session would otherwise turn no-store into "private".
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');

        return $response;
    }

    /** @return 'de'|'en' */
    private function language(Request $request): string
    {
        $user = $this->tokenStorage?->getToken()?->getUser();
        $locale = $user instanceof AdminUserInterface ? $user->getLocaleCode() : null;

        return UploadPageTexts::language($locale ?? $request->getPreferredLanguage(['en', 'de']));
    }

    /** scheme://host[:port] of the presigned URL: the one place the page may connect to. */
    private static function origin(string $url): string
    {
        $parts = parse_url($url);
        if (!\is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            throw new \LogicException('The presigned upload URL has no origin.');
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
