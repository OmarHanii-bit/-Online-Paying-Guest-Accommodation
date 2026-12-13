/**
 * Captures the Phase 2 interface evidence screenshots from a running OPGA instance.
 *
 * Prerequisites:
 *   1. MariaDB is running and demo/demo-data.sql has been imported.
 *   2. The application is listening on http://127.0.0.1:8080.
 *   3. Playwright is available (npx playwright is sufficient; see README).
 *
 * Run:
 *   $env:NODE_PATH="$env:LOCALAPPDATA\npm-cache\_npx\<hash>\node_modules"
 *   node scripts/capture-screenshots.js
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8080';
const OUT = path.resolve('docs/evidence/screenshots');
fs.mkdirSync(OUT, { recursive: true });

const DESKTOP = { width: 1440, height: 950 };
const MOBILE = { width: 390, height: 844 };

async function shot(page, name, fullPage = true) {
  await page.waitForLoadState('networkidle').catch(() => {});
  await page.waitForTimeout(400);
  await page.screenshot({ path: path.join(OUT, name), fullPage });
  console.log('captured', name);
}

async function login(page, email, password) {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  const loginForm = page.locator('form[action$="/login"]');
  await loginForm.locator('button[type="submit"]').click();
  await page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 20000 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(400);
  console.log('login ->', email, page.url());
}

async function logout(page) {
  const button = page.locator('.logout-button').first();
  if (await button.count()) {
    await button.click();
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(300);
  }
}

(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  const context = await browser.newContext({
    viewport: DESKTOP,
    deviceScaleFactor: 1,
    locale: 'en-US',
  });
  const page = await context.newPage();

  // Public, dark (the default theme).
  await page.goto(BASE + '/', { waitUntil: 'networkidle' });
  await shot(page, '01-home-dark.png');

  await page.goto(BASE + '/listings', { waitUntil: 'networkidle' });
  await shot(page, '02-listings-dark.png');

  await page.goto(BASE + '/listings?area=Maadi&roomType=private&currency=EGP&maxPrice=10000&sort=price-asc', { waitUntil: 'networkidle' });
  await shot(page, '03-search-filtered-dark.png');

  await page.goto(BASE + '/listings/1', { waitUntil: 'networkidle' });
  await shot(page, '04-listing-detail-guest.png');

  await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
  await shot(page, '05-login.png');

  await page.goto(BASE + '/register', { waitUntil: 'networkidle' });
  await shot(page, '06-register.png');

  await page.goto(BASE + '/this-page-does-not-exist', { waitUntil: 'networkidle' });
  await shot(page, '07-not-found.png');

  // Seeker demo account: Arabic + light preferences are stored in the seed.
  await context.clearCookies();
  await login(page, 'seeker@example.test', 'DemoPass123!');
  await page.goto(BASE + '/', { waitUntil: 'networkidle' });
  await shot(page, '08-home-arabic-light.png');

  await page.goto(BASE + '/listings', { waitUntil: 'networkidle' });
  await shot(page, '09-listings-arabic-light.png');

  await page.goto(BASE + '/listings/1', { waitUntil: 'networkidle' });
  await shot(page, '10-listing-detail-member-arabic.png');

  await page.goto(BASE + '/settings', { waitUntil: 'networkidle' });
  await shot(page, '11-settings-arabic-light.png');

  // Switch the account language to English, keeping the light theme.
  await page.selectOption('#settingsLanguage', 'en');
  await page.locator('#settingsLanguage').locator('xpath=ancestor::form').locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(400);
  await shot(page, '12-settings-english-light.png');

  await page.goto(BASE + '/', { waitUntil: 'networkidle' });
  await shot(page, '13-home-light.png');

  await page.goto(BASE + '/listings', { waitUntil: 'networkidle' });
  await shot(page, '14-listings-light.png');

  // Switch to the Obsidian dark theme through the real settings form.
  await page.goto(BASE + '/settings', { waitUntil: 'networkidle' });
  await page.locator('label[for="themeDark"]').click();
  await page.click('form[action$="/settings"] button[type="submit"]');
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(400);
  await shot(page, '15-settings-english-dark.png');

  await page.goto(BASE + '/profile', { waitUntil: 'networkidle' });
  await shot(page, '16-profile-dark.png');

  await page.goto(BASE + '/listings/1', { waitUntil: 'networkidle' });
  await shot(page, '17-listing-detail-member-dark.png');

  await logout(page);

  // Owner workspace.
  await login(page, 'owner@example.test', 'DemoPass123!');
  await page.goto(BASE + '/my-listings', { waitUntil: 'networkidle' });
  await shot(page, '18-owner-workspace.png');

  await page.goto(BASE + '/my-listings/1/interests', { waitUntil: 'networkidle' });
  await shot(page, '19-owner-interests.png');

  await page.goto(BASE + '/listings/new', { waitUntil: 'networkidle' });
  await shot(page, '20-listing-form-new.png');

  await page.goto(BASE + '/listings/1/edit', { waitUntil: 'networkidle' });
  await shot(page, '21-listing-form-edit.png');

  await page.goto(BASE + '/admin', { waitUntil: 'networkidle' });
  await shot(page, '22-forbidden.png');

  await logout(page);

  // Administrator moderation.
  await login(page, 'admin@example.test', 'AdminPass123!');
  await page.goto(BASE + '/admin', { waitUntil: 'networkidle' });
  await shot(page, '23-admin-dashboard.png');

  await page.goto(BASE + '/admin/users', { waitUntil: 'networkidle' });
  await shot(page, '24-admin-users.png');

  await page.goto(BASE + '/admin/listings', { waitUntil: 'networkidle' });
  await shot(page, '25-admin-listings.png');

  await logout(page);
  await context.close();

  // Mobile, dark default, signed out.
  const mobileContext = await browser.newContext({
    viewport: MOBILE,
    deviceScaleFactor: 2,
    isMobile: true,
    hasTouch: true,
    locale: 'en-US',
  });
  const mobile = await mobileContext.newPage();

  await mobile.goto(BASE + '/', { waitUntil: 'networkidle' });
  await shot(mobile, '26-home-mobile-dark.png');

  await mobile.goto(BASE + '/listings', { waitUntil: 'networkidle' });
  await shot(mobile, '27-listings-mobile-dark.png');

  await mobile.goto(BASE + '/listings/1', { waitUntil: 'networkidle' });
  await shot(mobile, '28-listing-detail-mobile-dark.png');

  await mobileContext.close();
  await browser.close();
  console.log('done');
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
