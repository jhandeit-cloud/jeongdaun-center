<?php
// 공통 DB 연결 · 인증 · 응답 헬퍼
// 이 파일은 api/*.php 에서 require_once 로만 불러옵니다.

// 로컬 PC 개발용 config.local.php 가 있으면 그것을, 없으면(가비아 서버) config.php 를 사용
// config.local.php 는 로컬 DB 정보만 담고, 가비아에는 업로드하지 않습니다.
if (is_file(__DIR__ . '/../config.local.php')) {
  require_once __DIR__ . '/../config.local.php';
} else {
  require_once __DIR__ . '/../config.php';
}

function db() {
  static $conn = null;
  if ($conn) return $conn;
  $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
  if (!$conn) {
    json_out(['error' => 'DB 연결 실패 — config.php 의 DB 정보를 확인하세요.'], 500);
  }
  mysqli_set_charset($conn, 'utf8mb4');
  return $conn;
}

// 관리자 비밀번호 확인 (admin/index.html 이 모든 요청에 x-admin-password 헤더로 전송)
function is_admin() {
  $given = isset($_SERVER['HTTP_X_ADMIN_PASSWORD']) ? $_SERVER['HTTP_X_ADMIN_PASSWORD'] : '';
  return hash_equals((string) ADMIN_PASSWORD, (string) $given);
}

function require_admin() {
  if (!is_admin()) json_out(['error' => '인증 실패'], 401);
}

function json_out($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

// fetch() 의 JSON body (PATCH/POST/DELETE) 를 배열로 읽기
function body_json() {
  $raw = file_get_contents('php://input');
  $d = json_decode($raw, true);
  return is_array($d) ? $d : [];
}

// mysqli_prepare 실패 시(SQL 오타·테이블 미생성 등) 흰 화면 대신 에러 메시지를 반환
function qprep($conn, $sql) {
  $stmt = mysqli_prepare($conn, $sql);
  if (!$stmt) {
    json_out(['error' => 'SQL 준비 실패: ' . mysqli_error($conn) . ' (mysql_setup.sql 실행 여부를 확인하세요)'], 500);
  }
  return $stmt;
}
