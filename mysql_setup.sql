-- 정다운재가노인복지센터 - 가비아 MySQL DB 초기 테이블 생성
-- 가비아 My가비아 > 호스팅 관리 콘솔 > 관리툴 > phpMyAdmin (또는 Database 관리) 에서
-- 발급받은 DB를 선택한 뒤, 'SQL' 탭에 아래 내용을 전체 붙여넣고 실행하세요.
-- 최초 1회만 실행하면 됩니다.

-- ============================================================
-- 상담 신청
-- ============================================================
CREATE TABLE IF NOT EXISTS consultations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,                 -- 신청자 이름
  phone VARCHAR(30) NOT NULL,                 -- 연락처
  relation VARCHAR(100) NULL,                 -- 어르신과의 관계
  grade VARCHAR(50) NOT NULL,                 -- 장기요양 등급 상태
  `condition` TEXT NOT NULL,                  -- 어르신 현재 상태
  services TEXT NOT NULL,                     -- 희망 서비스 (JSON 배열 문자열, 예: ["방문요양","방문목욕"]) · 구버전 MySQL 호환 위해 DEFAULT 없음
  area VARCHAR(255) NULL,                     -- 거주 지역
  message TEXT NULL,                          -- 추가 문의사항
  status ENUM('pending','done') NOT NULL DEFAULT 'pending',  -- 대기중 / 완료
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 공지사항
-- ============================================================
CREATE TABLE IF NOT EXISTS notices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(50) NOT NULL DEFAULT '안내',  -- 안내 / 서비스 / 채용 등
  title VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  pinned TINYINT(1) NOT NULL DEFAULT 0,       -- 상단 고정
  published TINYINT(1) NOT NULL DEFAULT 1,    -- 공개 여부
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 갤러리 (사진 파일은 DB가 아니라 서버 디스크 uploads/gallery/ 에 저장)
-- ============================================================
CREATE TABLE IF NOT EXISTS gallery_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL DEFAULT '',
  image_path VARCHAR(255) NOT NULL,           -- uploads/gallery/ 안의 파일명
  sort_order INT NOT NULL DEFAULT 0,          -- 낮을수록 먼저 표시
  published TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
