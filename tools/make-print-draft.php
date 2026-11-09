<?php
declare(strict_types=1);

/**
 * Converter: docs/SRS.md + docs/design.md + docs/CHECKLIST.md into one print-ready HTML draft,
 * with each PlantUML fence replaced by its rendered PNG. No dependencies, no network.
 *   php tools/make-print-draft.php        (run from the repository root)
 * Re-run it after editing any of the three Markdown files; docs/report-print.html is generated,
 * so hand-editing it is lost on the next run.
 */

$docs = dirname(__DIR__) . '/docs';
$out = $docs . '/report-print.html';

$index = json_decode((string) file_get_contents($docs . '/diagrams/src/index.json'), true);
$figures = [];
foreach ($index as $entry) {
    // Normalise so "2.2 Register, then log in" and "2.2 Register, then log in" meet in the middle.
    $key = preg_replace("/[’']/u", '', $entry['section']);
    $key = preg_replace('/\s+/', ' ', $key);
    $png = basename($entry['file'], '.puml') . '.png';
    $dimensions = getimagesize($docs . '/diagrams/png/' . $png);
    if ($dimensions === false) {
        throw new RuntimeException('Could not read diagram dimensions for ' . $png);
    }
    $figures[strtolower(trim($key))] = [
        'file' => $png,
        'ratio' => $dimensions[0] / $dimensions[1],
    ];
}

function inlineMarkdown(string $text): string
{
    $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = preg_replace('/`([^`]+)`/', '<code>$1</code>', $html);
    $html = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $html);
    // Relative .md links point inside this same document; image-free otherwise.
    $html = preg_replace_callback(
        '/\[([^\]]+)\]\(([^)]+)\)/',
        static function (array $m): string {
            $target = $m[2];
            if (preg_match('/^(?:\.\.\/)?docs\//', $target) || str_ends_with($target, '.md')) {
                return '<span class="xref">' . $m[1] . '</span>';
            }
            return '<a href="' . $target . '">' . $m[1] . '</a>';
        },
        $html
    );
    return $html;
}

function renderDiagramFigure(string $heading, array $figure): string
{
    $png = $figure['file'];
    $sourceFile = basename($png, '.png') . '.puml';
    $shape = $figure['ratio'] < 0.85
        ? 'portrait'
        : ($figure['ratio'] > 2.2 ? 'wide' : ($figure['ratio'] > 1.25 ? 'landscape' : 'square'));
    $safeHeading = htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $imageUrl = 'diagrams/png/' . rawurlencode($png);

    return '<figure class="diagram diagram--' . $shape . '"><a class="diagram-image-link" href="' . $imageUrl
        . '" aria-label="Open full-size diagram: ' . $safeHeading . '"><img src="' . $imageUrl . '" alt="'
        . $safeHeading . '"></a><figcaption>' . inlineMarkdown($heading)
        . '<span class="figure-source">Editable source: <code>diagrams/src/' . $sourceFile
        . '</code> · <code>diagrams/drawio/</code></span></figcaption></figure>';
}

/**
 * A block parser for the subset of Markdown these three files actually use: headings, unordered
 * lists, pipe tables, fenced code, and paragraphs.
 */
