param([string]$BaseUrl = 'http://localhost/LOMPOTAPP')

$ErrorActionPreference = 'Stop'
$loginUrl = $BaseUrl.TrimEnd('/') + '/forms/admin/login.php'
$first = Invoke-WebRequest $loginUrl -UseBasicParsing -SessionVariable adminSession
$second = Invoke-WebRequest $loginUrl -UseBasicParsing -WebSession $adminSession
$pattern = 'name="csrf" value="([^"]+)"'
$firstToken = [regex]::Match($first.Content, $pattern).Groups[1].Value
$secondToken = [regex]::Match($second.Content, $pattern).Groups[1].Value
if (!$firstToken -or $firstToken -ne $secondToken) {
    throw 'Administrator login did not preserve its CSRF token between requests.'
}

# Invalid tokens must still be rejected; no account credentials are needed.
try {
    Invoke-WebRequest $loginUrl -UseBasicParsing -WebSession $adminSession -Method Post -Body @{csrf='invalid'} | Out-Null
    throw 'Administrator login accepted an invalid CSRF token.'
} catch {
    if (!$_.Exception.Response -or [int]$_.Exception.Response.StatusCode -ne 403) { throw }
}
Write-Output 'Passed: administrator session persists across HTTP requests and invalid CSRF tokens are rejected.'
