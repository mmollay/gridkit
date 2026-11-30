<?php
/**
 * The buttons of a table's toolbar (1.134.0): a link as the main button, side buttons beside it.
 *
 * Why it exists: the SSI Panel builds every list as one card — search on the left, filters as
 * selects, the main button on the right of the toolbar, like the "Articles" table of the demo.
 * newButton() could only open a modal, so a "New invoice" that is a page (a link) stood in the
 * page header above the card; and there was nowhere to put an Import or a bulk send beside it.
 *
 * What stays: without the new options the markup is the one of 1.133.0, byte for byte
 * (tests/golden/table.json holds it; one literal check is repeated here so this file reads alone).
 */

declare(strict_types=1);

use GridKit\{Lang, Table};

return (static function (): array {

/** A table with the rows and columns that matter for a toolbar. */
$base = static fn (): Table => (new Table('t'))
    ->setData([['id' => 1, 'name' => 'Alpha', 'st' => 'x']])
    ->column('name', 'Name');

/** The toolbar of a rendered table: from its opening tag to the matching closing one. */
$toolbarOf = static function (Table $t): string {
    Lang::set('en');
    $html = T::capture(fn () => $t->render());
    $start = strpos($html, '<div class="gk-toolbar">');
    if ($start === false) return '';
    $depth = 0;
    preg_match_all('#<div\b|</div>#', $html, $m, PREG_OFFSET_CAPTURE, $start);
    foreach ($m[0] as [$tag, $at]) {
        $depth += $tag === '</div>' ? -1 : 1;
        if ($depth === 0) return substr($html, $start, $at + 6 - $start);
    }
    return '';
};

/** The warnings GridKit raised while $fn ran. */
$warned = static function (callable $fn): array {
    $notes = [];
    set_error_handler(function (int $no, string $msg) use (&$notes): bool {
        if ($no !== E_USER_WARNING) return false;
        $notes[] = $msg;
        return true;
    });
    try { $fn(); } finally { restore_error_handler(); }
    return $notes;
};

return [

'newButton without the new options is the markup of 1.133.0, byte for byte' => function () use ($base, $toolbarOf): void {
    $tb = $toolbarOf($base()->newButton('New', ['modal' => 'm-new', 'icon' => 'person_add']));
    T::contains($tb, '<div class="gk-toolbar-spacer"></div><button type="button" class="gk-btn gk-btn-filled gk-btn-primary gk-btn-pill" data-gk-modal="m-new">'
        . '<span class="material-icons" style="font-size:18px" aria-hidden="true">person_add</span><span>New</span></button></div>',
        'spacer, filled primary pill, the modal as data attribute, nothing else');
    $plain = $toolbarOf($base()->newButton('New'));
    T::contains($plain, '<div class="gk-toolbar-spacer"></div><button type="button" class="gk-btn gk-btn-filled gk-btn-primary gk-btn-pill">',
        'without any option: a button that does nothing, as before');
    T::notContains($plain, 'href=', 'no link');
    T::notContains($plain, ' id=', 'no id');
},

'newButton with href is a real link' => function () use ($base, $toolbarOf, $warned): void {
    $tb = '';
    $notes = $warned(function () use ($base, $toolbarOf, &$tb) {
        $tb = $toolbarOf($base()->newButton('New invoice', ['href' => '/faktura/invoices/new?kind=a&b=2']));
    });
    T::eq($notes, [], 'a good target raises no warning');
    T::contains($tb, '<a href="/faktura/invoices/new?kind=a&amp;b=2" class="gk-btn gk-btn-filled gk-btn-primary gk-btn-pill">',
        'an <a> with the target, escaped, in the look of the main button');
    T::notContains($tb, 'data-gk-modal', 'no modal');
    T::notContains($tb, '<button', 'no button element: a middle click and "open in new tab" work');
    T::contains($tb, '<svg', 'the icon default is still "add"');
},

'newButton: the target goes through the same check as the row buttons' => function () use ($base, $toolbarOf, $warned): void {
    foreach (['javascript:alert(1)', "java\tscript:alert(1)", ' JaVaScRiPt:x', '//evil.example/x', 'data:text/html,x', 'vbscript:x'] as $bad) {
        $tb = '';
        $notes = $warned(function () use ($base, $toolbarOf, &$tb, $bad) {
            $tb = $toolbarOf($base()->newButton('New', ['href' => $bad]));
        });
        T::notContains($tb, 'href=', 'refused: ' . json_encode($bad));
        T::notContains(strtolower($tb), 'script:', 'nothing of it reaches the markup: ' . json_encode($bad));
        T::contains($tb, '<button type="button" class="gk-btn gk-btn-filled', 'the button stays, without a target: ' . json_encode($bad));
        T::eq(count($notes), 1, 'one warning for ' . json_encode($bad));
        T::contains($notes[0] ?? '', "'href'", 'the warning names the option');
    }
    foreach (['/x', 'x/y', './x', '../x', '?a=1', '#', 'https://example.com/a', 'mailto:a@b.at', 'tel:+43'] as $good) {
        $tb = $toolbarOf($base()->newButton('New', ['href' => $good]));
        T::contains($tb, '<a href="', 'allowed: ' . $good);
    }
},

'newButton: id and data for a page that handles the click itself' => function () use ($base, $toolbarOf, $warned): void {
    $tb = '';
    $notes = $warned(function () use ($base, $toolbarOf, &$tb) {
        $tb = $toolbarOf($base()->newButton('New', ['id' => 'neu-btn', 'data' => ['modul' => 'faktura', 'art' => 'a<b"c']]));
    });
    T::eq($notes, [], 'no warning for good names');
    T::contains($tb, ' id="neu-btn"', 'the id');
    T::contains($tb, ' data-modul="faktura"', 'a data attribute');
    T::contains($tb, ' data-art="a&lt;b&quot;c"', 'its value is escaped');
    T::notContains($tb, 'onclick', 'no onclick is offered: the page binds its own listener to the id');
},

'newButton: a hostile id or data name is refused, not written' => function () use ($base, $toolbarOf, $warned): void {
    $tb = '';
    $notes = $warned(function () use ($base, $toolbarOf, &$tb) {
        $tb = $toolbarOf($base()->newButton('New', [
            'id' => 'a b" onfocus="x',
            'data' => ['x onfocus=alert(1)' => 'v', 'ok-name' => 'fine', 'UPPER' => 'v', 5 => 'v'],
        ]));
    });
    T::notContains($tb, 'onfocus', 'no attribute smuggled in through an id or a data name');
    T::notContains($tb, ' id=', 'the bad id is left out');
    T::contains($tb, ' data-ok-name="fine"', 'a good name beside the bad ones stays');
    T::eq(count($notes), 4, 'one warning per refused name (id, two data names, a number)');
},

'newButton: modal wins over href, and says so' => function () use ($base, $toolbarOf, $warned): void {
    $tb = '';
    $notes = $warned(function () use ($base, $toolbarOf, &$tb) {
        $tb = $toolbarOf($base()->newButton('New', ['modal' => 'm-new', 'href' => '/x']));
    });
    T::contains($tb, 'data-gk-modal="m-new"', 'the modal opens');
    T::notContains($tb, 'href=', 'the link is left out');
    T::contains($tb, '<button', 'a button, not a link');
    T::eq(count($notes), 1, 'one warning');
    T::contains($notes[0] ?? '', "'modal'", 'it names modal');
    T::contains($notes[0] ?? '', "'href'", 'it names href');
    $tb = $toolbarOf($base()->newButton('New', ['modal' => 'm-new', 'data' => ['gk-modal' => 'other', 'a' => 'b']]));
    T::contains($tb, 'data-gk-modal="m-new"', 'a data entry cannot take the modal over');
    T::notContains($tb, 'other', 'and its value is not written');
},

'toolbarButton: an outlined neutral pill, whatever the caller asks for' => function () use ($base, $toolbarOf): void {
    $tb = $toolbarOf($base()->toolbarButton('Import', ['icon' => 'upload', 'color' => 'danger', 'variant' => 'filled', 'shape' => 'rounded', 'class' => 'mine']));
    T::contains($tb, 'class="gk-btn gk-btn-outlined gk-btn-neutral', 'outlined and neutral');
    T::contains($tb, 'gk-btn-pill"', 'a pill');
    T::notContains($tb, 'gk-btn-danger', 'no free colour');
    T::notContains($tb, 'gk-btn-filled', 'no filled variant');
    T::notContains($tb, 'mine', 'no class of the caller');
    T::contains($tb, '<span>Import</span>', 'the label');
    T::contains($tb, '<svg', 'the icon: SVG, as in every GridKit button');
},

'toolbarButton: href, id, data, modal and title' => function () use ($base, $toolbarOf, $warned): void {
    $tb = $toolbarOf($base()
        ->toolbarButton('Export', ['href' => '/export?x=1&y=2', 'title' => 'Download <all>'])
        ->toolbarButton('Send', ['id' => 'send-all', 'data' => ['scope' => 'all']])
        ->toolbarButton('Add', ['modal' => 'm-add']));
    T::contains($tb, '<a href="/export?x=1&amp;y=2" class="gk-btn gk-btn-outlined gk-btn-neutral', 'a link');
    T::contains($tb, ' title="Download &lt;all&gt;"', 'the title, escaped');
    T::contains($tb, ' id="send-all"', 'an id');
    T::contains($tb, ' data-scope="all"', 'a data attribute');
    T::contains($tb, ' data-gk-modal="m-add"', 'a modal');
    $notes = $warned(function () use ($base, $toolbarOf, &$tb) {
        $tb = $toolbarOf($base()->toolbarButton('Bad', ['href' => 'javascript:alert(1)']));
    });
    T::notContains($tb, 'href=', 'the same target check as the main button');
    T::eq(count($notes), 1, 'with a warning');
    $notes = $warned(function () use ($base, $toolbarOf, &$tb) {
        $tb = $toolbarOf($base()->toolbarButton('Both', ['modal' => 'm', 'href' => '/x']));
    });
    T::contains($tb, 'data-gk-modal="m"', 'modal wins here too');
    T::notContains($tb, 'href=', 'href left out');
    T::eq(count($notes), 1, 'and says so');
},

'the order: search, toolbarHtml, filters, CSV, spacer, side buttons in call order, main button' => function () use ($base, $toolbarOf): void {
    $t = $base()
        ->search(['name'])
        ->toolbarHtml('<i id="own-html"></i>')
        ->filter('st', 'select', ['options' => ['x' => 'X'], 'placeholder' => 'All'])
        ->exportCsv('a.csv')
        ->toolbarButton('First', ['id' => 'b-first'])
        ->toolbarButton('Second', ['id' => 'b-second'])
        ->newButton('Main', ['id' => 'b-main']);
    $tb = $toolbarOf($t);
    $at = static fn (string $needle): int => (int) strpos($tb, $needle);
    $order = ['data-gk-search', 'id="own-html"', 'data-gk-filter="st"', 'data-gk-export-csv', 'gk-toolbar-spacer', 'id="b-first"', 'id="b-second"', 'id="b-main"'];
    $positions = array_map($at, $order);
    foreach ($order as $i => $needle) T::ok(strpos($tb, $needle) !== false, "$needle is in the toolbar");
    $sorted = $positions;
    sort($sorted);
    T::eq($positions, $sorted, 'search < toolbarHtml < filter < CSV < spacer < first < second < main');
    T::ok(str_ends_with($tb, '</button></div>'), 'the main button is the last element of the toolbar');
},

'the spacer comes exactly once, with or without a main button' => function () use ($base, $toolbarOf): void {
    $count = static fn (string $tb): int => substr_count($tb, 'gk-toolbar-spacer');
    T::eq($count($toolbarOf($base()->search(['name'])->toolbarButton('A')->toolbarButton('B')->toolbarButton('C')->newButton('Main'))), 1, 'three side buttons and a main button');
    T::eq($count($toolbarOf($base()->search(['name'])->toolbarButton('A')->toolbarButton('B'))), 1, 'side buttons only: the spacer is still there');
    T::eq($count($toolbarOf($base()->search(['name'])->newButton('Main'))), 1, 'a main button only');
    T::eq($count($toolbarOf($base()->search(['name']))), 0, 'none of them: no spacer');
    $tb = $toolbarOf($base()->search(['name'])->toolbarButton('A'));
    T::ok(strpos($tb, 'gk-toolbar-spacer') < strpos($tb, '<span>A</span>'), 'the side button is behind the spacer');
},

'a label, a title and an icon name are text, never markup' => function () use ($base, $toolbarOf): void {
    $x = '<script>alert(1)</script>';
    $tb = $toolbarOf($base()
        ->toolbarButton($x, ['title' => $x, 'icon' => $x])
        ->newButton($x, ['icon' => $x, 'id' => 'ok']));
    T::notContains($tb, '<script', 'no script element');
    T::contains($tb, '&lt;script&gt;alert(1)&lt;/script&gt;', 'the text, escaped');
},

'toolbar(false) shows none of them' => function () use ($base, $toolbarOf): void {
    $html = T::capture(fn () => $base()->toolbar(false)->toolbarButton('A')->newButton('B', ['href' => '/x'])->render());
    T::notContains($html, 'gk-toolbar-spacer', 'no toolbar, no spacer');
    T::notContains($html, 'href="/x"', 'no main button');
},

'the stylesheet: the buttons of a table header toolbar are pills like those of a table toolbar' => function (): void {
    require_once __DIR__ . '/css-helpers.php';
    foreach (['.gk-toolbar', '.gk-tableheader-toolbar'] as $bar) {
        foreach (['filled', 'outlined', 'tonal'] as $variant) {
            T::eq(gkCssDeclFor("$bar .gk-btn-$variant")['border-radius'] ?? '', '9999px', "$bar .gk-btn-$variant is a pill");
        }
    }
},

];

})();
