// PlantUML -> Draw.io converter for the project's diagram set.
// Reads docs/diagrams/src/*.puml (generated from docs/design.md) and emits
// editable multi-page .drawio files, one per graded diagram family.
//
// Rationale: parsing the .puml keeps the two formats content-identical by
// construction, so node/edge counts can be reconciled automatically.

const fs = require('fs');
const path = require('path');
const { Doc, S, E, PALETTE } = require('./drawio-lib.js');

const ROOT = path.resolve(__dirname, '..', '..', '..');
const SRC = path.join(ROOT, 'docs', 'diagrams', 'src');
const OUT = path.join(ROOT, 'docs', 'diagrams', 'drawio');

// ---------------------------------------------------------------- parsing

const strip = line => {
  let t = line.trim();
  if (!t || t.startsWith("'")) return null;
  if (/^@startuml|^@enduml|^skinparam|^hide |^show |^left to right|^allowmixing|^title |^bottom to top|^top to bottom/.test(t)) return null;
  return t;
};

const titleOf = lines => {
  const hit = lines.map(l => l.trim()).find(l => /^title /.test(l));
  return hit ? hit.slice(6).trim() : '';
};

const qname = s => {
  const m = s.match(/^"((?:[^"\\]|\\.)*)"\s+as\s+(\w+)/);
  if (m) return { id: m[2], label: m[1].replace(/\\n/g, '\n') };
  const bare = s.match(/^(\w+)$/);
  if (bare) return { id: bare[1], label: bare[1] };
  const m2 = s.match(/^"(.*)"$/);
  if (m2) return { id: m2[1].replace(/\W/g, '_'), label: m2[1] };
  return { id: s.replace(/\W/g, '_'), label: s };
};

const OPS = [
  '<|--', '--|>', '<|..', '..|>',
  '*--', '*-->', '--*', 'o--', '--o', 'o-->',
  '<-->', '-->', '<--', '..>', '<..', '--', '..', '.up.>', '.down.>',
  '||--o{', '|o--o{', '}o--||', '}o--o{', '||--||', '}|--|}', '|o--||',
  '<|--', '-|>', '->', '<-'
].sort((a, b) => b.length - a.length);

const findOp = t => {
  for (const op of OPS) {
    const i = t.indexOf(op);
    if (i > 0 && i + op.length < t.length) {
      // require the operator to sit between two operands, not inside a label
      if (!/[A-Za-z0-9_}\]"']\s*$/.test(t.slice(0, i))) continue;
      return { op, left: t.slice(0, i).trim(), rest: t.slice(i + op.length).trim() };
    }
  }
  return null;
};

const splitRelation = t => {
  const cut = t.indexOf(':');
  const head = cut === -1 ? t : t.slice(0, cut);
  const label = cut === -1 ? '' : t.slice(cut + 1).trim();
  const found = findOp(head);
  if (!found) return null;
  return { left: found.left, op: found.op, right: found.rest, label };
};

const multiplicities = side => {
  const out = [];
  const re = /"([^"]*)"|(\d+\.\.\*|\d+\.\.\d+|\*|\d+)/g;
  let m;
  while ((m = re.exec(side))) out.push(m[1] || m[2]);
  return out;
};

const classify = op => {
  const o = op.replace(/\s+/g, '');
  if (o.includes('|>')) return o.includes('.') ? 'real' : 'general';
  if (o.startsWith('*') || o.endsWith('*')) return 'compose';
  if (/^o[-.]/.test(o) || /[-.]o$/.test(o)) return 'aggregate';
  if (/[}{]/.test(o) || /^[|o]{1,2}--|--[|o]{1,2}$/.test(o)) return 'er';
  if (o.includes('..')) return 'depend';
  if (o.includes('<') && o.includes('>')) return 'assoc';
  if (o === '--') return 'assoc';
  return 'nav';
};

