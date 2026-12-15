# 로컬 PC 개발 환경 (XAMPP) — 정다운재가노인복지센터

운영은 가비아 웹호스팅(PHP + MySQL), 개발과 확인은 이 PC에서 합니다.
PC 환경은 가비아와 같은 구성(Apache + PHP + MySQL 계열 DB + phpMyAdmin)입니다.

| 항목 | PC (개발) | 가비아 (운영) |
|---|---|---|
| 웹서버 | Apache 2.4 (XAMPP) | Apache |
| PHP | 8.2 | 가비아 요금제 설정 버전 |
| DB | MariaDB 10.4, DB `jaega_local` | 가비아 MySQL |
| 설정 파일 | `config.local.php` | `config.php` |
| 주소 | http://localhost:8080 | 실제 도메인 |

## 매일 쓰는 법

1. **XAMPP Control Panel** 실행 (`C:\xampp\xampp-control.exe`, 시작 메뉴에서 "XAMPP" 검색)
2. **Apache** 와 **MySQL** 옆의 **Start** 클릭
3. 브라우저에서 확인
   - 홈페이지: http://localhost:8080
   - 관리자: http://localhost:8080/admin/ (비밀번호는 `config.local.php` 의 `ADMIN_PASSWORD`)
   - DB 관리(phpMyAdmin): http://localhost/phpmyadmin → 왼쪽에서 `jaega_local` 선택
4. 이 폴더의 파일을 수정하면 새로고침만으로 바로 반영됩니다 (빌드 과정 없음).
5. 작업이 끝나면 Control Panel에서 **Stop**.

## 설정 파일이 두 개인 이유

- `api/db.php` 는 **`config.local.php` 가 있으면 그것을, 없으면 `config.php` 를** 읽습니다.
- `config.local.php` → PC의 로컬 DB. **가비아에 올리지 않습니다.**
- `config.php` → 가비아 운영 DB. PC에서는 읽히지 않으므로 테스트 데이터가 운영 DB에 섞이지 않습니다.
- 두 파일 모두 `.gitignore` 에 있어 Git에 올라가지 않고, `.htaccess` 로 브라우저 접근도 막혀 있습니다.

> ⚠️ 가비아에 FTP로 올릴 때 **`config.local.php` 는 빼고** 올리세요.
> 실수로 올라가면 운영 사이트가 로컬 DB 정보로 접속을 시도해 DB 연결 실패가 납니다.

## 보안 설정 (이 PC에서 변경한 내용)

- Apache(80, 443, 8080)와 MariaDB(3306)는 **이 PC(127.0.0.1)에서만** 접속되도록 묶었습니다.
  같은 공유기의 다른 기기에서는 접속되지 않습니다. (휴대폰 테스트가 필요하면 그때 따로 열어야 합니다)
- XAMPP의 MariaDB `root` 계정은 기본값대로 비밀번호가 없습니다. 위 설정으로 외부 접속은 막혀 있습니다.
- 사이트는 전용 계정 `jaega_dev`(`jaega_local` DB에만 권한)로 접속합니다.

## 변경한 XAMPP 설정 파일

- `C:\xampp\apache\conf\extra\httpd-vhosts.conf` — 8080 포트 → `C:\작업\jaega_center`
- `C:\xampp\apache\conf\httpd.conf`, `extra\httpd-ssl.conf` — `Listen 127.0.0.1:…`
- `C:\xampp\mysql\bin\my.ini` — `bind-address="127.0.0.1"`

## DB 초기화 (처음부터 다시 만들고 싶을 때)

phpMyAdmin에서 `jaega_local` 의 테이블 3개를 삭제한 뒤, SQL 탭에서 `mysql_setup.sql` 을 다시 실행합니다.
