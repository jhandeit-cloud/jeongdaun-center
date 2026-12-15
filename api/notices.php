<?php
// 공지사항 — 공개 목록조회(GET, 공개항목만) / 전체조회·CRUD(관리자 전용)
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$c = db();
$admin = is_admin();

// ---------- GET: 공개 방문자는 published=1 만, 관리자는 전체 ----------
if ($method === 'GET') {
  if ($admin) {
    $res = mysqli_query($c, 'SELECT * FROM notices ORDER BY pinned DESC, created_at DESC');
  } else {
    $res = mysqli_query($c, 'SELECT category, title, body, pinned, created_at FROM notices WHERE published = 1 ORDER BY pinned DESC, created_at DESC');
  }
  $rows = [];
  while ($r = mysqli_fetch_assoc($res)) {
    $r['pinned'] = (bool) $r['pinned'];
    if (array_key_exists('published', $r)) $r['published'] = (bool) $r['published'];
    $rows[] = $r;
  }
  json_out($rows);
}

// ---------- 아래부터는 관리자 전용 ----------
require_admin();

if ($method === 'POST') {
  $b = body_json();
  $title = trim((string) ($b['title'] ?? ''));
  $body = trim((string) ($b['body'] ?? ''));
  if ($title === '' || $body === '') json_out(['error' => '제목과 내용을 입력하세요.'], 400);

  $category = trim((string) ($b['category'] ?? '안내')) ?: '안내';
  $pinned = empty($b['pinned']) ? 0 : 1;
  $published = array_key_exists('published', $b) ? (empty($b['published']) ? 0 : 1) : 1;

  $stmt = qprep($c, 'INSERT INTO notices (category, title, body, pinned, published) VALUES (?,?,?,?,?)');
  mysqli_stmt_bind_param($stmt, 'sssii', $category, $title, $body, $pinned, $published);
  mysqli_stmt_execute($stmt);
  json_out(['ok' => true, 'id' => mysqli_insert_id($c)]);
}

if ($method === 'PATCH') {
  $b = body_json();
  $id = $b['id'] ?? null;
  if (!$id) json_out(['error' => 'id 누락'], 400);

  $sets = [];
  $vals = [];
  $types = '';
  foreach (['category' => 's', 'title' => 's', 'body' => 's'] as $k => $t) {
    if (array_key_exists($k, $b)) { $sets[] = "$k=?"; $vals[] = $b[$k]; $types .= $t; }
  }
  foreach (['pinned', 'published'] as $k) {
    if (array_key_exists($k, $b)) { $sets[] = "$k=?"; $vals[] = empty($b[$k]) ? 0 : 1; $types .= 'i'; }
  }
  if (!$sets) json_out(['error' => '수정할 값이 없습니다.'], 400);

  $types .= 'i';
  $vals[] = $id;
  $stmt = qprep($c, 'UPDATE notices SET ' . implode(',', $sets) . ' WHERE id=?');
  mysqli_stmt_bind_param($stmt, $types, ...$vals);
  mysqli_stmt_execute($stmt);
  json_out(['ok' => true]);
}

if ($method === 'DELETE') {
  $b = body_json();
  $id = $b['id'] ?? null;
  if (!$id) json_out(['error' => 'id 누락'], 400);
  $stmt = qprep($c, 'DELETE FROM notices WHERE id=?');
  mysqli_stmt_bind_param($stmt, 'i', $id);
  mysqli_stmt_execute($stmt);
  json_out(['ok' => true]);
}

header('Allow: GET, POST, PATCH, DELETE');
json_out(['error' => 'Method not allowed'], 405);
