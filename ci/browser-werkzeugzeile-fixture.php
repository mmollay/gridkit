<?php
/**
 * The page of ci/browser-werkzeugzeile.js (1.134.0): the toolbars of the lists of the SSI Panel,
 * built the new way — a main button as a link, side buttons, TableHeader::action() — and, as
 * their twins, the same lists the old way (no new option), so the photos and the measurements
 * can put them side by side. One self-contained HTML document; the frame is as wide as the
 * content beside a 260px sidebar, which is what a list of the Panel gets at 1280px.
 *
 *     php8.2 ci/browser-werkzeugzeile-fixture.php > /tmp/f.html
 */

declare(strict_types=1);

require __DIR__ . '/../autoload.php';

use GridKit\{Button, Lang, Table, TableHeader};

Lang::set('en');
$root = dirname(__DIR__);

$rows = [];
foreach ([['Webdesign Paket S', 1200, 'active'], ['Hosting Standard', 9.9, 'active'], ['SEO Beratung', 95, 'inactive'], ['Logo Design', 450, 'draft'],
          ['Newsletter Setup', 350, 'active'], ['Social Media Paket', 680, 'active'], ['E-Mail Marketing', 420, 'draft'], ['Content Erstellung', 75, 'active']] as $i => [$n, $p, $s]) {
    $rows[] = ['id' => $i + 1, 'no' => sprintf('ART-%03d', $i + 1), 'name' => $n, 'net' => $p, 'st' => $s];
}
$list = static fn (string $id): Table => (new Table($id))->setData($rows)
    ->search(['no', 'name'])
    ->column('no', 'Article No.', ['width' => '120px', 'sortable' => true, 'nowrap' => true, 'muted' => true])
    ->column('name', 'Description', ['sortable' => true, 'nowrap' => true])
    ->column('net', 'Net', ['format' => 'currency', 'align' => 'right', 'width' => '100px', 'nowrap' => true])
    ->column('st', 'Status', ['format' => 'label', 'nowrap' => true])
    ->filter('st', 'select', ['options' => ['active' => 'Active', 'inactive' => 'Inactive', 'draft' => 'Draft'], 'placeholder' => 'All Status'])
    ->button('edit', ['icon' => 'edit', 'class' => 'primary', 'position' => 'right', 'params' => ['id' => 'id']])
    ->nowrap(true)->mobile('card')->paginate(5);

$header = static fn (string $id): TableHeader => TableHeader::make($id)
    ->search('q', '', 'Customer, number, amount…')
    ->filter('<select class="gk-filter" aria-label="Status"><option>All Status</option></select>')
    ->filter('<select class="gk-filter" aria-label="Kind"><option>All kinds</option></select>')
    ->reset('/x');
// No shape on purpose: the Panel hands in plain buttons, and the toolbar rounds them.
$main = Button::render('New invoice', ['href' => '/faktura/invoices/new', 'icon' => 'add']);
$side = Button::render('Import', ['icon' => 'upload', 'variant' => 'outlined', 'color' => 'neutral']);

$cases = [
    'demo'        => ['The demo table: Import beside "New Article" (a link)', fn () => $list('demo')->toolbarButton('Import', ['icon' => 'upload'])->newButton('New Article', ['icon' => 'add', 'href' => '#'])],
    'alt'         => ['The same table the old way: newButton opens a modal, no side button', fn () => $list('alt')->modal('m-new', 'New', 'x.php')->newButton('New Article', ['icon' => 'add', 'modal' => 'm-new'])],
    'nur-neben'   => ['Side buttons only, no main button', fn () => $list('nur')->toolbarButton('Import', ['icon' => 'upload'])->toolbarButton('Send all', ['icon' => 'send', 'id' => 'send-all'])],
    'alles'       => ['CSV, column menu, density and the new buttons together', fn () => $list('alles')->exportCsv('a.csv')->columnToggle()->densityToggle()->toolbarButton('Import', ['icon' => 'upload'])->toolbarButton('Bulk send', ['icon' => 'send'])->newButton('New Article', ['href' => '/x'])],
    'lang'        => ['Long labels', fn () => $list('lang')->toolbarButton('Import from the bank statement of the year', ['icon' => 'upload'])->newButton('New recurring invoice for a customer', ['href' => '/x'])],
    'kopf-neu'    => ['TableHeader with action(): a side button and the main button, reset beside the filters', fn () => $header('kn')->action($side)->action($main)],
    'kopf-alt'    => ['TableHeader as before: no action', fn () => $header('ka')],
    'kopf-ohne-reset' => ['TableHeader with action() and no reset', fn () => TableHeader::make('kr')->search('q', '', 'Customer, number, amount…')->filter('<select class="gk-filter" aria-label="Status"><option>All Status</option></select>')->action($main)],
];

$out = '';
foreach ($cases as $id => [$title, $make]) {
    ob_start();
    $obj = $make();
    if ($obj instanceof TableHeader) {
        $obj->render();
        $card = ob_get_clean();
        $card = '<div class="gk-table-wrap" id="c-' . $id . '">' . $card . '<table class="gk-table"><thead><tr><th>Number</th><th>Customer</th><th>Amount</th></tr></thead><tbody><tr><td>RE-1</td><td>Mustermann GmbH</td><td>1.450,00</td></tr></tbody></table></div>';
    } else {
        $obj->render();
        $card = ob_get_clean();
        $card = '<div id="c-' . $id . '">' . $card . '</div>';
    }
    $out .= '<section class="case"><h3>' . htmlspecialchars($title) . '</h3>' . $card . '</section>';
}

echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
   . '<meta name="viewport" content="width=device-width,initial-scale=1">'
   . '<style>' . file_get_contents($root . '/css/gridkit.css') . '</style>'
   . '<style>body{background:var(--gk-bg);color:var(--gk-on-surface);margin:0;padding:12px;font-family:var(--gk-font)}h3{font-size:13px;margin:18px 0 6px}'
   . '.case{margin-inline:auto;max-width:calc(100vw - 292px)}@media (max-width:768px){.case{max-width:none}}</style>'
   . '</head><body class="gk-root">' . $out
   . '<script>' . file_get_contents($root . '/js/gridkit.js') . '</script></body></html>';
