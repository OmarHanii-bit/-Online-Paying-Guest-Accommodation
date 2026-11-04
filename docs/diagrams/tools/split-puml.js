// Splits the PlantUML blocks embedded in docs/design.md into named standalone
// .puml files under docs/diagrams/src/, keyed by their section heading.
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..', '..', '..');
const SRC = path.join(ROOT, 'docs', 'design.md');
const OUT = path.join(ROOT, 'docs', 'diagrams', 'src');

fs.mkdirSync(OUT, { recursive: true });

const lines = fs.readFileSync(SRC, 'utf8').split('\n');
const slug = s => s
  .replace(/^\s*\d+(\.\d+)?\.?\s*/, '')
  .toLowerCase()
  .replace(/[^a-z0-9]+/g, '-')
  .replace(/^-|-$/g, '')
  .slice(0, 42);

let section = 'front';
let number = '';
let inFence = false;
let collecting = false;
let buf = [];
let seq = 0;
const manifest = [];

for (const raw of lines) {
  const line = raw.trimEnd();

  if (!inFence) {
    const head = line.match(/^#{2,3}\s+([\d.]+)?\s*(.+)$/);
    if (head) {
      number = (head[1] || '').replace(/\.$/, '');
      section = head[2];
    }
    if (/^```plantuml\s*$/.test(line)) {
      inFence = true;
      buf = [];
      collecting = false;
      continue;
    }
  } else if (/^```\s*$/.test(line)) {
    inFence = false;
    if (collecting) {
      seq++;
      const num = String(seq).padStart(2, '0');
      const prefix = number ? number.replace(/\./g, '-') : 'x';
      const name = `${prefix}-${num}-${slug(section)}.puml`;
      fs.writeFileSync(path.join(OUT, name), buf.join('\n') + '\n');
      manifest.push({ file: name, section: (number ? number + ' ' : '') + section });
    }
    continue;
  } else {
    if (!collecting && /^@startuml/.test(line.trim())) collecting = true;
    if (collecting) buf.push(line);
  }
}

// the standalone full-size use-case diagram
fs.copyFileSync(path.join(ROOT, 'docs', 'use-case-diagram.puml'), path.join(OUT, '01-0-full-use-case-diagram.puml'));
manifest.push({ file: '01-0-full-use-case-diagram.puml', section: '1 use-case diagram (full-size source)' });

const currentSources = new Set(manifest.map(entry => entry.file));
for (const file of fs.readdirSync(OUT)) {
  if (file.endsWith('.puml') && !currentSources.has(file)) {
    fs.unlinkSync(path.join(OUT, file));
  }
}

fs.writeFileSync(path.join(OUT, 'index.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(manifest.map(m => m.file + '  <-  ' + m.section).join('\n'));
console.log('\ntotal: ' + manifest.length + ' sources');
