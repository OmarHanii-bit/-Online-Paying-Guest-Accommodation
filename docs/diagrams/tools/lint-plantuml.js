// Structural balance linter for the PlantUML sources (step 2 of the diagram
// pipeline): a tiny stack machine that walks every line and checks that each
// block-opening keyword has a matching closing one. It catches the mistakes
// that make PlantUML render a wrong picture (a missing "end", a stray "else",
// an unbalanced "{") without needing Java, plantuml.jar or a full grammar.
// Reads:  docs/diagrams/src/*.puml (produced by split-puml.js from design.md).
// Writes: nothing. Progress goes to stdout only.
// Note: it reports problems but always exits 0, so read the last line
//       ("ALL BALANCED" vs "PROBLEMS: n") rather than the exit status.
// Run from the repo root:
//   node docs/diagrams/tools/lint-plantuml.js
const fs = require('fs');
const path = require('path');

// Keywords that consume a following "end" (PlantUML's block-with-end form).
const END_WITH_END = ['alt', 'opt', 'loop', 'par', 'break', 'critical', 'neg', 'group', 'if', 'while'];
// Keywords that open a brace-delimited block; kept for documentation, the
// branch below tests the same three names inline.
const BRACED = ['package', 'box', 'rect'];

// first word of a line, i.e. the keyword a branch can switch on
const token = t => (t.match(/\s/) ? t.slice(0, t.search(/\s/)) : t);
// renders the top of the stack for an error message, or 'nothing' when empty
const fmt = top => (top ? top[0] + '@' + top[1] : 'nothing');

let problems = 0;

const SRC = path.resolve(__dirname, '..', 'src');
const files = fs.readdirSync(SRC).filter(f => f.endsWith('.puml')).map(f => path.join(SRC, f));

// One file at a time; each .puml holds exactly one @startuml block. The second
// arm of the ternary would split a bundle into per-diagram bodies, but the filter
// above only ever hands this loop .puml files, so today blocks === [whole file].
for (const file of files) {
  const src = fs.readFileSync(file, 'utf8');
  const blocks = file.endsWith('.puml')
    ? [src]
    : [...src.matchAll(/@startuml([\s\S]*?)@enduml/g)].map(m => m[1]);

  console.log('== ' + file + ' — ' + blocks.length + ' diagrams');

  // label is the diagram number in messages; stack holds what still wants closing,
  // as [keyword, line-opened] pairs, so an error can name the opener it disagrees with.
  blocks.forEach((body, i) => {
    const label = '#' + (i + 1);
    const stack = [];
    body.split('\n').forEach((raw, idx) => {
      const t = raw.trim();
      // blank lines, PlantUML comments and directives (@startuml, skinparam, title)
      // open and close nothing, so they are skipped outright
      if (!t || t.startsWith("'") || t.startsWith('@')) return;
      const tk = token(t);
      const line = idx + 1;

      // --- push side: every form that must be closed later
      if (t.endsWith('{')) { stack.push(['brace', line]); return; }
      if (tk === 'package' || tk === 'box' || tk === 'rect') { stack.push([tk, line]); return; }
      if (END_WITH_END.includes(tk)) { stack.push([tk, line]); return; }
      if (tk === 'fork' || tk === 'join') { stack.push([tk, line]); return; }

      // --- pop side: each closer must agree with what it closes or it is reported
      if (t === '}') {
        const top = stack.pop();
        if (!top || top[0] !== 'brace') { report(label, line, 'brace "' + t + '" closes ' + fmt(top)); }
      } else if (t === 'end') {
        const top = stack.pop();
        if (!top || !END_WITH_END.includes(top[0]) && top[0] !== 'fork' && top[0] !== 'join') {
          report(label, line, 'bare "end" closes ' + fmt(top));
        }
      } else if (t === 'end package' || t === 'end box') {
        const top = stack.pop();
        if (!top || (top[0] !== 'package' && top[0] !== 'box')) {
          report(label, line, '"' + t + '" closes ' + fmt(top));
        }
      } else if (t === 'end if' || tk === 'endif') {
        const top = stack.pop();
        if (!top || top[0] !== 'if') { report(label, line, t + ' closes ' + fmt(top)); }
      } else if (tk === 'endwhile') {
        const top = stack.pop();
        if (!top || top[0] !== 'while') { report(label, line, 'endwhile closes ' + fmt(top)); }
      } else if (t === 'end fork' || t === 'end join') {
        const top = stack.pop();
        if (!top || (top[0] !== 'fork' && top[0] !== 'join')) {
          report(label, line, '"' + t + '" closes ' + fmt(top));
        }
      } else if (tk === 'else' || tk === 'also') {
        const top = stack[stack.length - 1];
        if (!top || !['alt', 'if', 'par', 'break', 'opt'].includes(top[0])) {
          report(label, line, 'orphan "' + tk + '", top=' + fmt(top));
        }
      }
    });
    if (stack.length) {
      report(label, 0, 'UNCLOSED: ' + stack.map(s => s[0] + '@' + s[1]).join(', '));
    }
  });
}

function report(label, line, msg) {
  console.log('  ' + label + (line ? ' line ' + line : '') + ': ' + msg);
  problems++;
}

console.log(problems ? 'PROBLEMS: ' + problems : 'ALL BALANCED');
