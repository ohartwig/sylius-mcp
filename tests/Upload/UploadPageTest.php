<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Upload;

use Koh\SyliusMcp\Tests\Support\McpHarness;
use Koh\SyliusMcp\Tests\Support\UploadEnvironment;
use Koh\SyliusMcp\Upload\Page\UploadPageController;
use Koh\SyliusMcp\Upload\Page\UploadPageRenderer;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadSettings;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The browser upload page of Path B: a ticket opens it exactly once, and
 * only for the administrator the upload belongs to.
 */
final class UploadPageTest extends TestCase
{
    use McpHarness;

    private UploadEnvironment $env;

    protected function setUp(): void
    {
        $this->env = new UploadEnvironment();
    }

    public function testTheOwnerOpensThePageOnceWithTheSecurityHeaders(): void
    {
        $ticket = $this->ticket('Tom & "Jerry".png');

        $page = $this->open($ticket);

        self::assertSame(200, $page->getStatusCode());
        $csp = (string) $page->headers->get('Content-Security-Policy');
        self::assertStringContainsString("default-src 'none'", $csp);
        self::assertStringContainsString('connect-src https://staging.example.test;', $csp, 'the page connects to the staging bucket and nowhere else');
        self::assertStringContainsString("frame-ancestors 'none'", $csp);
        self::assertSame('no-referrer', $page->headers->get('Referrer-Policy'));
        self::assertSame('DENY', $page->headers->get('X-Frame-Options'));
        self::assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));

        $html = (string) $page->getContent();
        preg_match("/'nonce-([^']+)'/", $csp, $nonce);
        self::assertSame(2, substr_count($html, 'nonce="'.$nonce[1].'"'), 'one style, one script, both with the nonce');
        self::assertSame(1, preg_match_all('/<script(?![^>]*type="application\/json")[^>]*>/', $html), 'no script without the nonce');
        self::assertStringContainsString('<dd>Tom &amp; Jerry.png</dd>', $html, 'the client\'s file name is normalised and escaped');
        self::assertStringContainsString('Product image', $html);
        self::assertStringContainsString('method:"PUT"', $html);
        self::assertStringContainsString('credentials:"omit"', $html);
        self::assertStringNotContainsString('<form', $html, 'the page never receives the bytes');

        self::assertSame(404, $this->open($ticket)->getStatusCode(), 'single use');
    }

    public function testTheUrlOnThePageAcceptsTheFile(): void
    {
        $ticket = $this->ticket();
        $html = (string) $this->open($ticket)->getContent();
        preg_match('#<script type="application/json" id="upload-config">(.*?)</script>#', $html, $m);
        /** @var array{url: string, headers: array<string, string>} $config */
        $config = json_decode($m[1], true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame(200, $this->env->storage->put($config['url'], $config['headers'], self::png()));
    }

    public function testAStrangersVisitShowsNothingAndDoesNotUseTheTicketUp(): void
    {
        $ticket = $this->ticket();

        $this->env->signIn(UploadEnvironment::ADMIN + 1);
        $stranger = $this->open($ticket);
        self::assertSame(404, $stranger->getStatusCode());
        self::assertStringNotContainsString('staging.example.test', (string) $stranger->getContent());
        self::assertSame('no-referrer', $stranger->headers->get('Referrer-Policy'));

        $this->env->signIn(UploadEnvironment::ADMIN);
        self::assertSame(200, $this->open($ticket)->getStatusCode());
    }

    public function testAnAdministratorWithAGermanLocaleGetsTheGermanPage(): void
    {
        $ticket = $this->ticket();
        $user = $this->env->tokens->getToken()?->getUser();
        self::assertInstanceOf(AdminUserInterface::class, $user);
        $user->setLocaleCode('de_DE');

        $html = (string) $this->open($ticket)->getContent();

        self::assertStringContainsString('<html lang="de">', $html);
        self::assertStringContainsString('Datei hochladen', $html);
    }

    public function testThePageIsNotFoundWhileUploadsAreOff(): void
    {
        $off = new UploadRuntime(new UploadSettings(), $this->env->db);

        self::assertSame(404, (new UploadPageController($off))(Request::create('/admin/mcp/upload/x'), 'AAAAAAAAAAAAAAAAAAAAAA')->getStatusCode());
    }

    private function ticket(string $name = 'front.png'): string
    {
        $result = self::callTool($this->env->handler(), 'request_upload', ['name' => $name, 'size' => \strlen(self::png()), 'mimeType' => 'image/png', 'purpose' => 'add_product_image_by_ref']);
        self::assertFalse($result->isError, self::text($result));

        return substr((string) strrchr((string) ($result->structuredContent['browserUrl'] ?? ''), '/'), 1);
    }

    private function open(string $ticket): Response
    {
        $controller = new UploadPageController($this->env->runtime, new UploadPageRenderer(), $this->env->tokens);

        return $controller(Request::create('/admin/mcp/upload/'.$ticket), $ticket);
    }

    private static function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true);
    }
}
