// Executes the guard test cases in a real browser (Microsoft Edge) and records the
// session to video. Every guard case is asserted twice: once from what the page
// shows, once from what the database holds.
const { chromium } = require('playwright');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = 'http://127.0.0.1:8000';
const MYSQL = 'C:/xampp/mysql/bin/mysql.exe';
const OUT = path.resolve('./evidence');
const A = { name: 'TC Seeker A', email: 'tc-seeker-a@example.test', phone: '01000000011', password: 'SeekerPass!A1' };
const B = { name: 'TC Seeker B', email: 'tc-seeker-b@example.test', phone: '01000000022', password: 'SeekerPass!B1' };
const C = { name: 'TC Owner C', email: 'tc-owner-c@example.test', phone: '01000000033', password: 'OwnerPass!C01' };
const TEST_EMAILS = [A, B, C].map((u) => u.email);

fs.mkdirSync(OUT, { recursive: true });

// SQL string literals must use single quotes; the whole statement is shell-quoted.
const sql = (query) => execSync(
  `${MYSQL} -u root --protocol=tcp -N -B pg_accommodation --execute="${query}"`,
  { encoding: 'utf8' }
).trim();

const idOf = (email) => Number(sql(`SELECT id FROM users WHERE email = '${email}'`));
const count = (query) => Number(sql(query));

