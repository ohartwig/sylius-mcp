<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload\Page;

/**
 * The page's words in German and English. Kept here rather than in a
 * translation catalogue: the page is self-contained (no admin layout, no
 * third-party sources), and so are its texts.
 */
final class UploadPageTexts
{
    private const TEXTS = [
        'en' => [
            'title' => 'Upload a file',
            'intro' => 'Your assistant asked for this file. It goes straight from your browser into the shop\'s staging storage and is stored only after its size, type, checksum and a malware scan have been checked.',
            'target' => 'For',
            'expected' => 'Expected file',
            'type' => 'Type',
            'size' => 'Size',
            'limit' => 'Size limit',
            'file' => 'File',
            'button' => 'Upload',
            'once' => 'This link works once and only for you.',
            'choose' => 'Choose a file first.',
            'wrong_size' => 'The file must be exactly %s, the size your assistant announced. Choose that file, or ask the assistant for a new upload.',
            'sending' => 'Uploading …',
            'done' => 'Uploaded. You can close this page and tell your assistant the file is there.',
            'exists' => 'A file has already been uploaded for this link.',
            'failed' => 'The upload did not go through; the link may have expired. Ask your assistant for a new upload.',
            'network' => 'The upload could not reach the storage. Check your connection and try again.',
            'error_title' => 'Upload link not available',
            'error' => 'This upload link is unknown, expired, already used, or belongs to another administrator. Ask your assistant for a new upload.',
            'bytes' => 'bytes',
        ],
        'de' => [
            'title' => 'Datei hochladen',
            'intro' => 'Ihr Assistent hat diese Datei angefordert. Sie geht direkt aus Ihrem Browser in den Zwischenspeicher des Shops und wird erst gespeichert, wenn Größe, Typ, Prüfsumme und ein Virenscan geprüft sind.',
            'target' => 'Für',
            'expected' => 'Erwartete Datei',
            'type' => 'Typ',
            'size' => 'Größe',
            'limit' => 'Größenlimit',
            'file' => 'Datei',
            'button' => 'Hochladen',
            'once' => 'Dieser Link funktioniert einmal und nur für Sie.',
            'choose' => 'Bitte zuerst eine Datei auswählen.',
            'wrong_size' => 'Die Datei muss genau %s groß sein, so wie Ihr Assistent sie angekündigt hat. Wählen Sie diese Datei oder bitten Sie den Assistenten um einen neuen Upload.',
            'sending' => 'Wird hochgeladen …',
            'done' => 'Hochgeladen. Sie können diese Seite schließen und Ihrem Assistenten Bescheid geben.',
            'exists' => 'Für diesen Link wurde bereits eine Datei hochgeladen.',
            'failed' => 'Der Upload ist nicht durchgegangen; vielleicht ist der Link abgelaufen. Bitten Sie Ihren Assistenten um einen neuen Upload.',
            'network' => 'Der Upload hat den Speicher nicht erreicht. Prüfen Sie die Verbindung und versuchen Sie es erneut.',
            'error_title' => 'Upload-Link nicht verfügbar',
            'error' => 'Dieser Upload-Link ist unbekannt, abgelaufen, bereits benutzt oder gehört einem anderen Administrator. Bitten Sie Ihren Assistenten um einen neuen Upload.',
            'bytes' => 'Bytes',
        ],
    ];

    /** @return 'de'|'en' */
    public static function language(?string $locale): string
    {
        return null !== $locale && str_starts_with(strtolower($locale), 'de') ? 'de' : 'en';
    }

    /** @param 'de'|'en' $language */
    public static function get(string $language, string $key): string
    {
        return self::TEXTS[$language][$key] ?? self::TEXTS['en'][$key] ?? $key;
    }

    /** @param 'de'|'en' $language */
    public static function size(string $language, int $bytes): string
    {
        $number = static fn (float $value): string => 'de' === $language ? number_format($value, 1, ',', '.') : number_format($value, 1, '.', ',');
        if ($bytes >= 1048576) {
            return $number($bytes / 1048576).' MiB';
        }
        if ($bytes >= 1024) {
            return $number($bytes / 1024).' KiB';
        }

        return $bytes.' '.self::get($language, 'bytes');
    }
}
