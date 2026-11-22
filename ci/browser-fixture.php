<?php
/**
 * The page ci/browser.js drives. Prints one self-contained HTML document:
 * stylesheet and script inlined, so it loads from file:// with no server.
 *
 *     php ci/browser-fixture.php > /tmp/fixture.html
 *
 * Real component markup on purpose — the point of the browser run is the seam
 * between what PHP writes and what the script does with it.
 */

declare(strict_types=1);

require __DIR__ . '/../autoload.php';

use GridKit\{Form, Header, Lang, Select, Sidebar, StatCards, Table};

Lang::set('en');

$options = [];
foreach (range(1, 8) as $i) $options["v$i"] = "Option $i";

ob_start();
(new Form('f'))->action('/save')
    ->field('customer', 'Customer', 'ajaxselect', ['url' => '/search'])
    ->field('kind', 'Kind', 'select', ['options' => $options, 'searchable' => true])
    ->field('tags', 'Tags', 'multiselect', ['options' => $options])
    ->field('farbe', 'Colour', 'color')
    ->submit('Save')
    ->render();
$form = ob_get_clean();

ob_start();
(new Table('prices'))
    ->setData([
        // Descending by price on purpose: a sort that really happens changes the order.
        // The slug carries an apostrophe (which used to break out of the
        // single-quoted data-gk-params), a space (rawurlencode writes %20 where
        // urlencode writes +) and the five characters the two encoders disagree on.
        ['id' => 1, 'name' => 'Anvil',  'price' => 99.0, 'qty' => 2, 'state' => 'active',      'share' => null,  'slug' => "a!b'c(d) e*f", 'leer' => '', 'flag' => false],
        ['id' => 2, 'name' => 'Widget', 'price' => 12.5, 'qty' => 7, 'state' => 'sonderfall', 'share' => 12.5, 'slug' => 'plain', 'leer' => '', 'flag' => true],
        // A label value that is markup: it must arrive as text, not as markup.
        ['id' => 3, 'name' => 'Clamp',  'price' => 5.0,  'qty' => 1, 'state' => '<b>kaputt</b>', 'share' => 0.5, 'slug' => 'clamp', 'leer' => '', 'flag' => 'ja'],
    ])
    ->caption('Price list')
    ->nowrap()
    ->loadTime(38)
    ->footer(['Total', ['text' => '111,50 €', 'align' => 'right', 'bold' => true]])
    ->selectable()
    // A linked value with a second line: both used to be hand-built HTML strings
    // in 62 places across the SSI Panel, each with its own escaping.
    // Das & in der Vorlage wird NICHT kodiert (nur die Platzhalterwerte) — es muss
    // also als &amp; im Attribut stehen, sonst liest der Browser eine Entität.
    ->column('name',  'Product', ['sortable' => true, 'href' => '/p/{slug}?a=1&b=2', 'sub' => 'state'])
    ->column('price', 'Price',   ['format' => 'currency', 'sortable' => true])

    // A status column: 'active' is green from the shared table, 'sonderfall'
    // gets its colour and its text from the column's own labels.
    // A column whose target carries a disguised scheme: no link may come out of
    // it, on either side.
    ->column('qty', 'Qty', ['format' => 'number', 'hideOnMobile' => true, 'muted' => true, 'href' => "java\tscript:x{id}"])
    // Leerer Wert: kein Link. Wahrheitswert: (string) false ist "" — auch kein Link.
    ->column('leer', 'Leer', ['href' => '/x/{id}'])
    ->column('flag', 'Flag', ['href' => '/f/{id}', 'sub' => 'flag'])
    ->column('state', 'State', ['align' => 'center', 'format' => 'label',
        'labels' => ['sonderfall' => ['color' => 'blue', 'text' => 'Sonderfall']]])
    ->column('share', 'Share',   ['format' => 'percent', 'decimals' => 1])   // 12.5 and nothing — as the server writes them
    // A row button that is a real link, with the five characters where PHP and
    // JavaScript encode differently, plus one with a question before it.
    ->button('open', ['icon' => 'visibility', 'href' => '/artikel/{slug}'])
    ->button('go', ['icon' => 'edit', 'href' => '/x/{id}', 'confirm' => 'Sure?'])
    // A template carrying a foreign scheme: both renderers must refuse it and
    // fall back to a plain button, before and after a client-side rebuild.
    ->button('evil', ['icon' => 'delete', 'href' => "java\tscript:alert({id})"])
    // Text and colour: the client used to shrink labelled buttons and grey out
    // a 'color' it never read. Both only show on a button like this one.
    ->button('note', ['text' => 'Note', 'color' => 'danger', 'href' => '/note/{id}'])
    // A fragment target: following it really happens, and the test page stays.
    ->button('jump', ['icon' => 'arrow_forward', 'href' => '#ziel-{id}', 'confirm' => 'Jump?'])
    ->render();
$table = ob_get_clean();

// A table with loadTime() and no footer cells: the meta cell on its own, in seconds.
ob_start();
(new Table('timed'))
    ->setData([['id' => 1, 'n' => 'b'], ['id' => 2, 'n' => 'a']])
    ->loadTime(1234)
    ->column('n', 'Name', ['sortable' => true])
    ->render();
$timed = ob_get_clean();