function renderMarkdown(string $markdown, array $figures): string
{
    // Split on newlines only. Never \R: PCRE also treats the single byte 0x85 as NEL, and that
    // byte is the tail of U+2705, so \R cuts every check-mark emoji in half.
    $lines = preg_split("/\r\n|\n|\r/", $markdown);
    $html = [];
    $heading = '';
    $count = count($lines);
    $i = 0;
    while ($i < $count) {
        $line = $lines[$i];
        if (preg_match('/^(#{1,4})\s+(.*)$/', $line, $m)) {
            $level = strlen($m[1]);
            $heading = trim($m[2]);
            if ($heading === '1.1 Visitor use cases') {
                $fullUseCase = $figures['1 use-case diagram (full-size source)'] ?? null;
                if ($fullUseCase !== null) {
                    $html[] = renderDiagramFigure('1. Use-case diagram (full-size source)', $fullUseCase);
                }
            }
            $html[] = "<h{$level}>" . inlineMarkdown($heading) . "</h{$level}>";
            $i++;
            continue;
        }
        if (preg_match('/^```/', $line)) {
            $language = strtolower(substr($line, 3));
            $body = [];
            $i++;
            while ($i < $count && !preg_match('/^```/', $lines[$i])) {
                $body[] = $lines[$i];
                $i++;
            }
            $i++; // the closing fence
            $source = implode("\n", $body);
            if ($language === 'plantuml') {
                $key = strtolower(trim(preg_replace('/\s+/', ' ', preg_replace("/[’']/u", '', $heading))));
                $key = preg_replace('/^(\d+(?:\.\d+)?)\.?\s+/', '$1 ', $key);
                $figure = $figures[$key] ?? null;
                if ($figure !== null) {
                    $html[] = renderDiagramFigure($heading, $figure);
                } else {
                    $html[] = '<p class="warn">No rendered figure found for the heading <code>' . htmlspecialchars($heading, ENT_QUOTES) . '</code>; the source follows.</p><pre>' . htmlspecialchars($source, ENT_QUOTES) . '</pre>';
                }
            } else {
                $html[] = '<pre>' . htmlspecialchars($source, ENT_QUOTES) . '</pre>';
            }
            continue;
        }
        if (preg_match('/^\s*\|/', $line)) {
            $rows = [];
            while ($i < $count && preg_match('/^\s*\|/', $lines[$i])) {
                $cells = array_map('trim', preg_split('/\s*\|\s*/', trim(trim($lines[$i]), '|')));
                if (!preg_match('/^[\s:|-]+$/', implode('|', $cells))) {
                    $rows[] = $cells;
                }
                $i++;
            }
            if ($rows !== []) {
                $columnCount = max(array_map('count', $rows));
                $tableClass = $columnCount > 4 ? ' class="table--wide"' : '';
                $html[] = '<table' . $tableClass . '>';
                $html[] = '<thead><tr>' . implode('', array_map(static fn (string $c): string => '<th>' . inlineMarkdown($c) . '</th>', $rows[0])) . '</tr></thead>';
                $html[] = '<tbody>' . implode('', array_map(
                    static fn (array $r): string => '<tr>' . implode('', array_map(static fn (string $c): string => '<td>' . inlineMarkdown($c) . '</td>', $r)) . '</tr>',
                    array_slice($rows, 1)
                )) . '</tbody></table>';
            }
            continue;
        }
        if (preg_match('/^[-*]\s+/', $line)) {
            $items = [];
            while ($i < $count && preg_match('/^[-*]\s+/', $lines[$i])) {
                $items[] = '<li>' . inlineMarkdown(preg_replace('/^[-*]\s+/', '', $lines[$i])) . '</li>';
                $i++;
            }
            $html[] = '<ul>' . implode('', $items) . '</ul>';
            continue;
        }
        if (trim($line) === '') {
            $i++;
            continue;
        }
        $paragraph = [];
        while ($i < $count && trim($lines[$i]) !== '' && !preg_match('/^(#{1,4}\s|```|\s*\||[-*]\s)/', $lines[$i])) {
            $paragraph[] = $lines[$i];
            $i++;
        }
        $html[] = '<p>' . inlineMarkdown(implode(' ', $paragraph)) . '</p>';
    }

    return implode("\n", $html);
}

$parts = [
    ['SRS.md', 'Software Requirements Specification'],
    ['design.md', 'Design document — Phase 1 and Phase 2'],
    ['CHECKLIST.md', 'Submission checklist'],
];