// entity/class member blocks
const parseMembers = lines => {
  const out = [];
  let i = 0;
  while (i < lines.length) {
    const t = lines[i].trim();
    const head = t.match(/^(entity|class|interface|abstract|object|database|usecase|state|component|artifact|node|actor|participant|boundary|control|queue|storage|folder|file|enum|annotation)\s+(.+?)\s*\{$/);
    if (head) {
      const kind = head[1];
      const nm = qname(head[2]);
      const body = [];
      i += 1;
      let depth = 1;
      while (i < lines.length) {
        const b = lines[i].trim();
        if (b === '}') { depth -= 1; if (!depth) break; }
        if (b.endsWith('{')) depth += 1;
        body.push(b);
        i += 1;
      }
      out.push({ kind, ...nm, body });
    }
    i += 1;
  }
  return out;
};

const parse = text => {
  const lines = text.split('\n');
  const members = parseMembers(lines);
  const memberIds = new Set(members.map(m => m.id));
  const rels = [];
  const notes = [];
  const packages = [];
  const singles = [];

  let inNote = null;
  let inPackage = null;
  let inLegend = null;
  let legendRows = null;
  const predeclared = new Map();
  for (const raw of lines) {
    let t = strip(raw);
    if (!t) continue;
    t = t.replace(/^\[([^\]]+)\]\s+as\s+(\w+)\s*$/, 'component "$1" as $2');

    if (inNote) {
      if (/^end note$/.test(t)) { inNote.text = inNote.text.join('\n').trim(); notes.push(inNote); inNote = null; }
      else inNote.text.push(raw.replace(/^\s+/, ''));
      continue;
    }
    const nm = t.match(/^note\s+(right|left|top|bottom|over)\s+of\s+(.+)$/);
    if (nm) { inNote = { side: nm[1], of: qname(nm[2].trim()).id, text: [] }; continue; }

    if (/^legend\b/.test(t)) { inLegend = []; continue; }
    if (/^end\s*legend\b/.test(t)) { legendRows = inLegend; inLegend = null; continue; }
    if (inLegend) { inLegend.push(t.replace(/`/g, '')); continue; }

    if (inPackage) {
      if (t === '}') { packages.push(inPackage); inPackage = null; }
      else {
        const alias = t.match(/\bas\s+(\w+)\s*$/);
        const kind = t.match(/^(component|entity|class|database|artifact|node|folder|file|queue|storage|interface|usecase|actor)\b/);
        const id = alias ? alias[1] : qname(t).id;
        inPackage.members.push(id);
        if (!predeclared.has(id)) {
          const lbl = t.match(/"([^"]*)"/);
          predeclared.set(id, { kind: kind ? kind[1] : 'component', label: lbl ? lbl[1] : id, body: [] });
        }
      }
      continue;
    }
    const pm = t.match(/^package\s+(.+?)\s*\{$/) || t.match(/^rectangle\s+(.+?)\s*\{$/) || t.match(/^box\s+(.+?)\s*\{$/);
    if (pm) { const n = qname(pm[1]); inPackage = { id: n.id, label: n.label, members: [] }; continue; }

    if (memberIds.has(qname(t).id) && !/[.]{2}|--|>/.test(t)) continue;
    if (/^(entity|class|interface|object|database|usecase|state|component|artifact|node|participant|boundary|control|queue|storage|folder|file|enum|actor|abstract)\s/.test(t)) {
      if (!t.endsWith('{')) singles.push(t);
      continue;
    }
    if (/^\}?\s*(end note|end package|end box|end member|end legend)/.test(t)) continue;

    const rel = splitRelation(t);
    if (rel && rel.right) {
      const from = qname(rel.left.replace(/"[^"]*"\s*$/, '').trim()).id;
      const to = qname(rel.right.replace(/^\s*"[^"]*"/, '').trim()).id;
      rels.push({
        from, to,
        label: rel.label,
        kind: classify(rel.op),
        op: rel.op,
        mult: [...multiplicities(rel.left), ...multiplicities(rel.right)]
      });
      continue;
    }
    singles.push(t);
  }

  // declared names for non-braced nodes (actor X, usecase "L" as Y, database X)
  const declared = new Map();
  for (const [k, v] of predeclared) declared.set(k, v);
  for (const m of members) declared.set(m.id, { kind: m.kind, label: m.label, body: m.body });
  for (const t of [...rels.map(r => [r.from, r.to]).flat(), ...notes.map(n => n.of)]) {
    if (!declared.has(t)) {
      const hit = singles.find(s => {
        const m = s.match(new RegExp('^(actor|usecase|database|participant|entity|node|component|artifact|state|object|folder|queue|storage|boundary|control)\\s+' + t + '$'));
        return !!m;
      });
      declared.set(t, { kind: hit ? hit.match(/^\w+/)[0] : 'node', label: t });
    }
  }
  for (const t of singles) {
    const m = t.match(/^(actor|usecase|database|participant|entity|node|component|artifact|state|object|folder|queue|storage|boundary|control|interface|annotation|enum)\s+(.+)$/);
    if (m && !/^".*"\s+as\s+\w+\s*\{/.test(m[2])) {
      const n = qname(m[2]);
      if (!declared.has(n.id)) declared.set(n.id, { kind: m[1], label: n.label, body: [] });
    }
  }
  if (inPackage) packages.push(inPackage);
  return { title: titleOf(lines), declared, rels, notes, packages, members, singles, legend: legendRows || [] };
};

// ---------------------------------------------------------------- layout

const styleFor = kind => ({
  actor: S.actor, usecase: S.usecase, entity: S.entity, database: S.entity,
  class: S.entity, interface: S.entity, abstract: S.entity, enum: S.entity,
  object: S.entity, state: S.soft, component: S.box, artifact: S.artifact,
  node: S.box, folder: S.box, queue: S.box, storage: S.box, file: S.box,
  participant: S.box, boundary: S.box, control: S.box, rectangle: S.box,
  package: S.box, box: S.box, node_: S.box, start: S.start, stop: S.stop
}[kind] || S.box);

const sizeFor = (node) => {
  const kind = node.kind;
  if (kind === 'actor') return [70, 90];
  if (kind === 'start' || kind === 'stop') return [30, 30];
  if (kind === 'usecase') return [180, 70];
  if (kind === 'state') return [200, 60];
  if (['entity', 'database', 'class', 'interface', 'object', 'enum', 'abstract'].includes(kind)) {
    const rows = Math.max(3, (node.body || []).filter(Boolean).length + 1);
    return [240, Math.min(320, 30 + rows * 16)];
  }
  return [200, 60];
};

const htmlLabel = node => {
  const body = (node.body || []).map(b => b.trim()).filter(Boolean);
  if (!body.length) return node.label;
  const rows = body.map(b => {
    if (/^--+$/.test(b)) return '<hr size="1"/>';
    const pk = /<<PK>>/.test(b);
    const fk = /<<FK>>/.test(b);
    const txt = b.replace(/\\n/g, ' ');
    return `<div>${txt.replace(/</g, m => m)}</div>`;
  });
  return `<b>${node.label}</b>${rows.join('')}`;
};

const grid = (doc, nodes, opts) => {
  doc.tag('nodes');
  const { cols = 4, x0 = 60, y0 = 90, gx = 40, gy = 40, width = null } = opts;
  const placed = new Map();
  let col = 0, row = 0, rowH = 0;
  for (const n of nodes) {
    const [w, h] = width ? [width, 60] : sizeFor(n);
    const x = x0 + col * (gx + 260);
    const y = y0 + row * (rowH + gy);
    const id = doc.v(styleFor(n.kind), x, y, w, h, n.html || htmlLabel(n), n.id);
    placed.set(n.id, { x, y, w, h });
    rowH = Math.max(rowH, h);
    col += 1;
    if (col >= cols) { col = 0; row += 1; rowH = 0; }
  }
  return placed;
};

const edgeStyleFor = rel => {
  switch (rel.kind) {
    case 'general': return E.general;
    case 'real': return E.real;
    case 'compose': return E.compose;
    case 'aggregate': return E.aggregate;
    case 'depend': return E.depend;
    case 'nav': return E.nav;
    case 'er': {
      const o = rel.op.replace(/\s+/g, '');
      const l = /[}{]/.test(o) ? 'ERmany' : (/\|o|o\|/.test(o) ? 'ERzeroOrOne' : 'ERone');
      const r = /[}{]/.test(o) ? 'ERmany' : (/\|o|o\|/.test(o) ? 'ERzeroOrOne' : 'ERone');
      return `startArrow=${l};endArrow=${r};`;
    }
    default: return E.assoc;
  }
};

const wire = (doc, rels) => {
  doc.tag('rels');
  for (const r of rels) {
    const has = id => doc.p.cells.some(c => c.includes(`id="${id}"`) && (c.includes(`id="${id}" value=`) || c.includes(`id="${id}"`)));
    if (!has(r.from) || !has(r.to)) {
      console.warn(`   [wire] skipped ${r.from} -> ${r.to} : ${(r.label || '').slice(0, 40)} (endpoint not placed)`);
      continue;
    }
    const label = [r.label, r.mult && r.mult.join(' ')].filter(Boolean).join('  ');
    doc.e(edgeStyleFor(r) + 'orthogonalLoop=1;rounded=0;elbow=vertical;edgeStyle=orthogonalEdgeStyle;', r.from, r.to, label);
  }
};

const drawNotes = (doc, notes, placed) => {
  let y = 60;
  for (const n of notes) {
    const anchor = placed.get(n.of);
    if (!anchor) continue;
    const w = 260;
    const h = Math.max(60, 24 + n.text.split('\n').length * 14);
    const x = anchor.x + anchor.w + 40;
    doc.tag('notes');
    const id = doc.v(S.note, x, Math.max(y, anchor.y), w, h, n.text.replace(/`/g, ''));
    doc.tag('noteLinks');
    doc.e(E.noteLink, n.of, id, '');
    y = Math.max(y, anchor.y) + h + 30;
  }
};

const drawLegend = (doc, legend) => {
  if (!legend || !legend.length) return;
  const cells = doc.p.cells;
  let maxY = 0;
  for (const c of cells) {
    const m = c.match(/<mxGeometry x="[-\d.]+" y="([-\d.]+)" width="\d+" height="(\d+)"/);
    if (m && c.includes('vertex="1"')) maxY = Math.max(maxY, +m[1] + +m[2]);
  }
  doc.tag('legend');
  // labels render as HTML in draw.io, so the notation operators must survive
  // one extra layer of escaping to appear literally rather than as tags
  const html = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  doc.v(`shape=note;html=1;whiteSpace=wrap;fontSize=11;fontColor=${PALETTE.ink};fillColor=${PALETTE.note};strokeColor=${PALETTE.noteBorder};align=left;spacing=10;verticalAlign=top;`,
    60, maxY + 40, 620, 40 + legend.length * 16,
    'Notation legend\n' + legend.map(html).join('\n'));
};

const drawPackages = (doc, packages, placed) => {
  doc.tag('packages');
  for (const p of packages) {
    const pts = p.members.map(m => placed.get(m)).filter(Boolean);
    if (!pts.length) continue;
    const x = Math.min(...pts.map(q => q.x)) - 20;
    const y = Math.min(...pts.map(q => q.y)) - 34;
    const w = Math.max(...pts.map(q => q.x + q.w)) + 20 - x;
    const h = Math.max(...pts.map(q => q.y + q.h)) + 20 - y;
    doc.v(`rounded=0;html=1;whiteSpace=wrap;fillColor=none;strokeColor=${PALETTE.border};verticalAlign=top;align=left;fontSize=12;dashed=1;spacing=6;`,
      x, y, w, h, p.label, 'pkg_' + p.id);
  }
};

module.exports = { parse, grid, wire, drawNotes, drawPackages, drawLegend, styleFor, htmlLabel, strip, qname, classify };

if (require.main === module) {
  const files = fs.readdirSync(SRC).filter(f => f.endsWith('.puml')).sort();
  for (const f of files) {
    const r = parse(fs.readFileSync(path.join(SRC, f), 'utf8'));
    const ids = new Set(r.declared.keys());
    const dangling = r.rels.filter(x => !ids.has(x.from) || !ids.has(x.to));
    console.log(`${f.padEnd(52)} nodes=${String(r.declared.size).padStart(3)} rels=${String(r.rels.length).padStart(3)} notes=${r.notes.length} pkg=${r.packages.length} dangling=${dangling.length}`);
    if (process.argv[2] === '-v' && dangling.length) {
      for (const d of dangling) console.log('   DANGLING', d.from, '->', d.to, '|', d.label.slice(0, 40));
    }
    if (process.argv[2] === '-vv') for (const x of r.rels) console.log(`   ${x.from} -${x.kind}-> ${x.to} : ${x.label.slice(0, 40)}`);
  }
}
