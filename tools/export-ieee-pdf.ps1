<#
Exports an IEEE Word report to PDF with Word's own print engine, so the submitted PDF is
reproducible and never comes from a hand-saved or "Reduce File Size" copy — the two steps
that dropped 11 of the 35 diagrams last time.

    powershell -ExecutionPolicy Bypass -File tools\export-ieee-pdf.ps1
    powershell -ExecutionPolicy Bypass -File tools\export-ieee-pdf.ps1 -Docx docs\IEEE-SRS-Phase2.docx

It refuses to run while Word is open: automating Word attaches to the running instance, and
the cleanup call would close a window that may still hold unsaved edits.
#>
param(
    [string]$Docx = "docs\IEEE-SRS-Phase1.docx",
    [string]$Pdf = ""
)

$ErrorActionPreference = "Stop"

if (Get-Process WINWORD -ErrorAction SilentlyContinue) {
    Write-Error "Word is still open. Save or close every window first - this script must not share the Word instance with unsaved work."
    exit 1
}

$docxPath = (Resolve-Path $Docx).Path
if (-not $Pdf) { $Pdf = [System.IO.Path]::ChangeExtension($docxPath, ".pdf") }
$pdfPath = [System.IO.Path]::GetFullPath($Pdf)

Add-Type -AssemblyName System.IO.Compression.FileSystem
$package = [System.IO.Compression.ZipFile]::OpenRead($docxPath)
try {
    $documentXmlEntry = $package.GetEntry('word/document.xml')
    if (-not $documentXmlEntry) { throw 'The Word document has no word/document.xml part.' }
    $reader = [System.IO.StreamReader]::new($documentXmlEntry.Open())
    try { $documentXml = $reader.ReadToEnd() } finally { $reader.Dispose() }
} finally {
    $package.Dispose()
}
$figureCount = [regex]::Matches($documentXml, '<wp:inline\b').Count
# Two legal builds: every diagram inline, or none inline with all 35 cited as album plates.
$plateCount = [regex]::Matches($documentXml, 'diagram album, plate \d+').Count
if ($figureCount -ne 35 -and -not ($figureCount -eq 0 -and $plateCount -eq 35)) {
    throw "Expected either 35 inline diagrams or 35 album-plate citations. Found $figureCount inline, $plateCount plates. No PDF was exported."
}
$delivery = if ($figureCount) { "$figureCount inline diagrams" } else { "$plateCount album plates cited" }

$word = New-Object -ComObject Word.Application
$word.Visible = $false
try {
    # Word on this machine has no Options.UpdateFieldsBeforePrint, and a read-only document
    # cannot refresh its own TOC field, so the fields are updated on a throwaway copy opened
    # read-write. The submitted .docx is never written to, but its PDF gets real page numbers.
    $tmp = Join-Path $env:TEMP ([System.IO.Path]::GetFileNameWithoutExtension($docxPath) + ".fields.docx")
    Copy-Item $docxPath $tmp -Force
    $document = $word.Documents.Open($tmp, $false, $false)
    try {
        $tocs = $document.TablesOfContents.Count
        for ($i = 1; $i -le $tocs; $i++) { [void]$document.TablesOfContents.Item($i).Update() }
        [void]$document.Fields.Update()
        # 17 = wdExportFormatPDF, 0 = wdExportOptimizeForPrint (full resolution, no downsampling)
        $document.ExportAsFixedFormat($pdfPath, 17, $false, 0)
    } finally {
        $document.Close($false)   # discard, never save over the .docx
        Remove-Item $tmp -Force -ErrorAction SilentlyContinue
    }
} finally {
    $word.Quit()
    [void][System.Runtime.InteropServices.Marshal]::ReleaseComObject($word)
}

$size = (Get-Item $pdfPath).Length
$sizeKb = [math]::Round($size / 1024, 1)
Write-Host ('wrote {0} ({1} KB; {2} in source)' -f $pdfPath, $sizeKb, $delivery)
