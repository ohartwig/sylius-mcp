<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Policy;

/**
 * How a tool can be called so that it changes nothing and says what it would
 * do. Published per tool in tools/list as `_meta["koh/previewMode"]`.
 *
 * A caller that previews on someone's behalf — the portal's MCP gateway —
 * pins this per tool and refuses to send a first call to a tool whose mode
 * does not match its pin. The guarantee behind each mode is the
 * {@see \Koh\SyliusMcp\Write\WriteGate}'s, not the tool's.
 */
enum PreviewMode: string
{
    /**
     * Called without `confirm`, the tool does nothing and answers with a
     * preview and a confirm token; the same call plus `confirm` runs it.
     * `dryRun: true` also works and also carries the token.
     */
    case Confirm = 'confirm';

    /** Called with `dryRun: true`, the tool does nothing and answers with a preview. Without it, it runs. */
    case DryRun = 'dryRun';

    /** A read tool: there is nothing to preview. */
    case None = 'none';
}
