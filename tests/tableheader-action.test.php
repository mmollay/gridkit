<?php
/**
 * TableHeader::action() (1.134.0): buttons on the right of the toolbar of a table header.
 *
 * Why it exists: the big live lists of the SSI Panel use TableHeader, which had no place for a
 * button — the main button ("New invoice") stood in the page header above the card, while the
 * lists built on GridKit\Table (search, filters, main button in one toolbar) had it on the right.
 * action() puts it there. Without a call the markup is the one of 1.133.0.
 */

declare(strict_types=1);

use GridKit\{Button, Lang, TableHeader};

return (static function (): array {

$echoed = static function (TableHeader $h): string {
    Lang::set('en');
    return T::capture(fn () => $h->render());
};
$count = static fn (string $html, string $needle): int => substr_count($html, $needle);

return [

'without action() the markup is that of 1.133.0, byte for byte' => function () use ($echoed): void {
    T::eq($echoed(TableHeader::make('t')->search('q', 'x', 'Find')->reset('/r')),
        '<div class="gk-tableheader" data-gk-tableheader="t"><div class="gk-tableheader-toolbar">'
        . '<input type="text" id="t-search" name="q" class="gk-search" placeholder="Find" aria-label="Find" value="x">'
        . '<div class="gk-tableheader-spacer"></div>'
        . '<a href="/r" class="gk-btn gk-btn-outlined gk-btn-sm gk-tableheader-reset" title="Reset filters"><span class="material-icons" aria-hidden="true">filter_alt_off</span>Reset filters</a>'
        . '</div></div>', 'search, spacer, reset');
    T::eq($echoed(TableHeader::make('t')->search('q')),
        '<div class="gk-tableheader" data-gk-tableheader="t"><div class="gk-tableheader-toolbar">'
        . '<input type="text" id="t-search" name="q" class="gk-search" placeholder="Search…" aria-label="Search…" value=""></div></div>',
        'a search alone: no spacer');
},

'action() stands on the right, behind the spacer' => function () use ($echoed, $count): void {
    $h = $echoed(TableHeader::make('t')->search('q')->action(Button::render('New invoice', ['href' => '/new', 'icon' => 'add', 'shape' => 'pill'])));
    T::ok(strpos($h, 'gk-tableheader-spacer') < strpos($h, 'href="/new"'), 'the spacer first, then the action');
    T::ok(strpos($h, 'gk-search') < strpos($h, 'gk-tableheader-spacer'), 'the search before both');
    T::eq($count($h, 'gk-tableheader-spacer'), 1, 'one spacer');
    T::ok(str_ends_with($h, '</a></div></div>'), 'the action is the last thing of the toolbar');
},

'with reset(): spacer, then the reset, then the action — one spacer' => function () use ($echoed, $count): void {
    $h = $echoed(TableHeader::make('t')->search('q')->reset('/r')->action('<a class="gk-btn" id="a1" href="/a">A</a>'));
    T::ok(strpos($h, 'gk-tableheader-spacer') < strpos($h, 'gk-tableheader-reset'), 'spacer before the reset');
    T::ok(strpos($h, 'gk-tableheader-reset') < strpos($h, 'id="a1"'), 'the reset before the action');
    T::eq($count($h, 'gk-tableheader-spacer'), 1, 'one spacer');
},

'several actions come out in the order they were given' => function () use ($echoed, $count): void {
    $h = $echoed(TableHeader::make('t')->search('q')->action('<i id="a1"></i>')->action('<i id="a2"></i>')->reset('/r')->action('<i id="a3"></i>'));
    T::ok(strpos($h, 'id="a1"') < strpos($h, 'id="a2"') && strpos($h, 'id="a2"') < strpos($h, 'id="a3"'), 'a1, a2, a3');
    T::ok(strpos($h, 'gk-tableheader-reset') < strpos($h, 'id="a1"'), 'all of them behind the reset, wherever reset() was called');
    T::eq($count($h, 'gk-tableheader-spacer'), 1, 'one spacer');
},

'an action alone still makes the toolbar, with the spacer before it' => function () use ($echoed, $count): void {
    $h = $echoed(TableHeader::make('t')->action('<i id="a1"></i>'));
    T::contains($h, '<div class="gk-tableheader-toolbar', 'the toolbar exists');
    T::ok(strpos($h, 'gk-tableheader-spacer') < strpos($h, 'id="a1"'), 'spacer, then the action');
    T::eq($count($h, 'gk-tableheader-spacer'), 1, 'one spacer');
},

'the markup of a table header with filters and an action: the action is after the filters' => function () use ($echoed): void {
    $h = $echoed(TableHeader::make('t')->search('q')
        ->filter('<select class="gk-filter" id="f1"></select>')
        ->filter(fn () => print('<select class="gk-filter" id="f2"></select>'))
        ->advanced(fn () => print('<i id="adv"></i>'))
        ->action('<i id="a1"></i>'));
    T::ok(strpos($h, 'id="f1"') < strpos($h, 'id="f2"') && strpos($h, 'id="f2"') < strpos($h, 'id="a1"'), 'search, filters, action');
    T::ok(strpos($h, 'id="a1"') < strpos($h, 'id="adv"'), 'the advanced filters stay below the toolbar');
},

'the toolbar says it has actions, so the phone rules reach only those' => function () use ($echoed): void {
    T::contains($echoed(TableHeader::make('t')->search('q')->action('<i></i>')), 'gk-tableheader-toolbar gk-tableheader-has-actions"', 'the marker class');
    T::notContains($echoed(TableHeader::make('t')->search('q')->reset('/r')), 'gk-tableheader-has-actions', 'no marker without an action');
},

'action() takes the HTML as it is: Button::render escapes the label, the header does not touch it' => function () use ($echoed): void {
    $h = $echoed(TableHeader::make('t')->action(Button::render('<script>alert(1)</script>', ['href' => 'javascript:alert(1)'])));
    T::notContains($h, '<script>', 'a label handed to Button::render is text');
    T::contains($echoed(TableHeader::make('t')->action('<b id="raw">x</b>')), '<b id="raw">x</b>', 'the HTML handed in is written as it is, like filter() does');
},

'the stylesheet: phone rules only for a toolbar with actions' => function (): void {
    require_once __DIR__ . '/css-helpers.php';
    $css = gkCssBare();
    T::ok((bool) preg_match('/@media \(max-width: 768px\) \{[^@]*\.gk-tableheader-has-actions[^{]*\.gk-tableheader-spacer\s*\{[^}]*flex-basis: 100%/', $css),
        'on a phone the spacer breaks the row: the actions begin a row of their own');
    T::ok((bool) preg_match('/@media \(max-width: 768px\) \{[^@]*\.gk-tableheader-has-actions > \.gk-btn-filled\s*\{[^}]*flex: 1 1 100%/', $css),
        'on a phone the main button takes the full width');
},

];

})();
