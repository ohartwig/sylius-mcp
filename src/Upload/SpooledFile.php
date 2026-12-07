<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

/**
 * The verified bytes as a local file, for uploaders that read a path (Sylius'
 * image uploader, sylius/cms-plugin's media uploader). The name is random and
 * carries the extension of the verified MIME type, never the client's name.
 * The file is removed when the callback returns or throws.
 */
final class SpooledFile
{
    /**
     * @template T
     *
     * @param resource                  $stream readable, at position 0
     * @param \Closure(\SplFileInfo): T $use
     *
     * @return T
     */
    public static function with($stream, string $mimeType, \Closure $use): mixed
    {
        $path = rtrim(sys_get_temp_dir(), '/').'/mcp-upload-'.bin2hex(random_bytes(12)).'.'.UploadPurposes::extension($mimeType);
        $out = fopen($path, 'xb');
        if (false === $out) {
            throw new \RuntimeException('Could not create a temporary file for the upload.');
        }

        try {
            $copied = stream_copy_to_stream($stream, $out);
            fclose($out);
            $out = null;
            if (false === $copied) {
                throw new \RuntimeException('Could not copy the upload to a temporary file.');
            }

            return $use(new \SplFileInfo($path));
        } finally {
            if (\is_resource($out)) {
                fclose($out);
            }
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
