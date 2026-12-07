<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Upload;

use Koh\McpUpload\Error\UploadError;
use Koh\SyliusMcp\Tests\Support\McpHarness;
use Koh\SyliusMcp\Tests\Support\UploadEnvironment;
use Koh\SyliusMcp\Tool\Upload\AddProductImageByRefTool;
use Koh\SyliusMcp\Tool\Upload\GetUploadStatusTool;
use Koh\SyliusMcp\Tool\Upload\UploadCmsMediaByRefTool;
use Koh\SyliusMcp\Upload\UploadPurposes;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadSettings;
use Koh\SyliusMcp\Upload\UploadToolResults;
use Koh\SyliusMcp\Upload\UploadWritePreview;
use Koh\SyliusMcp\Tests\Support\MemoryLogger;
use Mcp\Schema\Result\CallToolResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUser;
use Sylius\Component\Core\Model\ShopUser;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * The upload tools called directly — below the guarded handler, which hides
 * them while uploads are off — for the refusals each tool owns.
 */
final class UploadToolsTest extends TestCase
{
    use McpHarness;

    private const UNKNOWN_REF = 'mcp-upload:v1:AAAAAAAAAAAAAAAAAAAAAA';

    private UploadEnvironment $env;

    protected function setUp(): void
    {
        $this->env = new UploadEnvironment();
    }

    /** With uploads off, every tool says so — even when called past the availability filter. */
    public function testEveryToolRefusesWhileUploadsAreOff(): void
    {
        $env = new UploadEnvironment(configured: false);

        self::assertSame(UploadToolResults::NOT_CONFIGURED, self::text($this->imageTool($env)('MUG', self::UNKNOWN_REF)));
        self::assertSame(UploadToolResults::NOT_CONFIGURED, self::text($this->cmsTool($env)(self::UNKNOWN_REF, 'Logo', 'image')));
        self::assertSame(UploadToolResults::NOT_CONFIGURED, self::text((new GetUploadStatusTool($env->runtime))(self::UNKNOWN_REF)));
        self::assertSame(UploadToolResults::NOT_CONFIGURED, self::text($this->cmsTool(new UploadEnvironment(cms: false))(self::UNKNOWN_REF, 'Logo', 'image')));
    }

    /** Uploads belong to a signed-in administrator; nobody else gets an answer about a file_ref. */
    public function testEveryToolRefusesWithoutAnAdministrator(): void
    {
        $this->env->tokens->setToken(null);

        self::assertSame(UploadToolResults::NO_ADMINISTRATOR, self::text($this->imageTool()('MUG', self::UNKNOWN_REF)));
        self::assertSame(UploadToolResults::NO_ADMINISTRATOR, self::text($this->cmsTool()(self::UNKNOWN_REF, 'Logo', 'image')));
        self::assertSame(UploadToolResults::NO_ADMINISTRATOR, self::text((new GetUploadStatusTool($this->env->runtime))(self::UNKNOWN_REF)));
    }

    /** @return iterable<string, array{string}> */
    public static function badImageTypes(): iterable
    {
        yield 'upper case' => ['Main'];
        yield 'junk before' => ['X main'];
        yield 'junk after' => ['main!'];
        yield 'too long' => [str_repeat('a', 65)];
    }

    #[DataProvider('badImageTypes')]
    public function testAnImageTypeOutsideTheAlphabetIsRefused(string $type): void
    {
        $result = $this->imageTool()('MUG', self::UNKNOWN_REF, $type);

        self::assertTrue($result->isError);
        self::assertSame('type must be lowercase letters, digits, "_" or "-", at most 64 characters.', self::text($result));
    }

    /** The stored answer carries what the writer reported beside the file facts. */
    public function testTheStoredImageAnswerCarriesTheWritersReport(): void
    {
        $ref = $this->uploaded();

        $result = $this->imageTool()('MUG', $ref, 'main');

        self::assertFalse($result->isError, self::text($result));
        self::assertSame('The image was added to product "MUG".', self::text($result));
        $structured = $result->structuredContent ?? [];
        self::assertSame(['status', 'product', 'image', 'file'], array_keys($structured));
        self::assertSame('stored', $structured['status']);
        self::assertSame('MUG', $structured['product']);
        self::assertSame('main', $structured['image']['type']);
    }

