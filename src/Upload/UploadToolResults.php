<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

use Koh\McpUpload\Error\UploadError;
use Koh\McpUpload\Finalize\FinalizedUpload;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;

/**
 * Tool results of the upload tools. A refusal is a tool result with isError
 * and one sentence — never a URL, a ticket or an exception text.
 */
final class UploadToolResults
{
    public const NOT_CONFIGURED = 'File uploads are not set up on this shop.';

    public const NO_ADMINISTRATOR = 'File uploads need a signed-in shop administrator; this call has none.';

    public static function error(UploadError|string $error): CallToolResult
    {
        return CallToolResult::error([new TextContent($error instanceof UploadError ? $error->message : $error)]);
    }

    /**
     * @param array<string, mixed> $target what the target writer reported
     */
    public static function stored(FinalizedUpload $finalized, string $sentence, array $target): CallToolResult
    {
        $upload = $finalized->upload;
        $structured = [
            'status' => 'stored',
            ...$target,
            'file' => [
                'name' => $upload->name,
                'mimeType' => $upload->mimeType,
                'size' => $upload->size,
                'sha256' => $upload->sha256Base64Url(),
            ],
        ];

        return new CallToolResult([new TextContent($sentence)], false, $structured);
    }
}
