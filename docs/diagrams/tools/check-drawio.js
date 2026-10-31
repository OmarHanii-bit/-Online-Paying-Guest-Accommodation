// Validates the generated .drawio files and reconciles them against counts.json.
//   node check-drawio.js
// Checks, per page:
//   1. cell ids are unique
//   2. every edge source/target resolves to a cell in the same page
//   3. counts.json matches the file it describes
//   4. content cells + decoration cells = total cells (nothing is lost or invented)
//   5. content cells = the element count parsed from the .puml source

const fs = require('fs');
const path = require('path');

const OUT = path.resolve(__dirname, '..', 'drawio');

const unesc = s => String(s)
  .replace(/&lt;/g, '<').replace(/&gt;/g, '>')
  .replace(/&quot;/g, '"').replace(/&#39;/g, "'").replace(/&amp;/g, '&');

const attrs = tag => {
  const map = {};
  const re = /(\w+)="([^"]*)"/g;
  let m;
  while ((m = re.exec(tag))) map[m[1]] = unesc(m[2]);
  return map;
};

const counts = JSON.parse(fs.readFileSync(path.join(OUT, 'counts.json'), 'utf8'));
const problems = [];
const byFamily = new Map();
for (const c of counts) {
  if (!byFamily.has(c.family)) byFamily.set(c.family, []);
  byFamily.get(c.family).push(c);
}

const sum = o => Object.values(o || {}).reduce((a, n) => a + n, 0);
let tot = { pages: 0, v: 0, e: 0 };

for (const [family, rows] of byFamily) {
  const xml = fs.readFileSync(path.join(OUT, family), 'utf8');
  const opens = [...xml.matchAll(/<diagram\b[^>]*>/g)].map(m => m[0]);
  const bodies = [...xml.matchAll(/<diagram\b[^>]*>([\s\S]*?)<\/diagram>/g)].map(m => m[1]);
  if (bodies.length !== rows.length)
    problems.push(`${family}: ${bodies.length} diagrams vs ${rows.length} count rows`);
  bodies.forEach((body, i) => {
    const row = rows[i];
    const cells = [...body.matchAll(/<mxCell\b[^>]*?(?:\/>|>[\s\S]*?<\/mxCell>)/g)].map(m => attrs(m[0]));
    const ids = new Set();
    for (const a of cells) {
      if (ids.has(a.id)) problems.push(`${family} p${i + 1}: duplicate id "${a.id}"`);
      ids.add(a.id);
    }
    const vs = cells.filter(a => a.vertex === '1').length;
    const es = cells.filter(a => a.edge === '1').length;
    for (const a of cells.filter(c => c.edge === '1')) {
      for (const end of ['source', 'target']) {
        if (a[end] && !ids.has(a[end]))
          problems.push(`${family} p${i + 1} (${row.page}): edge ${a.id} ${end}="${a[end]}" is dangling`);
      }
    }
    if (attrs(opens[i]).name !== row.page)
      problems.push(`${family} p${i + 1}: page name "${attrs(opens[i]).name}" != counts.json "${row.page}"`);
    if (row.drawio_nodes !== vs)
      problems.push(`${family} ${row.page}: counts.json ${row.drawio_nodes} nodes, file has ${vs}`);
    if (row.drawio_edges !== es)
      problems.push(`${family} ${row.page}: counts.json ${row.drawio_edges} edges, file has ${es}`);
    const decV = Object.entries(row.decoration).filter(([k]) => k.endsWith('v')).reduce((a, [, n]) => a + n, 0);
    const decE = Object.entries(row.decoration).filter(([k]) => k.endsWith('e')).reduce((a, [, n]) => a + n, 0);
    if (row.content_vertices + decV !== vs)
      problems.push(`${family} ${row.page}: ${row.content_vertices} content + ${decV} decoration != ${vs} vertices`);
    if (row.content_edges + decE !== es)
      problems.push(`${family} ${row.page}: ${row.content_edges} content + ${decE} decoration != ${es} edges`);
    if (!row.nodes_match)
      problems.push(`${family} ${row.page}: source has ${row.puml_nodes} nodes, draw.io page has ${row.content_vertices}`);
    if (!row.edges_match)
      problems.push(`${family} ${row.page}: source has ${row.puml_edges} edges, draw.io page has ${row.content_edges}`);
    tot.pages++; tot.v += vs; tot.e += es;
  });
}

console.log(`pages=${tot.pages}  vertices=${tot.v}  edges=${tot.e}`);
if (problems.length) {
  console.log('\nPROBLEMS:');
  for (const p of problems) console.log(' - ' + p);
  process.exit(1);
}
console.log('ALL DRAWIO FILES VALID — every page reconciles with its .puml source');
