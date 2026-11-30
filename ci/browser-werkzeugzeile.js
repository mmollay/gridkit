#!/usr/bin/env node
/**
 * The toolbar buttons (1.134.0) in a real browser: Table::newButton() as a link,
 * Table::toolbarButton(), TableHeader::action() — at 1440, 1280 and 390px, light and dark.
 *
 * What it holds: the toolbar of the demo table is ONE row at 1440 and 1280 (all items on one
 * centre line), the main button is the last item and sits at the right edge, the side button
 * left of it; at 390px nothing scrolls sideways, the main button takes the full width and the
 * toolbar's buttons are finger-sized; the buttons of a table header toolbar are pills like those
 * of a table toolbar; a toolbar without the new options measures as it did.
 *
 *     node ci/browser-werkzeugzeile.js                 # needs the "playwright" package
 *     GK_PLAYWRIGHT=/path/to/node_modules/playwright GK_PHP=php8.2 node ci/browser-werkzeugzeile.js
 *     GK_SHOTS=/some/dir node ci/browser-werkzeugzeile.js     # also saves pictures + messung.json
 *
 * Exit code 0 when every case holds.
 */
const { execFileSync } = require("child_process");
const fs = require("fs");
const os = require("os");
const path = require("path");

let chromium;
try {
  ({ chromium } = require(process.env.GK_PLAYWRIGHT || "playwright"));
} catch (e) {
  console.error('Playwright not found. "npm i playwright" somewhere and point GK_PLAYWRIGHT at it.');
  process.exit(2);
}
const php = process.env.GK_PHP || "php";
const SHOTS = process.env.GK_SHOTS || "";
const dir = fs.mkdtempSync(path.join(os.tmpdir(), "gk-wz-"));
process.on("exit", () => fs.rmSync(dir, { recursive: true, force: true }));
const file = path.join(dir, "f.html");
fs.writeFileSync(file, execFileSync(php, [path.join(__dirname, "browser-werkzeugzeile-fixture.php")], { maxBuffer: 64 * 1024 * 1024 }));
const URL = "file://" + file;
if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });

let failed = 0;
const check = (name, ok, detail) => {
  console.log((ok ? "  ok   " : "  FAIL ") + name + (ok ? "" : "  " + JSON.stringify(detail)));
  if (!ok) failed++;
};

/** What the page measures of one toolbar: the items (no spacer, no hidden), their boxes and the bar's inner right edge. */
const measure = (sel) => (s) => {
  const bar = document.querySelector(s);
  const cs = getComputedStyle(bar);
  const r = bar.getBoundingClientRect();
  const items = [...bar.children].filter((c) => !/spacer|sr-only/.test(c.className) && c.getBoundingClientRect().width > 0).map((c) => {
    const b = c.getBoundingClientRect();
    return { tag: c.tagName, cls: c.className.toString(), cy: b.top + b.height / 2, top: b.top, left: b.left, right: b.right, w: b.width, h: b.height,
             text: (c.textContent || "").trim().slice(0, 24), radius: getComputedStyle(c).borderTopLeftRadius };
  });
  return { h: r.height, top: r.top, left: r.left, right: r.right, padL: parseFloat(cs.paddingLeft), padR: parseFloat(cs.paddingRight), padT: parseFloat(cs.paddingTop), padB: parseFloat(cs.paddingBottom),
           innerRight: r.right - parseFloat(cs.paddingRight), innerW: r.width - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight), items };
};
const bar = async (page, id) => page.evaluate(measure(`#c-${id} .gk-toolbar, #c-${id} .gk-tableheader-toolbar`), `#c-${id} .gk-toolbar, #c-${id} .gk-tableheader-toolbar`);
const oneRow = (m, tol = 4) => m.items.every((i) => Math.abs(i.cy - m.items[0].cy) <= tol);
const last = (m) => m.items[m.items.length - 1];

