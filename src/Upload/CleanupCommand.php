<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The cleanup job of koh/mcp-upload, every 15 minutes from the scheduler:
 * expires open intents, deletes their staging objects and checked copies,
 * drops closed rows after the retention. The bucket's 24-hour lifecycle rule
 * is the safety net behind it.
 *
 * Exits 0 and does nothing while uploads are off, so the same cron entry can
 * sit in every shop's profile.
 */
#[AsCommand(name: self::NAME, description: 'Expire MCP upload intents and delete their staging objects (run every 15 minutes).')]
final class CleanupCommand extends Command
{
    public const NAME = 'koh:mcp-upload:cleanup';

    public function __construct(private readonly UploadRuntime $runtime)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $core = $this->runtime->core();
        if (null === $core) {
            $output->writeln('MCP file uploads are not configured; nothing to clean up.', OutputInterface::VERBOSITY_VERBOSE);

            return Command::SUCCESS;
        }

        $report = $core->cleanup->run();
        $output->writeln(\sprintf(
            'expired=%d purged=%d purge_failures=%d rows_deleted=%d',
            $report->expired,
            $report->purged,
            $report->purgeFailures,
            $report->rowsDeleted,
        ));

        // Purge failures are retried on the next run; they are logged by the
        // core and do not make the job fail.
        return Command::SUCCESS;
    }
}