// Rows that open a side sheet (1.91.0). A second linked cell and a row button
// sit in the same row: a click on either must stay theirs. Selectable, so the
// checkbox column is there too. Descending by name, so a sort reorders.
ob_start();
(new Table('people'))
    ->setData([
        ['id' => 7, 'name' => 'Zoe Adams',   'mail' => 'zoe@example.com',   'plan' => 'Pro',  'site' => 'zoe'],
        ['id' => 8, 'name' => "Mia O'Brien", 'mail' => 'mia@example.com',   'plan' => 'Free', 'site' => 'mia'],
        // Nothing to name the control with: this row must stay a plain row.
        ['id' => 9, 'name' => '',            'mail' => 'nobody@example.com', 'plan' => 'Free', 'site' => 'x'],
    ])
    ->selectable()
    ->rowLink(['sheet' => 'person-sheet'])
    ->column('name', 'Name', ['sortable' => true, 'sub' => 'mail'])
    ->column('plan', 'Plan')
    ->column('site', 'Site', ['href' => '#site-{site}'])
    ->button('note', ['icon' => 'edit'])
    ->render();
$people = ob_get_clean();

// Rows that are links. Fragment targets, so following one keeps the test page.
ob_start();
(new Table('pages'))
    ->setData([
        ['id' => 1, 'title' => 'Beta',  'slug' => "b e'ta"],
        ['id' => 2, 'title' => 'Alpha', 'slug' => 'alpha'],
    ])
    ->rowLink('#page-{slug}')
    ->column('title', 'Title', ['sortable' => true])
    ->column('slug', 'Slug')
    ->render();
$pages = ob_get_clean();

// Buttons on the left: until 1.110.1 the header wrote the cell over them at its end, in PHP and in
// the client rebuild, so every heading stood one column before its cells.
ob_start();
(new Table('lefty'))
    ->setData([
        ['id' => 1, 'name' => 'Beta',  'city' => 'Graz'],
        ['id' => 2, 'name' => 'Alpha', 'city' => 'Linz'],
    ])
    ->selectable()
    ->column('name', 'Name', ['sortable' => true])
    ->column('city', 'City')
    ->button('view', ['icon' => 'visibility', 'position' => 'left', 'params' => ['id' => 'id']])
    ->button('edit', ['icon' => 'edit', 'params' => ['id' => 'id']])
    ->toolbar(false)
    ->render();
$lefty = ob_get_clean();

// The side sheet the people table opens: written the way the skill teaches,
// with no role and no name on the close button — GK.sheet fills both in.
$personSheet = '<div class="gk-sheet" id="person-sheet" hidden>'
   . '<div class="gk-sheet-header"><h2 class="gk-sheet-title">Person</h2>'
   . '<button type="button" class="gk-sheet-close">&times;</button></div>'
   . '<div class="gk-sheet-body"><label for="plan-pick">Plan</label>'
   . '<select id="plan-pick"><option>Free</option><option>Pro</option></select>'
   . '<button type="button" id="sheet-ask">Delete account</button></div>'
   . '<div class="gk-sheet-footer"><button type="button" id="sheet-last">Done</button></div>'
   . '</div>';

// A searchable select on its own, for the navigation case in ci/browser.js.
if (isset($argv[1]) && $argv[1] === '--select') {
    echo Select::searchable('country', $options);
    exit;
}

$root = dirname(__DIR__);
$head = '<head><meta charset="utf-8">'
   // Ohne diese Zeile rechnet der Browser mit 980 px Breite, und keine
   // Media-Query für Telefone greift — eine mobile Prüfung wäre wertlos.
   . '<meta name="viewport" content="width=device-width, initial-scale=1">'
   . '<title>GridKit browser fixture</title>'
   . '<style>' . file_get_contents($root . '/css/gridkit.css') . '</style></head>';
$script = '<script>' . file_get_contents($root . '/js/gridkit.js') . '</script>';

// An announcement after a save (1.93.0): the region as the skill writes it, in a
// flex column with a gap, between two lines — an empty region must add neither a
// box nor a gap. Beside it, the two ways a page gets it wrong: one written
// `hidden`, one with no role at all, and one with a line break between its
// tags, which `:empty` does not match. ci/browser.js reads the accessibility
// tree over the browser's protocol.
if (isset($argv[1]) && $argv[1] === '--announce') {
    echo '<!DOCTYPE html><html lang="en">' . $head . '<body class="gk-root">'
       . '<div class="gk-flex gk-flex-col gk-gap-xl" id="column">'
       . '<p id="above">Above</p>'
       . '<div class="gk-message gk-message-compact gk-announce" id="region" role="status" aria-live="polite" aria-atomic="true"></div>'
       . '<p id="below">Below</p>'
       . '</div>'
       . '<div class="gk-message gk-announce" id="hidden-region" role="status" aria-live="polite" hidden></div>'
       . '<div class="gk-message gk-announce" id="bare-region"></div>'
       // As a PHP template writes it: the closing tag on its own line.
       . "<div class=\"gk-message gk-message-compact gk-announce\" id=\"spaced-region\" role=\"status\" aria-live=\"polite\" aria-atomic=\"true\">\n    </div>"
       . '<div class="gk-message" id="plain-message"></div>'
       . $script . '</body></html>';
    exit;
}

