<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Upload;

use Koh\McpUpload\Testing\FakeMalwareScanner;
use Koh\SyliusMcp\Mcp\GuardedCallToolHandler;
use Koh\SyliusMcp\Tests\Support\McpHarness;
use Koh\SyliusMcp\Tests\Support\UploadEnvironment;
use Koh\SyliusMcp\Tool\Upload\AddProductImageByRefTool;
use Koh\SyliusMcp\Tool\Upload\GetUploadStatusTool;
use Koh\SyliusMcp\Upload\CleanupCommand;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadSettings;
use Mcp\Schema\Result\CallToolResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The acceptance cases of the upload spec (Core and Path B) through the
 * tools as an MCP client calls them: guarded call handler, write gate,
 * koh/mcp-upload's finalize, a recording target.
 */
final class UploadFlowTest extends TestCase
{
    use McpHarness;

    private const UNKNOWN_REF = 'mcp-upload:v1:AAAAAAAAAAAAAAAAAAAAAA';

    private UploadEnvironment $env;

    private GuardedCallToolHandler $handler;

    protected function setUp(): void
    {
        $this->env = new UploadEnvironment();
        $this->handler = $this->env->handler();
    }

    // --- Path B -------------------------------------------------------------

    /** request_upload, a curl PUT, the target tool with file_ref: the file is in the target. */
    public function testAnUploadedImageEndsUpOnTheProduct(): void
    {
        $ticket = $this->requestUpload(self::png(), sha256: self::sha(self::png()));
        self::assertSame(200, $this->env->put($ticket, self::png()));

        $result = $this->addImage($ticket['file_ref'], type: 'main');

        self::assertFalse($result->isError, self::text($result));
        self::assertCount(1, $this->env->images);
        self::assertSame(['product' => 'MUG', 'type' => 'main', 'mime' => 'image/png', 'bytes' => self::png()], $this->env->images[0]);
        $stored = $result->structuredContent['data'] ?? [];
        self::assertSame('stored', $stored['status'] ?? null);
        self::assertSame(['name' => 'front.png', 'mimeType' => 'image/png', 'size' => \strlen(self::png()), 'sha256' => self::sha(self::png())], $stored['file'] ?? null);
        self::assertSame('finalized', $this->uploadState($ticket['file_ref']));
    }

    public function testRequestUploadAnswersWithTheTicketTheContractNames(): void
    {
        $result = self::callTool($this->handler, 'request_upload', ['name' => 'front.png', 'size' => 68, 'mimeType' => 'image/png', 'purpose' => 'add_product_image_by_ref']);

        self::assertFalse($result->isError, self::text($result));
        $structured = $result->structuredContent ?? [];
        self::assertSame(['file_ref', 'upload', 'browserUrl'], array_keys($structured), 'the server\'s own words, not wrapped as shop data');
        self::assertMatchesRegularExpression('/^mcp-upload:v1:[A-Za-z0-9_-]{22}$/', $structured['file_ref']);
        self::assertSame('PUT', $structured['upload']['method']);
        self::assertSame(['Content-Type' => 'image/png', 'If-None-Match' => '*'], $structured['upload']['headers']);
        self::assertSame('2026-12-06T12:20:00Z', $structured['upload']['expiresAt']);
        self::assertMatchesRegularExpression('#^https://admin\.shop\.example\.com/admin/mcp/upload/[A-Za-z0-9_-]{22}$#', $structured['browserUrl']);
        self::assertStringContainsString('curl', self::text($result));
        self::assertStringContainsString('browserUrl', self::text($result));
    }

    public function testATargetToolCalledBeforeTheUploadIsAnErrorAndTheHandleStaysValid(): void
    {
        $ticket = $this->requestUpload(self::png());

        $early = $this->addImage($ticket['file_ref']);
        self::assertTrue($early->isError);
        self::assertStringContainsString('has not been uploaded yet', self::text($early));
        self::assertSame('issued', $this->uploadState($ticket['file_ref']));

        $this->env->put($ticket, self::png());
        self::assertFalse($this->addImage($ticket['file_ref'])->isError);
        self::assertCount(1, $this->env->images);
    }

    /** The write gate's first call is a preview; it must not use the upload up. */
    public function testTheFirstCallIsAPreviewThatConsumesNothing(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());

        $preview = self::callTool($this->handler, 'add_product_image_by_ref', ['product' => 'MUG', 'file_ref' => $ticket['file_ref']]);

