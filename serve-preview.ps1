$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = 'D:\DEV\nuwesoft.com\.freebuff\worktrees\94742a34-32eb-4430-ab8a-c70a4ef4fa69\database\database.sqlite'
$env:SESSION_DRIVER = 'file'
$env:CACHE_STORE = 'file'
$env:QUEUE_CONNECTION = 'sync'
$env:APP_URL = 'http://localhost:8091'
Set-Location 'D:\DEV\nuwesoft.com\.freebuff\worktrees\94742a34-32eb-4430-ab8a-c70a4ef4fa69'
& 'C:\Users\NUWESOFT\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe' artisan serve --host=127.0.0.1 --port=8091
