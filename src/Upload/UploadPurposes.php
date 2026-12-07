<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

use Koh\McpUpload\Policy\ToolPolicy;
use Koh\McpUpload\UploadConfig;

/**
 * The target tools a file can be requested for. The `purpose` an agent names
 * in request_upload is the name of the tool it will pass the file_ref to.
 *
 * MIME types are what libmagic reports from the bytes; the declared type
 * decides nothing. 25 MiB is the platform's ceiling for synchronous scanning
 * (owner decision 2026-12-06); a lower global `max_file_size` lowers it.
 */
final class UploadPurposes
{
    public const PRODUCT_IMAGE = 'add_product_image_by_ref';

    public const CMS_MEDIA = 'upload_cms_media_by_ref';

    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

    public const VIDEO_TYPES = ['video/mp4', 'video/webm'];

    public const DOCUMENT_TYPES = ['application/pdf'];

    public const MAX_SIZE = 25 * UploadConfig::MIB;

    /** The CMS media types of sylius/cms-plugin and what each may hold. */
    public const CMS_MEDIA_TYPES = [
        'image' => self::IMAGE_TYPES,
        'video' => self::VIDEO_TYPES,
        'file' => [...self::DOCUMENT_TYPES, ...self::IMAGE_TYPES],
    ];

    public static function productImage(): ToolPolicy
    {
        return new ToolPolicy(self::PRODUCT_IMAGE, self::IMAGE_TYPES, self::MAX_SIZE, 'Product image');
    }

    public static function cmsMedia(): ToolPolicy
    {
        return new ToolPolicy(self::CMS_MEDIA, [...self::IMAGE_TYPES, ...self::VIDEO_TYPES, ...self::DOCUMENT_TYPES], self::MAX_SIZE, 'CMS media');
    }

    /** File extension for a verified MIME type, for the temporary file the host's uploader reads. */
    public static function extension(string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
    }
}
