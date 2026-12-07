<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tool\Upload;

use Koh\McpUpload\Error\UploadError;
use Koh\McpUpload\Finalize\CallbackUploadTarget;
use Koh\McpUpload\Finalize\TargetRejection;
use Koh\McpUpload\Finalize\VerifiedUpload;
use Koh\SyliusMcp\Upload\SpooledFile;
use Koh\SyliusMcp\Upload\Target\ProductImageWriter;
use Koh\SyliusMcp\Upload\UploadPurposes;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadToolResults;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\Result\CallToolResult;

/**
 * Adds an uploaded image to a product. Runs koh/mcp-upload's finalize: size,
 * magic-byte type, SHA-256 and the malware scan on a copy nobody can write
 * to, then one atomic consume — a file_ref adds at most one image.
 *
 * High risk (the catalogue): the first call is the write gate's preview and
 * consumes nothing; the confirmed call stores the image.
 */
#[McpTool(
    name: UploadPurposes::PRODUCT_IMAGE,
    description: 'Add an uploaded image (JPEG, PNG, WebP or AVIF, at most 25 MiB) to a product. Get the file_ref from request_upload with purpose "add_product_image_by_ref" and upload the file first; get_upload_status says when it has arrived.',
)]
final class AddProductImageByRefTool
{
    public function __construct(
        private readonly UploadRuntime $runtime,
        private readonly ProductImageWriter $writer,
    ) {
    }

    /**
     * @param string      $product  Product code, e.g. "Basic_regular".
     * @param string      $file_ref The file_ref from request_upload.
     * @param string|null $type     Optional image type, e.g. "main" or "thumbnail" (lowercase letters, digits, "_" or "-").
     */
    public function __invoke(string $product, string $file_ref, ?string $type = null): CallToolResult
    {
        $core = $this->runtime->core();
        $policy = $this->runtime->policy(UploadPurposes::PRODUCT_IMAGE);
        if (null === $core || null === $policy) {
            return UploadToolResults::error(UploadToolResults::NOT_CONFIGURED);
        }
        $caller = $this->runtime->caller();
        if (null === $caller) {
            return UploadToolResults::error(UploadToolResults::NO_ADMINISTRATOR);
        }
        $type = null === $type || '' === $type ? null : $type;
        if (null !== $type && 1 !== preg_match('/^[a-z0-9_-]{1,64}$/', $type)) {
            return UploadToolResults::error('type must be lowercase letters, digits, "_" or "-", at most 64 characters.');
        }
        // Before any bytes are read: a wrong code costs nothing.
        $problem = $this->writer->check($product, $type);
        if (null !== $problem) {
            return UploadToolResults::error($problem);
        }

        $result = $core->uploadByRef->resolve($file_ref, $caller, $policy, new CallbackUploadTarget(
            fn (VerifiedUpload $upload): ?TargetRejection => null === ($problem = $this->writer->check($product, $type)) ? null : new TargetRejection($problem),
            fn (VerifiedUpload $upload, $stream): array => SpooledFile::with(
                $stream,
                $upload->mimeType,
                fn (\SplFileInfo $file): array => $this->writer->add($product, $type, $upload, $file),
            ),
        ));

        if ($result instanceof UploadError) {
            return UploadToolResults::error($result);
        }
        /** @var array<string, mixed> $stored */
        $stored = \is_array($result->targetResult) ? $result->targetResult : [];

        return UploadToolResults::stored($result, \sprintf('The image was added to product "%s".', $product), $stored);
    }
}