(async () => {
  const browser = await chromium.launch();
  const messung = {};
  try {
    for (const mode of ["light", "dark"]) {
      for (const [w, touch] of [[1440, false], [1280, false], [390, true]]) {
        const ctx = await browser.newContext({ viewport: { width: w, height: 900 }, hasTouch: touch, isMobile: touch, deviceScaleFactor: touch ? 2 : 1 });
        const page = await ctx.newPage();
        const errors = [];
        page.on("pageerror", (e) => errors.push(e.message));
        await page.goto(URL);
        if (mode === "dark") await page.evaluate(() => document.body.setAttribute("data-gk-mode", "dark"));
        await page.waitForTimeout(300);
        const tag = `${w} ${mode}`;

        check(`${tag}: no script error`, errors.length === 0, errors);
        const sw = await page.evaluate(() => [document.documentElement.scrollWidth, document.documentElement.clientWidth]);
        check(`${tag}: the page does not scroll sideways (${sw[0]} <= ${sw[1]})`, sw[0] <= sw[1], sw);

        const demo = await bar(page, "demo"), old = await bar(page, "alt");
        const kn = await bar(page, "kopf-neu"), ka = await bar(page, "kopf-alt"), kr = await bar(page, "kopf-ohne-reset");
        const nur = await bar(page, "nur-neben");
        messung[tag] = { demo: { h: demo.h, padT: demo.padT, padL: demo.padL }, alt: { h: old.h }, kopfNeu: { h: kn.h, padT: kn.padT, padL: kn.padL }, kopfAlt: { h: ka.h, padT: ka.padT, padL: ka.padL },
                         buttons: demo.items.filter((i) => /gk-btn/.test(i.cls)).map((i) => ({ text: i.text, h: i.h, w: i.w, radius: i.radius })) };

        // The two buttons of the demo toolbar, in the order of the photo: Import, then New Article.
        const btns = demo.items.filter((i) => /gk-btn/.test(i.cls));
        check(`${tag}: demo — a side button and the main button`, btns.length === 2 && /Import/.test(btns[0].text) && /New Article/.test(btns[1].text), btns.map((b) => b.text));
        check(`${tag}: demo — the main button is an <a> with a target`, await page.evaluate(() => { const a = document.querySelector("#c-demo .gk-toolbar > a.gk-btn-filled"); return !!a && a.getAttribute("href") === "#"; }), null);
        check(`${tag}: demo — the old way (modal) is still a button`, await page.evaluate(() => !!document.querySelector("#c-alt .gk-toolbar > button.gk-btn-filled[data-gk-modal='m-new']")), null);
        check(`${tag}: demo — Import is an outlined pill, New Article a filled pill`, await page.evaluate(() => {
          const [a, b] = document.querySelectorAll("#c-demo .gk-toolbar > .gk-btn");
          return a.classList.contains("gk-btn-outlined") && a.classList.contains("gk-btn-neutral") && getComputedStyle(a).borderTopLeftRadius !== "0px" && b.classList.contains("gk-btn-filled") && getComputedStyle(b).borderTopLeftRadius !== "0px";
        }), null);

        if (w >= 1280) {
          for (const [id, m] of [["demo", demo], ["nur-neben", nur], ["kopf-neu", kn], ["kopf-ohne-reset", kr]]) {
            check(`${tag}: ${id} — the toolbar is ONE row (all centres within 4px)`, oneRow(m), m.items.map((i) => [i.text, Math.round(i.cy)]));
          }
          const mb = last(demo);
          check(`${tag}: demo — the main button is the last item, at the right edge (±4)`, /New Article/.test(mb.text) && Math.abs(mb.right - demo.innerRight) <= 4, [mb.right, demo.innerRight]);
          check(`${tag}: demo — the side button is left of the main button`, btns[0].right < btns[1].left, [btns[0].right, btns[1].left]);
          const kb = last(kn);
          check(`${tag}: header — the main action is the last item, at the right edge (±4)`, /New invoice/.test(kb.text) && Math.abs(kb.right - kn.innerRight) <= 4, [kb.right, kn.innerRight]);
          const side = kn.items.find((i) => /Import/.test(i.text));
          check(`${tag}: header — the side action is left of the main action, the reset left of both`, side && side.right < kb.left && kn.items.find((i) => /Reset/.test(i.text)).right <= side.left, null);
          const kk = last(kr);
          check(`${tag}: header without reset — the main action is at the right edge (±4)`, Math.abs(kk.right - kr.innerRight) <= 4, [kk.right, kr.innerRight]);
          const stay = await page.evaluate(() => [...document.querySelectorAll("#c-alles .gk-toolbar > .gk-btn")].map((b) => b.textContent.trim().slice(0, 20)));
          check(`${tag}: alles — CSV, column menu and density stay left of the side buttons`, stay.length >= 3 && /Export/.test(stay[0]), stay);
        }

        // The pill of a table header toolbar, like a table toolbar.
        const radii = await page.evaluate(() => ["#c-kopf-neu .gk-tableheader-toolbar .gk-btn-filled", "#c-kopf-neu .gk-tableheader-toolbar .gk-btn-outlined:not(.gk-tableheader-reset)", "#c-demo .gk-toolbar .gk-btn-filled"]
          .map((s) => getComputedStyle(document.querySelector(s)).borderTopLeftRadius));
        check(`${tag}: the buttons of a header toolbar are pills too`, radii.every((r) => parseFloat(r) >= 16), radii);

        if (w === 390) {
          const fw = (m, text) => { const b = m.items.find((i) => text.test(i.text)); return b && b.w >= m.innerW - 4; };
          check(`${tag}: demo — the main button has the full width`, fw(demo, /New Article/), [last(demo).w, demo.innerW]);
          check(`${tag}: header — the main action has the full width`, fw(kn, /New invoice/), [last(kn).w, kn.innerW]);
          check(`${tag}: header without reset — the main action has the full width`, fw(kr, /New invoice/), [last(kr).w, kr.innerW]);
          for (const [id, m] of [["demo", demo], ["nur-neben", nur], ["kopf-neu", kn]]) {
            check(`${tag}: ${id} — nothing sticks out of the card`, m.items.every((i) => i.right <= m.right + 1 && i.left >= m.left - 1), m.items.map((i) => [i.text, Math.round(i.left), Math.round(i.right)]));
            const small = m.items.filter((i) => /gk-btn/.test(i.cls) && i.h < 44);
            check(`${tag}: ${id} — the buttons are at least 44px tall`, small.length === 0, small.map((i) => [i.text, i.h]));
          }
          const sideH = kn.items.find((i) => /Import/.test(i.text));
          check(`${tag}: header — the actions begin a row of their own (below the filters)`, sideH.top >= Math.max(...kn.items.filter((i) => /select/i.test(i.tag)).map((i) => i.top + i.h)) - 1, [sideH.top]);
        }

        if (SHOTS) {
          const name = `${w}-${mode}`;
          await page.screenshot({ path: path.join(SHOTS, `${name}-alles.png`), fullPage: true });
          for (const id of ["demo", "kopf-neu"]) await page.locator(`#c-${id}`).screenshot({ path: path.join(SHOTS, `${name}-${id}.png`) });
        }
        await ctx.close();
      }
    }
    // Without the new options the markup is the old one: a toolbar built the old way has no marker class.
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    await page.goto(URL);
    check("no marker class on a header without actions", await page.evaluate(() => !document.querySelector("#c-kopf-alt .gk-tableheader-has-actions")), null);
    check("one spacer in every toolbar", await page.evaluate(() => ["demo", "nur-neben", "alles", "kopf-neu", "kopf-alt", "kopf-ohne-reset"].every((id) => document.querySelectorAll(`#c-${id} .gk-toolbar-spacer, #c-${id} .gk-tableheader-spacer`).length === 1)), null);
    await ctx.close();
  } finally {
    await browser.close();
  }
  if (SHOTS) fs.writeFileSync(path.join(SHOTS, "messung.json"), JSON.stringify(messung, null, 1));
  console.log(failed ? `\n${failed} FAILED` : "\nall ok");
  process.exit(failed ? 1 : 0);
})();
