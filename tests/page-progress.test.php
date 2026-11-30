<?php
/**
 * GK.pageProgress (1.135.0): the thin bar at the top that shows a page is on its way.
 *
 * The behaviour itself (which clicks start it, which do not, the reset on
 * pageshow) needs a browser and is held by the consumer's browser test
 * (SSI Panel: tests/browser/ladeanzeige.js). This file holds what can be read
 * without one: the bar is switched on by itself, it never catches a click, it
 * stands still for reduced motion, and the polite announcement exists in both
 * languages.
 */

declare(strict_types=1);

require_once __DIR__ . '/css-helpers.php';

return [
    'the announcement "Loading page …" exists in English and German' => function () {
        $en = require __DIR__ . '/../lang/en.php';
        $de = require __DIR__ . '/../lang/de.php';
        T::eq($en['js.page_loading'] ?? null, 'Loading page …', 'en');
        T::eq($de['js.page_loading'] ?? null, 'Seite wird geladen …', 'de');
    },

    'the bar is fixed at the top, out of the way of every click and hidden from screen readers' => function () {
        $d = gkCssDeclFor('.gk-page-progress');
        T::eq($d['position'] ?? null, 'fixed', 'position');
        T::eq($d['top'] ?? null, '0', 'top');
        T::eq($d['pointer-events'] ?? null, 'none', 'pointer-events');
        T::contains($d['background'] ?? '', 'var(--gk-primary)', 'the brand colour, so dark mode follows by itself');
        T::eq($d['opacity'] ?? null, '0', 'invisible until it runs');
        $js = (string) file_get_contents(__DIR__ . '/../js/gridkit.js');
        T::contains($js, "setAttribute('aria-hidden', 'true')", 'the bar itself is aria-hidden; the live region speaks');
    },

    'running shows it and grows it; done fills and fades it' => function () {
        T::eq(gkCssDeclFor('.gk-page-progress[data-gk-state="running"]')['opacity'] ?? null, '1', 'running is visible');
        T::contains(gkCssDeclFor('.gk-page-progress[data-gk-state="running"]')['animation'] ?? '', 'gk-page-progress', 'running animates');
        T::contains(gkCssBare(), '@keyframes gk-page-progress', 'the keyframes exist');
        T::eq(gkCssDeclFor('.gk-page-progress[data-gk-state="done"]')['transform'] ?? null, 'scaleX(1)', 'done fills the bar');
        T::eq(gkCssDeclFor('.gk-page-pending')['cursor'] ?? null, 'progress', 'the clicked element shows it is busy');
    },

    'reduced motion: the bar stands still' => function () {
        $css = gkCssBare();
        T::ok((bool) preg_match('/@media \(prefers-reduced-motion: reduce\)\s*\{[^@]*\.gk-page-progress\[data-gk-state="running"\]\s*\{[^}]*animation:\s*none/s', $css), 'no animation while running');
    },

    'it switches itself on and resets on pageshow' => function () {
        $js = (string) file_get_contents(__DIR__ . '/../js/gridkit.js');
        T::contains($js, 'GK.pageProgress.init();', 'init runs without the page doing anything');
        T::contains($js, "addEventListener('pageshow'", 'back from the bfcache resets it');
        T::contains($js, '[data-gk-ohne-lade], [data-gk-no-progress]', 'the opt-out attribute, German and English');
        T::contains($js, 'GK.pageProgress.start(source)', 'GK.navigate uses the same bar');
    },

    'downloads behind ordinary addresses, a bare "#", and the 20 s net' => function () {
        $js = (string) file_get_contents(__DIR__ . '/../js/gridkit.js');
        T::contains($js, "_fileSeg: /^(download|export|pdf|csv|zip|xlsx?|datei|file)$/i", 'last segments /datei and /file are files');
        T::contains($js, "_fileQuery: /[?&](dl|laden|herunterladen|download)=1(&|$)/i", '?dl=1 and its siblings are files');
        T::contains($js, "!this._fileQuery.test(u.search)", 'the query is checked');
        T::contains($js, "(el.getAttribute('href') || '').indexOf('#') !== -1", 'a bare href="#" is a jump');
        T::contains($js, 'limit: 20000,', 'the net is 20 s');
        T::contains($js, "this._timer = setTimeout(function () { self.reset(); }, this.limit);", 'start arms it');
        T::eq(substr_count($js, 'clearTimeout(this._timer);'), 3, 'start, done and reset disarm it');
        T::contains($js, "if (source.tagName !== 'FORM') source.classList.add('gk-page-pending');", 'a form is not dimmed');
    },
];
