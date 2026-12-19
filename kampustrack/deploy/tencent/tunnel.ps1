# Helper SSH Tunnel ke MySQL Tencent Cloud (port lokal 3307 -> remote 3306)
# Contoh penggunaan:
#   .\tunnel.ps1 -HostName "IP_ATAU_DOMAIN_TENCENT" -User "ubuntu" -KeyPath "C:\path\key.pem"

param(
    [Parameter(Mandatory = $true)]
    [string]$HostName,

    [string]$User = "ubuntu",
    [int]$SshPort = 22,
    [int]$LocalPort = 3307,
    [string]$KeyPath = ""
)

$sshArgs = @("-N", "-L", "${LocalPort}:127.0.0.1:3306", "${User}@${HostName}", "-p", "$SshPort")
if ($KeyPath -ne "") {
    $sshArgs += @("-i", $KeyPath)
}

Write-Host "Membuka SSH Tunnel localhost:${LocalPort} -> ${HostName}:3306 ..." -ForegroundColor Cyan
Write-Host "Biarkan jendela ini terbuka selama aplikasi memakai database Tencent." -ForegroundColor Yellow
& ssh @sshArgs