    /** @return iterable<string, array{string}> */
    public static function badMediaNames(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield '251 characters' => [str_repeat('a', 251)];
    }

    #[DataProvider('badMediaNames')]
    public function testAMediaNameMustBeOneTo250Characters(string $name): void
    {
        $result = $this->cmsTool()(self::UNKNOWN_REF, $name, 'file');

        self::assertTrue($result->isError);
        self::assertSame('name must be 1 to 250 characters.', self::text($result));
    }

    /** The limit counts characters, and the name is stored trimmed. */
    public function testAMediaNameIsTrimmedAndCountedInCharacters(): void
    {
        $pdf = self::pdf();
        $name = str_repeat('ü', 250);
        $result = $this->cmsTool()($this->uploaded($pdf, 'application/pdf', UploadPurposes::CMS_MEDIA), '  '.$name.'  ', 'file');

        self::assertFalse($result->isError, self::text($result));
        self::assertSame($name, $this->env->media[0]['name']);
        self::assertSame(\sprintf('The CMS file "%s" was created.', $name), self::text($result));
        self::assertSame(['status', 'media', 'file'], array_keys($result->structuredContent ?? []));
        self::assertSame('media-1', $result->structuredContent['media']['code'] ?? null);
    }

    public function testAnUnknownMediaTypeNamesTheAcceptedOnes(): void
    {
        self::assertSame('type must be one of: image, video, file.', self::text($this->cmsTool()(self::UNKNOWN_REF, 'Logo', 'audio')));
    }

    /** Status: the sentence for the agent, and the file_ref and state for the client. */
    public function testTheStatusAnswersInWordsAndStructure(): void
    {
        $ref = $this->uploaded();

        $result = (new GetUploadStatusTool($this->env->runtime))($ref);

        self::assertFalse($result->isError);
        self::assertSame('The file is uploaded; call the target tool with this file_ref.', self::text($result));
        self::assertSame(['file_ref' => $ref, 'state' => 'uploaded'], $result->structuredContent);
    }

    /** An error result carries the error's sentence, or the given one. */
    public function testAnErrorResultIsOneSentence(): void
    {
        self::assertSame(UploadError::notFound()->message, self::text(UploadToolResults::error(UploadError::notFound())));
        self::assertSame('Plain words.', self::text(UploadToolResults::error('Plain words.')));
        self::assertTrue(UploadToolResults::error('x')->isError);
    }

    /** The preview names the file_ref and target, and warns when nothing has arrived yet. */
    public function testThePreviewOfAPendingUploadSaysSo(): void
    {
        $preview = new UploadWritePreview($this->env->runtime);
        $ticket = $this->ticket(self::png(), 'image/png', UploadPurposes::PRODUCT_IMAGE);

        $image = $preview->preview(UploadPurposes::PRODUCT_IMAGE, ['product' => 'MUG', 'file_ref' => $ticket['file_ref']]);
        self::assertSame(['file_ref' => $ticket['file_ref'], 'state' => 'issued'], $image['upload']);
        self::assertSame(['product' => 'MUG', 'exists' => false], $image['target'], 'no repository: nothing is looked up');
        self::assertSame('The file has not been uploaded yet; upload it before confirming.', $image['note'] ?? null);

        $media = $preview->preview(UploadPurposes::CMS_MEDIA, ['file_ref' => self::UNKNOWN_REF, 'name' => 'Logo', 'type' => 'image']);
        self::assertSame(['name' => 'Logo', 'type' => 'image'], $media['target']);
        self::assertSame('unknown', $media['upload']['state']);
        self::assertArrayNotHasKey('note', $media);
    }

    public function testThePreviewWithoutAnAdministratorIsUnavailable(): void
    {
        $this->env->tokens->setToken(null);

        self::assertSame('unavailable', (new UploadWritePreview($this->env->runtime))->preview(UploadPurposes::CMS_MEDIA, ['file_ref' => self::UNKNOWN_REF])['upload']['state']);
    }