const results = [];
// checks must be booleans; every one of them has to hold for a PASS. Raw numbers
// go in notes, never in checks, so evidence cannot be mistaken for a verdict.
const record = (id, title, expected, checks, notes = '') => {
  const ok = Object.values(checks).every((v) => v === true);
  const detail = Object.entries(checks).map(([k, v]) => `${k}=${v ? 'yes' : 'NO'}`).join(' ');
  results.push({ id, title, expected, verdict: ok ? 'PASS' : 'FAIL', detail, notes });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${id}  ${detail}${notes ? `  |  ${notes}` : ''}`);
};

// A caption injected into the page is destroyed by the next navigation, so the
// current caption is kept here and re-applied on every load. Without that the raw
// recording shows pages that cannot be attributed to a test case.
let caption = '';
const paintCaption = (page) => page.evaluate((label) => {
  document.getElementById('tc-banner')?.remove();
  if (!label) return;
  const el = document.createElement('div');
  el.id = 'tc-banner';
  el.textContent = label;
  el.style.cssText = 'position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#17212b;'
    + 'color:#fff;font:600 19px/1.4 system-ui;padding:14px 22px;border-top:4px solid #ffb020;';
  document.body.appendChild(el);
}, caption).catch(() => {});

const banner = async (page, text, ms = 1600) => {
  caption = text;
  await paintCaption(page);
  await page.waitForTimeout(ms);
};

const clearBanner = async (page) => {
  caption = '';
  await paintCaption(page);
};

const watch = (page) => page.on('load', () => { if (caption) paintCaption(page); });

// Playwright's screencast drops frames while the page is static, so the clip runs
// faster than wall clock. Dwelling on each captured result keeps it watchable.
const shot = async (page, file) => {
  await page.screenshot({ path: path.join(OUT, file), fullPage: true });
  await page.waitForTimeout(700);
};
const nav = (page, action) => page.goto(`${BASE}/index.php?action=${action}`, { waitUntil: 'domcontentloaded' });
const alerts = (page) => page.locator('.alert').allInnerTexts();
const hasText = async (page, needle) => (await alerts(page)).some((t) => t.includes(needle));

const register = async (page, u) => {
  await nav(page, 'register');
  // Auth and listing forms post to their own URL, so they carry no action
  // attribute; the .form-card class is the one handle each view offers.
  const form = 'form.form-card';
  await page.fill(`${form} input[name="name"]`, u.name);
  await page.fill(`${form} input[name="email"]`, u.email);
  await page.fill(`${form} input[name="phone"]`, u.phone);
  await page.fill(`${form} input[name="password"]`, u.password);
  await banner(page, `Register ${u.email}`, 900);
  await Promise.all([page.waitForLoadState('domcontentloaded'), page.click(`${form} button.btn-primary`)]);
};

const login = async (page, u) => {
  await nav(page, 'login');
  const form = 'form.form-card';
  await page.fill(`${form} input[name="email"]`, u.email);
  await page.fill(`${form} input[name="password"]`, u.password);
  await Promise.all([page.waitForLoadState('domcontentloaded'), page.click(`${form} button.btn-primary`)]);
  await page.waitForTimeout(400);
};

const logout = async (page) => {
  const button = page.locator('form[action*="action=logout"] button');
  if (await button.count() === 0) return;
  await Promise.all([page.waitForLoadState('domcontentloaded'), button.click()]);
};

// The session is identified by the account the profile form is pre-filled with,
// because the navbar never prints a display name. Logged-out visitors are bounced
// to the login page, whose email field is empty.
const sessionEmail = async (page) => {
  await nav(page, 'profile');
  return (await page.locator('input[name="email"]').first().inputValue()).trim();
};

// Submits a form the interface does not offer — the same thing a crafted request
// does — from the same origin so the session cookie travels, and returns the HTTP
// status the server answered with.
const craftPost = async (page, action, fields) => {
  const token = await page.locator('input[name="_csrf"]').first().inputValue();
  const [response] = await Promise.all([
    page.waitForResponse((r) => r.url().includes(`action=${action}`)),
    page.evaluate(({ action, fields, token }) => {
      const form = document.createElement('form');
      form.method = 'post';
      form.action = `/index.php?action=${action}`;
      const add = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = String(value);
        form.appendChild(input);
      };
      add('_csrf', token);
      Object.entries(fields).forEach(([k, v]) => add(k, v));
      document.body.appendChild(form);
      form.submit();
    }, { action, fields, token }),
  ]);
  await page.waitForLoadState('domcontentloaded');
  return response.status();
};

// A rejected POST answers 303 and the browser starts following it, so the next goto can
// collide with that in-flight redirect and be reported as an interrupted navigation.
// Waiting for the landed document first removes the race.
const settle = async (p) => {
  await p.waitForLoadState('load');
  await p.waitForTimeout(200);
};

const moveVideo = async (video, name) => {
  const from = await video.path();
  const to = path.resolve('./recordings', name);
  fs.mkdirSync(path.dirname(to), { recursive: true });
  fs.copyFileSync(from, to);
  console.log(`recorded ${name}  ${(fs.statSync(to).size / 1024 / 1024).toFixed(2)} MB`);
};

(async () => {
  // Leave no trace of an earlier interrupted run. Test emails only.
  const inList = TEST_EMAILS.map((e) => `'${e}'`).join(',');
  sql(`DELETE FROM interests WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM listing_ratings WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM saved_searches WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM user_preferences WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM listing_photos WHERE listing_id IN (SELECT id FROM listings WHERE owner_id IN (SELECT id FROM users WHERE email IN (${inList})))`);
  sql(`DELETE FROM listings WHERE owner_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM users WHERE email IN (${inList})`);

  const browser = await chromium.launch({ channel: 'msedge' });
  const context = await browser.newContext({
    recordVideo: { dir: path.resolve('./video-desktop'), size: { width: 1280, height: 800 } },
    viewport: { width: 1280, height: 800 },
  });
  const page = await context.newPage();
  watch(page);

  await nav(page, 'home');
  await banner(page, 'Project 15 — Online Paying Guest Accommodation · guard tests executed in Microsoft Edge against the PHP built-in server', 2800);
  await clearBanner(page);

  await register(page, A);
  console.log(`setup: account created flash=${await hasText(page, 'Account created. Please log in.')}`);
  await shot(page, '01-register-A-success.png');
  await login(page, A);
  console.log(`setup: logged-in session email = ${await sessionEmail(page)}`);
  await logout(page);

  // ------------------------------------------------------------ TC-02 duplicate email
  await banner(page, 'TC-02 · Registration · submit an email that already belongs to an account');
  await register(page, A);
  const tc02Shown = await hasText(page, 'An account with that email already exists.');
  const tc02Rows = count(`SELECT COUNT(*) FROM users WHERE email = '${A.email}'`);
  await shot(page, '02-tc02-duplicate-email-rejected.png');
  record('TC-02', 'Duplicate email rejected', 'Registration rejected; no duplicate account', {
    rejectionMessageShown: tc02Shown,
    exactlyOneAccountForThatEmail: tc02Rows === 1,
  }, `rows for ${A.email} = ${tc02Rows}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-05 profile email clash
  await register(page, B);
  await login(page, B);
  await banner(page, 'TC-05 · Profile · save the email address of a different account');
  await nav(page, 'profile');
  await page.fill('form.form-card input[name="email"]', A.email);
  await Promise.all([
    page.waitForLoadState('domcontentloaded'),
    page.click('form.form-card button.btn-primary'),
  ]);
  const tc05Shown = await hasText(page, 'That email address is already in use.');
  const bStillThere = sql(`SELECT email FROM users WHERE email = '${B.email}'`);
  const aUntouched = sql(`SELECT email FROM users WHERE email = '${A.email}'`);
  await shot(page, '03-tc05-email-clash-rejected.png');
  record('TC-05', 'Profile email clash rejected', 'Save rejected; current profile intact', {
    rejectionMessageShown: tc05Shown,
    seekerBEmailIntact: bStillThere === B.email,
    seekerAEmailUnchanged: aUntouched === A.email,
  }, `B row = ${bStillThere}, A row = ${aUntouched}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-06 wrong current password
  await banner(page, 'TC-06 · Password · submit the wrong current password');
  await nav(page, 'password');
  const hashBefore = sql(`SELECT password_hash FROM users WHERE email = '${B.email}'`);
  await page.fill('form.form-card input[name="old_password"]', 'WrongCurrent!999');
  await page.fill('form.form-card input[name="new_password"]', 'ShouldNotBeSet!1');
  await Promise.all([
    page.waitForLoadState('domcontentloaded'),
    page.click('form.form-card button.btn-primary'),
  ]);
  const tc06Shown = await hasText(page, 'Current password is incorrect.');
  const hashAfter = sql(`SELECT password_hash FROM users WHERE email = '${B.email}'`);
  await shot(page, '04-tc06-wrong-current-password.png');
  await logout(page);
  await login(page, B);
  const oldPasswordWorks = (await sessionEmail(page)) === B.email;
  record('TC-06', 'Wrong current password rejected', 'Password remains unchanged', {
    rejectionMessageShown: tc06Shown,
    storedHashUnchanged: hashBefore === hashAfter,
    originalPasswordStillLogsIn: oldPasswordWorks,
  }, `hash before = ${hashBefore.slice(0, 12)}..., hash after = ${hashAfter.slice(0, 12)}...`);
  await clearBanner(page);

  // ------------------------------------------------------------ fixture: owner + listing
  await logout(page);
  await register(page, C);
  await login(page, C);
  await banner(page, 'Fixture for TC-11 and TC-26 · an owner publishes an available room');
  await nav(page, 'create');
  const form = 'form.form-card';
  await page.fill(`${form} input[name="title"]`, 'TC test room in Maadi');
  await page.fill(`${form} textarea[name="description"]`, 'Created only for the guard test cases. This is not a real property.');
  await page.fill(`${form} input[name="price"]`, '6000');
  await page.selectOption(`${form} select[name="currency"]`, 'EGP');
  await page.fill(`${form} input[name="area"]`, 'Maadi');
  await page.fill(`${form} input[name="address"]`, '1 Test Street, Maadi, Cairo');
  await page.selectOption(`${form} select[name="room_type"]`, 'private');
  await Promise.all([page.waitForLoadState('domcontentloaded'), page.click(`${form} button.btn-primary`)]);
  const listingId = count(`SELECT MAX(id) FROM listings WHERE owner_id = ${idOf(C.email)}`);
  await shot(page, '05-owner-created-listing.png');
  console.log(`fixture listing #${listingId} status=${sql(`SELECT status FROM listings WHERE id = ${listingId}`)}`);
  await clearBanner(page);
  await logout(page);

  // ------------------------------------------------------------ TC-11 repeated interest
  await login(page, A);
  await banner(page, 'TC-11 · Interest · the same seeker submits interest twice');
  await nav(page, `show&id=${listingId}`);
  const contactBefore = await page.locator('h2', { hasText: 'Owner contact' }).count();
  await Promise.all([
    page.waitForLoadState('domcontentloaded'),
    page.click('form[action*="action=interest"] button'),
  ]);
  const firstFlash = await hasText(page, 'Your interest has been recorded');
  const rowsAfterFirst = count(`SELECT COUNT(*) FROM interests WHERE listing_id = ${listingId} AND user_id = ${idOf(A.email)}`);
  // The ratings panel reuses the .contact-card style, so the reveal is detected by
  // its own heading rather than the shared class.
  const contactAfterFirst = await page.locator('h2', { hasText: 'Owner contact' }).count();
  await shot(page, '06-tc11-first-interest.png');

  await clearBanner(page);
  await banner(page, 'Second submit — a crafted repeat request, because the button is gone from the page', 1400);
  await nav(page, `show&id=${listingId}`);
  const buttonGone = await page.locator('form[action*="action=interest"]').count();
  await craftPost(page, 'interest', { id: listingId });
  await page.waitForTimeout(500);
  const rowsAfterSecond = count(`SELECT COUNT(*) FROM interests WHERE listing_id = ${listingId} AND user_id = ${idOf(A.email)}`);
  await shot(page, '07-tc11-after-repeat-submit.png');
  record('TC-11', 'Repeated interest stays one row', 'Only one row per listing/seeker pair', {
    firstSubmitFlash: firstFlash,
    contactHiddenBeforeInterest: contactBefore === 0,
    oneRowAfterFirstSubmit: rowsAfterFirst === 1,
    stillOneRowAfterCraftedSecondSubmit: rowsAfterSecond === 1,
    ownerContactRevealed: contactAfterFirst === 1,
  }, `interest rows after 1st = ${rowsAfterFirst}, after crafted 2nd = ${rowsAfterSecond}; owner-contact panels before/after = ${contactBefore}/${contactAfterFirst}`);
  console.log(`note: interest button present after first submit = ${buttonGone} (0 means the UI itself blocks a second click)`);
  await clearBanner(page);

  await logout(page);
  await login(page, C);
  await banner(page, `Owner view · interested seekers on listing #${listingId}`);
  await nav(page, `interests&id=${listingId}`);
  const ownerRows = await page.locator('table tbody tr').count();
  await shot(page, '08-tc11-owner-interest-list.png');
  console.log(`owner interest list rows=${ownerRows}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-26a owner self-rating
  await banner(page, 'TC-26 · Ratings · part one — the owner must not rate their own listing');
  await nav(page, `show&id=${listingId}`);
  const ownerRateForms = await page.locator('form[action*="action=rate"]').count();
  await shot(page, '09-tc26-owner-has-no-rate-form.png');
  const status = await craftPost(page, 'rate', { id: listingId, listing_score: 4, owner_score: 4 });
  const bodyText = await page.locator('body').innerText();
  const ownRows = count(`SELECT COUNT(*) FROM listing_ratings WHERE listing_id = ${listingId} AND user_id = ${idOf(C.email)}`);
  await shot(page, '10-tc26-owner-crafted-rate-denied.png');
  record('TC-26a', 'Owner rating own listing denied', 'Owner rating is denied; nothing saved', {
    noRateFormOfferedToOwner: ownerRateForms === 0,
    httpStatus403: status === 403,
    denialMessageShown: bodyText.includes('You cannot rate your own listing.'),
    noRatingRowSaved: ownRows === 0,
  }, `crafted POST answered HTTP ${status}, owner rating rows = ${ownRows}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-26b out of range
  await logout(page);
  await login(page, A);
  await nav(page, `show&id=${listingId}`);
  await banner(page, 'TC-26 · part two — a score outside 1–5. The select cannot produce it, so the tester injects the option the way a crafted request would');
  await page.evaluate(() => {
    const select = document.querySelector('select[name="listing_score"]');
    const option = document.createElement('option');
    option.value = '7';
    option.textContent = '7 — injected by the tester';
    select.appendChild(option);
    select.value = '7';
  });
  await page.waitForTimeout(1200);
  const rowsBeforeRating = count(`SELECT COUNT(*) FROM listing_ratings WHERE listing_id = ${listingId} AND user_id = ${idOf(A.email)}`);
  await Promise.all([
    page.waitForLoadState('domcontentloaded'),
    page.click('form[action*="action=rate"] button'),
  ]);
  const rangeRejected = await hasText(page, 'Choose a rating from 1 to 5 stars');
  const rowsAfterRange = count(`SELECT COUNT(*) FROM listing_ratings WHERE listing_id = ${listingId} AND user_id = ${idOf(A.email)}`);
  await shot(page, '11-tc26-out-of-range-rejected.png');
  record('TC-26b', 'Out-of-range rating rejected', 'Invalid scores rejected without saving', {
    rejectionMessageShown: rangeRejected,
    noRowSaved: rowsAfterRange === 0,
    stillNoRow: rowsBeforeRating === 0,
  }, `rating rows before = ${rowsBeforeRating}, after = ${rowsAfterRange}`);
  await clearBanner(page);

  await banner(page, 'Positive control · the same seeker submits a valid 4 / 5 rating');
  await nav(page, `show&id=${listingId}`);
  await page.evaluate(() => {
    document.querySelector('select[name="listing_score"]').value = '4';
    document.querySelector('select[name="owner_score"]').value = '5';
  });
  await Promise.all([
    page.waitForLoadState('domcontentloaded'),
    page.click('form[action*="action=rate"] button'),
  ]);
  const saved = await hasText(page, 'Your ratings have been saved');
  const validRows = count(`SELECT COUNT(*) FROM listing_ratings WHERE listing_id = ${listingId} AND user_id = ${idOf(A.email)}`);
  const shown = await page.locator('body').innerText();
  await shot(page, '12-tc26-valid-rating-saved.png');
  console.log(`positive control: flash=${saved} rows=${validRows} aggregate displayed=${shown.includes('/5')}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-28 appearance persists
  await banner(page, 'TC-28 · Settings · choosing the dark appearance applies it to every page');
  await nav(page, 'settings');
  await page.check('input[name="theme"][value="dark"]');
  await Promise.all([
    page.waitForLoadState('domcontentloaded'),
    page.click('form[action*="action=settings-update"] button.btn-primary'),
  ]);
  const tc28DarkOnSettings = await page.evaluate(() => document.documentElement.getAttribute('data-bs-theme'));
  await nav(page, 'home');
  const tc28DarkOnHome = await page.evaluate(() => document.documentElement.getAttribute('data-bs-theme'));
  const tc28Stored = sql(`SELECT theme FROM user_preferences WHERE user_id = ${idOf(A.email)}`);
  await shot(page, '16-tc28-dark-appearance.png');
  record('TC-28', 'Dark appearance applies everywhere', 'Choice is stored per account and renders on every page', {
    darkOnSettingsPage: tc28DarkOnSettings === 'dark',
    darkOnSearchPage: tc28DarkOnHome === 'dark',
    storedThemeIsDark: tc28Stored === 'dark',
  }, `html data-bs-theme: settings=${tc28DarkOnSettings} home=${tc28DarkOnHome}; stored theme=${tc28Stored}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-29 invalid theme refused
  await banner(page, 'TC-29 · Settings · a theme value the interface never offers. The radios cannot produce it, so the tester submits it the way a crafted request would', 1200);
  await nav(page, 'settings');
  const status29 = await craftPost(page, 'settings-update', { theme: 'neon' });
  const body29 = await page.locator('body').innerText();
  const tc29Stored = sql(`SELECT theme FROM user_preferences WHERE user_id = ${idOf(A.email)}`);
  await shot(page, '17-tc29-unknown-theme-rejected.png');
  record('TC-29', 'Unknown theme value refused', 'Rejected with a message; stored appearance unchanged', {
    rejectionMessageShown: body29.includes('Choose either the light or the dark appearance.'),
    storedThemeStillDark: tc29Stored === 'dark',
    noThemeColumnOverwritten: tc29Stored !== 'neon',
  }, `crafted POST answered HTTP ${status29}, stored theme after it = ${tc29Stored}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-30 missing CSRF token
  await banner(page, 'TC-30 · Settings · saving without the request token, as a cross-site form would');
  const token30 = await page.locator('input[name="_csrf"]').first().inputValue();
  await page.evaluate((token) => new Promise((done) => {
    const body = new URLSearchParams({ _csrf: token.slice(0, -8), theme: 'light' });
    fetch('/index.php?action=settings-update', {
      method: 'post', body, headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, credentials: 'same-origin',
    }).then((r) => { window.__tc30 = { status: r.status, text: '' }; return r.text(); })
      .then((t) => { window.__tc30.text = t; done(); });
  }), token30);
  const tc30 = await page.evaluate(() => window.__tc30);
  const tc30Stored = sql(`SELECT theme FROM user_preferences WHERE user_id = ${idOf(A.email)}`);
  record('TC-30', 'Settings save needs the token', 'A wrong token is refused and nothing is stored', {
    httpStatus400: tc30.status === 400,
    refusalTextReturned: tc30.text.includes('Invalid request token'),
    storedThemeUnchanged: tc30Stored === 'dark',
  }, `answered HTTP ${tc30.status}, stored theme still = ${tc30Stored}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-31 settings needs a login
  await banner(page, 'TC-31 · Settings · an anonymous visitor asks for the page directly');
  await logout(page);
  await nav(page, 'settings');
  const tc31Url = page.url();
  const tc31HasThemeForm = await page.locator('input[name="theme"]').count();
  await shot(page, '18-tc31-guest-bounced-to-login.png');
  record('TC-31', 'Settings is login-guarded', 'Anonymous visitor reaches the login page, not Settings', {
    redirectedToLogin: tc31Url.includes('action=login'),
    noSettingsControlsShown: tc31HasThemeForm === 0,
  }, `landed on ${tc31Url}, theme controls = ${tc31HasThemeForm}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-32 saved search
  await login(page, A);
  await banner(page, 'TC-32 · Saved searches · a label longer than the form allows, then a valid one, then the same label again');
  const status32Long = await craftPost(page, 'save-search', { area: 'Maadi', label: 'x'.repeat(81) });
  await settle(page);
  const rowsAfterLong = count(`SELECT COUNT(*) FROM saved_searches WHERE user_id = ${idOf(A.email)}`);
  await nav(page, 'home');
  // The area and price controls live in the visible GET form; the save form's own copies of
  // them are hidden fields that only carry the filters already on screen, so the tester drives
  // the search the way a user does and then names it.
  const searchAndSave = async (label, maxPrice) => {
    await page.fill('form.filter-card input[name="area"]', 'Maadi');
    // A price range needs a currency to mean anything, and the controller says so, so the
    // tester names one exactly as a user comparing prices would.
    await page.selectOption('form.filter-card select[name="currency"]', 'EGP');
    await page.fill('form.filter-card input[name="max_price"]', maxPrice);
    await Promise.all([page.waitForLoadState('domcontentloaded'), page.click('form.filter-card button')]);
    await page.fill('form.save-search input[name="label"]', label);
    await Promise.all([page.waitForLoadState('domcontentloaded'), page.click('form.save-search button')]);
    await settle(page);
  };
  await searchAndSave('Maadi under 12000', '12000');
  const savedRow = sql(`SELECT CONCAT(label,'|',area,'|',IFNULL(max_price,'null')) FROM saved_searches WHERE user_id = ${idOf(A.email)}`);
  // Repeating the same label on the same form is the update path the unique key exists for.
  await searchAndSave('Maadi under 12000', '9000');
  const rowsAfterRepeat = count(`SELECT COUNT(*) FROM saved_searches WHERE user_id = ${idOf(A.email)}`);
  const savedRowAgain = sql(`SELECT CONCAT(label,'|',area,'|',IFNULL(max_price,'null')) FROM saved_searches WHERE user_id = ${idOf(A.email)}`);
  await nav(page, 'settings');
  const tc32Listed = (await page.locator('body').innerText()).includes('Maadi under 12000');
  await shot(page, '19-tc32-saved-search-listed.png');
  record('TC-32', 'Saved search stores once', 'Over-long label rejected; repeating a label updates one row', {
    overLongLabelSavedNothing: rowsAfterLong === 0,
    exactlyOneRowAfterRepeatingTheLabel: rowsAfterRepeat === 1,
    firstSaveStoredTheFilters: savedRow === 'Maadi under 12000|Maadi|12000.00',
    repeatUpdatedThatSameRow: savedRowAgain === 'Maadi under 12000|Maadi|9000.00',
    settingsPageListsIt: tc32Listed,
  }, `crafted POST answered HTTP ${status32Long}; stored row after save = ${savedRow}; after repeat = ${savedRowAgain}`);
  await clearBanner(page);

  // ------------------------------------------------------------ TC-33 another account cannot delete it
  await logout(page);
  await login(page, B);
  const savedId = count(`SELECT id FROM saved_searches WHERE user_id = ${idOf(A.email)}`);
  await banner(page, `TC-33 · Saved searches · account B deletes row #${savedId}, which belongs to account A. The Settings page never offers that button, so the request is crafted`, 1200);
  const status33 = await craftPost(page, 'remove-saved-search', { id: savedId });
  await settle(page);
  const tc33StillThere = count(`SELECT COUNT(*) FROM saved_searches WHERE id = ${savedId}`);
  await shot(page, '20-tc33-foreign-row-survives.png');
  record('TC-33', 'Another account cannot delete it', 'Deleting by id alone removes nothing belonging to someone else', {
    rowStillExistsAfterForeignDelete: tc33StillThere === 1,
    attackerSeesNoErrorPage: status33 === 200 || status33 === 303,
  }, `crafted POST answered HTTP ${status33}, rows with that id afterwards = ${tc33StillThere}`);
  await clearBanner(page);

  await banner(page, 'Desktop guard tests finished · next clip checks the mobile layout', 2400);
  // The recording is only final once the context is closed; copying before that
  // yields a truncated file.
  const desktopVideo = page.video();
  await context.close();
  await moveVideo(desktopVideo, '01-guard-tests-desktop.webm');

  // ------------------------------------------------------------ TC-19 mobile width
  const mobile = await browser.newContext({
    recordVideo: { dir: path.resolve('./video-mobile'), size: { width: 390, height: 844 } },
    viewport: { width: 390, height: 844 },
    isMobile: true,
    hasTouch: true,
  });
  const m = await mobile.newPage();
  watch(m);
  await nav(m, 'home');
  await banner(m, 'TC-19 · Responsive UI · 390 x 844 viewport, no zoom', 2600);

  const measure = async (label, file) => {
    await clearBanner(m);
    await m.waitForTimeout(600);
    const box = await m.evaluate(() => ({
      scrollWidth: document.documentElement.scrollWidth,
      innerWidth: window.innerWidth,
    }));
    box.overflow = box.scrollWidth - box.innerWidth;
    await shot(m, file);
    await banner(m, `${label}: page scrollWidth ${box.scrollWidth}px vs viewport ${box.innerWidth}px → overflow ${box.overflow}px`, 2100);
    return box;
  };

  const home = await measure('Search page', '13-tc19-mobile-home.png');
  await nav(m, `show&id=${listingId}`);
  const detail = await measure('Listing detail page', '14-tc19-mobile-detail.png');
  await clearBanner(m);
  await login(m, C);
  await nav(m, 'create');
  await banner(m, 'Listing form at mobile width', 1200);
  const post = await measure('Listing form', '15-tc19-mobile-form.png');
  const usable = [home, detail, post].every((v) => v.overflow <= 1);
  await clearBanner(m);
  record('TC-19', 'Mobile width stays usable', 'Controls usable, no horizontal page overflow', {
    noOverflowOnSearchPage: home.overflow <= 1,
    noOverflowOnDetailPage: detail.overflow <= 1,
    noOverflowOnListingForm: post.overflow <= 1,
  }, `overflow px (home/detail/form) = ${home.overflow}/${detail.overflow}/${post.overflow} at 390 x 844`);

  const mobileVideo = m.video();
  await mobile.close();
  await moveVideo(mobileVideo, '02-responsive-mobile.webm');
  await browser.close();

  // ------------------------------------------------------------ cleanup
  const photoFiles = sql(`SELECT file_name FROM listing_photos WHERE listing_id = ${listingId}`);
  sql(`DELETE FROM interests WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM listing_ratings WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM saved_searches WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM user_preferences WHERE user_id IN (SELECT id FROM users WHERE email IN (${inList}))`);
  sql(`DELETE FROM listing_photos WHERE listing_id = ${listingId}`);
  sql(`DELETE FROM listings WHERE id = ${listingId}`);
  sql(`DELETE FROM users WHERE email IN (${inList})`);
  console.log(`cleanup: removed ${TEST_EMAILS.length} test accounts, listing #${listingId}, photos [${photoFiles || 'none uploaded'}]`);
  console.log(`cleanup: remaining users=${count('SELECT COUNT(*) FROM users')} listings=${count('SELECT COUNT(*) FROM listings')}`);

  fs.writeFileSync(path.join(OUT, 'results.json'), JSON.stringify(results, null, 2));
  console.log('\n--- summary ---');
  results.forEach((r) => console.log(`${r.verdict}  ${r.id}  ${r.title}  |  ${r.detail}`));
  console.log(`pass=${results.filter((r) => r.verdict === 'PASS').length}/${results.length}`);
})().catch((error) => {
  console.error('SCRIPT ERROR', error);
  process.exit(1);
});