// The image picker (1.94.0), driven by ci/browser-picker.js: four pickers of one,
// three, twelve and thirty images, a plain gallery beside them (its viewer must
// not change), a button before and one after (where the focus goes). Pictures
// are SVG data URIs — no files, no server — one colour and one number each, a
// portrait one among them (a tile crops it to 16:9), a long title, a tile with
// no large version, a disabled one, an origin chip, an action.
if (isset($argv[1]) && $argv[1] === '--picker') {
    $svg = static function (int $w, int $h, int $i): string {
        $hue = ($i * 47) % 360;
        $s = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
           . '<rect width="100%" height="100%" fill="hsl(' . $hue . ',55%,45%)"/>'
           . '<circle cx="' . intdiv($w, 2) . '" cy="' . intdiv($h, 2) . '" r="' . intdiv(min($w, $h), 4) . '" fill="hsl(' . $hue . ',60%,75%)"/>'
           . '<text x="50%" y="50%" font-size="' . intdiv(min($w, $h), 5) . '" text-anchor="middle" dominant-baseline="central" fill="#111">' . $i . '</text></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($s);
    };
    $items = static function (int $n, int $checked = -1) use ($svg): array {
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $t = ['value' => "img-$i.webp", 'title' => "Image $i", 'thumb' => $svg(320, 180, $i), 'full' => $svg(1600, 900, $i),
                  'meta' => $i % 4 === 0 ? 'AI generated' : 'Own image', 'checked' => $i === $checked];
            if ($i % 4 === 0) { $t['badge'] = 'AI'; }
            if ($i % 3 === 0) { $t['actions'] = [['name' => 'remove', 'label' => 'Remove']]; }
            if ($i === 2) { $t['title'] = 'A very long title that does not fit on one line of a small tile, however wide the screen is'; }
            if ($i === 5) { $t['thumb'] = $svg(180, 320, $i); $t['full'] = $svg(900, 1600, $i); }
            if ($i === 6) { unset($t['thumb'], $t['full']); $t['note'] = 'No preview'; }
            if ($i === 7) { $t['disabled'] = true; $t['note'] = 'Not released yet'; }
            if ($i === 9 && $n === 30) { $t['actions'] = [['name' => 'remove', 'label' => 'Remove', 'locked' => 'Locked: still used on the page "Home"']]; }   // 1.133.0
            $out[] = $t;
        }
        return $out;
    };
    $gal = '<div class="gk-gallery gk-gallery-sm" id="gal">'
         . '<div class="gk-gallery-item" data-lightbox="' . $svg(800, 600, 90) . '" data-caption="Plain one"><img src="' . $svg(200, 200, 90) . '" alt="Plain one"></div>'
         . '<div class="gk-gallery-item" data-lightbox="' . $svg(800, 600, 91) . '" data-caption="Plain two"><img src="' . $svg(200, 200, 91) . '" alt="Plain two"></div></div>';
    echo '<!DOCTYPE html><html lang="en">' . $head . '<body class="gk-root">' . Lang::jsConfig()
       // 850 px: about the width of the content column of an admin page — wide enough for
       // five tiles a row, so twelve images are three rows and fold, thirty are six.
       . '<style>body{background:var(--gk-surface);color:var(--gk-on-surface)}#page{max-width:850px;margin:0 auto;padding:16px}</style>'
       . '<main id="page">'
       . '<button type="button" id="before">Before</button>'
       . '<section id="s1"><h2 id="h1">One image</h2>' . \GridKit\ImagePicker::html($items(1), ['name' => 'one', 'id' => 'p1', 'label' => 'One image']) . '</section>'
       . '<section id="s3"><h2>Three images</h2>' . \GridKit\ImagePicker::html($items(3, 2), ['name' => 'three', 'id' => 'p3', 'label' => 'Three images']) . '</section>'
       . '<section id="s12"><h2>Twelve images</h2><button type="button" id="b12">Before twelve</button><form id="f12">' . \GridKit\ImagePicker::html($items(12, 1), ['name' => 'twelve', 'id' => 'p12', 'label' => 'Twelve images']) . '</form><button type="button" id="a12">After twelve</button></section>'
       . '<section id="s30"><h2>Thirty images</h2>' . \GridKit\ImagePicker::html($items(30, 21), ['name' => 'thirty', 'id' => 'p30', 'label' => 'Thirty images',
             'labels' => ['more' => 'Show all {n} images', 'less' => 'Show fewer images']]) . '</section>'
       . '<section id="sg"><h2>A plain gallery</h2>' . $gal . '</section>'
       . '<button type="button" id="after">After</button>'
       . '</main>' . $script . '</body></html>';
    exit;
}

