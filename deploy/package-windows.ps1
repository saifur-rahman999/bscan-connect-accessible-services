param(
    [Parameter(Mandatory = $true)][string]$Destination
)

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$destinationPath = [System.IO.Path]::GetFullPath($Destination)
if (Test-Path $destinationPath) {
    throw "Choose a new destination folder for the Windows package."
}
New-Item -ItemType Directory -Path $destinationPath | Out-Null
$tempPath = Join-Path $env:RUNNER_TEMP ("bscan-package-" + [guid]::NewGuid())
New-Item -ItemType Directory -Path $tempPath | Out-Null
try {
    $runtimeZip = Join-Path $tempPath 'php.zip'
    $sourceZip = Join-Path $tempPath 'source.zip'
    $phpUri = 'https://downloads.php.net/~windows/releases/archives/php-8.4.28-nts-Win32-vs17-x64.zip'
    $expected = 'c1f9280588b7b6ad7b518969022f0b0175f106fab9d0639ad0e4ce7cd47ac1ed'
    Invoke-WebRequest -Uri $phpUri -OutFile $runtimeZip
    if ((Get-FileHash -Algorithm SHA256 $runtimeZip).Hash.ToLowerInvariant() -ne $expected) {
        throw 'The PHP download hash does not match the release published by PHP.'
    }
    & git archive --format=zip "--output=$sourceZip" HEAD
    if ($LASTEXITCODE -ne 0) {
        throw 'Could not archive the application source.'
    }
    Expand-Archive -LiteralPath $sourceZip -DestinationPath $destinationPath
    Expand-Archive -LiteralPath $runtimeZip -DestinationPath (Join-Path $destinationPath 'runtime')
    Copy-Item -LiteralPath 'vendor' -Destination $destinationPath -Recurse
    Copy-Item -LiteralPath 'deploy/Start-BSCAN.cmd' -Destination $destinationPath
    Copy-Item -LiteralPath 'deploy/windows-php.ini' -Destination (Join-Path $destinationPath 'php.ini')
} finally {
    Remove-Item -LiteralPath $tempPath -Recurse -Force
}
