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
use Koh\SyliusMcp\Upload\Target\CmsMediaWriter;
use Koh\SyliusMcp\Upload\UploadPurposes;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadToolResults;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\Result\CallToolResult;

/**
 * Creates a CMS media item from an upload, through the application's
 * {@see CmsMediaWriter}. Offered only when the application provides one.
 *
 * High risk like the product image: the first call is a preview and consumes
 * nothing.
 */
#[McpTool(
    name: UploadPurposes::CMS_MEDIA,
    description: 'Create a CMS media item from an uploaded file (type image: JPEG, PNG, WebP, AVIF; video: MP4, WebM; file: PDF or an image; at most 25 MiB). Get the file_ref from request_upload with purpose "upload_cms_media_by_ref" and upload the file first.',
)]
final class UploadCmsMediaByRefTool
{
    public function __construct(private readonly UploadRuntime $runtime)
    {
    }

    /**
     * @param string $file_ref The file_ref from request_upload.
     * @param string $name     Name of the media item as editors see it in the CMS.
     * @param string $type     Media type: "image", "video" or "file".
     */
    public function __invoke(string $file_ref, string $name, string $type): CallToolResult
    {
        $core = $this->runtime->core();
        $policy = $this->runtime->policy(UploadPurposes::CMS_MEDIA);
        $writer = $this->runtime->cmsMedia();
        if (null === $core || null === $policy || null === $writer) {
            return UploadToolResults::error(UploadToolResults::NOT_CONFIGURED);
        }
        $caller = $this->runtime->caller();
        if (null === $caller) {
            return UploadToolResults::error(UploadToolResults::NO_ADMINISTRATOR);
        }
        $name = trim($name);
        if ('' === $name || mb_strlen($name) > 250) {
            return UploadToolResults::error('name must be 1 to 250 characters.');
        }
        $accepted = UploadPurposes::CMS_MEDIA_TYPES[$type] ?? null;
        if (null === $accepted) {
            return UploadToolResults::error(\sprintf('type must be one of: %s.', implode(', ', array_keys(UploadPurposes::CMS_MEDIA_TYPES))));
        }

        $authorize = static function (VerifiedUpload $upload) use ($writer, $name, $type, $accepted): ?TargetRejection {
            if (!\in_array($upload->mimeType, $accepted, true)) {
                return new TargetRejection(\sprintf('The file is %s, which a CMS %s cannot hold (%s); call again with the matching type.', $upload->mimeType, $type, implode(', ', $accepted)));
            }
            $problem = $writer->check($name, $type, $upload);

            return null === $problem ? null : new TargetRejection($problem);
        };

        $result = $core->uploadByRef->resolve($file_ref, $caller, $policy, new CallbackUploadTarget(
            $authorize,
            static fn (VerifiedUpload $upload, $stream): array => SpooledFile::with(
                $stream,
                $upload->mimeType,
                static fn (\SplFileInfo $file): array => $writer->store($name, $type, $upload, $file),
            ),
        ));

        if ($result instanceof UploadError) {
            return UploadToolResults::error($result);
        }
        /** @var array<string, mixed> $stored */
        $stored = \is_array($result->targetResult) ? $result->targetResult : [];

        return UploadToolResults::stored($result, \sprintf('The CMS %s "%s" was created.', $type, $name), $stored);
    }
}
