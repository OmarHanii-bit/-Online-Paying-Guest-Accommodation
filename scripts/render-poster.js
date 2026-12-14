const { chromium } = require('playwright');
const path = require('path');
const { pathToFileURL } = require('url');
const fs = require('fs');

(async () => {
  const root = path.resolve(__dirname, '..');
  const html = path.join(root, 'POSTER.html');
  const pdf = path.join(root, 'docs', 'poster', 'OPGA-Phase2-Poster-60x100.pdf');
  const preview = path.join(root, 'docs', 'poster', 'OPGA-Phase2-Poster-preview.png');

  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const page = await browser.newPage({ viewport: { width: 2268, height: 3780 }, deviceScaleFactor: 1 });
  await page.goto(pathToFileURL(html).href, { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(800);

  const layout = await page.evaluate(() => {
    const poster = document.querySelector('.poster');
    const rect = poster.getBoundingClientRect();
    const sections = [...document.querySelectorAll('.poster > *')].map((el) => {
      const r = el.getBoundingClientRect();
      return { cls: el.className, top: Math.round(r.top), bottom: Math.round(r.bottom), height: Math.round(r.height) };
    });
    const images = [...document.images].map((img) => ({
      src: img.getAttribute('src'), complete: img.complete, w: img.naturalWidth, h: img.naturalHeight,
    }));
    return {
      viewport: { w: window.innerWidth, h: window.innerHeight },
      body: { scrollW: document.body.scrollWidth, scrollH: document.body.scrollHeight },
      poster: { top: Math.round(rect.top), bottom: Math.round(rect.bottom), height: Math.round(rect.height) },
      sections,
      images,
    };
  });
  console.log(JSON.stringify(layout, null, 2));
  fs.writeFileSync(path.join(root, 'docs', 'poster', 'layout.json'), JSON.stringify(layout, null, 2));

  await page.screenshot({ path: preview, fullPage: false, scale: 'css' });
  await page.pdf({
    path: pdf,
    width: '60cm',
    height: '100cm',
    margin: { top: '0', right: '0', bottom: '0', left: '0' },
    printBackground: true,
    preferCSSPageSize: true,
  });
  await browser.close();
  console.log('PDF:', pdf, fs.statSync(pdf).size);
  console.log('Preview:', preview, fs.statSync(preview).size);
})();
