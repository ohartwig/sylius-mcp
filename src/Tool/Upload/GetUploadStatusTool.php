<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tool\Upload;

use Koh\McpUpload\Error\UploadError;
use Koh\McpUpload\Intent\IntentState;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadToolResults;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;

/**
 * Lets an agent wait for a browser upload without calling the target tool on
 * suspicion.
 */
#[McpTool(
    name: 'get_upload_status',
    description: 'State of an upload from request_upload: issued (nothing uploaded yet), uploaded (ready for the target tool), finalized (already used), failed (rejected by a check; request a new upload) or expired.',
)]
final class GetUploadStatusTool
{
    public function __construct(private readonly UploadRuntime $runtime)
    {
    }

    /**
     * @param string $file_ref The file_ref from request_upload ("mcp-upload:v1:…").
     */
    public function __invoke(string $file_ref): CallToolResult
    {
        $core = $this->runtime->core();
        if (null === $core) {
            return UploadToolResults::error(UploadToolResults::NOT_CONFIGURED);
        }
        $caller = $this->runtime->caller();
        if (null === $caller) {
            return UploadToolResults::error(UploadToolResults::NO_ADMINISTRATOR);
        }

        $state = $core->uploadStatus->status($file_ref, $caller);
        if ($state instanceof UploadError) {
            return UploadToolResults::error($state);
        }
        // Quarantine is internal; the core already reports it as uploaded.
        $sentence = match ($state) {
            IntentState::Issued => 'Nothing has been uploaded for this file_ref yet.',
            IntentState::Uploaded, IntentState::Quarantined => 'The file is uploaded; call the target tool with this file_ref.',
            IntentState::Finalized => 'This file_ref has been used; request a new upload for another file.',
            IntentState::Failed => 'The upload was rejected by a check; request a new upload with request_upload.',
            IntentState::Expired => 'This file_ref has expired; request a new upload with request_upload.',
        };

        return new CallToolResult([new TextContent($sentence)], false, ['file_ref' => $file_ref, 'state' => $state->value]);
    }
}
