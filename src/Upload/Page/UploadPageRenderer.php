<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload\Page;

use Koh\McpUpload\PathB\BrowserUploadPage;

/**
 * The browser upload page of Path B as one self-contained HTML document: no
 * layout, no stylesheet or script from anywhere, one inline style and one
 * inline script carrying the CSP nonce. The script PUTs the chosen file
 * straight to the presigned URL; the page itself never receives bytes.
 */
final class UploadPageRenderer
{
    /** @param 'de'|'en' $language */
    public function page(BrowserUploadPage $page, string $language, string $nonce): string
    {
        $t = static fn (string $key): string => UploadPageTexts::get($language, $key);
        $config = [
            'url' => $page->upload->url,
            'headers' => $page->upload->headers,
            'size' => $page->declaredSize,
            't' => [
                'choose' => $t('choose'),
                'wrongSize' => \sprintf($t('wrong_size'), UploadPageTexts::size($language, $page->declaredSize).' ('.$page->declaredSize.' '.$t('bytes').')'),
                'sending' => $t('sending'),
                'done' => $t('done'),
                'exists' => $t('exists'),
                'failed' => $t('failed'),
                'network' => $t('network'),
            ],
        ];
        $json = json_encode($config, \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);

        $rows = [
            [$t('target'), $page->targetLabel],
            [$t('expected'), $page->expectedName],
            [$t('type'), $page->declaredMimeType],
            [$t('size'), UploadPageTexts::size($language, $page->declaredSize)],
            [$t('limit'), UploadPageTexts::size($language, $page->sizeLimit)],
        ];
        $dl = '';
        foreach ($rows as [$label, $value]) {
            $dl .= '<dt>'.self::e($label).'</dt><dd>'.self::e($value).'</dd>';
        }

        $body = '<p>'.self::e($t('intro')).'</p>'
            .'<dl>'.$dl.'</dl>'
            .'<label for="file">'.self::e($t('file')).'</label>'
            .'<input id="file" type="file" accept="'.self::e($page->declaredMimeType).'">'
            .'<button id="send" type="button">'.self::e($t('button')).'</button>'
            .'<p id="status" role="status" aria-live="polite"></p>'
            .'<p class="hint">'.self::e($t('once')).'</p>'
            .'<script type="application/json" id="upload-config">'.$json.'</script>'
            .'<script nonce="'.self::e($nonce).'">'.self::SCRIPT.'</script>';

        return $this->document($language, $t('title'), $body, $nonce);
    }

    /** @param 'de'|'en' $language */
    public function error(string $language, string $nonce): string
    {
        return $this->document(
            $language,
            UploadPageTexts::get($language, 'error_title'),
            '<p>'.self::e(UploadPageTexts::get($language, 'error')).'</p>',
            $nonce,
        );
    }

    private function document(string $language, string $title, string $body, string $nonce): string
    {
        return '<!DOCTYPE html><html lang="'.$language.'"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<meta name="robots" content="noindex, nofollow">'
            .'<title>'.self::e($title).'</title>'
            .'<style nonce="'.self::e($nonce).'">'.self::STYLE.'</style>'
            .'</head><body><main><h1>'.self::e($title).'</h1>'.$body.'</main></body></html>';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8');
    }

    private const STYLE = 'body{font:16px/1.5 system-ui,sans-serif;margin:0;background:#f6f7f9;color:#1d2330}'
        .'main{max-width:34rem;margin:3rem auto;padding:2rem;background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.12)}'
        .'h1{font-size:1.4rem;margin-top:0}dl{display:grid;grid-template-columns:max-content 1fr;gap:.25rem 1rem}'
        .'dt{font-weight:600}dd{margin:0;overflow-wrap:anywhere}label{display:block;font-weight:600;margin-top:1rem}'
        .'input{margin:.5rem 0 1rem}button{font:inherit;padding:.5rem 1.25rem;border:0;border-radius:4px;background:#1a5fb4;color:#fff;cursor:pointer}'
        .'button:disabled{opacity:.5;cursor:default}.ok{color:#26734d}.err{color:#b3261e}.hint{color:#5c6370;font-size:.9rem}';

    private const SCRIPT = '(function(){'
        .'var c=JSON.parse(document.getElementById("upload-config").textContent);'
        .'var i=document.getElementById("file"),b=document.getElementById("send"),s=document.getElementById("status");'
        .'function say(t,k){s.textContent=t;s.className=k||"";}'
        .'function again(){b.disabled=false;i.disabled=false;}'
        .'b.addEventListener("click",function(){'
        .'var f=i.files&&i.files[0];'
        .'if(!f){say(c.t.choose,"err");return;}'
        .'if(f.size!==c.size){say(c.t.wrongSize,"err");return;}'
        .'b.disabled=true;i.disabled=true;say(c.t.sending);'
        .'fetch(c.url,{method:"PUT",headers:c.headers,body:f,credentials:"omit",referrerPolicy:"no-referrer",cache:"no-store",redirect:"error"})'
        .'.then(function(r){if(r.ok){say(c.t.done,"ok");}else if(r.status===412){say(c.t.exists,"err");}else{say(c.t.failed+" (HTTP "+r.status+")","err");again();}})'
        .'.catch(function(){say(c.t.network,"err");again();});'
        .'});})();';
}