// The timeline and the portrait video frame (1.96.0), driven by ci/browser-timeline-video.js:
// a timeline with one step in each of the five states (chips, a detail, an error, the running
// step marked as current), a second one whose words are long addresses, and a column of frames —
// a video, a picture, a landscape picture, the safe zones, a busy state, a failed one with a long
// reason. The video is the demo's own 3 s file; pictures are SVG data URIs. A link in a detail and
// a button before and after are for the keyboard.
if (isset($argv[1]) && $argv[1] === '--timeline-video') {
    $svg = static function (int $w, int $h, int $i): string {
        $hue = ($i * 47) % 360;
        $s = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
           . '<rect width="100%" height="100%" fill="hsl(' . $hue . ',55%,45%)"/>'
           . '<circle cx="' . intdiv($w, 2) . '" cy="' . intdiv($h, 2) . '" r="' . intdiv(min($w, $h), 4) . '" fill="hsl(' . $hue . ',60%,75%)"/></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($s);
    };
    $step = static function (string $id, string $state, string $title, string $word, string $inner = '', string $time = '', string $extra = ''): string {
        return '<li class="gk-timeline-step gk-timeline-' . $state . '" id="' . $id . '"' . $extra . '>'
             . '<span class="gk-timeline-marker" aria-hidden="true"></span>'
             . '<div class="gk-timeline-body"><div class="gk-timeline-head">'
             . '<span class="gk-timeline-title">' . $title . '</span><span class="gk-timeline-state">' . $word . '</span>'
             . ($time !== '' ? '<span class="gk-timeline-time">' . $time . '</span>' : '')
             . '</div>' . $inner . '</div></li>';
    };
    $chips = static fn (string ...$c): string => '<div class="gk-timeline-chips">'
           . implode('', array_map(static fn (string $t): string => '<span class="gk-label gk-label-gray">' . $t . '</span>', $c)) . '</div>';
    $long = 'https://example.org/an/address/that/is/much/longer/than/the/column/it/is/in/and/has/no/space/anywhere/in/it/at/all';
    $media = 'file://' . $root . '/demo/media/sample-portrait.webm';
    $frame = static fn (string $id, string $class, string $inner, string $caption): string =>
        '<figure class="gk-video-frame' . ($class !== '' ? ' ' . $class : '') . '" id="' . $id . '"><div class="gk-video-frame-media">' . $inner . '</div>'
      . '<figcaption class="gk-video-frame-caption">' . $caption . '</figcaption></figure>';
    $video = '<video controls playsinline preload="metadata" aria-label="Sample" src="' . $media . '"></video>';
    echo '<!DOCTYPE html><html lang="en">' . $head . '<body class="gk-root">' . Lang::jsConfig()
       . '<style>body{background:var(--gk-surface);color:var(--gk-on-surface);margin:0}#page{max-width:960px;margin:0 auto;padding:16px}</style>'
       . '<main id="page">'
       . '<button type="button" id="before">Before</button>'
       . '<section id="tl-box"><ol class="gk-timeline" role="list" aria-label="Steps" id="tl">'
       . $step('s-ok', 'ok', 'Write the script', 'Done', $chips('Claude', '$0.03') . '<p class="gk-timeline-detail">Three scenes, 38 words.</p>',
               '<time datetime="2026-10-17T09:12:03">09:12:03</time> · 4.2 s')
       . $step('s-failed', 'failed', 'Make the pictures', 'Failed', $chips('Image service') . '<p class="gk-timeline-error">The image service did not answer after 3 tries.</p>',
               '<time datetime="2026-10-17T09:12:08">09:12:08</time> · 31 s')
       . $step('s-running', 'running', 'Assemble the video', 'Running', '<p class="gk-timeline-detail">Scene 2 of 3.</p>',
               '<time datetime="2026-10-17T09:12:40">09:12:40</time> · 8 s so far', ' aria-current="step"')
       . $step('s-waiting', 'waiting', 'Check the safe zones', 'Waiting')
       . $step('s-skipped', 'skipped', 'Upload', 'Skipped', '<p class="gk-timeline-detail">Needs an approved video.</p>')
       . '</ol></section>'
       . '<section id="tl-long-box"><ol class="gk-timeline" role="list" aria-label="Long words" id="tl-long">'
       . $step('l-title', 'failed', $long, 'Failed',
               $chips('A provider with a very long name that cannot fit on one line of a phone', str_replace('/', '', $long), '$0.0312')
             . '<p class="gk-timeline-detail">See <a href="#log" id="l-link">the log</a> or ' . $long . '</p>'
             . '<p class="gk-timeline-error">' . $long . $long . '</p>',
               '<time datetime="2026-10-17T09:12:03">09:12:03</time> · 4.2 s')
       . $step('l-last', 'ok', 'Last', 'Done')
       . '</ol></section>'
       // Something wide that cannot break (a table, a pre): it may overflow its own box — here clipped by the section, so the page
       // does not scroll — but it must not widen the column of the step.
       . '<section id="tl-wide-box" style="overflow-x:hidden"><ol class="gk-timeline" role="list" aria-label="A wide result">'
       . $step('l-wide', 'ok', 'A step with a long result that stays in its column', 'Done',
               '<p class="gk-timeline-detail"><span style="display:inline-block;width:900px">wide, unbreakable</span></p>', '<time datetime="2026-10-17T09:12:03">09:12:03</time> · 4.2 s')
       . '</ol></section>'
       . '<div id="vf-box"><div id="vf-row">'
       . $frame('vf-video', '', $video, 'Version 2 · 3 s')
       . $frame('vf-safe', 'gk-video-frame-safe', $video, 'Safe zones')
       . $frame('vf-img', '', '<img src="' . $svg(540, 960, 3) . '" alt="Portrait picture">', 'A portrait picture')
       . $frame('vf-wide', '', '<img src="' . $svg(1600, 900, 5) . '" alt="Landscape picture">', 'A landscape picture ' . $long)
       . $frame('vf-busy', 'gk-video-frame-busy', '<div class="gk-empty" role="status"><div class="gk-empty-inner"><span class="material-icons gk-empty-icon" aria-hidden="true">movie</span>'
             . '<div class="gk-empty-title">Video is being made</div><div class="gk-empty-hint">This takes a minute or two.</div></div></div>', 'Version 3')
       . $frame('vf-error', 'gk-video-frame-error', '<div class="gk-empty"><div class="gk-empty-inner"><span class="material-icons gk-empty-icon" aria-hidden="true">error</span>'
             . '<div class="gk-empty-title">No video</div><div class="gk-empty-hint">' . $long . $long . '</div></div></div>', 'Version 3 failed')
       . '</div></div>'
       // 1.131.0: the landscape variant — a portrait file and a portrait picture in it (the box does not grow), a landscape picture, the two states.
       . '<div id="vq-box">'
       . $frame('vq-video', 'gk-video-frame-landscape', $video, 'A portrait file in a 16:9 frame')
       . $frame('vq-img', 'gk-video-frame-landscape', '<img src="' . $svg(1600, 900, 5) . '" alt="Landscape picture">', 'A landscape picture')
       . $frame('vq-hoch', 'gk-video-frame-landscape', '<img src="' . $svg(540, 960, 3) . '" alt="Portrait picture">', 'A portrait picture')
       . $frame('vq-busy', 'gk-video-frame-landscape gk-video-frame-busy', '<div class="gk-empty" role="status"><div class="gk-empty-inner"><span class="material-icons gk-empty-icon" aria-hidden="true">movie</span>'
             . '<div class="gk-empty-title">Video is being made</div><div class="gk-empty-hint">This takes a minute or two.</div></div></div>', 'Version 3')
       . $frame('vq-error', 'gk-video-frame-landscape gk-video-frame-error', '<div class="gk-empty"><div class="gk-empty-inner"><span class="material-icons gk-empty-icon" aria-hidden="true">error</span>'
             . '<div class="gk-empty-title">No video</div><div class="gk-empty-hint">' . $long . $long . '</div></div></div>', 'Version 3 failed')
       . '</div>'
       . '<button type="button" id="after">After</button>'
       . '</main>' . $script . '</body></html>';
    exit;
}

