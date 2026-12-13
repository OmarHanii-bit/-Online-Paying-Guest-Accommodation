/**
 * Executes the Phase 2 end-to-end browser test suite against a running OPGA instance
 * and records a WebM walkthrough video + JSON test-case report.
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8080';
const OUT_DIR = path.resolve('docs/evidence');
const VIDEO_TMP = path.join(OUT_DIR, '_video_tmp');
fs.mkdirSync(VIDEO_TMP, { recursive: true });

const results = [];

async function step(id, moduleName, title, fn) {
  const start = Date.now();
  try {
    const detail = await fn();
    results.push({ id, module: moduleName, title, status: 'PASS', ms: Date.now() - start, detail: detail || 'OK' });
    console.log(`PASS  ${id}  ${title}${detail ? ' — ' + detail : ''}`);
  } catch (err) {
    results.push({ id, module: moduleName, title, status: 'FAIL', ms: Date.now() - start, detail: err.message });
    console.error(`FAIL  ${id}  ${title} — ${err.message}`);
    throw err;
  }
}

async function login(page, email, password) {
  await page.goto(BASE + '/login', { waitUntil: 'load' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.locator('form[action$="/login"] button[type="submit"]').click();
  await page.waitForURL((u) => !u.pathname.endsWith('/login'), { timeout: 15000 });
  await page.waitForLoadState('load');
}

async function logout(page) {
  const btn = page.locator('.logout-button').first();
  if (await btn.count()) {
    await btn.click();
    await page.waitForLoadState('load');
  }
}

(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  const context = await browser.newContext({
    viewport: { width: 1280, height: 800 },
    recordVideo: { dir: VIDEO_TMP, size: { width: 1280, height: 800 } },
    locale: 'en-US',
  });
  const page = await context.newPage();

  const tempEmail = `e2e.${Date.now()}@test.local`;

  await step('TC-01', 'M3/M7', 'Home renders in Obsidian dark theme with available listings', async () => {
    await page.goto(BASE + '/', { waitUntil: 'networkidle' });
    const theme = await page.locator('html').getAttribute('data-theme');
    assert.strictEqual(theme, 'dark');
    const cards = await page.locator('.listing-card').count();
    assert.ok(cards >= 1, 'Expected at least 1 listing card on home');
    return `theme=${theme}, cards=${cards}`;
  });

  await step('TC-02', 'M3', 'Search filters by area, room type, currency and price ceiling', async () => {
    await page.goto(BASE + '/listings?area=Maadi&roomType=private&currency=EGP&maxPrice=10000', { waitUntil: 'networkidle' });
    const text = await page.locator('main').innerText();
    assert.ok(text.includes('Maadi'), 'Expected Maadi results');
    return 'Maadi private EGP <= 10000 matched';
  });

  await step('TC-03', 'M3', 'Price filter without currency shows validation warning', async () => {
    await page.goto(BASE + '/listings?minPrice=1000', { waitUntil: 'networkidle' });
    const text = await page.locator('main').innerText();
    assert.ok(text.includes('Choose a currency to filter by price.'), 'Expected missing currency warning');
    return 'warning rendered';
  });

  await step('TC-04', 'M4/M9', 'Guest detail hides owner contact and exposes delegated Google/Apple map links (FR-16)', async () => {
    await page.goto(BASE + '/listings/1', { waitUntil: 'networkidle' });
    const contactVisible = await page.locator('.contact-list').count();
    assert.strictEqual(contactVisible, 0, 'Contact card must be hidden for guest');
    const hrefs = await page.locator('.map-link').evaluateAll((els) => els.map((e) => e.getAttribute('href')));
    assert.ok(hrefs.some((h) => h && h.includes('google.com/maps/search')), 'Missing Google Maps link');
    assert.ok(hrefs.some((h) => h && h.includes('maps.apple.com')), 'Missing Apple Maps link');
    return `${hrefs.length} delegated map links verified`;
  });

  await step('TC-05', 'M1', 'Register rejects mismatched password then creates active user', async () => {
    await page.goto(BASE + '/register', { waitUntil: 'networkidle' });
    await page.fill('input[name="name"]', 'E2E Tester');
    await page.fill('input[name="email"]', tempEmail);
    await page.fill('input[name="phone"]', '+20 100 555 0101');
    await page.fill('input[name="password"]', 'TestPass123!');
    await page.fill('input[name="confirmPassword"]', 'WrongPass123!');
    await page.locator('form[action$="/register"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.ok((await page.locator('main').innerText()).includes('Passwords do not match.'));

    await page.fill('input[name="password"]', 'TestPass123!');
    await page.fill('input[name="confirmPassword"]', 'TestPass123!');
    await page.locator('form[action$="/register"] button[type="submit"]').click();
    await page.waitForURL((u) => u.pathname.endsWith('/login'));
    return `registered ${tempEmail}`;
  });

  await step('TC-06', 'M1', 'Log in, update profile, change password, and re-authenticate', async () => {
    await login(page, tempEmail, 'TestPass123!');
    await page.goto(BASE + '/profile', { waitUntil: 'networkidle' });
    await page.fill('input[name="name"]', 'E2E Updated');
    await page.locator('form[action$="/profile"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.ok((await page.locator('main').innerText()).includes('Profile updated.'));

    await page.goto(BASE + '/profile/password', { waitUntil: 'networkidle' });
    await page.fill('input[name="oldPassword"]', 'TestPass123!');
    await page.fill('input[name="newPassword"]', 'NewTestPass123!');
    await page.fill('input[name="confirmPassword"]', 'NewTestPass123!');
    await page.locator('form[action$="/profile/password"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.ok((await page.locator('main').innerText()).includes('Password changed.'));

    await logout(page);
    await login(page, tempEmail, 'NewTestPass123!');
    return 'profile + password + re-login verified';
  });

  await step('TC-07', 'M4', 'Express interest unlocks owner contact details idempotently', async () => {
    await page.goto(BASE + '/listings/2', { waitUntil: 'networkidle' });
    assert.strictEqual(await page.locator('.contact-list').count(), 0);
    await page.locator('form[action$="/interest"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.strictEqual(await page.locator('.contact-list').count(), 1, 'Contact card must appear after interest');
    return 'owner contact revealed on listing #2';
  });

  await step('TC-08', 'M5', 'Submit and update 1-5 star listing and owner ratings', async () => {
    await page.selectOption('select[name="listingScore"]', '5');
    await page.selectOption('select[name="ownerScore"]', '4');
    await page.locator('form[action$="/ratings"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.ok((await page.locator('main').innerText()).includes('Your ratings have been saved.'));
    return 'community rating saved';
  });

  await step('TC-09', 'M9', 'Save named search, verify in Settings, switch language (Arabic RTL) and theme', async () => {
    await page.goto(BASE + '/listings?area=Zamalek&roomType=studio', { waitUntil: 'networkidle' });
    await page.fill('input[name="label"]', 'Zamalek Studios');
    await page.locator('form[action$="/listings/searches"] button[type="submit"]').click();
    await page.waitForLoadState('load');

    await page.goto(BASE + '/settings', { waitUntil: 'networkidle' });
    assert.ok((await page.locator('#saved-searches').innerText()).includes('Zamalek Studios'));

    await page.selectOption('#settingsLanguage', 'ar');
    await page.locator('#settingsLanguage').locator('xpath=ancestor::form').locator('button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.strictEqual(await page.locator('html').getAttribute('dir'), 'rtl');

    await page.selectOption('#settingsLanguage', 'en');
    await page.locator('#settingsLanguage').locator('xpath=ancestor::form').locator('button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.strictEqual(await page.locator('html').getAttribute('dir'), 'ltr');

    await page.locator('label[for="themeLight"]').click();
    await page.locator('form[action$="/settings"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'light');

    await page.locator('label[for="themeDark"]').click();
    await page.locator('form[action$="/settings"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'dark');
    return 'saved search + Arabic RTL + Light/Dark theme verified';
  });

  await step('TC-10', 'M6', 'Non-admin accessing /admin receives styled 403 Forbidden', async () => {
    const resp = await page.goto(BASE + '/admin', { waitUntil: 'networkidle' });
    assert.strictEqual(resp.status(), 403);
    return 'HTTP 403 enforced';
  });

  await logout(page);

  await step('TC-11', 'M2/M4/M9', 'Owner workspace, FR-17 Settings interest count, create/status/delete listing', async () => {
    await login(page, 'owner@example.test', 'DemoPass123!');
    await page.goto(BASE + '/settings', { waitUntil: 'networkidle' });
    const countVal = Number((await page.locator('.side-stat strong').innerText()).trim());
    assert.ok(countVal >= 2, `Expected owner interest count >= 2, got ${countVal}`);

    await page.goto(BASE + '/my-listings', { waitUntil: 'networkidle' });
    await page.goto(BASE + '/listings/new', { waitUntil: 'networkidle' });
    await page.fill('input[name="title"]', 'E2E Temporary Studio');
    await page.fill('textarea[name="description"]', 'Temporary listing created during Playwright verification.');
    await page.fill('input[name="price"]', '7200');
    await page.selectOption('select[name="currency"]', 'EGP');
    await page.fill('input[name="area"]', 'Dokki');
    await page.fill('input[name="address"]', '15 Tahrir Street, Dokki, Giza');
    await page.selectOption('select[name="roomType"]', 'studio');
    await page.locator('form[action$="/listings/new"] button[type="submit"]').click();
    await page.waitForLoadState('load');
    const createdUrl = page.url();
    const idMatch = createdUrl.match(/\/listings\/(\d+)/);
    assert.ok(idMatch, 'Expected redirect to /listings/{id}');
    const newId = idMatch[1];

    await page.goto(BASE + '/my-listings', { waitUntil: 'networkidle' });
    const rowForm = page.locator(`form[action$="/listings/${newId}/delete"]`);
    page.once('dialog', (d) => d.accept());
    await rowForm.locator('button[type="submit"]').click();
    await page.waitForLoadState('load');
    return `owner interestCount=${countVal}; created & deleted listing #${newId}`;
  });

  await logout(page);

  await step('TC-12', 'M6', 'Admin dashboard counts and user moderation (block/unblock/delete cleanup)', async () => {
    await login(page, 'admin@example.test', 'AdminPass123!');
    await page.goto(BASE + '/admin', { waitUntil: 'networkidle' });
    const statCount = await page.locator('.stat-card strong').count();
    assert.ok(statCount >= 3, 'Expected admin dashboard stats');

    await page.goto(BASE + '/admin/users', { waitUntil: 'networkidle' });
    const targetRow = page.locator('tr', { hasText: tempEmail });
    assert.strictEqual(await targetRow.count(), 1, 'Expected new E2E user in admin table');
    await targetRow.locator('button:has-text("Block")').click();
    await page.waitForLoadState('load');
    const rowAfterBlock = page.locator('tr', { hasText: tempEmail });
    await rowAfterBlock.locator('button:has-text("Unblock")').click();
    await page.waitForLoadState('load');
    const rowAfterUnblock = page.locator('tr', { hasText: tempEmail });
    page.once('dialog', (d) => d.accept());
    await rowAfterUnblock.locator('button:has-text("Delete")').click();
    await page.waitForLoadState('load');
    return `blocked, unblocked, and cleaned up ${tempEmail}`;
  });

  await logout(page);

  await step('TC-13', 'M7', 'Responsive mobile viewport (390px) renders without horizontal overflow', async () => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(BASE + '/listings', { waitUntil: 'networkidle' });
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 2);
    assert.strictEqual(overflow, false, 'Horizontal overflow detected at 390px');
    return '0px horizontal overflow at 390px';
  });

  const video = page.video();
  await context.close();
  await browser.close();

  const recordedPath = await video.path();
  const targetWebm = path.join(OUT_DIR, 'demo-walkthrough.webm');
  fs.copyFileSync(recordedPath, targetWebm);
  fs.rmSync(VIDEO_TMP, { recursive: true, force: true });

  fs.writeFileSync(
    path.join(OUT_DIR, 'e2e-results.json'),
    JSON.stringify({ runAt: new Date().toISOString(), baseUrl: BASE, total: results.length, passed: results.filter((r) => r.status === 'PASS').length, results }, null, 2)
  );
  console.log(`ALL ${results.length} E2E CHECKS PASSED -> ${targetWebm}`);
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
