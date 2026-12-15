<?php
// ⚠️ 이 파일을 "config.php" 로 복사한 뒤 실제 값으로 채워서 서버에 업로드하세요.
// config.php 는 절대 깃허브 등에 커밋하지 마세요 (.gitignore 에 이미 포함되어 있습니다).
//
// 값을 채우는 곳: My가비아 로그인 > 서비스 관리 > 호스팅 관리 콘솔 > 해당 웹호스팅 선택
//                 > 관리툴 > DB 접속 정보 (DB명 / DB 계정 / DB 비밀번호 / DB 서버 주소)

// --- 데이터베이스 접속 정보 ---
define('DB_HOST', 'localhost');        // 가비아 DB 서버 주소 (관리툴의 'DB 접속 정보'에서 확인, 보통 localhost)
define('DB_NAME', 'your_db_name');     // My가비아에서 생성한 DB 이름
define('DB_USER', 'your_db_user');     // DB 계정
define('DB_PASS', 'your_db_password'); // DB 비밀번호

// --- 관리자 페이지 로그인 비밀번호 ---
// 20자 이상 무작위 문자열 권장. /admin/ 접속 시 이 값을 입력합니다.
define('ADMIN_PASSWORD', 'CHANGE-THIS-TO-A-LONG-RANDOM-PASSWORD');
