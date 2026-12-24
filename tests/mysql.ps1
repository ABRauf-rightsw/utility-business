param([switch]$StockRace,[switch]$InventoryOnly,[switch]$AdminOnly,[switch]$BillingOnly,[switch]$KhataOnly,[switch]$Scale,[switch]$LedgerProfile)
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot)
if (Test-Path bootstrap/cache/config.php) { throw 'Clear the cached application configuration first.' }
$original = @{}
try {
    foreach ($line in Get-Content -LiteralPath .env.mysql-tests) {
        if ($line -match '^(DB_(CONNECTION|HOST|DATABASE|PORT|USERNAME|PASSWORD))=(.+)$') {
            $key = $Matches[1]
            $original[$key] = [Environment]::GetEnvironmentVariable($key)
            [Environment]::SetEnvironmentVariable($key, $Matches[3])
        }
    }
    if ($env:DB_DATABASE -ne 'utility_businesses_test' -or $env:DB_USERNAME -ne 'utility_tests' -or $env:DB_HOST -ne '127.0.0.1' -or $env:DB_CONNECTION -ne 'mysql') {throw 'Only the isolated Laragon test schema is allowed.'}
    if ($StockRace) {
        $original['APP_ENV'] = $env:APP_ENV
        $env:APP_ENV = 'testing'
        php tests/stock-concurrency.php
    } elseif ($LedgerProfile) {
        $original['APP_ENV'] = $env:APP_ENV
        $env:APP_ENV = 'testing'
        php tests/ledger-profile.php
    } elseif ($Scale) {
        $original['APP_ENV'] = $env:APP_ENV
        $env:APP_ENV = 'testing'
        php tests/ledger-scale.php
    } elseif ($KhataOnly) {
        php vendor/phpunit/phpunit/phpunit --testdox --colors=never --filter 'KhataTest|EmployeeTest'
    } elseif ($BillingOnly) {
        php vendor/phpunit/phpunit/phpunit --testdox --colors=never --filter 'SubscriptionTest|PlatformTest|SuperAdminSeederTest'
    } elseif ($AdminOnly) {
        php vendor/phpunit/phpunit/phpunit --testdox --colors=never --filter SuperAdminSeederTest
    } elseif ($InventoryOnly) {
        php vendor/phpunit/phpunit/phpunit --testdox --colors=never --filter 'ReceivingTest|InventoryTest|EmployeeTest'
    } else {
        php vendor/phpunit/phpunit/phpunit --testdox --colors=never
    }
    $result = $LASTEXITCODE
} finally {
    foreach ($key in $original.Keys) { [Environment]::SetEnvironmentVariable($key, $original[$key]) }
}
exit $result
