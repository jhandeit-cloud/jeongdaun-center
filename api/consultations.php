<?php
// 상담 신청 — 등록(POST, 공개) / 목록·상태변경(GET·PATCH, 관리자 전용)
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$c = db();

// ---------- 누구나: 상담 신청 등록 ----------
if ($method === 'POST') {
  $b = body_json();
  $name = trim((string) ($b['name'] ?? ''));
  $phone = trim((string) ($b['phone'] ?? ''));
  $grade = trim((string) ($b['grade'] ?? ''));
  $condition = trim((string) ($b['condition'] ?? ''));

  if ($name === '' || $phone === '' || $grade === '' || $condition === '') {
    json_out(['error' => '필수 항목이 누락되었습니다.'], 400);
  }

  $relation = isset($b['relation']) ? trim((string) $b['relation']) : null;
  $services = json_encode(array_values((array) ($b['services'] ?? [])), JSON_UNESCAPED_UNICODE);
  $area = isset($b['area']) ? trim((string) $b['area']) : null;
  $message = isset($b['message']) ? trim((string) $b['message']) : null;

  $stmt = qprep($c, 'INSERT INTO consultations (name, phone, relation, grade, `condition`, services, area, message) VALUES (?,?,?,?,?,?,?,?)');
  mysqli_stmt_bind_param($stmt, 'ssssssss', $name, $phone, $relation, $grade, $condition, $services, $area, $message);
  if (!mysqli_stmt_execute($stmt)) json_out(['error' => '저장 실패'], 500);
  json_out(['ok' => true]);
}

// ---------- 아래부터는 관리자 전용 ----------
require_admin();

if ($method === 'GET') {
  $res = mysqli_query($c, 'SELECT * FROM consultations ORDER BY created_at DESC');
  $rows = [];
  while ($r = mysqli_fetch_assoc($res)) {
    $decoded = json_decode($r['services'], true);
    $r['services'] = is_array($decoded) ? $decoded : [];
    $rows[] = $r;
  }
  json_out($rows);
}

if ($method === 'PATCH') {
  $b = body_json();
  $id = $b['id'] ?? null;
  $status = $b['status'] ?? null;
  if (!$id || !in_array($status, ['pending', 'done'], true)) {
    json_out(['error' => '잘못된 요청'], 400);
  }
  $stmt = qprep($c, 'UPDATE consultations SET status=? WHERE id=?');
  mysqli_stmt_bind_param($stmt, 'si', $status, $id);
  mysqli_stmt_execute($stmt);
  json_out(['ok' => true]);
}

header('Allow: GET, POST, PATCH');
json_out(['error' => 'Method not allowed'], 405);
