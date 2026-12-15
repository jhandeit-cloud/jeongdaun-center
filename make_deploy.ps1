# 가비아 FTP 업로드용 배포 폴더 만들기 — 정다운재가노인복지센터
# 사용법: 같은 폴더의 "배포폴더_만들기.bat" 을 더블클릭 (또는 PowerShell에서 .\make_deploy.ps1)
# 결과: 프로젝트 옆에 "jaega_center_배포" 폴더가 만들어지고, 그 안의 내용을 FileZilla로
#       가비아 웹 루트(html 또는 www)에 통째로 끌어다 놓으면 됩니다.

param([switch]$NoOpen)

$ErrorActionPreference = 'Stop'
$src = $PSScriptRoot
$out = Join-Path (Split-Path $src -Parent) 'jaega_center_배포'

# 가비아에 올릴 것 (화이트리스트) — 여기 없는 파일·폴더는 절대 복사되지 않습니다.
$files   = @('index.html', '.htaccess', 'config.php')
$folders = @('admin', 'api', 'assets', 'brand_logo', 'css', 'js', 'pages')

# 하위 폴더 안에서도 빼는 파일
$excludeNames = @('config.local.php', 'config.example.php', '*.md', '*.sql', '.DS_Store', 'Thumbs.db', 'desktop.ini')

function Stop-WithError($msg) {
  Write-Host ""
  Write-Host "  [중단] $msg" -ForegroundColor Red
  Write-Host ""
  exit 1
}

Write-Host ""
Write-Host "  가비아 배포 폴더 만들기" -ForegroundColor Cyan
Write-Host "  원본: $src"
Write-Host "  결과: $out"
Write-Host ""

# ---------- 1. 안전 점검 ----------
$cfgPath = Join-Path $src 'config.php'
if (-not (Test-Path $cfgPath)) {
  Stop-WithError "config.php 가 없습니다. config.example.php 를 복사해 가비아 DB 정보로 채워 주세요."
}
$cfg = Get-Content $cfgPath -Raw -Encoding UTF8
if ($cfg -match "your_db_name|your_db_user|your_db_password") {
  Stop-WithError "config.php 에 예시 값(your_db_...)이 남아 있습니다. 가비아 DB 정보로 채워 주세요."
}
if ($cfg -match "CHANGE-THIS-TO-A-LONG-RANDOM-PASSWORD") {
  Stop-WithError "config.php 의 ADMIN_PASSWORD 가 예시 값 그대로입니다. 긴 무작위 비밀번호로 바꿔 주세요."
}
if ($cfg -match "'jaega_local'|'jaega_dev'") {
  Stop-WithError "config.php 에 로컬 DB(jaega_local) 정보가 들어 있습니다. 운영(가비아) DB 정보여야 합니다."
}
foreach ($f in $files) {
  if (-not (Test-Path (Join-Path $src $f))) { Stop-WithError "$f 파일이 없습니다." }
}

# ---------- 2. 이전 배포 폴더 비우기 ----------
if (Test-Path $out) { Remove-Item $out -Recurse -Force }
New-Item -ItemType Directory -Path $out | Out-Null

# ---------- 3. 복사 ----------
foreach ($f in $files) {
  Copy-Item (Join-Path $src $f) (Join-Path $out $f)
}
foreach ($d in $folders) {
  $from = Join-Path $src $d
  if (-not (Test-Path $from)) { Stop-WithError "$d 폴더가 없습니다." }
  $null = robocopy $from (Join-Path $out $d) /E /XF $excludeNames /NFL /NDL /NJH /NJS /NP
  if ($LASTEXITCODE -ge 8) { Stop-WithError "$d 폴더 복사 중 오류 (robocopy 코드 $LASTEXITCODE)" }
}

# uploads: 로컬에서 올린 테스트 사진은 빼고, 폴더 구조와 보안 설정(.htaccess)만 담습니다.
# (가비아 서버의 uploads/gallery 에 있는 실제 사진은 덮어쓰거나 지우지 않습니다)
New-Item -ItemType Directory -Path (Join-Path $out 'uploads\gallery') -Force | Out-Null
Copy-Item (Join-Path $src 'uploads\.htaccess') (Join-Path $out 'uploads\.htaccess')
Copy-Item (Join-Path $src 'uploads\gallery\.gitkeep') (Join-Path $out 'uploads\gallery\.gitkeep')

# ---------- 4. 결과 재확인 ----------
$all = Get-ChildItem $out -Recurse -File -Force
$bad = $all | Where-Object { $_.Name -eq 'config.local.php' -or $_.Extension -in '.sql', '.md' }
if ($bad) {
  Remove-Item $out -Recurse -Force
  Stop-WithError ("올리면 안 되는 파일이 섞였습니다: " + (($bad | ForEach-Object Name) -join ', '))
}

$sizeMB = [math]::Round((($all | Measure-Object Length -Sum).Sum) / 1MB, 1)
Write-Host "  완료: 파일 $($all.Count)개, $sizeMB MB" -ForegroundColor Green
Write-Host ""
Write-Host "  다음 단계:"
Write-Host "   1) FileZilla 로 가비아에 접속"
Write-Host "   2) 왼쪽(내 PC)에서 위 '결과' 폴더로 이동"
Write-Host "   3) 그 안의 내용을 전부 선택해 오른쪽 웹 루트(html 또는 www)로 끌어다 놓기"
Write-Host "      (.htaccess 가 안 보이면: FileZilla 메뉴 서버 > 숨김 파일 강제 표시)"
Write-Host ""

# 탐색기로 결과 폴더 열기
if (-not $NoOpen) { Start-Process explorer.exe $out }
exit 0
