<?php
// 갤러리 — 공개 목록조회(GET, 공개항목만) / 전체조회·CRUD(관리자 전용)
// 사진 파일은 서버 디스크의 /uploads/gallery/ 에 저장합니다.
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$c = db();
$admin = is_admin();

$UPLOAD_DIR = __DIR__ . '/../uploads/gallery/';
$EXT_MAP = ['jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp'];

// ---------- GET: 공개 방문자는 published=1 만, 관리자는 전체 ----------
if ($method === 'GET') {
  if ($admin) {
    $res = mysqli_query($c, 'SELECT * FROM gallery_items ORDER BY sort_order ASC, created_at DESC');
  } else {
    $res = mysqli_query($c, 'SELECT title, image_path FROM gallery_items WHERE published = 1 ORDER BY sort_order ASC, created_at DESC');
  }
  $rows = [];
  while ($r = mysqli_fetch_assoc($res)) {
    if (array_key_exists('published', $r)) $r['published'] = (bool) $r['published'];
    $rows[] = $r;
  }
  json_out($rows);
}

// ---------- 아래부터는 관리자 전용 ----------
require_admin();

if ($method === 'POST') {
  $b = body_json();
  $dataUrl = $b['dataUrl'] ?? '';
  if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#', (string) $dataUrl, $m)) {
    json_out(['error' => '이미지 형식이 올바르지 않습니다. (jpg/png/webp)'], 400);
  }
  $bin = base64_decode($m[2]);
  if ($bin === false || strlen($bin) > 6 * 1024 * 1024) {
    json_out(['error' => '이미지 용량이 큽니다. (6MB 이하)'], 413);
  }
  if (!is_dir($UPLOAD_DIR) && !mkdir($UPLOAD_DIR, 0755, true)) {
    json_out(['error' => '업로드 폴더를 만들 수 없습니다. (uploads/gallery 권한 확인)'], 500);
  }

  $name = time() . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $EXT_MAP[$m[1]];
  if (file_put_contents($UPLOAD_DIR . $name, $bin) === false) {
    json_out(['error' => '이미지 저장 실패 (폴더 쓰기 권한을 확인하세요)'], 500);
  }

  $title = trim((string) ($b['title'] ?? ''));
  $sort = isset($b['sort_order']) ? (int) $b['sort_order'] : 0;
  $published = array_key_exists('published', $b) ? (empty($b['published']) ? 0 : 1) : 1;

  $stmt = qprep($c, 'INSERT INTO gallery_items (title, image_path, sort_order, published) VALUES (?,?,?,?)');
  mysqli_stmt_bind_param($stmt, 'ssii', $title, $name, $sort, $published);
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
  if (array_key_exists('title', $b)) { $sets[] = 'title=?'; $vals[] = $b['title']; $types .= 's'; }
  if (array_key_exists('sort_order', $b)) { $sets[] = 'sort_order=?'; $vals[] = (int) $b['sort_order']; $types .= 'i'; }
  if (array_key_exists('published', $b)) { $sets[] = 'published=?'; $vals[] = empty($b['published']) ? 0 : 1; $types .= 'i'; }
  if (!$sets) json_out(['error' => '수정할 값이 없습니다.'], 400);

  $types .= 'i';
  $vals[] = $id;
  $stmt = qprep($c, 'UPDATE gallery_items SET ' . implode(',', $sets) . ' WHERE id=?');
  mysqli_stmt_bind_param($stmt, $types, ...$vals);
  mysqli_stmt_execute($stmt);
  json_out(['ok' => true]);
}

if ($method === 'DELETE') {
  $b = body_json();
  $id = $b['id'] ?? null;
  if (!$id) json_out(['error' => 'id 누락'], 400);

  $stmt = qprep($c, 'SELECT image_path FROM gallery_items WHERE id=?');
  mysqli_stmt_bind_param($stmt, 'i', $id);
  mysqli_stmt_execute($stmt);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if ($row && !empty($row['image_path'])) {
    $f = $UPLOAD_DIR . $row['image_path'];
    if (is_file($f)) unlink($f);
  }

  $del = qprep($c, 'DELETE FROM gallery_items WHERE id=?');
  mysqli_stmt_bind_param($del, 'i', $id);
  mysqli_stmt_execute($del);
  json_out(['ok' => true]);
}

header('Allow: GET, POST, PATCH, DELETE');
json_out(['error' => 'Method not allowed'], 405);
