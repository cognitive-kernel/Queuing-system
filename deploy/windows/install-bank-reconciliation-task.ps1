[CmdletBinding()]
param(
    [string]$ProjectPath = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path,
    [string]$PhpPath = ''
)

$ErrorActionPreference = 'Stop'
$taskName = 'QueuingSystem-BankStatementAutoReconciliation'
$workerPath = Join-Path $ProjectPath 'bin\reconcile-bank-statements.php'

if (-not (Test-Path -LiteralPath $workerPath -PathType Leaf)) { throw "Worker not found: $workerPath" }

if ([string]::IsNullOrWhiteSpace($PhpPath)) {
    $phpCommand = Get-Command php.exe -ErrorAction SilentlyContinue
    if (-not $phpCommand) { $phpCommand = Get-Command php -ErrorAction SilentlyContinue }
    if (-not $phpCommand) { throw 'PHP CLI was not found. Pass -PhpPath with the full path to php.exe.' }
    $PhpPath = $phpCommand.Source
}
if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) { throw "PHP executable not found: $PhpPath" }

$action = New-ScheduledTaskAction -Execute $PhpPath -Argument ('"{0}" 5000' -f $workerPath) -WorkingDirectory $ProjectPath
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).Date.AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1) -RepetitionDuration (New-TimeSpan -Days 3650)
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 5) -StartWhenAvailable -RunOnlyIfNetworkAvailable
$principal = New-ScheduledTaskPrincipal -UserId ([System.Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited

Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Description 'Reconcile unresolved bank statement lines every minute without overwriting manual decisions.' -Force | Out-Null

Write-Output "Registered task: $taskName"
Write-Output "Project: $ProjectPath"
Write-Output "PHP: $PhpPath"
Write-Output 'The task runs every minute while this Windows user is logged on.'
