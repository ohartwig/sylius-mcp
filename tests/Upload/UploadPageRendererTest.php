<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Upload;

use Koh\McpUpload\PathB\BrowserUploadPage;
use Koh\McpUpload\Storage\PresignedPut;
use Koh\SyliusMcp\Upload\Page\UploadPageRenderer;
use Koh\SyliusMcp\Upload\Page\UploadPageTexts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The upload page as markup: every value the client or the shop supplies is
 * escaped, the inline config cannot break out of its script element, and the
 * page says what it expects in the visitor's language.
 */
final class UploadPageRendererTest extends TestCase
{
    private const URL = "https://staging.example.test/staging/k?X-Amz-Signature=abc&q='\"<>";

    public function testThePageBodyListsTheExpectedFileWithEveryValueEscaped(): void
    {
        $html = (new UploadPageRenderer())->page(self::page(), 'en', 'n0nce');

        self::assertStringStartsWith(
            '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<meta name="robots" content="noindex, nofollow">'
            .'<title>Upload a file</title><style nonce="n0nce">body{',
            $html,
        );
        self::assertStringContainsString(
            '</style></head><body><main><h1>Upload a file</h1>'
            .'<p>Your assistant asked for this file. It goes straight from your browser into the shop&apos;s staging storage and is stored only after its size, type, checksum and a malware scan have been checked.</p>'
            .'<dl><dt>For</dt><dd>Product &lt;b&gt;MUG&lt;/b&gt;</dd>'
            .'<dt>Expected file</dt><dd>a&amp;b &quot;1&quot;.png</dd>'
            .'<dt>Type</dt><dd>image/png</dd>'
            .'<dt>Size</dt><dd>1.5 KiB</dd>'
            .'<dt>Size limit</dt><dd>25.0 MiB</dd></dl>'
            .'<label for="file">File</label>'
            .'<input id="file" type="file" accept="image/png">'
            .'<button id="send" type="button">Upload</button>'
            .'<p id="status" role="status" aria-live="polite"></p>'
            .'<p class="hint">This link works once and only for you.</p>'
            .'<script type="application/json" id="upload-config">{',
            $html,
        );
        self::assertMatchesRegularExpression('#</script><script nonce="n0nce">\(function\(\)\{.*\}\)\(\);</script></main></body></html>$#', $html);
    }

    /** The JSON in the page cannot close its script element or an attribute, and keeps the URL readable. */
    public function testTheInlineConfigCannotBreakOutOfItsElement(): void
    {
        $json = self::configJson((new UploadPageRenderer())->page(self::page(), 'en', 'n0nce'));

        self::assertStringContainsString('"url":"https://staging.example.test/staging/k?X-Amz-Signature=abc\\u0026q=\\u0027\\u0022\\u003C\\u003E"', $json);
        self::assertStringNotContainsString('<', $json);
        self::assertStringNotContainsString('&', $json);
        self::assertStringNotContainsString("'", $json);
    }