        self::assertFalse($preview->isError, self::text($preview));
        $data = $preview->structuredContent['data'] ?? [];
        self::assertTrue($data['dry_run']);
        self::assertSame('uploaded', $data['preview']['upload']['state']);
        self::assertSame(['product' => 'MUG', 'name' => 'Mug', 'enabled' => false, 'images' => 0, 'type' => null], $data['preview']['target']);
        self::assertIsString($data['confirm']);
        self::assertSame([], $this->env->images);
        self::assertSame('uploaded', $this->uploadState($ticket['file_ref']));
    }

    public function testAHandleIsConsumedExactlyOnce(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        self::assertFalse($this->addImage($ticket['file_ref'])->isError);

        $again = $this->addImage($ticket['file_ref']);

        self::assertTrue($again->isError);
        self::assertStringContainsString('unknown, expired or already used', self::text($again));
        self::assertCount(1, $this->env->images);
    }

    /** An image on a live product is visible at once: refused before any preview, nothing consumed. */
    public function testALiveProductIsRefusedByTheDraftRule(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());

        $result = self::callTool($this->handler, 'add_product_image_by_ref', ['product' => 'LIVE', 'file_ref' => $ticket['file_ref']]);

        self::assertTrue($result->isError);
        self::assertStringContainsString('is live', self::text($result));
        self::assertSame('uploaded', $this->uploadState($ticket['file_ref']));
    }

    public function testCmsMediaOfTheWrongTypeIsRefusedAndTheHandleStaysUsable(): void
    {
        $pdf = self::pdf();
        $ticket = $this->requestUpload($pdf, mimeType: 'application/pdf', purpose: 'upload_cms_media_by_ref', name: 'datasheet.pdf');
        $this->env->put($ticket, $pdf);

        $wrong = $this->confirmed('upload_cms_media_by_ref', ['file_ref' => $ticket['file_ref'], 'name' => 'Datasheet', 'type' => 'image']);
        self::assertTrue($wrong->isError);
        self::assertStringContainsString('which a CMS image cannot hold', self::text($wrong));
        self::assertSame([], $this->env->media);

        $right = $this->confirmed('upload_cms_media_by_ref', ['file_ref' => $ticket['file_ref'], 'name' => 'Datasheet', 'type' => 'file']);
        self::assertFalse($right->isError, self::text($right));
        self::assertSame([['name' => 'Datasheet', 'type' => 'file', 'mime' => 'application/pdf', 'bytes' => $pdf]], $this->env->media);
    }

    // --- Core ---------------------------------------------------------------

    /**
     * Wrong size, wrong magic bytes, wrong digest: isError, nothing in the target.
     *
     * @param \Closure(UploadFlowTest, array<string, mixed>): void $tamper
     */
    #[DataProvider('refusals')]
    public function testAFileThatFailsACheckIsRefusedAndNothingIsStored(string $bytes, string $mimeType, ?string $sha256, ?\Closure $tamper, string $expected): void
    {
        $ticket = $this->requestUpload($bytes, mimeType: $mimeType, sha256: $sha256);
        if (null === $tamper) {
            self::assertSame(200, $this->env->put($ticket, $bytes));
        } else {
            $tamper($this, $ticket);
        }

        $result = $this->addImage($ticket['file_ref']);

        self::assertTrue($result->isError);
        self::assertStringContainsString($expected, self::text($result));
        self::assertSame([], $this->env->images);
        self::assertSame('failed', $this->uploadState($ticket['file_ref']));
    }

    /** @return iterable<string, array{string, string, string|null, (\Closure(UploadFlowTest, array<string, mixed>): void)|null, string}> */
    public static function refusals(): iterable
    {
        yield 'size differs from the declaration' => [self::png(), 'image/png', null, static function (self $test, array $ticket): void {
            // A storage that let a different length through: HEAD catches it.
            $test->env->storage->objects[self::stagingKey($ticket)] = self::png().'extra';
        }, 'does not have the size that was declared'];
        yield 'magic bytes are not an image' => [self::pdf(), 'image/png', null, null, 'not of an accepted type'];
        yield 'digest does not match' => [self::png(), 'image/png', self::sha('something else'), null, 'does not match the declared SHA-256'];
        yield 'malware' => [self::png().FakeMalwareScanner::MARKER, 'image/png', null, null, 'malware scan rejected'];
    }

    public function testAnUnreachableScannerFailsClosed(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        $this->env->scanner->available = false;

        $result = $this->addImage($ticket['file_ref']);

        self::assertTrue($result->isError);
        self::assertStringContainsString('could not be scanned', self::text($result));
        self::assertSame([], $this->env->images);
    }

    public function testASecondPutOnTheSameUrlFailsAtTheStorage(): void
    {
        $ticket = $this->requestUpload(self::png());

        self::assertSame(200, $this->env->put($ticket, self::png()));
        self::assertSame(412, $this->env->put($ticket, self::png()));
    }

    /** Checks and storing work on the copy made before them. */
    public function testOverwritingTheStagingObjectAfterFinalizeStartedChangesNothing(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        $storage = $this->env->storage;
        $storage->afterCopy = static function (string $source) use ($storage): void {
            $storage->objects[$source] = self::pdf(FakeMalwareScanner::MARKER);
        };

        $result = $this->addImage($ticket['file_ref']);

        self::assertFalse($result->isError, self::text($result));
        self::assertSame(self::png(), $this->env->images[0]['bytes']);
    }

    /** Two finalizations of one intent at the same time: exactly one stores. */
    public function testTwoConcurrentFinalizationsStoreExactlyOnce(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        $tool = $this->env->registry->getTool('add_product_image_by_ref')->handler[0];
        self::assertInstanceOf(AddProductImageByRefTool::class, $tool);

        // The outer call checks twice: before reading the bytes, and inside
        // finalize after the scan. At the second, the inner call runs to the
        // end — it wins the consume.
        $checks = 0;
        $inner = null;
        $this->env->onCheck = function () use (&$checks, &$inner, $tool, $ticket): void {
            if (2 === ++$checks) {
                $this->env->onCheck = null;
                $inner = $tool('MUG', $ticket['file_ref']);
            }
        };
        $outer = $tool('MUG', $ticket['file_ref']);

        self::assertInstanceOf(CallToolResult::class, $inner);
        self::assertFalse($inner->isError, self::text($inner));
        self::assertTrue($outer->isError);
        self::assertCount(1, $this->env->images);
    }

    public function testAnotherAdministratorsHandleReadsLikeAnUnknownOne(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        $this->env->signIn(UploadEnvironment::ADMIN + 1);

        $unknown = self::text(self::callTool($this->handler, 'get_upload_status', ['file_ref' => self::UNKNOWN_REF]));
        self::assertSame($unknown, self::text(self::callTool($this->handler, 'get_upload_status', ['file_ref' => $ticket['file_ref']])));
        $foreign = $this->addImage($ticket['file_ref']);
        self::assertTrue($foreign->isError);
        self::assertSame(self::text($this->addImage(self::UNKNOWN_REF)), self::text($foreign));

        $this->env->signIn(UploadEnvironment::ADMIN);
        self::assertSame('uploaded', $this->uploadState($ticket['file_ref']), 'the stranger did not use it up');
    }

    public function testAnotherTenantsHandleReadsLikeAnUnknownOne(): void
    {
        $ticket = $this->requestUpload(self::png());
        $other = new UploadRuntime(
            new UploadSettings(enabled: true, tenant: 'other-shop', stagingBucket: 'koh-web-other-shop-mcp-staging', adminOrigin: 'https://admin.other.example.com'),
            $this->env->db,
            $this->env->clock,
            null,
            $this->env->tokens,
            null,
            $this->env->storage,
            $this->env->scanner,
        );
        $status = new GetUploadStatusTool($other);

        self::assertSame(self::text($status(self::UNKNOWN_REF)), self::text($status($ticket['file_ref'])));
        self::assertTrue($status($ticket['file_ref'])->isError);
    }

    public function testAnExpiredHandleIsRefusedAndTheCleanupRemovesTheBytes(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        $this->env->clock->advance(3601);

        self::assertTrue($this->addImage($ticket['file_ref'])->isError);
        self::assertSame('expired', $this->uploadState($ticket['file_ref']));

        $tester = new CommandTester(new CleanupCommand($this->env->runtime));
        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('expired=1 purged=1', $tester->getDisplay());
        self::assertSame([], $this->env->storage->objects);
    }

    // --- Access and configuration -------------------------------------------

    public function testNoUploadIsPreparedForATargetTheCallerMayNotUse(): void
    {
        $this->env->granted = ['ROLE_ADMINISTRATION_ACCESS', 'ROLE_ORDER_MANAGEMENT'];

        $result = self::callTool($this->handler, 'request_upload', ['name' => 'front.png', 'size' => 68, 'mimeType' => 'image/png', 'purpose' => 'add_product_image_by_ref']);

        self::assertTrue($result->isError);
        self::assertStringContainsString('You may not use add_product_image_by_ref', self::text($result));
        self::assertSame(0, (int) $this->env->db->fetchOne('SELECT COUNT(*) FROM mcp_upload_intent'));
    }

    public function testTheUploadToolsAreNotOfferedUntilConfigured(): void
    {
        $env = new UploadEnvironment(configured: false);
        $handler = $env->handler();

        self::assertSame([], array_values(array_intersect(
            ['request_upload', 'get_upload_status', 'add_product_image_by_ref', 'upload_cms_media_by_ref'],
            self::listToolNames($env->lister()),
        )));
        $result = self::callTool($handler, 'request_upload', ['name' => 'a.png', 'size' => 1, 'mimeType' => 'image/png', 'purpose' => 'add_product_image_by_ref']);
        self::assertTrue($result->isError);
        self::assertStringContainsString('not available', self::text($result));
    }

    public function testCmsMediaIsOfferedOnlyWithAWriter(): void
    {
        self::assertContains('upload_cms_media_by_ref', self::listToolNames($this->env->lister()));

        $env = new UploadEnvironment(cms: false);
        $names = self::listToolNames($env->lister());
        self::assertContains('add_product_image_by_ref', $names);
        self::assertNotContains('upload_cms_media_by_ref', $names);

        $result = self::callTool($env->handler(), 'request_upload', ['name' => 'a.pdf', 'size' => 10, 'mimeType' => 'application/pdf', 'purpose' => 'upload_cms_media_by_ref']);
        self::assertTrue($result->isError);
        self::assertStringContainsString('Unknown purpose', self::text($result));
    }

    // --- Logs ---------------------------------------------------------------

    /** A search over the logs of a whole run finds no upload URL, signature or ticket. */
    public function testTheLogsCarryNoUrlSignatureOrTicket(): void
    {
        $ticket = $this->requestUpload(self::png());
        $this->env->put($ticket, self::png());
        $this->addImage($ticket['file_ref']);
        $failed = $this->requestUpload(self::pdf(), mimeType: 'image/png');
        $this->env->put($failed, self::pdf());
        $this->addImage($failed['file_ref']);

        $log = json_encode($this->env->logger->records, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
        $browserTicket = substr((string) strrchr($ticket['browserUrl'], '/'), 1);

        self::assertNotSame([], $this->env->logger->records);
        self::assertStringNotContainsString('X-Amz-Signature', $log);
        self::assertStringNotContainsString('staging.example.test', $log);
        self::assertStringNotContainsString($browserTicket, $log);
        self::assertStringNotContainsString('admin/mcp/upload', $log);
        self::assertStringNotContainsString(self::stagingKey($ticket), $log);
    }

    // --- helpers ------------------------------------------------------------

    /** @return array{file_ref: string, upload: array{method: string, url: string, headers: array<string, string>, expiresAt: string}, browserUrl: string} */
    private function requestUpload(string $bytes, string $mimeType = 'image/png', string $purpose = 'add_product_image_by_ref', ?string $sha256 = null, string $name = 'front.png'): array
    {
        $arguments = ['name' => $name, 'size' => \strlen($bytes), 'mimeType' => $mimeType, 'purpose' => $purpose];
        if (null !== $sha256) {
            $arguments['sha256'] = $sha256;
        }
        $result = self::callTool($this->handler, 'request_upload', $arguments);
        self::assertFalse($result->isError, self::text($result));

        /** @var array{file_ref: string, upload: array{method: string, url: string, headers: array<string, string>, expiresAt: string}, browserUrl: string} */
        return $result->structuredContent;
    }

    private function addImage(string $fileRef, string $product = 'MUG', ?string $type = null): CallToolResult
    {
        return $this->confirmed('add_product_image_by_ref', array_filter(['product' => $product, 'file_ref' => $fileRef, 'type' => $type], static fn ($v): bool => null !== $v));
    }

    /**
     * Preview, then the same call with the confirm token — the way a client
     * runs a high-risk tool.
     *
     * @param array<string, mixed> $arguments
     */
    private function confirmed(string $tool, array $arguments): CallToolResult
    {
        $preview = self::callTool($this->handler, $tool, $arguments);
        $confirm = $preview->structuredContent['data']['confirm'] ?? null;
        if (!\is_string($confirm)) {
            return $preview;
        }

        return self::callTool($this->handler, $tool, [...$arguments, 'confirm' => $confirm]);
    }

    private function uploadState(string $fileRef): string
    {
        $result = self::callTool($this->handler, 'get_upload_status', ['file_ref' => $fileRef]);
        self::assertFalse($result->isError, self::text($result));

        return (string) ($result->structuredContent['state'] ?? '');
    }

    /** @param array<string, mixed> $ticket */
    private static function stagingKey(array $ticket): string
    {
        return rawurldecode(ltrim((string) parse_url((string) $ticket['upload']['url'], \PHP_URL_PATH), '/'));
    }

    private static function png(): string
    {
        // 1x1 transparent PNG.
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true);
    }

    private static function pdf(string $extra = ''): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n".$extra."\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    }

    private static function sha(string $bytes): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $bytes, true)), '+/', '-_'), '=');
    }
}
