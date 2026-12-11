[CmdletBinding()]
param(
    [ValidateSet('Setup', 'Serve', 'Verify', 'Staff')]
    [string]$Action = 'Setup',
    [ValidateRange(1024, 65535)]
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$toolsDirectory = Join-Path $projectRoot '.tools'
$phpDirectory = Join-Path $toolsDirectory 'php-8.5.13'
$nodeDirectory = Join-Path $toolsDirectory 'node-v24.24.0-win-x64'
$composerPath = Join-Path $toolsDirectory 'composer-2.11.4.phar'
$phpPath = Join-Path $phpDirectory 'php.exe'
$npmPath = Join-Path $nodeDirectory 'npm.cmd'
$localSetupMarker = Join-Path $toolsDirectory 'local-database-setup-pending'

function Invoke-Checked {
    param([string]$Executable, [string[]]$Arguments)
    & $Executable @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw ('{0} {1} failed with exit code {2}.' -f $Executable, ($Arguments -join ' '), $LASTEXITCODE)
    }
}

function Get-VerifiedDownload {
    param([string]$Url, [string]$Destination, [string]$ExpectedHash)
    if ((Test-Path -LiteralPath $Destination) -and
        (Get-FileHash -LiteralPath $Destination -Algorithm SHA256).Hash -eq $ExpectedHash) {
        return
    }

    Invoke-WebRequest -Uri $Url -OutFile $Destination -UseBasicParsing
    if ((Get-FileHash -LiteralPath $Destination -Algorithm SHA256).Hash -ne $ExpectedHash) {
        throw ('SHA-256 verification failed for {0}.' -f $Url)
    }
}

function Install-Archive {
    param([string]$Url, [string]$Hash, [string]$Destination, [string]$ArchiveRoot)
    if (Test-Path -LiteralPath $Destination) { return }

    $archivePath = Join-Path $toolsDirectory ([IO.Path]::GetFileName($Url))
    Get-VerifiedDownload $Url $archivePath $Hash
    $extractDirectory = Join-Path $toolsDirectory ([guid]::NewGuid().ToString())
    Expand-Archive -LiteralPath $archivePath -DestinationPath $extractDirectory
    if ($ArchiveRoot) {
        Move-Item -LiteralPath (Join-Path $extractDirectory $ArchiveRoot) -Destination $Destination
        Remove-Item -LiteralPath $extractDirectory
    } else {
        Move-Item -LiteralPath $extractDirectory -Destination $Destination
    }
    Remove-Item -LiteralPath $archivePath
}