    /** What the script needs: where to PUT, with which headers, the size to check, and its sentences. */
    public function testTheConfigCarriesUrlHeadersSizeAndTexts(): void
    {
        $config = json_decode(self::configJson((new UploadPageRenderer())->page(self::page(), 'de', 'n0nce')), true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame([
            'url' => self::URL,
            'headers' => ['Content-Type' => 'image/png', 'If-None-Match' => '*'],
            'size' => 1536,
            't' => [
                'choose' => 'Bitte zuerst eine Datei auswählen.',
                'wrongSize' => 'Die Datei muss genau 1,5 KiB (1536 Bytes) groß sein, so wie Ihr Assistent sie angekündigt hat. Wählen Sie diese Datei oder bitten Sie den Assistenten um einen neuen Upload.',
                'sending' => 'Wird hochgeladen …',
                'done' => 'Hochgeladen. Sie können diese Seite schließen und Ihrem Assistenten Bescheid geben.',
                'exists' => 'Für diesen Link wurde bereits eine Datei hochgeladen.',
                'failed' => 'Der Upload ist nicht durchgegangen; vielleicht ist der Link abgelaufen. Bitten Sie Ihren Assistenten um einen neuen Upload.',
                'network' => 'Der Upload hat den Speicher nicht erreicht. Prüfen Sie die Verbindung und versuchen Sie es erneut.',
            ],
        ], $config);
    }

    public function testTheNonceIsEscapedToo(): void
    {
        $html = (new UploadPageRenderer())->page(self::page(), 'en', 'a"b');

        self::assertSame(2, substr_count($html, 'nonce="a&quot;b"'));
    }

    public function testTheErrorPageSaysNothingAboutTheTicket(): void
    {
        $html = (new UploadPageRenderer())->error('de', 'n0nce');

        self::assertStringStartsWith(
            '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<meta name="robots" content="noindex, nofollow">'
            .'<title>Upload-Link nicht verfügbar</title><style nonce="n0nce">body{',
            $html,
        );
        self::assertStringEndsWith(
            '</style></head><body><main><h1>Upload-Link nicht verfügbar</h1>'
            .'<p>Dieser Upload-Link ist unbekannt, abgelaufen, bereits benutzt oder gehört einem anderen Administrator. Bitten Sie Ihren Assistenten um einen neuen Upload.</p>'
            .'</main></body></html>',
            $html,
        );
        self::assertStringNotContainsString('<script', $html);
    }

    /** @return iterable<string, array{'de'|'en', int, string}> */
    public static function sizes(): iterable
    {
        yield 'zero' => ['en', 0, '0 bytes'];
        yield 'just under a KiB' => ['en', 1023, '1023 bytes'];
        yield 'German bytes' => ['de', 3, '3 Bytes'];
        yield 'one KiB' => ['en', 1024, '1.0 KiB'];
        yield 'one and a half KiB' => ['en', 1536, '1.5 KiB'];
        yield 'German KiB' => ['de', 1536, '1,5 KiB'];
        yield 'just under a MiB' => ['en', 1048575, '1,024.0 KiB'];
        yield 'German thousands' => ['de', 1048575, '1.024,0 KiB'];
        yield 'one MiB' => ['en', 1048576, '1.0 MiB'];
        yield 'two and a half MiB' => ['en', 2621440, '2.5 MiB'];
        yield 'German MiB' => ['de', 2621440, '2,5 MiB'];
        yield 'two decimals would show' => ['en', 1258291, '1.2 MiB'];
    }

    /** @param 'de'|'en' $language */
    #[DataProvider('sizes')]
    public function testSizesAreHumanReadable(string $language, int $bytes, string $expected): void
    {
        self::assertSame($expected, UploadPageTexts::size($language, $bytes));
    }

    public function testTheLanguageFollowsTheAdministratorsLocale(): void
    {
        self::assertSame('de', UploadPageTexts::language('de_DE'));
        self::assertSame('de', UploadPageTexts::language('DE_at'));
        self::assertSame('en', UploadPageTexts::language('en_US'));
        self::assertSame('en', UploadPageTexts::language('fr_FR'));
        self::assertSame('en', UploadPageTexts::language(null));
    }

    private static function page(): BrowserUploadPage
    {
        return new BrowserUploadPage(
            'mcp-upload:v1:AAAAAAAAAAAAAAAAAAAAAA',
            'add_product_image_by_ref',
            'Product <b>MUG</b>',
            'a&b "1".png',
            'image/png',
            1536,
            26214400,
            new PresignedPut(self::URL, ['Content-Type' => 'image/png', 'If-None-Match' => '*'], new \DateTimeImmutable('2026-12-06T12:20:00Z')),
        );
    }

    private static function configJson(string $html): string
    {
        self::assertSame(1, preg_match('#<script type="application/json" id="upload-config">(.*?)</script>#', $html, $m));

        return $m[1];
    }
}
