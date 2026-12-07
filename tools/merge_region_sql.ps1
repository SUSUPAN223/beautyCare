param(
    [Parameter(Mandatory=$true)][string]$BaseDump,
    [Parameter(Mandatory=$true)][string]$RegionSql,
    [Parameter(Mandatory=$true)][string]$PostalSql,
    [Parameter(Mandatory=$true)][string]$Output
)

$ErrorActionPreference = 'Stop'

function Get-InsertStatements([string]$Path, [string]$Pattern) {
    $content = [System.IO.File]::ReadAllText((Resolve-Path -LiteralPath $Path), [System.Text.Encoding]::UTF8)
    $matches = [regex]::Matches($content, $Pattern)
    if ($matches.Count -eq 0) { throw "No data INSERT statements found in $Path" }
    return ($matches | ForEach-Object { $_.Value }) -join "`r`n`r`n"
}

$basePath = (Resolve-Path -LiteralPath $BaseDump).Path
$dump = [System.IO.File]::ReadAllText($basePath, [System.Text.Encoding]::UTF8)
if ($dump -match '(?im)^\s*DROP\s+(TABLE|DATABASE)\b') {
    throw 'Base dump must not contain DROP TABLE or DROP DATABASE statements.'
}

$regionData = Get-InsertStatements $RegionSql '(?ms)^INSERT INTO wilayah \(kode, nama\)\s*VALUES\s*.*?;'
$postalData = Get-InsertStatements $PostalSql '(?ms)^INSERT INTO wilayah_kodepos\(kode,kodepos\)\s*VALUES\s*.*?;'

$regionData = [regex]::Replace($regionData, '(?i)\bwilayah\s*\(kode,\s*nama\)', '`wilayah` (`kode`, `nama`)')
$postalData = [regex]::Replace($postalData, '(?i)\bwilayah_kodepos\s*\(kode,\s*kodepos\)', '`wilayah_kodepos` (`kode`, `kodepos`)')

$marker = 'COMMIT;'
$commitIndex = $dump.LastIndexOf($marker, [System.StringComparison]::Ordinal)
if ($commitIndex -lt 0) { throw 'Could not find final COMMIT marker in base dump.' }

$merged = $dump.Insert($commitIndex, "`r`n-- Dataset wilayah administrasi (cahyadsn/wilayah)`r`n$regionData`r`n`r`n-- Dataset kode pos (cahyadsn/wilayah_kodepos)`r`n$postalData`r`n`r`n")
if ($merged -match '(?im)^\s*DROP\s+(TABLE|DATABASE)\b') {
    throw 'Merged dump unexpectedly contains DROP TABLE or DROP DATABASE statements.'
}

[System.IO.File]::WriteAllText((Join-Path (Get-Location) $Output), $merged, [System.Text.UTF8Encoding]::new($false))
Write-Output "Merged complete region/postal INSERT data into $Output"