Push-Location -LiteralPath $projectRoot
$originalPath = $env:Path
$originalPhpConfig = $env:PHPRC
try {
    if ($Action -eq 'Setup') {
        if ([Runtime.InteropServices.RuntimeInformation]::OSArchitecture -ne 'X64') {
            throw 'This setup script targets x64 Windows. See the README for manual setup.'
        }

        New-Item -ItemType Directory -Path $toolsDirectory -Force | Out-Null
        Install-Archive 'https://downloads.php.net/~windows/releases/php-8.5.13-nts-Win32-vs17-x64.zip' '4ae6c72bc0ca4f6b8f3e9b107874bae0135699f3aabe6c26a1f6103d040eea97' $phpDirectory
        Install-Archive 'https://nodejs.org/dist/v24.24.0/node-v24.24.0-win-x64.zip' '97cde0e6f2bfc44422cdb37ea507ca06f257b8bd70852ee532d44684e46561fc' $nodeDirectory 'node-v24.24.0-win-x64'
        Get-VerifiedDownload 'https://getcomposer.org/download/2.11.4/composer.phar' $composerPath '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de'

        @(
            ('extension_dir = "{0}"' -f (Join-Path $phpDirectory 'ext').Replace('\', '/'))
            'extension=curl'
            'extension=fileinfo'
            'extension=mbstring'
            'extension=openssl'
            'extension=pdo_mysql'
            'extension=pdo_sqlite'
            'extension=zip'
            'zend.exception_ignore_args=On'
        ) | Set-Content -LiteralPath (Join-Path $phpDirectory 'php.ini') -Encoding Ascii
    }

    if (!(Test-Path -LiteralPath $phpPath) -or !(Test-Path -LiteralPath $npmPath) -or
        !(Test-Path -LiteralPath $composerPath)) {
        throw 'Run this script with -Action Setup to install the project tools first.'
    }

    $env:Path = "$phpDirectory;$nodeDirectory;$originalPath"
    $env:PHPRC = $phpDirectory

    switch ($Action) {
        'Setup' {
            Invoke-Checked $phpPath @('--version')
            Invoke-Checked $phpPath @($composerPath, 'install', '--no-interaction', '--prefer-dist')
            Invoke-Checked $phpPath @($composerPath, 'check-platform-reqs')
            if (Test-Path -LiteralPath 'package-lock.json') {
                Invoke-Checked $npmPath @('ci', '--no-audit', '--no-fund')
            } else {
                Invoke-Checked $npmPath @('install', '--no-audit', '--no-fund')
            }
            Invoke-Checked $npmPath @('run', 'build')

            if (!(Test-Path -LiteralPath '.env')) {
                if ((Test-Path -LiteralPath 'database/database.sqlite') -and !(Test-Path -LiteralPath $localSetupMarker)) {
                    throw 'An existing SQLite file was found. Configure .env and migrate it after reviewing its backup.'
                }
                New-Item -ItemType File -Path $localSetupMarker -Force | Out-Null
                Copy-Item -LiteralPath '.env.example' -Destination '.env'
            }

            if (Test-Path -LiteralPath $localSetupMarker) {
                $localEnv = Get-Content -LiteralPath '.env' -Raw
                if ($localEnv -notmatch '(?m)^APP_ENV=local\r?$' -or $localEnv -notmatch '(?m)^DB_CONNECTION=sqlite\r?$') {
                    throw 'The local environment changed during setup. Review its database configuration before proceeding.'
                }
                if (!(Test-Path -LiteralPath 'database/database.sqlite')) {
                    New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null
                }
                if ($localEnv -match '(?m)^APP_KEY=\r?$') {
                    Invoke-Checked $phpPath @('artisan', 'key:generate')
                }
                $previousDatabase = $env:DB_DATABASE
                $previousDatabaseUrl = $env:DB_URL
                $previousLegacyDatabaseUrl = $env:DATABASE_URL
                try {
                    $env:DB_DATABASE = Join-Path $projectRoot 'database/database.sqlite'
                    $env:DB_URL = $null
                    $env:DATABASE_URL = $null
                    Invoke-Checked $phpPath @('artisan', 'migrate', '--database=sqlite', '--force')
                } finally {
                    $env:DB_DATABASE = $previousDatabase
                    $env:DB_URL = $previousDatabaseUrl
                    $env:DATABASE_URL = $previousLegacyDatabaseUrl
                }
                Remove-Item -LiteralPath $localSetupMarker
            } else {
                Write-Host 'Using the existing .env. Review database migrations before running them against that database.'
            }
            Write-Host 'Local setup complete. Run this script with -Action Serve.'
        }
        'Serve' {
            Invoke-Checked $phpPath @('artisan', 'serve', '--host=127.0.0.1', ('--port={0}' -f $Port))
        }
        'Staff' {
            Invoke-Checked $phpPath @('artisan', 'campusguard:staff')
        }
        'Verify' {
            Invoke-Checked $phpPath @($composerPath, 'validate', '--no-check-publish')
            Invoke-Checked $phpPath @($composerPath, 'audit')
            Invoke-Checked $npmPath @('audit')
            Invoke-Checked $phpPath @('artisan', 'test')
        }
    }
} finally {
    $env:Path = $originalPath
    $env:PHPRC = $originalPhpConfig
    Pop-Location
}
