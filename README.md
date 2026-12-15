# 정다운재가노인복지센터 홈페이지

전국 대상 재가노인복지센터 소개형 웹사이트 (사무실: 인천광역시 계양구).
**가비아 웹호스팅(Linux PHP + MySQL)** 에서 자체 운영하는 구조입니다. (PHP + MySQL, 외부 서비스 의존 없음)

## 폴더 구조

```
jaega_center/
├── index.html               메인
├── pages/
│   ├── about.html            센터소개 > 인사말
│   ├── location.html         센터소개 > 오시는 길
│   ├── ltci-info.html        노인장기요양보험 > 제도 안내
│   ├── ltci-process.html     노인장기요양보험 > 신청 절차
│   ├── service-care.html     서비스안내 > 방문요양
│   ├── service-bath.html     서비스안내 > 방문목욕
│   ├── service-consult.html  서비스안내 > 방문상담
│   ├── service-equipment.html 서비스안내 > 복지용구
│   ├── notice.html           고객지원 > 공지사항 (공개 API 호출)
│   ├── contact.html          고객지원 > 상담신청 (폼 → API 저장)
│   └── gallery.html          갤러리 (공개 API 호출)
├── admin/index.html          관리자 페이지 (비밀번호 보호)
├── api/                      PHP 백엔드 (가비아 서버에서 실행)
│   ├── db.php                 DB 연결 · 인증 · 응답 공통 함수
│   ├── consultations.php      상담 신청 등록(공개) · 목록/상태변경(관리자)
│   ├── notices.php            공지사항 공개조회 · CRUD(관리자)
│   └── gallery.php            갤러리 공개조회 · CRUD(관리자, 이미지 업로드 포함)
├── uploads/gallery/           갤러리 사진 저장 폴더 (서버에 생성, 쓰기 권한 필요)
├── js/
│   ├── config.js             센터 정보 (전화·이메일·주소 등 — 여기 수정)
│   ├── site.js               공통 헤더/푸터/모바일메뉴
│   └── tailwind-setup.js     공통 색상·폰트 설정
├── css/style.css             공통 스타일
├── brand_logo/logo.svg       정다운 로고
├── mysql_setup.sql           DB 테이블 생성 SQL (최초 1회, phpMyAdmin에서 실행)
├── config.example.php        DB·관리자 비밀번호 설정 템플릿 → config.php 로 복사해서 사용
├── .htaccess                 config.php · *.sql 웹 접근 차단
└── serve.mjs                 로컬 정적 미리보기 서버 (API 없이 화면만 확인용)
```

## 로컬 미리보기 (화면 디자인만 빠르게 확인)

```
node serve.mjs      →  http://localhost:3000
```
`api/*.php` 는 Node 서버에서 동작하지 않으므로 상담신청·공지사항·갤러리·관리자 기능은
로컬에 PHP가 설치되어 있다면 아래로 테스트하세요.
```
php -S localhost:8080
```
(MySQL은 별도로 로컬에 설치해 `config.php`에 연결 정보를 넣어야 합니다. 보통은 가비아
서버에 올린 뒤 테스트하는 것이 더 빠릅니다.)

## 수정이 잦은 곳

| 내용 | 파일 |
|------|------|
| 전화번호·이메일·주소·대표자 | `js/config.js` |
| 메뉴 구성 | `js/site.js` 상단 `NAV` 배열 |
| 색상·폰트 | `js/tailwind-setup.js` |
| 각 페이지 본문 | `pages/*.html` |
| 지도 | `index.html`, `pages/location.html` 의 "지도 영역" 자리에 구글맵 임베드 |
| DB·관리자 비밀번호 | 서버의 `config.php` (깃에는 올리지 않음, `config.example.php` 참고) |

## 관리자 페이지 기능

접속 `https://배포주소/admin/` → 비밀번호 로그인 후 3개 탭:

| 탭 | 기능 |
|----|------|
| 상담 관리 | 신청 목록·상세, 상태(대기중/완료) 토글, 통계 |
| 공지사항 | 작성·수정·삭제, 상단 고정, 공개/비공개 (`notices` 테이블) |
| 갤러리 | 사진 업로드(브라우저에서 자동 축소 후 전송)·설명·정렬·삭제, 공개/비공개 (`gallery_items` 테이블 + `uploads/gallery/` 폴더) |

공개 페이지(`pages/notice.html`, `pages/gallery.html`)는 인증 없이 `api/notices.php`,
`api/gallery.php`를 호출하며, 서버는 '공개(published=1)' 항목만 돌려줍니다.
관리자 페이지는 모든 요청에 `x-admin-password` 헤더를 담아 보내고, 서버가 `config.php`의
`ADMIN_PASSWORD`와 대조해 인증합니다.

---

## 가비아 웹호스팅 설치 가이드

요금제 추천, 가입부터 배포까지의 전체 절차는 별도 문서로 정리했습니다:

👉 **[GABIA_설치가이드.md](./GABIA_설치가이드.md)**

핵심만 요약하면:
1. 가비아 "Linux PHP - 베이직 무제한" 요금제 신청 (추천)
2. My가비아 관리툴에서 DB 생성 → phpMyAdmin에서 `mysql_setup.sql` 실행
3. `config.example.php` → `config.php` 로 복사, DB 정보·관리자 비밀번호 입력
4. FTP로 이 저장소의 모든 파일 업로드 (webroot에 `index.html`이 바로 보이도록)
5. `uploads/gallery` 폴더 쓰기 권한(755) 확인
6. `https://도메인/admin/` 접속해 관리자 비밀번호로 로그인 테스트

## 아직 채워야 할 항목 (placeholder)

- 갤러리 사진 (관리자 페이지에서 업로드)
- 인사말 문구 검토 (현재 초안)
- 사업자 등록번호 / 장기요양기관 지정번호 (푸터에 추가 권장)
