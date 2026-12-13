param(
    [string]$Docx = "docs\IEEE-SRS-Phase2.docx",
    [string]$Pdf = "docs\IEEE-SRS-Phase2.pdf"
)

$ErrorActionPreference = "Stop"

if (Get-Process WINWORD -ErrorAction SilentlyContinue) {
    throw "Close Microsoft Word before exporting PDF so automation never touches unsaved work."
}

$docxPath = (Resolve-Path $Docx).Path
$pdfPath = [System.IO.Path]::GetFullPath($Pdf)

$word = New-Object -ComObject Word.Application
$word.Visible = $false
try {
    $tmp = Join-Path $env:TEMP ([System.IO.Path]::GetFileNameWithoutExtension($docxPath) + ".export.docx")
    Copy-Item $docxPath $tmp -Force
    $doc = $word.Documents.Open($tmp, $false, $false)
    try {
        for ($i = 1; $i -le $doc.TablesOfContents.Count; $i++) {
            [void]$doc.TablesOfContents.Item($i).Update()
        }
        [void]$doc.Fields.Update()
        # 17 = wdExportFormatPDF, 0 = wdExportOptimizeForPrint (no downsampling)
        $doc.ExportAsFixedFormat($pdfPath, 17, $false, 0)
    } finally {
        $doc.Close($false)
        Remove-Item $tmp -Force -ErrorAction SilentlyContinue
    }
} finally {
    $word.Quit()
    [void][System.Runtime.InteropServices.Marshal]::ReleaseComObject($word)
}

$sizeKb = [math]::Round((Get-Item $pdfPath).Length / 1024, 1)
Write-Host "Exported $pdfPath ($sizeKb KB)"