// The sortable container (1.97.0): a list of four with an address and a token, a grid of six cards
// (three columns on a wide window, one on a phone, a link in each, one entry named by data-gk-sort-titel), a container with no address,
// one with its own header name, one entry alone, a long list for the scroll at the window's edge and an
// empty slot the test fills later. js/sortierbar.js is inline, as a page of its own would load it.
// ci/browser-sortierbar.js serves this page over http, because a save needs an address.
if (isset($argv[1]) && $argv[1] === '--sortierbar') {
    $sort = '<script>' . file_get_contents($root . '/js/sortierbar.js') . '</script>';
    $entry = static fn (string $tag, string $id, string $title, string $text, string $attr = ''): string =>
        '<' . $tag . ' data-gk-sort-id="' . $id . '"' . $attr . '><h3>' . $title . '</h3><p>' . $text . '</p></' . $tag . '>';
    $rows = '';
    foreach (['10' => 'Alpha', '20' => 'Bravo', '30' => 'Charlie', '40' => 'Delta'] as $id => $t) {
        $rows .= $entry('li', (string) $id, $t, 'The row of ' . $t);
    }
    $cards = '';
    foreach (['a' => 'survivaltraining.at', 'b' => 'manifestor-akademie.net', 'c' => 'paneon.ssi.at', 'd' => 'deike.at', 'e' => 'lohr.example', 'f' => 'a-very-long-name-of-a-website-that-has-no-space-anywhere-in-it.example'] as $id => $t) {
        $cards .= '<div data-gk-sort-id="' . $id . '"' . ($id === 'd' ? ' data-gk-sort-titel="Deike Pfeil"' : '') . '><h3>' . $t . '</h3>'
                . '<p>Online · <a href="#open-' . $id . '" id="open-' . $id . '">Open</a></p></div>';
    }
    $long = '';
    for ($i = 1; $i <= 25; $i++) {
        $long .= $entry('li', 'n' . $i, 'Row ' . $i, 'A long list, so that the page scrolls');
    }
    echo '<!DOCTYPE html><html lang="en">' . $head . '<body class="gk-root">' . Lang::jsConfig()
       . '<style>body{background:var(--gk-surface);color:var(--gk-on-surface);margin:0}#page{max-width:960px;margin:0 auto;padding:16px}'
       . 'ul{list-style:none;margin:0 0 24px;padding:0}[data-gk-sort-id]{padding:16px 64px 16px 16px;border:1px solid var(--gk-outline-variant);'
       . 'border-radius:var(--gk-radius);background:var(--gk-surface-container);margin:0 0 8px}'
       . '#raster{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;margin-bottom:24px}#raster [data-gk-sort-id]{margin:0;overflow-wrap:anywhere}'
       . 'h3{margin:0 0 4px;font-size:15px}p{margin:0;font-size:13px;color:var(--gk-on-surface-variant)}h2{font-size:16px;margin:24px 0 8px}</style>'
       . '<main id="page">'
       . '<h2>List with an address</h2>'
       . '<ul id="liste" data-gk-sortierbar data-gk-sortierbar-url="/api/liste" data-gk-sortierbar-csrf="tok123">' . $rows . '</ul>'
       . '<h2>Grid of cards, saved</h2>'
       . '<div id="raster" data-gk-sortierbar data-gk-sortierbar-url="/api/raster" data-gk-sortierbar-csrf="tok456">' . $cards . '</div>'
       . '<h2>No address, only the event</h2>'
       . '<ul id="ohne" data-gk-sortierbar>' . $entry('li', 'x', 'Xray', 'one') . $entry('li', 'y', 'Yankee', 'two') . $entry('li', 'z', 'Zulu', 'three') . '</ul>'
       . '<h2>Its own header name</h2>'
       . '<ul id="eigener" data-gk-sortierbar data-gk-sortierbar-url="/api/eigener" data-gk-sortierbar-csrf="abc" data-gk-sortierbar-csrf-header="X-My-Token">'
       . $entry('li', 'p', 'Papa', 'one') . $entry('li', 'q', 'Quebec', 'two') . '</ul>'
       . '<h2>One entry alone</h2>'
       . '<ul id="einzel" data-gk-sortierbar>' . $entry('li', 'solo', 'Solo', 'nothing to reorder') . '</ul>'
       . '<div id="slot"></div>'
       . '<h2>A long list</h2>'
       . '<ul id="lang" data-gk-sortierbar data-gk-sortierbar-url="/api/lang" data-gk-sortierbar-csrf="tok789">' . $long . '</ul>'
       . '</main>' . $sort . '</body></html>';
    exit;
}

