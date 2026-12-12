$captainName = Read-Host 'Captain full name'
$captainUsername = Read-Host 'Username'
$captainPassword = Read-Host 'Password (at least 12 characters)' -AsSecureString
$captainPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($captainPassword)
try {
    $captainPlain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($captainPointer)
    @{ fullname = $captainName; username = $captainUsername; password = $captainPlain } | ConvertTo-Json -Compress | & C:\xampp\php\php.exe "$PSScriptRoot/create-captain.php"
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($captainPointer)
    $captainPlain = $null
    $captainPassword.Dispose()
}
