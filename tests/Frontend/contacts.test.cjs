const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const { pathToFileURL } = require('node:url');
const { test } = require('node:test');
const ts = require('typescript');

const chrome = [process.env.FT_WELT_CHROME_BIN, '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', '/usr/bin/google-chrome', '/usr/bin/chromium'].find((path) => path && existsSync(path));

test('encoded company and agency contacts render completely and survive repeated Turbo navigation', { skip: chrome ? false : 'Set FT_WELT_CHROME_BIN to a Chrome/Chromium executable.' }, () => {
  const directory = mkdtempSync(join(tmpdir(), 'ft-welt-contacts-'));

  try {
    const source = readFileSync(join(__dirname, '../../assets/scripts/contacts.ts'), 'utf8');
    const script = ts.transpileModule(source, {
      compilerOptions: { target: ts.ScriptTarget.ES2020, module: ts.ModuleKind.None },
    }).outputText;
    const placeholders = '<span class="contact-email"></span>' + '<span class="contact-phone"></span>' + '<span class="contact-whatsapp"></span>';
    const agencyPlaceholders = '<span class="agency-email"></span>' + '<span class="agency-phone"></span>' + '<span class="agency-website"></span>';
    const fixture = join(directory, 'contacts.html');

    writeFileSync(
      fixture,
      `<!doctype html><html lang="de"><body>
          <main>${placeholders}${placeholders}</main>
          <footer>${placeholders}</footer>
          <section id="agency">${agencyPlaceholders}</section>
          <span class="btn btn-cta contact-whatsapp">Über WhatsApp kontaktieren</span>
          <script>${script}</script>
          <script>
            document.addEventListener('DOMContentLoaded', () => {
              const result = document.createElement('pre');
              result.id = 'contact-test-result';
              document.body.appendChild(result);
              try {
                function check(condition, message) {
                  if (!condition) throw new Error(message);
                }
                function checkBlock(block) {
                  const expected = [
                    ['.contact-email', 'mailto:post@ft-welt.de', 'post@ft-welt.de'],
                    ['.contact-phone', 'tel:+4915755423430', '+49 1575 / 5423430'],
                    ['.contact-whatsapp', 'https://wa.me/491728268640', '+49 1728 / 268640'],
                  ];
                  for (const [selector, href, label] of expected) {
                    const link = block.querySelector(selector);
                    check(link?.tagName === 'A', selector + ' must become a keyboard-accessible link');
                    check(link.getAttribute('href') === href, selector + ' has an incorrect address');
                    check(link.textContent === label, selector + ' must preserve the complete contact value');
                  }
                  const whatsapp = block.querySelector('.contact-whatsapp');
                  check(whatsapp.relList.contains('noreferrer'), 'WhatsApp must not transmit a referrer');
                  check(whatsapp.querySelectorAll('img').length === 1, 'WhatsApp must have exactly one icon');
                }
                function checkAgency(block) {
                  for (const [selector, href, label] of [
                    ['.agency-email', 'mailto:mail@net-i.de', 'mail@net-i.de'],
                    ['.agency-phone', 'tel:+4921332255868', '+49 (0)2133 / 22 55 868'],
                    ['.agency-website', 'https://net-i.de/impressum', 'net-i.de/impressum'],
                  ]) {
                    const links = block.querySelectorAll(selector);
                    check(links.length === 1, selector + ' must render exactly once');
                    const link = links[0];
                    check(link.tagName === 'A', selector + ' must become a keyboard-accessible link');
                    check(link.getAttribute('href') === href, selector + ' has an incorrect address');
                    check(link.textContent === label, selector + ' must preserve its full value');
                    check(link.relList.contains('noreferrer'), selector + ' must not transmit a referrer');
                  }
                }
                check(document.querySelectorAll('a.contact-email').length === 3, 'all email placeholders must render');
                checkBlock(document.querySelector('main'));
                checkBlock(document.querySelector('footer'));
                checkAgency(document.querySelector('#agency'));
                const button = document.querySelector('a.btn-cta');
                check(button?.textContent === 'Über WhatsApp kontaktieren', 'WhatsApp button text/classes must survive');

                const nextPage = document.createElement('section');
                nextPage.innerHTML = ${JSON.stringify(placeholders + agencyPlaceholders)};
                document.body.appendChild(nextPage);
                document.dispatchEvent(new Event('turbo:load'));
                checkBlock(nextPage);
                checkAgency(nextPage);
                const firstLink = nextPage.querySelector('a');
                const firstAgencyLink = nextPage.querySelector('.agency-email');
                document.dispatchEvent(new Event('turbo:load'));
                checkBlock(nextPage);
                checkAgency(nextPage);
                check(nextPage.querySelector('a') === firstLink, 'repeated initialization must preserve existing links');
                check(nextPage.querySelector('.agency-email') === firstAgencyLink, 'repeated initialization must preserve existing agency links');
                result.dataset.status = 'passed';
                result.textContent = 'complete values, multiple locations, keyboard links, no referrer, Turbo navigation, no duplicates';
              } catch (error) {
                result.dataset.status = 'failed';
                result.textContent = error.message;
              }
            });
          </script>
        </body></html>`
    );

    const browser = spawnSync(chrome, ['--headless=new', '--disable-background-networking', '--no-first-run', '--no-default-browser-check', `--user-data-dir=${join(directory, 'profile')}`, '--dump-dom', pathToFileURL(fixture).href], { encoding: 'utf8', timeout: 30000 });
    assert.equal(browser.status, 0, browser.error?.message || browser.stderr);
    assert.match(browser.stdout, /<pre id="contact-test-result" data-status="passed">/, browser.stdout);
  } finally {
    rmSync(directory, { recursive: true, force: true });
  }
});