$body = [];
foreach ($parts as [$file, $label]) {
    $markdown = (string) file_get_contents($docs . '/' . $file);
    // The files start with their own title line; the cover below replaces it, so drop the first h1.
    $markdown = preg_replace('/^#\s.+?\r?\n/', '', $markdown, 1);
    $body[] = '<section class="part"><h1 class="part-title">' . htmlspecialchars($label, ENT_QUOTES) . '</h1>'
        . renderMarkdown($markdown, $figures) . '</section>';
}

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Project 15 — Online Paying Guest Accommodation — report draft</title>
<style>
@page { size: A4; margin: 18mm 16mm; }
@page diagram-landscape { size: A4 landscape; margin: 10mm; }
@page diagram-portrait { size: A4 portrait; margin: 12mm; }
@page table-landscape { size: A4 landscape; margin: 12mm; }
* { box-sizing: border-box; }
body { width: calc(100% - 2rem); font-family: "Times New Roman", Times, serif; font-size: 10.5pt; line-height: 1.42; color: #111; margin: 0 auto; max-width: 178mm; }
h1 { font-size: 14pt; margin: 1.4em 0 .5em; }
h2 { font-size: 12pt; margin: 1.3em 0 .4em; }
h3 { font-size: 11pt; margin: 1.1em 0 .35em; }
h4 { font-size: 10.5pt; margin: 1em 0 .3em; font-style: italic; }
h1, h2, h3, h4 { break-after: avoid; }
p, ul, ol { orphans: 3; widows: 3; }
ul { padding-left: 1.3em; margin: .4em 0 .8em; }
code, pre { font-family: "Consolas", "DejaVu Sans Mono", monospace; font-size: 8.6pt; }
code { background: #f1f1f1; padding: 0 2px; }
pre { background: #fafafa; border: 1px solid #ddd; padding: 7px 9px; white-space: pre-wrap; break-inside: avoid; }
table { border-collapse: collapse; width: 100%; margin: .6em 0 1em; font-size: 8.8pt; }
th, td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; text-align: left; overflow-wrap: anywhere; }
th { background: #eee; }
thead { display: table-header-group; }
tr { break-inside: avoid; }
table.table--wide { page: table-landscape; table-layout: fixed; font-size: 8pt; }
table.table--wide th, table.table--wide td { padding: 4px 5px; }
body { counter-reset: figure; }
figure.diagram {
  page: diagram-portrait;
  counter-increment: figure;
  min-width: 0;
  margin: 1.1em 0 1.4em;
  padding: clamp(10px, 2.5vw, 14px);
  border: 1px solid #d6dde5;
  border-radius: 4px;
  background: #fff;
  break-inside: avoid;
}
figure.diagram a.diagram-image-link { display: block; width: fit-content; max-width: 100%; margin: 0 auto 9px; line-height: 0; }
figure.diagram a:focus-visible { outline: 3px solid #315a7d; outline-offset: 3px; }
figure.diagram img { display: block; width: auto; max-width: 100%; height: auto; object-fit: contain; }
figcaption {
  box-sizing: border-box;
  width: 100%;
  padding-top: 8px;
  border-top: 1px solid #e5e9ee;
  color: #263445;
  font-size: 9pt;
  font-weight: 600;
  line-height: 1.35;
  text-align: left;
}
figcaption::before { content: "Figure " counter(figure) " · "; color: #315a7d; }
.figure-source { display: block; margin-top: 3px; color: #667586; font-size: 8pt; font-weight: 400; }
.figure-source code { background: transparent; padding: 0; }
.part { break-before: page; }
.cover { text-align: left; }
.cover .course { font-size: 11pt; letter-spacing: .02em; text-transform: uppercase; color: #333; }
.cover h1 { font-size: 18pt; text-align: center; margin: .6em 0 .2em; }
.cover .subtitle { text-align: center; font-size: 12pt; margin-bottom: 2em; }
table.meta { font-size: 10pt; width: 100%; }
table.meta th { width: 30%; background: none; border-left: none; border-right: none; border-top: none; }
table.meta td { border-left: none; border-right: none; border-top: none; }
.xref { font-style: italic; }
.note { border: 1px solid #999; background: #f7f7f7; padding: 8px 10px; font-size: 9.4pt; }
@media print {
  body { width: auto; max-width: none; }
  table { width: 100%; }
  table.table--wide { break-inside: auto; }
  figure.diagram {
    width: 100%;
    margin: 0;
    padding: 6mm;
    border: 0;
    border-radius: 0;
    break-before: page;
    break-inside: avoid-page;
    page-break-inside: avoid;
  }
  figure.diagram a.diagram-image-link { width: auto; max-width: 100%; margin: 0 auto 6mm; }
  figure.diagram img { width: auto; max-width: 100%; height: auto; }
  figure.diagram--portrait { page: diagram-portrait; }
  figure.diagram--portrait img { max-height: 220mm; }
  figure.diagram--square,
  figure.diagram--landscape,
  figure.diagram--wide { page: diagram-landscape; }
  figure.diagram--square img,
  figure.diagram--landscape img,
  figure.diagram--wide img { max-height: 145mm; }
  figcaption { width: 100%; }
}
</style>
</head>
<body>
<section class="cover">
  <p class="course">Project 15 · Online Paying Guest Accommodation</p>
  <h1>Requirements, design and test report</h1>
  <p class="subtitle">Printable draft of <code>docs/SRS.md</code>, <code>docs/design.md</code> and <code>docs/CHECKLIST.md</code></p>
  <table class="meta">
    <tr><th>Module</th><td>Object Oriented Programming (PHP 8.2, MySQL/MariaDB, Bootstrap 5)</td></tr>
    <tr><th>Members</th><td>Member 1 — Full name: ______; Roll no.: ______; Requirements and documentation · Member 2 — Full name: ______; Roll no.: ______; Analysis and diagrams · Member 3 — Full name: ______; Roll no.: ______; Data and design · Member 4 — Full name: ______; Roll no.: ______; Implementation and verification</td></tr>
    <tr><th>Week 5 report</th><td>200–500 words, roles included</td></tr>
    <tr><th>Submission</th><td>The generated IEEE Word reports are separate deliverables; this combined draft is for review and printing</td></tr>
  </table>
  <p class="note"><strong>Before submitting:</strong> only your own work may be handed in; suspected plagiarism is referred to the Faculty under procedures that can fail the whole course. Sign in to the IEEE template with your own account, fill the member table above, and delete this note.</p>
</section>
HTML
    . implode("\n", $body) . "\n</body>\n</html>\n";

file_put_contents($out, $html);
printf("wrote %s (%d bytes, %d lines)\n", $out, strlen($html), substr_count($html, "\n"));
printf("figures matched: %d of %d known renderings\n", count($figures), count($index));
