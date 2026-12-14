$php = "C:\xampp\php\php.exe"
$script = "C:\xampp\htdocs\appoetment\notifications\reminders.php"
$taskName = "MediBook Appointment Reminders"
$action = New-ScheduledTaskAction -Execute $php -Argument "`"$script`""
$trigger = New-ScheduledTaskTrigger -Daily -At 8am
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable

Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Settings $settings -Force