// An application page: GridKit's own fixed header with its user menu, the list
// below it and the sheet the list opens. On a wide screen the sheet docks
// beside the list — and the header's menu, which opens over the sheet's top
// corner, has to stay on top of it. ci/browser.js switches the layout and the
// header variant on this one page.
if (isset($argv[1]) && $argv[1] === '--header') {
    echo '<!DOCTYPE html><html lang="en" data-gk-layout="header-first">' . $head . '<body class="gk-root">'
       . Lang::jsConfig()
       . (new Header())->title('People')->fixed()->user('Demo User', ['role' => 'Admin', 'menu' => [
             ['label' => 'Profile', 'href' => '#profile', 'icon' => 'person'],
             ['label' => 'Settings', 'href' => '#settings', 'icon' => 'settings'],
             'divider',
             ['label' => 'Sign out', 'href' => '#sign-out', 'icon' => 'logout'],
         ]])->render()
       . '<main class="gk-body-with-header">' . $people . '</main>'
       . $personSheet
       . $script . '</body></html>';
    exit;
}

// An admin page without a stylesheet of its own (1.92.0): GridKit's sidebar
// and header, the content area, a list whose columns give way, a who cell, the
// sheet with a line under its title, and the small parts. Names are made up.
// ci/browser.js resizes #list-box and #who-box to measure the list by its own
// width, and switches the viewport, the colour mode and reduced motion.
if (isset($argv[1]) && $argv[1] === '--admin') {
    ob_start();
    (new Sidebar('adm'))->brand('Admin', 'dashboard')
        ->group('Manage')
        ->item('Users', '#users', 'people', ['active' => true])
        ->item('Modules', '#modules', 'extension')
        ->render();
    $sidebar = ob_get_clean();

    // Header::title() writes the <h1> only; the line beside it is markup.
    $header = str_replace('<h1>Users</h1>',
        '<h1>Users</h1><span class="gk-header-meta" id="head-meta">5 users · 2 never signed in · 1 locked · 3 invited this week, none of them back yet</span>',
        (new Header())->title('Users')->fixed()->sidebarToggle(true)
            // An action beside the user menu: on a phone the actions row scrolls
            // sideways, and a menu inside it would be cut off (1.92.0, measured).
            ->action('<button type="button" class="gk-btn gk-btn-primary gk-btn-touch" id="head-action" aria-label="New user">+</button>')
            ->user('Demo Admin', ['theme_switcher' => false, 'menu' => [['label' => 'Sign out', 'href' => '#out']]])->render());

    ob_start();
    (new Table('members'))
        ->setData([
            ['id' => 1, 'name' => 'Jana Novak',  'email' => 'jana.novak@example.org',  'state' => '3 failing', 'plan' => 'Pro',  'seen' => 'today 08:12', 'usage' => '12.40 EUR'],
            ['id' => 2, 'name' => 'Tom Weber',   'email' => 'tom.weber@example.org',   'state' => 'fine',      'plan' => 'Free', 'seen' => 'yesterday',   'usage' => '0.80 EUR'],
            ['id' => 3, 'name' => 'Ada Lindqvist', 'email' => 'ada.lindqvist@example.org', 'state' => 'fine',  'plan' => 'Team', 'seen' => 'never',       'usage' => '0.00 EUR'],
        ])
        ->caption('Members')
        ->size('list')
        ->rowLink(['sheet' => 'member-sheet'])
        ->column('name',  'User',      ['sub' => 'email'])
        ->column('state', 'State',     ['priority' => 2])
        ->column('plan',  'Plan',      ['priority' => 3])
        ->column('seen',  'Last seen', ['priority' => 4])
        ->column('usage', 'Usage',     ['priority' => 5])
        ->toolbar(false)
        ->render();
    $list = ob_get_clean();

    ob_start();
    (new Form('parts'))
        ->field('login', 'Sign-in allowed', 'toggle', ['hint' => 'Takes effect at once.', 'value' => 1])
        ->field('next', 'What now?', 'choice', ['options' => [
            'fix'   => 'Fix it now',
            'later' => ['title' => 'Later', 'hint' => 'Stays on the list until next week.'],
        ]])
        ->render();
    (new StatCards('figures'))->compact()
        ->card('failing', 3, ['color' => 'danger'])
        ->card('open', 12, ['sub' => 'for 3 days'])
        ->render();
    $parts = ob_get_clean();

    echo '<!DOCTYPE html><html lang="en" data-gk-layout="header-first">' . $head . '<body class="gk-root">'
       . Lang::jsConfig()
       . $sidebar
       . '<div class="gk-with-sidebar">' . $header
       . '<main class="gk-main" id="main">'
       . '<div id="list-box">' . $list . '</div>'
       // A who cell whose name and label do not fit side by side at 420px.
       . '<div id="who-box"><div class="gk-table-wrap gk-table-list"><table class="gk-table">'
       . '<thead><tr><th scope="col">User</th><th scope="col" class="gk-col-p2">Plan</th></tr></thead><tbody>'
       . '<tr><td><div class="gk-cell-who">'
       . '<span class="gk-avatar gk-avatar-sm gk-avatar-initials gk-avatar-tone-3" id="tone3" aria-hidden="true">MB</span>'
       . '<div class="gk-cell-who-text"><span id="who-name">Maximilian Bergmann-Hollerbach</span>'
       . '<span class="gk-label gk-label-gray" id="who-label">locked</span>'
       . '<span class="gk-cell-sub gk-cell-sub-wrap" id="who-mail">maximilian.bergmann-hollerbach@example.org</span>'
       . '</div></div></td><td class="gk-col-p2">Pro</td></tr></tbody></table></div></div>'
       . '<section id="parts-box">' . $parts
       . '<div class="gk-stat-tiles"><button type="button" class="gk-stat-tile" id="tile-btn">'
       . '<span class="gk-stat-tile-value">7</span><span class="gk-stat-tile-label">open</span></button></div>'
       // A definition list: the word comes first in the markup, the figure still on top.
       . '<dl class="gk-stat-tiles" id="tiles-dl"><div class="gk-stat-tile"><dt class="gk-stat-tile-label" id="dl-word">open</dt>'
       . '<dd class="gk-stat-tile-value" id="dl-figure">12</dd></div></dl>'
       . '<div class="gk-field-static" id="static"><span class="gk-field-static-label">Plan</span>'
       . '<span class="gk-field-static-value">everything</span><span class="gk-field-hint">The superuser always has everything.</span></div>'
       . '<div class="gk-message gk-message-warning" id="msg"><span>2 runs are stuck.</span>'
       . '<div class="gk-message-actions"><button type="button" class="gk-btn gk-btn-outlined gk-btn-warning gk-btn-touch" id="msg-btn">Check now</button></div></div>'
       // The same blocks with the hidden attribute: every one has a display of its own.
       . '<div class="gk-message gk-message-error" id="msg-hidden" hidden>Hidden message</div>'
       . '<div class="gk-stat-tiles" id="tiles-hidden" hidden><div class="gk-stat-tile">1</div></div>'
       . '<div class="gk-setting" id="setting-hidden" hidden>x</div>'
       // Shown the old way: an inline display and the attribute left on. It stood
       // on the page before 1.92.0 and still does — the guard only adds.
       . '<div class="gk-message gk-message-info" id="msg-inline" hidden style="display:block">Shown by a script</div>'
       // 1.95.0, the small message: a tone each with the message of the same tone beside it (the colours
       // must be the same), a long address, a margin utility, an empty announcement, the compact one it
       // is not, and the one without a tone.
       . '<div id="sm-box">'
       . implode('', array_map(static fn (string $t): string =>
            '<div class="gk-message gk-message-' . $t . ' gk-message-sm" id="sm-' . $t . '"><span class="material-icons" aria-hidden="true">info</span>'
            . '<div class="gk-message-content"><div class="gk-message-header">Title</div>Text of the ' . $t . ' message.</div></div>'
            . '<div class="gk-message gk-message-' . $t . '" id="ref-' . $t . '"><span class="material-icons" aria-hidden="true">info</span>'
            . '<div class="gk-message-content"><div class="gk-message-header">Title</div>Text of the ' . $t . ' message.</div></div>',
            ['info', 'success', 'warning', 'error']))
       . '<div class="gk-message gk-message-warning gk-message-sm" id="sm-long"><span class="material-icons" aria-hidden="true">warning</span>'
       . '<div class="gk-message-content">https://example.org/an/address/that/is/much/longer/than/the/box/it/is/in/and/has/no/space/anywhere/in/it</div></div>'
       . '<div class="gk-message gk-message-info gk-message-sm gk-mb-3" id="sm-mb"><div class="gk-message-content">With a margin utility.</div></div>'
       . '<div class="gk-message gk-message-sm gk-announce" id="sm-empty" role="status" aria-live="polite" aria-atomic="true"></div>'
       . '<div class="gk-message gk-message-info gk-message-compact" id="ref-compact"><div class="gk-message-content">Compact.</div></div>'
       . '<div class="gk-message gk-message-sm" id="sm-neutral"><div class="gk-message-content">No tone.</div></div>'
       . '</div>'
       . '<label class="gk-choice" id="choice-hidden" hidden><input type="radio" name="h"><span class="gk-choice-mark">A</span></label>'
       . '<button type="button" class="gk-btn gk-btn-text gk-btn-icon-only gk-btn-sm gk-btn-touch" id="touch-icon" aria-label="Edit"><span aria-hidden="true">E</span></button>'
       . '<span class="gk-show-mobile" id="only-phone">phone only</span>'
       . '<span class="gk-dot gk-dot-primary gk-dot-pulse" id="dot-pulse" aria-hidden="true"></span> running'
       . '<span class="gk-dot gk-dot-outline" id="dot-ring" aria-hidden="true"></span> never'
       . '<svg width="100" height="10" aria-hidden="true"><rect id="bar1" class="gk-series-fill-1" width="50" height="10"/>'
       . '<rect id="bar2" class="gk-series-stroke-2" fill="none" x="50" width="50" height="10"/></svg>'
       . '<span class="gk-swatch gk-swatch-3" id="sw3" aria-hidden="true"></span> third'
       . '</section>'
       . '</main></div>'
       . '<div class="gk-sheet" id="member-sheet" hidden><div class="gk-sheet-header">'
       . '<h2 class="gk-sheet-title">Jana Novak</h2>'
       . '<p class="gk-sheet-meta" id="sheet-meta"><a href="mailto:jana.novak@example.org">jana.novak@example.org</a> · last seen today</p>'
       . '<button type="button" class="gk-sheet-close">&times;</button></div>'
       . '<div class="gk-sheet-body"><p>Record</p></div></div>'
       // A sheet longer than the screen, its body a column that scrolls: the
       // setting and the choice at the end must keep their content height.
       . '<div class="gk-sheet" id="long-sheet" hidden><div class="gk-sheet-header">'
       . '<h2 class="gk-sheet-title">Tom Weber</h2><button type="button" class="gk-sheet-close">&times;</button></div>'
       . '<div class="gk-sheet-body gk-flex-col gk-gap-xl">'
       . str_repeat('<p class="gk-m-0">A paragraph of the record, long enough to fill a line of the sheet and then some more.</p>', 24)
       . '<label class="gk-choice" id="long-choice"><input type="radio" name="lc"><span class="gk-choice-mark">A</span>'
       . '<span class="gk-choice-text"><span class="gk-choice-title">Keep the account</span>'
       . '<span class="gk-choice-hint">Nothing changes; the row stays on the list, and the plan keeps running as it is.</span></span></label>'
       . '<div class="gk-setting gk-setting-danger" id="long-setting"><div class="gk-setting-text">'
       . '<span class="gk-setting-title">Delete account</span>'
       . '<span class="gk-setting-hint">Removes the account for good. A question comes first, and nothing is deleted without it.</span></div>'
       . '<button type="button" class="gk-btn gk-btn-outlined gk-btn-danger gk-btn-touch gk-setting-control">Delete</button></div>'
       . '</div></div>'
       . $script . '</body></html>';
    exit;
}

