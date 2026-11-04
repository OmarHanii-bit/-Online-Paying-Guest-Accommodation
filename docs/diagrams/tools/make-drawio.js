// Emits the editable Draw.io delivery set from the PlantUML sources.
//   node make-drawio.js            -> docs/diagrams/drawio/*.drawio + counts.json
// Families: sequence/SSD, activity, state, and a generic node/edge renderer
// for use-case, ER, class, object, communication and architecture views.

const fs = require('fs');
const path = require('path');
const { Doc, S, E, PALETTE } = require('./drawio-lib.js');
const core = require('./puml2drawio-core.js');

const ROOT = path.resolve(__dirname, '..', '..', '..');
const SRC = path.join(ROOT, 'docs', 'diagrams', 'src');
const OUT = path.join(ROOT, 'docs', 'diagrams', 'drawio');

const read = f => fs.readFileSync(path.join(SRC, f), 'utf8');
const rawLines = text => text.split('\n').map(l => l.trim()).filter(l => l && !l.startsWith("'"));

// ---------------------------------------------------------------- sequence

const PART_KW = /^(actor|participant|boundary|control|entity|database|collections|queue)\s+(.+)$/;

const parseSeq = text => {
  const parts = [];
  const byId = new Map();
  const items = [];
  const lines = rawLines(text);
  for (let li = 0; li < lines.length; li++) {
    const t = lines[li];
    if (/^@start|^@enduml|^skinparam|^hide|^allowmixing|^title |^end note$/.test(t)) continue;
    let m = t.match(PART_KW);
    if (m && !/->|-->|:/.test(t)) {
      const n = core.qname(m[2]);
      if (!byId.has(n.id)) {
        const p = { id: n.id, label: n.label, actor: m[1] === 'actor' };
        parts.push(p); byId.set(n.id, p);
      }
      continue;
    }
    if (/^(alt|opt|loop|par|break|critical|group)\b/.test(t)) {
      items.push({ type: 'frag', op: t.split(/\s+/)[0], label: t.replace(/^\w+\s*/, '') });
      continue;
    }
    if (/^else\b/.test(t)) { items.push({ type: 'else', label: t.replace(/^else\s*/, '') }); continue; }
    if (/^end$/.test(t)) { items.push({ type: 'end' }); continue; }
    m = t.match(/^ref over\s+(.+?)\s*:\s*(.*)$/);
    if (m) { items.push({ type: 'ref', span: m[1].split(',').map(s => core.qname(s.trim()).id), label: m[2] }); continue; }
    m = t.match(/^note\s+(over|right|left)\s+(?:of\s+)?(.+)$/);
    if (m) {
      const inline = m[2].match(/^(.+?):\s*(.+)$/);
      if (inline) {
        items.push({ type: 'note', of: core.qname(inline[1].trim()).id, text: inline[2].replace(/`/g, '') });
        continue;
      }
      const body = [];
      let i = li + 1;
      while (i < lines.length && !/^end note$/.test(lines[i])) { body.push(lines[i].replace(/^`/, '')); i++; }
      li = i;
      items.push({ type: 'note', of: core.qname(m[2]).id, text: body.join('\n').replace(/`/g, '') });
      continue;
    }
    m = t.match(/^(\w+)\s*(-->|->|<--|<-|-->|-\))\s*(\w+)\s*(?::\s*(.*))?$/);
    if (m) {
      for (const id of [m[1], m[3]]) if (!byId.has(id)) { const p = { id, label: id }; parts.push(p); byId.set(id, p); }
      items.push({ type: 'msg', from: m[1], to: m[3], label: (m[4] || '').trim(), reply: m[2].includes('>') && m[2].length === 3 });
      continue;
    }
    console.warn('   [seq] unparsed: ' + t.slice(0, 70));
  }
  return { title: core.parse(text).title, parts, items };
};

const renderSeq = (doc, seq, opts = {}) => {
  doc.heading(seq.title || opts.name);
  const colW = 240, x0 = 60, top = 70, rowH = 46;
  const x = id => x0 + seq.parts.findIndex(p => p.id === id) * colW + colW / 2 - 10;
  const msgs = seq.items.filter(i => i.type === 'msg' || i.type === 'ref');
  const h = Math.max(320, top + 60 + msgs.length * rowH + 60);
  seq.parts.forEach((p, i) => {
    doc.tag('nodes');
    doc.v(p.actor ? S.lifeline : S.lifelineBox, x0 + i * colW, top, colW - 40, h, p.label, 'll_' + p.id);
  });
  let y = top + 70, k = 0;
  const open = [];
  const fragStart = new Map();
  for (const it of seq.items) {
    if (it.type === 'msg') {
      doc.tag('msgs');
      const a = x(it.from), b = x(it.to);
      if (it.from === it.to) {
        doc.eAbs(it.reply ? E.reply : E.msg, a, y, a, y + 24, it.label, { points: [[a + 90, y], [a + 90, y + 24]] });
      } else {
        doc.eAbs(it.reply ? E.reply : E.msg, a, y, b, y, it.label);
      }
      y += rowH; k++;
    } else if (it.type === 'ref') {
      doc.tag('msgs');
      const ids = it.span.map(s => x(s));
      doc.eAbs(E.depend, Math.min(...ids), y, Math.max(...ids), y, 'ref: ' + it.label);
      y += rowH; k++;
    } else if (it.type === 'frag') {
      open.push(it); fragStart.set(it, y - 14);
    } else if (it.type === 'else') {
      doc.tag('dividers');
      const top2 = fragStart.get(open[open.length - 1]);
      doc.eAbs(E.assoc + 'dashed=1;', x0, y - 12, x0 + (seq.parts.length - 1) * colW + colW - 60, y - 12, 'else ' + it.label);
      y += 14;
    } else if (it.type === 'end') {
      const fr = open.pop();
      if (!fr) continue;
      doc.tag('frames');
      const sy = fragStart.get(fr);
      doc.v(S.frame, x0 - 10, sy, seq.parts.length * colW - 30, Math.max(60, y - sy + 10),
        `${fr.op.toUpperCase()} [${fr.label}]`);
    } else if (it.type === 'note') {
      doc.tag('notes');
      const a = x(it.of);
      doc.v(S.note, a + 30, y - 20, 230, Math.max(48, 22 + it.text.split('\n').length * 14), it.text.replace(/`/g, ''));
      y += 30;
    }
  }
};

// ---------------------------------------------------------------- activity

const parseAct = text => {
  const lines = rawLines(text);
  const nodes = [];
  const edges = [];
  const lanes = [];
  let lane = null;
  let i = 0;
  const stack = [];
  let prev = null;
  const link = (a, b, label) => { if (a && b) edges.push({ from: a, to: b, label }); };

  while (i < lines.length) {
    const t = lines[i];
    if (/^@start|^@enduml|^skinparam|^title |^hide|^allowmixing/.test(t)) { i++; continue; }
    let m = t.match(/^\|(.+)\|$/);
    if (m) {
      const name = m[1];
      if (!lanes.includes(name)) lanes.push(name);
      lane = name;
      i++; continue;
    }
    if (t === 'start') { nodes.push({ id: 'start', kind: 'start', lane }); link(prev, 'start'); prev = 'start'; i++; continue; }
    if (t === 'stop') { nodes.push({ id: 'stop', kind: 'stop', lane }); link(prev, 'stop'); prev = null; i++; continue; }
    if (/^repeat$/.test(t)) {
      const id = 'rd' + nodes.length;
      nodes.push({ id, kind: 'merge', lane, label: '' });
      stack.push({ type: 'repeat', id, body: [], head: prev });
      link(prev, id); prev = id; i++; continue;
    }
    if (/^repeatwhile/.test(t)) {
      const fr = stack[stack.length - 1];
      const label = (t.match(/\((.*)\)/) || [])[1] || '';
      const id = 'rw' + nodes.length;
      nodes.push({ id, kind: 'diamond', lane, label: label });
      link(prev, id);
      link(id, fr.id, 'yes');
      edges.push({ from: id, to: 'EXIT:' + (fr.nextId = fr.nextId || 'after' + nodes.length), label: 'no' });
      fr.exit = id;
      stack.pop();
      prev = id;
      i++; continue;
    }
    if (/^if\s*\(/.test(t)) {
      const cond = (t.match(/^if\s*\((.*)\)\s*then/) || [])[1] || t;
      const yes = (t.match(/then\s*\((.*)\)/) || [])[1] || 'yes';
      const id = 'if' + nodes.length;
      nodes.push({ id, kind: 'diamond', lane, label: cond });
      link(prev, id);
      stack.push({ type: 'if', id, yes, entry: prev, lastYes: null });
      i++; continue;
    }
    if (/^else\b/.test(t)) {
      const fr = stack[stack.length - 1];
      const no = (t.match(/else\s*\((.*)\)/) || [])[1] || t.replace(/^else\s*/, '') || 'no';
      fr.lastYes = prev; fr.no = no; fr.branchFrom = prev;
      prev = fr.id;
      fr._pending = true;
      i++; continue;
    }
    if (/^endif$/.test(t)) {
      const fr = stack.pop();
      const id = 'en' + nodes.length;
      nodes.push({ id, kind: 'merge', lane, label: '' });
      if (fr.lastYes) link(fr.lastYes, id); else link(fr.id, id, fr.yes);
      if (fr.no) link(fr.branchFrom, id, fr.no);
      prev = id;
      i++; continue;
    }
    if (/^:/.test(t)) {
      let body = t.slice(1);
      let j = i;
      while (!/;$/.test(body) && j + 1 < lines.length) { j++; body += '\n' + lines[j]; }
      const label = body.replace(/;$/, '').trim();
      const id = 'a' + nodes.length;
      nodes.push({ id, kind: 'act', lane, label });
      const fr = stack[stack.length - 1];
      if (fr && fr.type === 'if' && fr._pending) { link(fr.id, id, fr.yes); fr._pending = false; fr.lastYes = null; }
      else link(prev, id);
      prev = id;
      if (fr && fr.type === 'repeat' && !fr.first) fr.first = id;
      i = j + 1; continue;
    }
    i++;
  }
  return { title: core.parse(text).title, nodes, edges, lanes: lanes.length ? lanes : [null] };
}

const renderAct = (doc, act) => {
  doc.heading(act.title);
  const laneW = 320, x0 = 60, y0 = 110, rowH = 90;
  const laneX = idx => x0 + idx * laneW;
  if (act.lanes[0] !== null) {
    const maxY = act.nodes.length * rowH;
    doc.tag('lanes');
    act.lanes.forEach((name, idx) => {
      doc.v(`swimlane;horizontal=0;html=1;whiteSpace=wrap;fillColor=none;strokeColor=${PALETTE.border};fontSize=13;`,
        laneX(idx) - 20, y0 - 40, laneW - 20, maxY + 120, name);
    });
  }
  const pos = new Map();
  let y = y0;
  for (const n of act.nodes) {
    const laneIdx = Math.max(0, act.lanes.indexOf(n.lane));
    const x = laneX(laneIdx) + 40;
    doc.tag(n.kind === 'merge' ? 'joins' : 'nodes');
    if (n.kind === 'start' || n.kind === 'stop') doc.v(S[n.kind], x + 40, y, 28, 28, '', n.id);
    else if (n.kind === 'diamond') doc.v(S.diamond, x, y, 240, 70, n.label, n.id);
    else if (n.kind === 'merge') doc.v(S.merge, x + 100, y + 10, 40, 40, '', n.id);
    else doc.v(S.box, x, y, 240, 56, n.label, n.id);
    pos.set(n.id, { x, y });
    y += n.kind === 'diamond' ? rowH + 20 : rowH;
  }
  doc.tag('rels');
  for (const e of act.edges) {
    const a = pos.get(e.from), b = pos.get(e.to);
    if (!a || !b) continue;
    doc.e(E.flow + 'edgeStyle=orthogonalEdgeStyle;elbow=vertical;orthogonalLoop=1;', e.from, e.to, e.label);
  }
};

// ---------------------------------------------------------------- state

const renderState = (doc, parsed) => {
  doc.heading(parsed.title);
  const nodes = [...parsed.declared.entries()].map(([id, n]) => ({ id, ...n }));
  for (const n of nodes) {
    if (n.id === 'START') { n.kind = 'start'; n.label = ''; }
    if (n.id === 'END') { n.kind = 'stop'; n.label = ''; }
  }
  const placed = core.grid(doc, nodes, { cols: 3, x0: 100, y0: 150, gx: 120, gy: 60 });
  doc.tag('rels');
  for (const r of parsed.rels) {
    doc.e(E.flow + 'edgeStyle=orthogonalEdgeStyle;elbow=vertical;orthogonalLoop=1;', r.from, r.to, r.label.replace(/\\n/g, '\n'));
  }
  core.drawNotes(doc, parsed.notes, placed);
  core.drawLegend(doc, parsed.legend);
};

// ---------------------------------------------------------------- generic

const renderGeneric = (doc, parsed, opts = {}) => {
  doc.heading(parsed.title || opts.name);
  const nodes = [...parsed.declared.entries()].map(([id, n]) => ({ id, ...n }));
  const placed = core.grid(doc, nodes, {
    cols: opts.cols || 4,
    x0: 60,
    y0: 150,
    gx: opts.gx != null ? opts.gx : 60,
    gy: 50
  });
  core.drawPackages(doc, parsed.packages, placed);
  core.wire(doc, parsed.rels);
  core.drawNotes(doc, parsed.notes, placed);
  core.drawLegend(doc, parsed.legend);
  return placed;
};

// ---------------------------------------------------------------- driver

const GROUPS = [
  { file: '01-use-case.drawio', match: f => /^(01-0|1-)/.test(f), kind: 'generic', cols: 5, note: 'Phase 1 — use-case diagrams (compact overview + full include/extend view)' },
  { file: '02-activity.drawio', match: f => /^2-/.test(f), kind: 'activity', note: 'Phase 1 — activity diagrams (control flow, branches, loops, swimlanes)' },
  { file: '03-sequence-ssd.drawio', match: f => /^3-/.test(f), kind: 'sequence', note: 'Phase 1 — sequence diagrams and System Sequence Diagrams (SSDs)' },
  { file: '04-er.drawio', match: f => /^4-/.test(f), kind: 'generic', cols: 3, note: 'Phase 1 — physical ER (crow’s foot) and logical relationship model' },
  { file: '05-class.drawio', match: f => /^(6-|7-)/.test(f), kind: 'generic', cols: 4, note: 'Phase 1 + Phase 2 — domain class diagram and MVC implementation class diagram' },
  { file: '06-architecture.drawio', match: f => /^10-/.test(f), kind: 'generic', cols: 4, note: 'Phase 2 — layered structural view and deployment view' },
  { file: '07-bonus-object-communication.drawio', match: f => /^(8-|9-)/.test(f), kind: 'generic', cols: 4, note: 'Bonus — object diagram and communication diagram' },
  { file: '08-state-machines.drawio', match: f => /^15-/.test(f), kind: 'state', cols: 3, note: 'Extra — listing, account and rating lifecycles' },
  { file: '09-data-flow.drawio', match: f => /^17-/.test(f), kind: 'generic', cols: 4, note: 'SRS — Level 0 and Level 1 data-flow diagrams' }
];

const counts = [];
fs.mkdirSync(OUT, { recursive: true });

for (const g of GROUPS) {
  const files = fs.readdirSync(SRC).filter(f => f.endsWith('.puml')).filter(g.match).sort();
  if (!files.length) { console.log('skip ' + g.file + ' (no sources)'); continue; }
  const doc = new Doc(g.file);
  for (const f of files) {
    let text = read(f);
    if (g.kind === 'state') {
      text = text.replace(/\[\*\]\s*(-->|->)/g, 'START $1').replace(/(-->|->)\s*\[\*\]/g, '$1 END');
    }
    const parsed = core.parse(text);
    const name = f.replace(/\.puml$/, '');
    doc.page(name);
    if (g.kind === 'sequence') renderSeq(doc, parseSeq(text), { name });
    else if (g.kind === 'activity') renderAct(doc, parseAct(text));
    else if (g.kind === 'state') renderState(doc, parsed);
    else renderGeneric(doc, parsed, { name, cols: g.cols });
    const cells = doc.p.cells;
    const st = doc.stats();
    const CONTENT = ['nodesv', 'joinsv', 'lanesv', 'relse', 'msgse'];
    const src = g.kind === 'sequence' ? parseSeq(text)
      : g.kind === 'activity' ? parseAct(text)
      : null;
    const pumlNodes = src
      ? (g.kind === 'sequence'
        ? src.parts.length
        : src.nodes.length + (src.lanes[0] === null ? 0 : src.lanes.length))
      : parsed.declared.size;
    const pumlEdges = src ? (g.kind === 'sequence'
      ? src.items.filter(i => i.type === 'msg' || i.type === 'ref').length
      : src.edges.length) : parsed.rels.length;
    const drawnNodes = (st.nodesv || 0) + (st.joinsv || 0) + (st.lanesv || 0);
    const drawnEdges = (st.relse || 0) + (st.msgse || 0);
    counts.push({
      family: g.file, page: name, source: f, kind: g.kind,
      puml_nodes: pumlNodes,
      puml_edges: pumlEdges,
      puml_notes: src ? (g.kind === 'sequence' ? src.items.filter(i => i.type === 'note').length : 0) : parsed.notes.length,
      puml_legend_lines: parsed.legend.length,
      drawio_nodes: cells.filter(c => c.includes('vertex="1"')).length,
      drawio_edges: cells.filter(c => c.includes('edge="1"')).length,
      content_vertices: drawnNodes,
      content_edges: drawnEdges,
      decoration: Object.fromEntries(Object.entries(st).filter(([k, v]) => v && !CONTENT.includes(k))),
      nodes_match: pumlNodes === drawnNodes,
      edges_match: pumlEdges === drawnEdges
    });
  }
  const res = doc.save(OUT);
  console.log(`${g.file.padEnd(42)} pages=${res.pages} nodes=${res.nodes} edges=${res.edges}`);
}

fs.writeFileSync(path.join(OUT, 'counts.json'), JSON.stringify(counts, null, 2) + '\n');
console.log('\nwrote ' + counts.length + ' pages across ' + GROUPS.length + ' files');
