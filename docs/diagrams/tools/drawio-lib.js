// Minimal Draw.io (mxGraph) XML writer used by make-drawio.js.
// Output is uncompressed <mxfile><diagram><mxGraphModel> so the files stay
// diff-able and open directly in diagrams.net / draw.io Desktop.

const fs = require('fs');
const path = require('path');

const esc = s => String(s == null ? '' : s)
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
  .replace(/"/g, '&quot;');

// label helper: \n becomes a <br> that is then escaped, so the value attribute
// stays well-formed XML — draw.io unescapes it and honours the break under html=1
const L = s => esc(String(s == null ? '' : s).replace(/\n/g, '<br>'));

const PALETTE = {
  ink: '#1F2933',
  line: '#52677A',
  border: '#284B63',
  soft: '#426A83',
  fill: '#FFFFFF',
  tint: '#F1F6FA',
  note: '#FFF9D6',
  noteBorder: '#BFA843',
  muted: '#8A99A8'
};

const base = `html=1;whiteSpace=wrap;fontSize=12;fontColor=${PALETTE.ink};`;

const S = {
  actor: `shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;outlineConnect=0;${base}fillColor=${PALETTE.fill};strokeColor=${PALETTE.border};`,
  usecase: `ellipse;${base}fillColor=${PALETTE.tint};strokeColor=${PALETTE.soft};`,
  box: `rounded=0;${base}fillColor=${PALETTE.fill};strokeColor=${PALETTE.border};`,
  soft: `rounded=0;${base}fillColor=${PALETTE.tint};strokeColor=${PALETTE.soft};`,
  entity: `rounded=0;${base}fillColor=${PALETTE.fill};strokeColor=${PALETTE.border};align=left;verticalAlign=top;spacing=6;spacingTop=4;fontSize=11;`,
  artifact: `shape=component;${base}fillColor=${PALETTE.tint};strokeColor=${PALETTE.soft};`,
  diamond: `rhombus;${base}fillColor=${PALETTE.fill};strokeColor=${PALETTE.soft};fontSize=11;`,
  start: `ellipse;fillColor=${PALETTE.ink};strokeColor=${PALETTE.ink};html=1;`,
  stop: `shape=doubleCircle;fillColor=${PALETTE.ink};strokeColor=${PALETTE.ink};html=1;`,
  merge: `rhombus;fillColor=${PALETTE.fill};strokeColor=${PALETTE.ink};html=1;`,
  note: `shape=note;${base}fillColor=${PALETTE.note};strokeColor=${PALETTE.noteBorder};align=left;spacing=8;verticalAlign=top;fontSize=11;`,
  title: `text;${base}align=left;fontSize=16;fontStyle=1;`,
  text: `text;${base}align=left;fontSize=11;`,
  lifeline: `shape=umlLifeline;participant=umlActor;${base}verticalAlign=top;spacingTop=36;fillColor=${PALETTE.fill};strokeColor=${PALETTE.border};size=30;`,
  lifelineBox: `shape=umlLifeline;${base}verticalAlign=top;spacingTop=4;fillColor=${PALETTE.tint};strokeColor=${PALETTE.border};size=36;`,
  frame: `shape=umlFrame;width=120;height=26;${base}fillColor=none;strokeColor=${PALETTE.soft};verticalAlign=top;align=left;spacingLeft=6;verticalAlign=bottom;fontSize=11;`
};

const E = {
  assoc: `endArrow=none;`,
  nav: `endArrow=open;`,
  general: `endArrow=block;endFill=0;`,
  real: `dashed=1;endArrow=block;endFill=0;`,
  depend: `dashed=1;endArrow=open;`,
  compose: `startArrow=diamondThin;startFill=1;startSize=12;endArrow=none;`,
  aggregate: `startArrow=diamondThin;startFill=0;startSize=12;endArrow=none;`,
  msg: `endArrow=block;`,
  reply: `dashed=1;endArrow=open;`,
  noteLink: `dashed=1;endArrow=none;strokeColor=${PALETTE.muted};`,
  flow: `endArrow=block;`,
  erOne: `startArrow=ERone;endArrow=ERone;`,
  one: `startArrow=ERone;`,
  many: `endArrow=ERmany;`
};

const edgeStyle = kind =>
  `${kind}${kind.startsWith('shape') ? '' : ''}rounded=0;jettySize=auto;html=1;fontSize=11;fontColor=${PALETTE.ink};strokeColor=${PALETTE.line};`;

class Doc {
  constructor(title) {
    this.title = title;
    this.pages = [];
  }

  page(name) {
    const p = { name, cells: [], tags: [], n: 0 };
    this.pages.push(p);
    this.p = p;
    return this;
  }

  tag(t) { this.tag_ = t; }

  id(prefix) {
    this.p.n += 1;
    return `${prefix || 'c'}${this.p.n}`;
  }

  v(style, x, y, w, h, label, id) {
    let cellId = id || this.id('v');
    if (this.p.cells.some(c => c.includes(`id="${cellId}"`))) cellId = this.id('v');
    this.p.tags.push(this.tag_ || 'nodes');
    this.p.cells.push(
      `<mxCell id="${cellId}" value="${L(label)}" style="${style}" vertex="1" parent="1">` +
      `<mxGeometry x="${x}" y="${y}" width="${w}" height="${h}" as="geometry"/></mxCell>`
    );
    return cellId;
  }

  e(style, src, tgt, label, opts = {}) {
    const cellId = this.id('e');
    this.p.tags.push(this.tag_ || 'rels');
    const points = opts.points && opts.points.length
      ? `<Array as="points">${opts.points.map(pt => `<mxPoint x="${pt[0]}" y="${pt[1]}"/>`).join('')}</Array>`
      : '';
    const geo = `<mxGeometry relative="1" as="geometry">${points}</mxGeometry>`;
    this.p.cells.push(
      `<mxCell id="${cellId}" value="${L(label)}" style="${edgeStyle(style)}${opts.extra || ''}" ` +
      `edge="1" parent="1" source="${src}" target="${tgt}">${geo}</mxCell>`
    );
    return cellId;
  }

  // edge between two absolute points — used by sequence messages so the
  // geometry never depends on auto-routing
  eAbs(style, x1, y1, x2, y2, label, opts = {}) {
    const cellId = this.id('a');
    this.p.tags.push(this.tag_ || 'rels');
    const points = opts.points && opts.points.length
      ? `<Array as="points">${opts.points.map(pt => `<mxPoint x="${pt[0]}" y="${pt[1]}"/>`).join('')}</Array>`
      : '';
    this.p.cells.push(
      `<mxCell id="${cellId}" value="${L(label)}" style="${edgeStyle(style)}${opts.extra || ''}" edge="1" parent="1">` +
      `<mxGeometry relative="1" as="geometry">` +
      `<mxPoint x="${x1}" y="${y1}" as="sourcePoint"/><mxPoint x="${x2}" y="${y2}" as="targetPoint"/>` +
      points +
      `</mxGeometry></mxCell>`
    );
    return cellId;
  }

  heading(text) {
    if (!text) return;
    const prev = this.tag_;
    this.tag('heading');
    this.v(S.title, 40, 20, 1000, 28, text);
    this.tag(prev);
  }

  // per-page breakdown: how many cells each drawing stage emitted
  stats() {
    const out = {};
    this.p.cells.forEach((c, i) => {
      const t = this.p.tags[i] || 'nodes';
      const kind = c.includes('vertex="1"') ? 'v' : 'e';
      out[t + kind] = (out[t + kind] || 0) + 1;
    });
    return out;
  }

  toXML() {
    const diagrams = this.pages.map((p, i) =>
      `<diagram id="page-${i + 1}" name="${esc(p.name)}">` +
      `<mxGraphModel dx="1200" dy="800" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1600" pageHeight="1200" math="0" shadow="0">` +
      `<root><mxCell id="0"/><mxCell id="1" parent="0"/>${p.cells.join('')}</root>` +
      `</mxGraphModel></diagram>`
    ).join('');
    return `<mxfile host="qoder-agent" modified="${new Date().toISOString()}" agent="make-drawio.js" version="24.7.7" type="device">${diagrams}</mxfile>\n`;
  }

  save(outDir) {
    fs.mkdirSync(outDir, { recursive: true });
    const file = path.join(outDir, this.title);
    fs.writeFileSync(file, this.toXML());
    const nodes = this.pages.reduce((a, p) => a + p.cells.filter(c => c.includes('vertex="1"')).length, 0);
    const edges = this.pages.reduce((a, p) => a + p.cells.filter(c => c.includes('edge="1"')).length, 0);
    return { file, pages: this.pages.length, nodes, edges };
  }
}

module.exports = { Doc, S, E, PALETTE, L, esc, edgeStyle };