echo '<!DOCTYPE html><html lang="en">' . $head . '<body class="gk-root">'
   . Lang::jsConfig()
   . '<button id="menu" data-gk-dropdown aria-expanded="false">Menu<div class="gk-dropdown-menu"><a href="#">x</a></div></button>'
   . $table
   . $timed
   // A modal written by hand, the way many pages do it: no role, a bare &times;.
   . '<div class="gk-modal-overlay" id="static" style="display:none"><div class="gk-modal">'
   . '<div class="gk-modal-header"><h3>Rename</h3><button class="gk-modal-close">&times;</button></div>'
   . '<div class="gk-modal-body">…</div></div></div>'
   // The heading in a header of the page's own making, and a close button that says something.
   . '<div class="gk-modal-overlay" id="static-own" style="display:none"><div class="gk-modal">'
   . '<div class="my-head"><h4>Move</h4><button class="gk-btn gk-modal-close">Cancel</button></div></div></div>'
   // No heading at all: it must stay the neutral div it was.
   . '<div class="gk-modal-overlay" id="static-bare" style="display:none"><div class="gk-modal"><p>…</p></div></div>'
   // A hand-written modal the way the SSI Panel writes them — hidden with an
   // inline style, opened from a button — for GK.modal.show()/hide().
   . '<button id="open-static">Edit</button>'
   . '<div class="gk-modal-overlay" id="static-show" style="display:none"><div class="gk-modal">'
   . '<div class="gk-modal-header"><h3 class="gk-modal-title">Registrar</h3>'
   . '<button class="gk-modal-close">&times;</button></div>'
   . '<div class="gk-modal-body"><input id="reg-name" type="text"><button id="reg-save">Save</button>'
   // A modal inside a modal: its close button must close the INNER one only.
   . '<div class="gk-modal-overlay" id="inner-show" hidden><div class="gk-modal">'
   . '<div class="gk-modal-header"><h3 class="gk-modal-title">Sure?</h3>'
   . '<button class="gk-modal-close" id="inner-close">&times;</button></div>'
   . '<div class="gk-modal-body"><button id="inner-ok">Yes</button></div>'
   . '</div></div>'
   . '</div>'
   . '</div></div>'
   // An overlay a page hides with a class of its own — show() cannot clear that
   // and must refuse rather than trap the focus in something nobody can see.
   . '<style>.seiten-versteck{display:none}</style>'
   . '<div class="gk-modal-overlay seiten-versteck" id="klassen-versteck"><div class="gk-modal">'
   . '<div class="gk-modal-header"><h3 class="gk-modal-title">Hidden</h3></div></div></div>'
   . $people
   . $pages
   . $lefty
   . $personSheet
   // A second sheet, for "one at a time".
   . '<div class="gk-sheet" id="other-sheet" hidden><div class="gk-sheet-header">'
   . '<h2 class="gk-sheet-title">Other</h2><button type="button" class="gk-sheet-close">&times;</button></div>'
   . '<div class="gk-sheet-body"><button type="button" id="other-btn">x</button></div></div>'
   // One row standing for many, in card mode: the folded rows must stay folded
   // on a phone, where card mode sets display:block on every tbody and tr.
   . '<div class="gk-table-wrap gk-table-mobile-card"><table class="gk-table">'
   . '<thead><tr><th scope="col">Name</th><th scope="col">Plan</th></tr></thead>'
   . '<tbody><tr><td data-label="Name">Ann</td><td data-label="Plan">Pro</td></tr>'
   . '<tr class="gk-table-more"><td colspan="2">'
   . '<button type="button" class="gk-table-more-toggle" aria-expanded="false" aria-controls="folded">'
   . '<span class="gk-table-more-name">3 chart profiles</span>'
   . '<span class="gk-cell-sub">Created from charts; they cannot sign in.</span></button></td></tr></tbody>'
   . '<tbody id="folded" hidden>'
   . '<tr><td data-label="Name">Profile 1</td><td data-label="Plan">-</td></tr>'
   . '<tr><td data-label="Name">Profile 2</td><td data-label="Plan">-</td></tr>'
   . '<tr><td data-label="Name">Profile 3</td><td data-label="Plan">-</td></tr>'
   . '</tbody></table></div>'
   . '<template id="form">' . $form . '</template>'
   . $script . '</body></html>';
