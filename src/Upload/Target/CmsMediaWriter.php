<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload\Target;

use Koh\McpUpload\Finalize\VerifiedUpload;

/**
 * Stores a verified upload as a CMS media item. This bundle does not depend
 * on a CMS: the application implements it on its CMS's media storage
 * (sylius/cms-plugin: the media provider for the type) and aliases this
 * interface to the implementation. Without an alias the tool
 * upload_cms_media_by_ref is not offered.
 */
interface CmsMediaWriter
{
    /**
     * @param string $type image, video or file (sylius/cms-plugin's media types)
     *
     * @return string|null one sentence for the user, or null when the media can be created
     */
    public function check(string $name, string $type, VerifiedUpload $upload): ?string;

    /**
     * @param \SplFileInfo $file a local copy of exactly the verified bytes,
     *                           with an extension matching its MIME type;
     *                           deleted by the caller afterwards
     *
     * @return array<string, mixed> metadata for the tool result (code, path, type), never file content
     */
    public function store(string $name, string $type, VerifiedUpload $upload, \SplFileInfo $file): array;
}
