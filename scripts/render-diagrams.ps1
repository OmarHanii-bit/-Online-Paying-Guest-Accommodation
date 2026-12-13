$ErrorActionPreference = "Stop"
$drawio = "C:\Users\omarh\AppData\Local\Programs\draw.io\draw.io.exe"
$java = "$env:TEMP\opga-tools\jdk21\jdk-21.0.13.1+2\bin\java.exe"
$plantuml = "$env:TEMP\opga-tools\plantuml.jar"
$outDir = (Resolve-Path "docs\diagrams\png").Path

Write-Host "Exporting Draw.io diagrams..."
Get-ChildItem "docs\diagrams\drawio" -Filter "*.drawio" | ForEach-Object {
    $target = Join-Path $outDir ($_.BaseName + ".png")
    $p = Start-Process -FilePath $drawio -ArgumentList "-x", "-f", "png", "-s", "2", "-b", "18", "-o", "`"$target`"", "`"$($_.FullName)`"" -Wait -PassThru
    if ($p.ExitCode -ne 0 -or -not (Test-Path $target)) {
        throw "Draw.io export failed for $($_.Name)"
    }
    Write-Host "  OK $($_.Name) -> $($_.BaseName).png"
}

Write-Host "Exporting PlantUML diagrams..."
$pumlFiles = Get-ChildItem "docs\diagrams\puml" -Filter "*.puml" | Where-Object { $_.Name -ne "style.puml" } | ForEach-Object { $_.FullName }
& $java -DPLANTUML_LIMIT_SIZE=8192 -jar $plantuml -tpng -o $outDir $pumlFiles
if ($LASTEXITCODE -ne 0) { throw "PlantUML export failed" }
Write-Host "All diagrams exported cleanly!"