    public function testThePreviewCoversExactlyTheTwoTargetTools(): void
    {
        $preview = new UploadWritePreview($this->env->runtime);

        self::assertTrue($preview->supports(UploadPurposes::PRODUCT_IMAGE));
        self::assertTrue($preview->supports(UploadPurposes::CMS_MEDIA));
        self::assertFalse($preview->supports('update_product'));
        self::assertFalse($preview->supports('request_upload'));
    }

    /** The caller is the admin user's id: an int or a non-empty string; anyone else is no caller. */
    public function testTheCallerIsTheAdministratorsId(): void
    {
        self::assertSame((string) UploadEnvironment::ADMIN, $this->env->runtime->caller()?->userId);

        self::assertSame('admin-9', $this->runtimeFor($this->admin('admin-9'))->caller()?->userId);
        self::assertNull($this->runtimeFor($this->admin(''))->caller());
        self::assertNull($this->runtimeFor($this->admin(null))->caller());
        self::assertNull($this->runtimeFor(new ShopUser())->caller());
        self::assertNull($this->runtimeFor(null)->caller());
        self::assertNull((new UploadRuntime(self::settings(), null))->caller(), 'no token storage at all');
    }

    /** Without a database connection uploads stay off, and the operator log says why. */
    public function testWithoutAConnectionUploadsStayOff(): void
    {
        $logger = new MemoryLogger();
        $runtime = new UploadRuntime(self::settings(), null, null, $logger);

        self::assertNull($runtime->core());
        self::assertFalse($runtime->isEnabled());
        self::assertStringContainsString('no DBAL connection', $logger->records[0]['message']);
    }

    /** The purposes are built once; CMS media only with a writer. */
    public function testThePurposesAreBuiltOnce(): void
    {
        $runtime = $this->env->runtime;

        self::assertSame($runtime->policies(), $runtime->policies());
        self::assertNotNull($runtime->policy(UploadPurposes::CMS_MEDIA));
        self::assertNull((new UploadRuntime(self::settings(), null))->policy(UploadPurposes::CMS_MEDIA));
    }

    private function imageTool(?UploadEnvironment $env = null): AddProductImageByRefTool
    {
        $tool = ($env ?? $this->env)->registry->getTool(UploadPurposes::PRODUCT_IMAGE)->handler[0];
        self::assertInstanceOf(AddProductImageByRefTool::class, $tool);

        return $tool;
    }

    private function cmsTool(?UploadEnvironment $env = null): UploadCmsMediaByRefTool
    {
        return new UploadCmsMediaByRefTool(($env ?? $this->env)->runtime);
    }

    private function uploaded(?string $bytes = null, string $mimeType = 'image/png', string $purpose = UploadPurposes::PRODUCT_IMAGE): string
    {
        $bytes ??= self::png();
        $ticket = $this->ticket($bytes, $mimeType, $purpose);
        self::assertSame(200, $this->env->put($ticket, $bytes));

        return $ticket['file_ref'];
    }

    /** @return array{file_ref: string, upload: array{url: string, headers: array<string, string>}} */
    private function ticket(string $bytes, string $mimeType, string $purpose): array
    {
        $result = self::callTool($this->env->handler(), 'request_upload', ['name' => 'f', 'size' => \strlen($bytes), 'mimeType' => $mimeType, 'purpose' => $purpose]);
        self::assertFalse($result->isError, self::text($result));

        /** @var array{file_ref: string, upload: array{url: string, headers: array<string, string>}} */
        return $result->structuredContent;
    }

    private function admin(int|string|null $id): AdminUser
    {
        $user = new AdminUser();
        (new \ReflectionProperty(AdminUser::class, 'id'))->setValue($user, $id);
        $user->setUsername('someone');

        return $user;
    }

    private function runtimeFor(AdminUser|ShopUser|null $user): UploadRuntime
    {
        $tokens = new TokenStorage();
        if (null !== $user) {
            $tokens->setToken(new UsernamePasswordToken($user, 'mcp', []));
        }

        return new UploadRuntime(self::settings(), null, null, null, $tokens);
    }

    private static function settings(): UploadSettings
    {
        return new UploadSettings(enabled: true, tenant: UploadEnvironment::TENANT, stagingBucket: 'koh-web-example-shop-mcp-staging', adminOrigin: 'https://admin.shop.example.com');
    }

    private static function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true);
    }

    private static function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    }
}
