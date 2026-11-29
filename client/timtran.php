<?php
// Tìm trận: chọn môn, kỳ thi, ghép đôi PvP / Bot AI / Thách đấu PIN và đề xuất môn mới
require_once __DIR__ . '/../core/bootstrap.php';
if (Auth::laAdminSinhVien()) {   // Tài khoản quản trị không tham gia thi đấu
    redirect(BASE_URL . '/client/index.php');
}


// --- 1. Khởi tạo & Hàm phụ trợ ---
$maND = Auth::clientId();   // Khách xem được môn/kỳ thi; vào hàng đợi và đề xuất môn cần đăng nhập
$pdo  = Database::pdo();

// Cấu hình ghép đôi dùng chung cho polling và hiển thị
$choToiDa  = max(1, Config::int('THOI_GIAN_CHO_GHEP_TOI_DA', 60));
$nguongElo = max(1, Config::int('NGUONG_ELO_GHEP_DOI', 100));

// Đọc tùy chọn tìm trận từ CSDL vào session nếu chưa nạp
if ($maND !== null && !isset($_SESSION['tuy_chon_nap'])) {
    $stTC = $pdo->prepare('SELECT TuongChon, ChoPhepBot FROM NGUOIDUNG WHERE MaND = ?');
    $stTC->execute([$maND]);
    if ($tc = $stTC->fetch()) {
        $_SESSION['tuong_chon']   = (string) $tc['TuongChon'];
        $_SESSION['cho_phep_bot'] = (bool) $tc['ChoPhepBot'];
    }
    $_SESSION['tuy_chon_nap'] = true;
}
function luuTuyChonTimTran(PDO $pdo, ?int $maND): void
{
    if ($maND === null) {
        return;
    }
    $pdo->prepare('UPDATE NGUOIDUNG SET TuongChon = ?, ChoPhepBot = ? WHERE MaND = ?')
        ->execute([(string) ($_SESSION['tuong_chon'] ?? 'sunflower'), !empty($_SESSION['cho_phep_bot']) ? 1 : 0, $maND]);
}
$choPhepBot = isset($_SESSION['cho_phep_bot']) ? (bool) $_SESSION['cho_phep_bot'] : true;
const TOI_DA_DE_XUAT_CHO = 3;   // Giới hạn tối đa 3 đề xuất chờ duyệt mỗi người

function flashTT(?string $loai = null, ?string $nd = null): ?array
{
    if ($loai !== null) {
        $_SESSION['flash_tt'] = ['loai' => $loai, 'nd' => (string) $nd];
        return null;
    }
    $m = $_SESSION['flash_tt'] ?? null;
    unset($_SESSION['flash_tt']);
    return $m;
}

// Tạo URL gốc ưu tiên IP LAN khi chạy localhost để điện thoại cùng Wi-Fi quét QR vào được phòng
function layUrlGocChoQr(): string
{
    $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    [$tenHost, $cong] = array_pad(explode(':', $host, 2), 2, '');

    if ($tenHost === 'localhost' || $tenHost === '127.0.0.1' || $tenHost === '::1') {
        $ips = @gethostbynamel(gethostname() ?: '') ?: [];
        $lanIp = '';
        foreach ($ips as $ip) {
            if (preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/', $ip)) {
                $lanIp = $ip;
                break;
            }
            if ($lanIp === '' && $ip !== '127.0.0.1') {
                $lanIp = $ip;
            }
        }
        if ($lanIp !== '') {
            $host = $lanIp . ($cong !== '' ? ':' . $cong : '');
        }
    }

    return $scheme . '://' . $host . BASE_URL;
}

// Chuẩn hóa tên môn và bỏ phân biệt đ/d để kiểm tra trùng lặp
function chuanTen(string $s): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    if (class_exists('Normalizer')) {
        $s = Normalizer::normalize($s, Normalizer::FORM_C) ?: $s;
    }
    return $s;
}
const SQL_TEN_KHONG_D = "REPLACE(REPLACE(TenMon, 'đ', 'd'), 'Đ', 'D')";

// Dọn các dòng chờ quá hạn để tránh rác hàng đợi
if ($maND !== null) {
    $st = $pdo->prepare('DELETE FROM HANGDOIGHEPDOI WHERE MaND = ? AND ThoiGianVaoHang < DATE_SUB(NOW(), INTERVAL ? SECOND)');
    $st->execute([$maND, max($choToiDa * 3, 90)]);
}

$mon = (int) ($_GET['mon'] ?? 0);

// --- 2. Endpoint AJAX (Ghép đôi, Ready Check, Phòng PIN) ---
foreach (array_merge(array_keys($_GET), array_keys($_POST)) as $kAjax) {
    if (str_starts_with((string) $kAjax, 'ajax_')) {
        require __DIR__ . '/partials/timtran/ajax.php';
        break;
    }
}

// --- 3. Xử lý POST (Chọn tướng, Vào/Hủy hàng đợi, Đề xuất môn) ---
// Cấu hình luật chơi và tính điểm
$soCau             = max(1, Config::int('SO_CAU', 10));
$thoiGianMoiCau    = max(1, Config::int('THOI_GIAN_MOI_CAU', 15));
$diemCoBan         = Config::int('DIEM_CO_BAN', 10);
$heSoThuong        = Config::int('HE_SO_THUONG', 10);
$thoiGianVaoPhong  = max(1, Config::int('THOI_GIAN_CHO_VAO_PHONG', 15));
$thoiGianMatKetNoi = max(1, Config::int('THOI_GIAN_CHO_PHEP_MAT_KET_NOI', 30));
$dungSaiDoTre      = Config::int('DUNG_SAI_DO_TRE', 3);
$eloKhoiTao        = Config::int('ELO_KHOI_TAO', 1000);
$kMoi              = Config::int('K_NGUOI_MOI', 32);
$kCu               = Config::int('K_NGUOI_CU', 24);
$nguongSoTranDoiK  = Config::int('NGUONG_SO_TRAN_DOI_K', 30);
$bangHangElo       = CongDongHelper::bangHangElo();
$toiThieuTranHH    = CongDongHelper::HUY_HIEU_TOI_THIEU_TRAN;

// Xử lý thao tác POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($maND === null) {
        redirect(BASE_URL . '/client/dangnhap.php');
    }
    csrf_check();
    $hanhDong = (string) ($_POST['hanh_dong'] ?? '');

    if ($hanhDong === 'chon_tuong') {
        $tuongId = trim((string) ($_POST['tuong_id'] ?? ''));
        if (isset(LoLChampions::DANH_SACH[$tuongId])) {
            $_SESSION['tuong_chon'] = $tuongId;
            luuTuyChonTimTran($pdo, $maND);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true, 'tuong' => LoLChampions::layTuong($tuongId)]);
                exit;
            }
            flashTT('ok', 'Đã xuất chiến cùng ' . LoLChampions::layTuong($tuongId)['ten'] . '!');
        }
        redirect(BASE_URL . '/client/timtran.php' . ($mon ? '?mon=' . $mon : ''));
    }

    if ($hanhDong === 'huy') {
        $pdo->prepare('DELETE FROM HANGDOIGHEPDOI WHERE MaND = ?')->execute([$maND]);
        flashTT('ok', 'Đã hủy tìm trận.');
        redirect(BASE_URL . '/client/timtran.php');
    }

    if ($hanhDong === 'vao_ngay_ai') {
        $st = $pdo->prepare('SELECT MaMon, MaLoaiKT, EloTaiThoiDiemCho FROM HANGDOIGHEPDOI WHERE MaND = ?');
        $st->execute([$maND]);
        $row = $st->fetch();
        if ($row) {
            $maTran = GhepDoi::ghepVoiBot($pdo, $maND, (int) $row['MaMon'], (int) $row['MaLoaiKT'], (int) $row['EloTaiThoiDiemCho'], $soCau);
            if ($maTran) {
                redirect(BASE_URL . '/client/phong.php?tran=' . $maTran);
            }
        }
        redirect(BASE_URL . '/client/timtran.php');
    }

    if ($hanhDong === 'vao') {
        if (!empty($_POST['tuong_id']) && isset(LoLChampions::DANH_SACH[$_POST['tuong_id']])) {
            $_SESSION['tuong_chon'] = (string) $_POST['tuong_id'];
        }
        if (isset($_POST['che_do_ghep'])) {
            $_SESSION['cho_phep_bot'] = ($_POST['che_do_ghep'] !== 'pvp_only');
        }
        luuTuyChonTimTran($pdo, $maND);
        $maMon = (int) ($_POST['mon'] ?? 0);
        $maKT  = (int) ($_POST['loaikt'] ?? 0);
        $loi   = null;

        if ($maKT === 3) {
            try {
                $pdo->exec("INSERT IGNORE INTO LOAIKYTHI (MaLoaiKT, TenLoaiKT, MoTa) VALUES (3, 'Cả 2', 'Ôn tập bao gồm cả câu hỏi giữa kỳ và cuối kỳ')");
            } catch (Throwable $e) {}
        }

        $st = $pdo->prepare("SELECT 1 FROM MONHOC WHERE MaMon = ? AND TrangThai = 'Đang mở'");
        $st->execute([$maMon]);
        $monHopLe = (bool) $st->fetchColumn();
        $st = $pdo->prepare('SELECT 1 FROM LOAIKYTHI WHERE MaLoaiKT = ?');
        $st->execute([$maKT]);
        $ktHopLe = (bool) $st->fetchColumn();

        $afk = AfkPenalty::kiemTra($maND);
        if ($afk['biPhat']) {
            $loi = 'Bạn đang bị tạm khóa tìm trận do không bấm sẵn sàng (AFK). Vui lòng đợi ' . (int) $afk['conLai'] . ' giây nữa.';
        } elseif (!$monHopLe || !$ktHopLe) {
            $loi = 'Môn học hoặc loại kỳ thi không hợp lệ.';
        } elseif (GhepDoi::tranDangCo($pdo, $maND) !== null) {
            $loi = 'Bạn đang có một trận chưa kết thúc.';
        } elseif (GhepDoi::demCauHoi($pdo, $maMon, $maKT) < $soCau) {
            $loi = 'Môn này chưa đủ câu hỏi cho loại kỳ thi đã chọn, chưa thể tìm trận.';
        } else {
            // Tạo bản ghi Elo khởi tạo nếu lần đầu thi đấu môn này
            $pdo->prepare('INSERT IGNORE INTO ELOMONHOC (MaND, MaMon, DiemElo) VALUES (?, ?, ?)')
                ->execute([$maND, $maMon, $eloKhoiTao]);
            $st = $pdo->prepare('SELECT DiemElo FROM ELOMONHOC WHERE MaND = ? AND MaMon = ?');
            $st->execute([$maND, $maMon]);
            $elo = (int) $st->fetchColumn();

            // Ghép ngay với máy nếu người chơi chọn chế độ đấu Bot
            if (!empty($_POST['dau_bot'])) {
                $maTran = GhepDoi::ghepVoiBot($pdo, $maND, $maMon, $maKT, $elo, $soCau);
                if ($maTran) {
                    redirect(BASE_URL . '/client/phong.php?tran=' . $maTran);
                }
            }

            try {
                $pdo->beginTransaction();
                // MaND là khóa duy nhất trong hàng đợi nên mỗi người chỉ có một dòng chờ
                $pdo->prepare('INSERT INTO HANGDOIGHEPDOI (MaND, MaMon, MaLoaiKT, EloTaiThoiDiemCho) VALUES (?, ?, ?, ?)')
                    ->execute([$maND, $maMon, $maKT, $elo]);
                $pdo->commit();
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex->getCode() === '23000') {
                    $loi = 'Bạn đang trong hàng đợi rồi.';
                } else {
                    throw $ex;
                }
            }
        }
        if ($loi !== null) {
            flashTT('loi', $loi);
            redirect(BASE_URL . '/client/timtran.php?mon=' . $maMon);
        }
        redirect(BASE_URL . '/client/timtran.php');
    }

    // Đề xuất môn mới ở trạng thái Chờ duyệt để quản trị viên xét duyệt
    if ($hanhDong === 'dexuat') {
        $ten  = chuanTen((string) ($_POST['ten_mon'] ?? ''));
        $moTa = trim((string) ($_POST['mo_ta'] ?? ''));
        $loi  = null;

        if ($ten === '') {
            $loi = 'Hãy nhập tên môn học.';
        } elseif (mb_strlen($ten) > 150) {
            $loi = 'Tên môn tối đa 150 ký tự.';
        } elseif (mb_strlen($moTa) > 500) {
            $loi = 'Mô tả tối đa 500 ký tự.';
        } else {
            // Kiểm tra trùng tên môn (kể cả đang chờ duyệt hoặc tạm ẩn)
            $st = $pdo->prepare('SELECT TrangThai FROM MONHOC WHERE ' . SQL_TEN_KHONG_D . ' = ? LIMIT 1');
            $st->execute([str_replace(['đ', 'Đ'], ['d', 'D'], $ten)]);
            $trung = $st->fetchColumn();
            if ($trung === 'Đang mở') {
                $loi = 'Môn này đã có trong danh sách, hãy chọn ở ô "Môn học".';
            } elseif ($trung === 'Chờ duyệt') {
                $loi = 'Môn này đã được đề xuất và đang chờ quản trị viên duyệt.';
            } elseif ($trung !== false) {
                $loi = 'Môn này hiện đang tạm ẩn, chưa thể thi đấu.';
            } else {
                $st = $pdo->prepare("SELECT COUNT(*) FROM MONHOC WHERE MaNguoiDeXuat = ? AND TrangThai = 'Chờ duyệt'");
                $st->execute([$maND]);
                if ((int) $st->fetchColumn() >= TOI_DA_DE_XUAT_CHO) {
                    $loi = 'Bạn đang có ' . TOI_DA_DE_XUAT_CHO . ' đề xuất chờ duyệt, hãy đợi quản trị viên xử lý trước.';
                } else {
                    $pdo->prepare("INSERT INTO MONHOC (TenMon, MoTa, TrangThai, MaNguoiDeXuat) VALUES (?, ?, 'Chờ duyệt', ?)")
                        ->execute([$ten, $moTa === '' ? null : $moTa, $maND]);
                }
            }
        }
        flashTT($loi === null ? 'ok' : 'loi', $loi ?? 'Đã gửi đề xuất. Môn sẽ xuất hiện trong danh sách sau khi quản trị viên duyệt.');
        redirect(BASE_URL . '/client/timtran.php');
    }
    redirect(BASE_URL . '/client/timtran.php');
}

// --- 4. Chuẩn bị dữ liệu & Trạng thái hiển thị ---
$thongBao = flashTT();
$pinQrHopLe = '';
if (isset($_GET['phong']) && trim((string) $_GET['phong']) !== '') {
    $pinClean = ThachDau::chuanHoaPin((string) $_GET['phong']);
    if (strlen($pinClean) === 6) {
        if ($maND === null) {
            $_SESSION['pending_pin'] = ['pin' => $pinClean, 'time' => time()];
            $pinQrHopLe = $pinClean;
        } elseif (!empty($_GET['tu_vao'])) {
            unset($_SESSION['pending_pin']);
            $kqVao = ThachDau::vaoPhong($pdo, $maND, $pinClean);
            if (!empty($kqVao['ok']) && !empty($kqVao['phongUrl'])) {
                redirect($kqVao['phongUrl']);
            }
            flashTT('loi', $kqVao['loi'] ?? 'Không thể vào phòng thách đấu lúc này.');
            redirect(BASE_URL . '/client/timtran.php');
        }
    }
}
$afkTT = $maND !== null ? AfkPenalty::kiemTra((int) $maND) : ['biPhat' => false, 'conLai' => 0];

// Kiểm tra trạng thái đang chờ trong hàng đợi
$dangCho = null;
if ($maND !== null) {
    $st = $pdo->prepare(
        'SELECT h.MaMon, m.TenMon, k.TenLoaiKT, h.EloTaiThoiDiemCho,
                TIMESTAMPDIFF(SECOND, h.ThoiGianVaoHang, NOW()) AS DaCho
           FROM HANGDOIGHEPDOI h
           JOIN MONHOC m ON m.MaMon = h.MaMon
           JOIN LOAIKYTHI k ON k.MaLoaiKT = h.MaLoaiKT
          WHERE h.MaND = ?'
    );
    $st->execute([$maND]);
    $dangCho = $st->fetch() ?: null;

    // Thử ghép đôi khi tải lại trang chờ
    if ($dangCho) {
        GhepDoi::thuGhep($pdo, $maND, $choPhepBot);
    }
    $maTranDangCo = GhepDoi::tranDangCo($pdo, $maND);
    if ($maTranDangCo !== null) {
        if (!GhepDoi::dangChoSanSang($pdo, $maTranDangCo)) {
            redirect(BASE_URL . '/client/phong.php?tran=' . $maTranDangCo);
        }
        // Giữ ở sảnh để hoàn tất xác nhận sẵn sàng: dựng lại khung radar từ dữ liệu trận
        $st = $pdo->prepare(
            'SELECT t.MaMon, m.TenMon, k.TenLoaiKT, n.EloTruoc AS EloTaiThoiDiemCho, 0 AS DaCho
               FROM TRANDAU t
               JOIN MONHOC m ON m.MaMon = t.MaMon
               JOIN LOAIKYTHI k ON k.MaLoaiKT = t.MaLoaiKT
               JOIN NGUOICHOITRANDAU n ON n.MaTran = t.MaTran AND n.MaND = ?
              WHERE t.MaTran = ?'
        );
        $st->execute([$maND, $maTranDangCo]);
        $dangCho = $st->fetch() ?: $dangCho;
    }
}

$tieuDe = 'Tìm trận';
$bodyClass = 'trang-timtran';
$cssTrang = 'timtran';
$jsTrang  = 'timtran';

function renderPvzTopBattle(): string {
    return '<div class="pvz-top-battle" aria-hidden="true">'
      . '<div class="pvz-plants-group">'
        . '<div class="pvz-unit pvz-sunflower" title="Sunflower">'
          . '<svg viewBox="0 0 100 100" class="pvz-plant-svg">'
            . '<path d="M50 70 L50 96" stroke="#22C55E" stroke-width="6" stroke-linecap="round"/>'
            . '<path d="M50 82 Q30 75 25 82 Q35 90 50 85" fill="#16A34A"/>'
            . '<path d="M50 82 Q70 75 75 82 Q65 90 50 85" fill="#16A34A"/>'
            . '<g fill="#FDE047" stroke="#EAB308" stroke-width="2">'
              . '<ellipse cx="50" cy="22" rx="10" ry="18"/>'
              . '<ellipse cx="50" cy="74" rx="10" ry="18"/>'
              . '<ellipse cx="24" cy="48" rx="18" ry="10"/>'
              . '<ellipse cx="76" cy="48" rx="18" ry="10"/>'
              . '<ellipse cx="32" cy="30" rx="11" ry="16" transform="rotate(-45 32 30)"/>'
              . '<ellipse cx="68" cy="30" rx="11" ry="16" transform="rotate(45 68 30)"/>'
              . '<ellipse cx="32" cy="66" rx="11" ry="16" transform="rotate(45 32 66)"/>'
              . '<ellipse cx="68" cy="66" rx="11" ry="16" transform="rotate(-45 68 66)"/>'
            . '</g>'
            . '<circle cx="50" cy="48" r="22" fill="#78350F" stroke="#451A03" stroke-width="2"/>'
            . '<ellipse cx="42" cy="45" rx="4" ry="7" fill="#000"/>'
            . '<circle cx="43" cy="43" r="2" fill="#FFF"/>'
            . '<ellipse cx="58" cy="45" rx="4" ry="7" fill="#000"/>'
            . '<circle cx="59" cy="43" r="2" fill="#FFF"/>'
            . '<path d="M42 54 Q50 62 58 54" stroke="#FFF" stroke-width="3" fill="none" stroke-linecap="round"/>'
            . '<circle cx="35" cy="52" r="3.5" fill="#F43F5E" opacity="0.75"/>'
            . '<circle cx="65" cy="52" r="3.5" fill="#F43F5E" opacity="0.75"/>'
          . '</svg>'
        . '</div>'
        . '<div class="pvz-unit pvz-wallnut" title="Wall-nut">'
          . '<svg viewBox="0 0 100 100" class="pvz-plant-svg">'
            . '<path d="M50 15 C30 15, 20 40, 22 75 C24 96, 76 96, 78 75 C80 40, 70 15, 50 15 Z" fill="#B45309" stroke="#78350F" stroke-width="3"/>'
            . '<path d="M48 20 C34 20, 26 42, 28 72 C30 88, 70 88, 72 72 C74 42, 66 20, 48 20 Z" fill="#D97706"/>'
            . '<ellipse cx="45" cy="48" rx="6" ry="10" fill="#FFF" stroke="#451A03" stroke-width="1.5"/>'
            . '<circle cx="47" cy="48" r="4.5" fill="#000"/>'
            . '<circle cx="48" cy="46" r="1.5" fill="#FFF"/>'
            . '<ellipse cx="62" cy="48" rx="6" ry="10" fill="#FFF" stroke="#451A03" stroke-width="1.5"/>'
            . '<circle cx="64" cy="48" r="4.5" fill="#000"/>'
            . '<circle cx="65" cy="46" r="1.5" fill="#FFF"/>'
            . '<path d="M52 64 Q57 67 62 64" stroke="#451A03" stroke-width="2.5" fill="none" stroke-linecap="round"/>'
          . '</svg>'
        . '</div>'
        . '<div class="pvz-unit pvz-peashooter" title="Peashooter">'
          . '<svg viewBox="0 0 100 100" class="pvz-plant-svg">'
            . '<ellipse cx="38" cy="92" rx="14" ry="6" fill="#15803D"/>'
            . '<ellipse cx="62" cy="92" rx="14" ry="6" fill="#15803D"/>'
            . '<path d="M50 55 C48 70, 52 80, 50 94" stroke="#22C55E" stroke-width="7" stroke-linecap="round"/>'
            . '<path d="M32 40 Q18 30 22 20 Q34 24 35 34" fill="#22C55E"/>'
            . '<circle cx="46" cy="42" r="24" fill="#4ADE80" stroke="#16A34A" stroke-width="3"/>'
            . '<ellipse cx="72" cy="42" rx="12" ry="10" fill="#22C55E" stroke="#15803D" stroke-width="2.5"/>'
            . '<ellipse cx="74" cy="42" rx="6" ry="8" fill="#052E16"/>'
            . '<ellipse cx="48" cy="34" rx="5" ry="7" fill="#000"/>'
            . '<circle cx="49" cy="32" r="2.5" fill="#FFF"/>'
          . '</svg>'
        . '</div>'
        . '<div class="pvz-unit pvz-snowpea" title="Snow Pea">'
          . '<svg viewBox="0 0 100 100" class="pvz-plant-svg">'
            . '<ellipse cx="38" cy="92" rx="14" ry="6" fill="#0284C7"/>'
            . '<ellipse cx="62" cy="92" rx="14" ry="6" fill="#0284C7"/>'
            . '<path d="M50 55 C48 70, 52 80, 50 94" stroke="#38BDF8" stroke-width="7" stroke-linecap="round"/>'
            . '<polygon points="30,35 15,22 26,20" fill="#E0F2FE" stroke="#38BDF8"/>'
            . '<polygon points="35,28 25,12 36,15" fill="#E0F2FE" stroke="#38BDF8"/>'
            . '<polygon points="44,22 40,6 48,14" fill="#E0F2FE" stroke="#38BDF8"/>'
            . '<circle cx="46" cy="42" r="24" fill="#7DD3FC" stroke="#0284C7" stroke-width="3"/>'
            . '<ellipse cx="72" cy="42" rx="12" ry="10" fill="#38BDF8" stroke="#0284C7" stroke-width="2.5"/>'
            . '<ellipse cx="74" cy="42" rx="6" ry="8" fill="#082F49"/>'
            . '<ellipse cx="48" cy="34" rx="5" ry="7" fill="#000"/>'
            . '<circle cx="49" cy="32" r="2.5" fill="#FFF"/>'
          . '</svg>'
        . '</div>'
      . '</div>'
      . '<div class="pvz-bullet pvz-bullet-green"></div>'
      . '<div class="pvz-bullet pvz-bullet-ice"></div>'
      . '<div class="pvz-hit-splat">'
        . '<svg viewBox="0 0 100 100" class="pvz-splat-svg">'
          . '<circle cx="50" cy="50" r="14" fill="#86EFAC"/>'
          . '<circle cx="30" cy="30" r="7" fill="#4ADE80"/>'
          . '<circle cx="70" cy="25" r="8" fill="#22C55E"/>'
          . '<circle cx="75" cy="65" r="9" fill="#86EFAC"/>'
          . '<circle cx="35" cy="75" r="6" fill="#4ADE80"/>'
        . '</svg>'
      . '</div>'
      . '<div class="pvz-zombie-group">'
        . '<div class="pvz-zombie-host">'
          . '<div class="pvz-zombie-char">'
            . '<svg viewBox="0 0 100 100" class="pvz-zombie-svg" style="transform: scaleX(-1);">'
              . '<line x1="42" y1="75" x2="38" y2="96" stroke="#1E293B" stroke-width="5" stroke-linecap="round"/>'
              . '<line x1="56" y1="75" x2="62" y2="96" stroke="#1E293B" stroke-width="5" stroke-linecap="round"/>'
              . '<path d="M34 50 L66 50 L62 76 L36 76 Z" fill="#78350F" stroke="#451A03" stroke-width="2"/>'
              . '<polygon points="50,50 48,68 50,72 52,68" fill="#EF4444"/>'
              . '<path d="M48 54 L20 52 L12 56" stroke="#65A30D" stroke-width="5" stroke-linecap="round"/>'
              . '<path d="M35 24 C35 12, 65 10, 68 24 C70 36, 68 48, 52 48 C38 48, 35 38, 35 24 Z" fill="#84CC16" stroke="#4D7C0F" stroke-width="2.5"/>'
              . '<circle cx="44" cy="26" r="6.5" fill="#FFF" stroke="#000" stroke-width="1.5"/>'
              . '<circle cx="44" cy="26" r="2.5" fill="#000"/>'
              . '<circle cx="58" cy="24" r="8.5" fill="#FFF" stroke="#000" stroke-width="1.5"/>'
              . '<circle cx="57" cy="24" r="3.5" fill="#000"/>'
              . '<path d="M42 40 Q50 45 60 38" stroke="#365314" stroke-width="2" fill="none"/>'
              . '<rect x="46" y="38" width="3" height="4" fill="#FFF"/>'
              . '<rect x="52" y="37" width="3" height="4" fill="#FFF"/>'
              . '<g class="pvz-headgear-slot">'
                . '<polygon points="50,-8 34,16 66,16" fill="#F97316" stroke="#C2410C" stroke-width="2"/>'
                . '<ellipse cx="50" cy="16" rx="18" ry="4" fill="#EA580C"/>'
                . '<rect x="42" y="4" width="16" height="3" fill="#FFF" opacity="0.85"/>'
              . '</g>'
            . '</svg>'
          . '</div>'
        . '</div>'
      . '</div>'
    . '</div>';
}
// --- 5. Giao diện Sảnh & Hộp thoại ---
require __DIR__ . '/layout/header.php';

$tuongChonId = $_SESSION['tuong_chon'] ?? 'sunflower';
$tuongHienTai = LoLChampions::layTuong($tuongChonId);
$thongThaoHienTai = LoLChampions::layThongThao($pdo, (int) $maND, $tuongChonId);
$tatCaTuong = LoLChampions::DANH_SACH;
?>

<div class="timtran-container">
  <?php if ($maND === null && $pinQrHopLe !== ''): ?>
    <div class="thong-bao-box" style="justify-content: space-between; flex-wrap: wrap; gap: 10px; background: rgba(16, 185, 129, 0.16); border-color: rgba(16, 185, 129, 0.5);">
      <span>🔑 Bạn đang vào phòng thách đấu <strong>PIN <?= e($pinQrHopLe) ?></strong>. Đăng nhập hoặc đăng ký xong sẽ tự động vào trận ngay!</span>
      <span style="display: flex; gap: 8px;">
        <a class="btn-copy-chip" href="<?= e(BASE_URL . '/client/dangnhap.php') ?>">Đăng nhập</a>
        <a class="btn-copy-chip" href="<?= e(BASE_URL . '/client/dangky.php') ?>">Đăng ký ngay</a>
      </span>
    </div>
  <?php endif; ?>
  <?php if ($thongBao): ?>
    <div class="thong-bao-box <?= $thongBao['loai'] === 'ok' ? 'thanhcong' : 'loi' ?>">
      <span class="thong-bao-icon"><?= $thongBao['loai'] === 'ok' ? '✓' : '⚠️' ?></span>
      <span><?= e($thongBao['nd']) ?></span>
    </div>
  <?php endif; ?>

  <?php if ($dangCho): ?>
    <?php require __DIR__ . '/partials/timtran/overlays.php'; ?>
  <?php else: ?>
    <?php if ($afkTT['biPhat']): ?>
      <div class="afk-banner" id="afkBanner" role="alert" data-con-lai="<?= (int) $afkTT['conLai'] ?>">
        <span class="afk-banner-icon">⛔</span>
      <div>
        <strong>Bạn đang bị tạm khóa tìm trận xếp hạng</strong>
        <span>Lý do: <?= e($afkTT['lyDo'] ?? 'Vi phạm quy định chống AFK') ?>. Mở lại sau <b id="afkBannerTime"><?= sprintf('%02d:%02d', intdiv((int) $afkTT['conLai'], 60), (int) $afkTT['conLai'] % 60) ?></b>.</span>
      </div>
      </div>
    <?php endif; ?>
    <?php
    // Danh sách môn đang mở
    $dsMon = $pdo->query("SELECT MaMon, TenMon FROM MONHOC WHERE TrangThai = 'Đang mở' ORDER BY TenMon")->fetchAll();
    $choDuyet = [];
    if ($maND !== null) {
        $st = $pdo->prepare("SELECT TenMon FROM MONHOC WHERE MaNguoiDeXuat = ? AND TrangThai = 'Chờ duyệt' ORDER BY MaMon");
        $st->execute([$maND]);
        $choDuyet = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    $monChon = null;
    foreach ($dsMon as $m) {
        if ((int) $m['MaMon'] === $mon) {
            $monChon = $m;
        }
    }
    $dsKT = [];
    if ($monChon) {
        $rawKT = $pdo->query('SELECT MaLoaiKT, TenLoaiKT FROM LOAIKYTHI ORDER BY MaLoaiKT')->fetchAll();
        $hasBoth = false;
        foreach ($rawKT as $k) {
            if ((int) $k['MaLoaiKT'] === 3 || mb_stripos($k['TenLoaiKT'], 'cả') !== false) {
                $hasBoth = true;
            }
        }
        if (!$hasBoth) {
            try {
                $pdo->exec("INSERT INTO LOAIKYTHI (MaLoaiKT, TenLoaiKT, MoTa) VALUES (3, 'Cả 2', 'Ôn tập bao gồm cả câu hỏi giữa kỳ và cuối kỳ')");
                $rawKT = $pdo->query('SELECT MaLoaiKT, TenLoaiKT FROM LOAIKYTHI ORDER BY MaLoaiKT')->fetchAll();
            } catch (Throwable $e) {}
        }

        foreach ($rawKT as $k) {
            $ten = $k['TenLoaiKT'];
            if (mb_stripos($ten, 'giữa') !== false) {
                $ten = 'Giữa kỳ';
            } elseif (mb_stripos($ten, 'cuối') !== false) {
                $ten = 'Cuối kỳ';
            } elseif (mb_stripos($ten, 'cả') !== false) {
                $ten = 'Cả 2';
            }
            $k['TenHienThi'] = $ten;
            $k['SoCau'] = GhepDoi::demCauHoi($pdo, (int) $monChon['MaMon'], (int) $k['MaLoaiKT']);
            $dsKT[] = $k;
        }
    }

    // Dữ liệu phòng thách đấu PIN và danh sách bạn bè
    $phongPinDangCho = $maND !== null ? ThachDau::layPhongDangChoCuaChu($pdo, (int) $maND) : null;
    $dsBanBePin = $maND !== null ? BanBeHelper::layDanhSachBanBe($pdo, (int) $maND) : [];
    $moiBanId = (int) ($_GET['moi_ban'] ?? 0);
    if ($moiBanId > 0 && $dsBanBePin) {
        usort($dsBanBePin, static function (array $a, array $b) use ($moiBanId): int {
            $pa = ((int) $a['MaND'] === $moiBanId) ? 0 : 1;
            $pb = ((int) $b['MaND'] === $moiBanId) ? 0 : 1;
            return $pa <=> $pb;
        });
    }
    ?>

    <!-- Khu vực cấu hình tìm trận -->
    <div class="arena-config-section">
      <div class="arena-card vip-deck card">
        <div class="pet-corner tl"></div><div class="pet-corner tr"></div>
        <div class="pet-corner bl"></div><div class="pet-corner br"></div>
        <div class="deck-top-glow-line"></div>
        <?= renderPvzTopBattle() ?>
        <div class="deck-circuit-bg" aria-hidden="true"></div>

        <div class="vip-deck-body">
          <!-- Bảng điều khiển tìm trận -->
          <div class="deck-left-console">
            <div class="deck-console-header">
              <div class="deck-emblem-badge" title="QUIZUP ARENA RANKED MATCHMAKING">
                <svg viewBox="0 0 44 44" width="42" height="42" fill="none">
                  <defs>
                    <linearGradient id="vipGoldGrad" x1="0" y1="0" x2="1" y2="1">
                      <stop offset="0%" stop-color="#FFF8E7"/>
                      <stop offset="35%" stop-color="#F3DE8A"/>
                      <stop offset="70%" stop-color="#D4AF37"/>
                      <stop offset="100%" stop-color="#8B6914"/>
                    </linearGradient>
                    <linearGradient id="vipCyanGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stop-color="#A5F3FC"/>
                      <stop offset="100%" stop-color="#00D9FF"/>
                    </linearGradient>
                  </defs>
                  <polygon points="22,3 38,10 38,30 22,41 6,30 6,10" fill="rgba(8, 20, 56, 0.95)" stroke="url(#vipGoldGrad)" stroke-width="2.2"/>
                  <polygon points="22,8 34,13 34,28 22,36 10,28 10,13" fill="none" stroke="url(#vipCyanGrad)" stroke-width="1.2" stroke-dasharray="3 2"/>
                  <path d="M14 30 L30 14 M28 12 L32 16 M12 28 L16 32 M11 33 L15 29" stroke="url(#vipGoldGrad)" stroke-width="2.4" stroke-linecap="round"/>
                  <path d="M30 30 L14 14 M12 16 L16 12 M28 32 L32 28 M29 29 L33 33" stroke="url(#vipGoldGrad)" stroke-width="2.4" stroke-linecap="round"/>
                  <circle cx="22" cy="22" r="3.5" fill="url(#vipCyanGrad)" filter="drop-shadow(0 0 6px #00D9FF)"/>
                </svg>
              </div>
              <div class="deck-header-text">
                <div class="deck-rank-tag">
                  <span class="live-dot pulse-red"></span> ARENA RANKED MATCHMAKING &middot; KHỞI TRANH ĐẤU TRƯỜNG
                </div>
                <h2 class="arena-deck-title">VŨ ĐÀI GHÉP ĐÔI TRANH HÙNG</h2>
                <p class="arena-deck-sub">Hệ thống ghép cặp 1 vs 1 công bằng theo điểm Elo &middot; <?= (int) $soCau ?> câu hỏi kịch tính (<?= (int) $thoiGianMoiCau ?>s/câu)</p>
              </div>

              <div class="deck-header-action">
                <button type="button" class="btn-cyber-rulebook" id="btnOpenRulebook" title="Xem Cẩm nang Luật đấu & Cách tính điểm">
                  <span class="rulebook-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none">
                      <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="#FDE047" stroke-width="2" stroke-linecap="round"/>
                      <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" fill="rgba(245, 158, 11, 0.2)" stroke="#FDE047" stroke-width="2"/>
                      <path d="M9 7h7M9 11h5" stroke="#38BDF8" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                  </span>
                  <span>CẨM NANG LUẬT ĐẤU</span>
                </button>
              </div>
            </div>

            <!-- Chọn môn và hạng mục kỳ thi -->
            <div class="deck-form-stack">
              <div class="deck-form-group">
                <div class="deck-group-header">
                  <span class="step-num-badge">BƯỚC 01</span>
                  <label for="vipMonTrigger" class="deck-group-title">CHỌN MÔN THI ĐẤU</label>
                  <span class="deck-group-status" id="step1HeaderStatus" style="<?= $monChon ? '' : 'display: none;' ?>">✓ Đã chọn môn</span>
                </div>
                <?php
                  $soMonHienMacDinh = 5;
                  $soMonAn = 0;
                  foreach ($dsMon as $idx => $mCheck) {
                      if ($idx >= $soMonHienMacDinh && (int) $mCheck['MaMon'] !== $mon) {
                          $soMonAn++;
                      }
                  }
                ?>
                <form method="get" action="" class="form-arena-select" id="formChonMon">
                  <div class="vip-select-wrapper vip-mon-picker" id="vipMonPicker">
                    <input type="hidden" name="mon" id="mon" value="<?= $monChon ? (int) $monChon['MaMon'] : '' ?>">
                    <button type="button" id="vipMonTrigger" class="cosmic-select vip-select vip-mon-trigger" aria-haspopup="listbox" aria-expanded="false">
                      <span class="select-icon-svg" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none">
                          <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="#00D9FF" stroke-width="2.2" stroke-linecap="round"/>
                          <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" fill="rgba(0, 217, 255, 0.16)" stroke="#00D9FF" stroke-width="2.2"/>
                          <path d="M9 7h7M9 11h5" stroke="#F3DE8A" stroke-width="2" stroke-linecap="round"/>
                          <circle cx="16" cy="11" r="1.5" fill="#FDE047"/>
                        </svg>
                      </span>
                      <span class="vip-mon-trigger-text<?= $monChon ? '' : ' is-placeholder' ?>" id="vipMonTriggerText">
                        <?= $monChon ? e($monChon['TenMon']) : 'Bấm để chọn môn học thi đấu' ?>
                      </span>
                      <span class="select-chevron-svg" aria-hidden="true">
                        <svg viewBox="0 0 20 20" width="18" height="18" fill="none">
                          <path d="M5 7.5L10 12.5L15 7.5" stroke="#00D9FF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                      </span>
                    </button>

                    <div class="vip-mon-dropdown" id="vipMonDropdown" hidden>
                      <div class="vip-mon-search-box" style="display: flex !important; align-items: center !important; position: relative !important; width: 100% !important; height: 42px !important; padding: 0 12px 0 14px !important; border-radius: 10px !important; border: 1.5px solid rgba(56, 189, 248, 0.45) !important; background: rgba(11, 23, 56, 0.98) !important; box-sizing: border-box !important;">
                        <span class="vip-mon-search-icon" aria-hidden="true" style="display: flex !important; align-items: center !important; justify-content: center !important; flex-shrink: 0 !important; width: 18px !important; height: 18px !important; margin-right: 10px !important; color: #38BDF8 !important; pointer-events: none !important;">
                          <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="#38BDF8" stroke-width="2" stroke-linecap="round">
                            <circle cx="8.5" cy="8.5" r="5.5"/>
                            <path d="M13 13l4 4"/>
                          </svg>
                        </span>
                        <input type="text" id="vipMonSearch" class="vip-mon-search-input" placeholder="Tìm nhanh môn học (có dấu hoặc không dấu)..." autocomplete="off" inputmode="search" aria-label="Tìm nhanh môn học" style="flex: 1 1 auto !important; min-width: 0 !important; width: 100% !important; height: 100% !important; padding: 0 !important; margin: 0 !important; border: none !important; background: transparent !important; color: #F8FAFC !important; font-family: inherit !important; font-size: 0.92rem !important; font-weight: 600 !important; line-height: 1.4 !important; outline: none !important; box-shadow: none !important; -webkit-appearance: none !important;">
                        <button type="button" id="vipMonSearchClear" class="vip-mon-search-clear" aria-label="Xóa từ khóa" hidden style="flex-shrink: 0 !important; margin-left: 8px !important; width: 22px !important; height: 22px !important; border-radius: 50% !important; border: none !important; background: rgba(148, 163, 184, 0.22) !important; color: #F1F5F9 !important; font-size: 15px !important; line-height: 1 !important; cursor: pointer !important; display: inline-flex !important; align-items: center !important; justify-content: center !important;">&times;</button>
                      </div>

                      <ul class="vip-mon-list" id="vipMonList" role="listbox" aria-label="Danh sách môn thi đấu">
                        <?php foreach ($dsMon as $idx => $m):
                          $laChon = ((int) $m['MaMon'] === $mon);
                          $laThem = ($idx >= $soMonHienMacDinh && !$laChon);
                        ?>
                          <li class="vip-mon-item<?= $laThem ? ' is-extra' : '' ?>"<?= $laThem ? ' data-extra="1" hidden' : '' ?>>
                            <button type="button"
                                    class="vip-mon-option<?= $laChon ? ' is-selected' : '' ?>"
                                    role="option"
                                    aria-selected="<?= $laChon ? 'true' : 'false' ?>"
                                    data-id="<?= (int) $m['MaMon'] ?>"
                                    data-ten="<?= e($m['TenMon']) ?>">
                              <span class="vip-mon-opt-name"><?= e($m['TenMon']) ?></span>
                              <?php if ($laChon): ?>
                                <span class="vip-mon-opt-tag">✓ Đang chọn</span>
                              <?php endif; ?>
                            </button>
                          </li>
                        <?php endforeach; ?>
                      </ul>

                      <div class="vip-mon-empty" id="vipMonEmpty" hidden>
                        <p class="vip-mon-empty-text">Không tìm thấy môn học nào khớp từ khóa.</p>
                        <button type="button" class="vip-mon-empty-propose" id="btnEmptyProposeMon">➕ Đề xuất mở môn này ngay</button>
                      </div>

                      <?php if ($soMonAn > 0): ?>
                        <button type="button" class="vip-mon-more-btn" id="btnVipMonMore" data-more-count="<?= $soMonAn ?>">
                          <span class="more-text">Xem thêm +<?= $soMonAn ?> môn khác</span>
                          <span class="more-arrow" aria-hidden="true">▼</span>
                        </button>
                      <?php endif; ?>

                      <div class="vip-mon-dropdown-footer">
                        <button type="button" class="vip-mon-propose-btn" id="btnDropdownProposeMon">
                          <span>➕ Không có môn bạn cần? Đề xuất môn mới...</span>
                        </button>
                      </div>
                    </div>
                  </div>
                </form>

                <!-- Gợi ý đề xuất môn mới -->
                <div class="propose-quick-pill" id="proposeQuickPill" onclick="if(window.openProposeModal){window.openProposeModal();}else{var m=document.getElementById('cyberProposeModal');if(m){m.classList.add('is-open');m.style.setProperty('display','flex','important');}}" style="cursor: pointer;">
                  <div class="propose-pill-content">
                    <span class="propose-pill-glow-bulb" aria-hidden="true">💡</span>
                    <span class="propose-pill-text">Không tìm thấy môn sở trường của bạn?</span>
                  </div>
                  <button type="button" class="btn-propose-trigger" id="btnOpenProposeModal" title="Mở hộp thoại đề xuất môn học mới">
                    <span class="plus-icon">+</span>
                    <span>Đề xuất môn mới ngay</span>
                  </button>
                </div>

                <?php if (!empty($choDuyet)): ?>
                  <div class="pending-proposals-inline" title="Danh sách các môn bạn đã gửi đang chờ Ban Quản Trị phê duyệt">
                    <span class="pending-badge">
                      <svg viewBox="0 0 16 16" width="12" height="12" fill="none" style="vertical-align: -1px; margin-right: 4px;"><circle cx="8" cy="8" r="6.5" stroke="#FDE047" stroke-width="1.4"/><path d="M8 4.5v4l2.5 1.5" stroke="#FDE047" stroke-width="1.4" stroke-linecap="round"/></svg>
                      Đề xuất đang chờ duyệt (<?= count($choDuyet) ?>):
                    </span>
                    <div class="pending-tags">
                      <?php foreach ($choDuyet as $cm): ?>
                        <span class="pending-chip"><?= e($cm) ?></span>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
              </div>

              <!-- Chọn hạng mục kỳ thi -->
              <div class="deck-form-group" id="deckStep2Group">
                <div class="deck-group-header">
                  <span class="step-num-badge">BƯỚC 02</span>
                  <label class="deck-group-title">HẠNG MỤC KỲ THI</label>
                  <span class="deck-group-status ready" id="step2HeaderStatus" style="<?= $monChon ? '' : 'display: none;' ?>"><?= $monChon ? '✓ Sẵn sàng: Trận ' . (int) $soCau . ' câu &middot; ' . (int) $thoiGianMoiCau . 's/câu &middot; Hạn chờ ' . (int) $choToiDa . 's' : '' ?></span>
                </div>
                <div id="deckStep2Container">
                  <?php if ($monChon): ?>
                    <form method="post" action="" class="form-arena-queue" id="formVaoHang">
                      <?= csrf_field() ?>
                      <input type="hidden" name="hanh_dong" value="vao">
                      <input type="hidden" name="mon" value="<?= (int) $monChon['MaMon'] ?>">
                      <input type="hidden" name="tuong_id" value="<?= e($tuongChonId) ?>">

                      <?php 
                        // Mặc định chọn mục đầu tiên đủ câu hỏi
                        $firstEligible = null;
                        foreach ($dsKT as $k) {
                            if ($k['SoCau'] >= $soCau && $firstEligible === null) {
                                $firstEligible = (int) $k['MaLoaiKT'];
                            }
                        }
                        if ($firstEligible === null && !empty($dsKT)) {
                            $firstEligible = (int) $dsKT[0]['MaLoaiKT'];
                        }
                      ?>
                      <div class="exam-quiz-options">
                        <?php foreach ($dsKT as $k): ?>
                          <?php 
                            $duCau = ($k['SoCau'] >= $soCau);
                            $isDefChecked = ((int)$k['MaLoaiKT'] === $firstEligible);
                          ?>
                          <label class="exam-quiz-card <?= $isDefChecked ? 'is-selected' : '' ?> <?= !$duCau ? 'is-disabled' : '' ?>">
                            <input type="radio" name="loaikt" value="<?= (int) $k['MaLoaiKT'] ?>" <?= $isDefChecked ? 'checked' : '' ?> <?= !$duCau ? 'disabled' : '' ?> class="quiz-radio-input" style="display:none;">
                            <span class="quiz-radio-indicator" aria-hidden="true">
                              <span class="quiz-radio-dot"></span>
                            </span>
                            <div class="quiz-opt-info">
                              <span class="quiz-opt-title"><?= e($k['TenHienThi'] ?? $k['TenLoaiKT']) ?></span>
                              <span class="quiz-opt-sub <?= $duCau ? 'ready' : 'lack' ?>">
                                <?= (int) $k['SoCau'] ?> câu<?= $duCau ? ' khả dụng' : ' (Chưa đủ ' . $soCau . ')' ?>
                              </span>
                            </div>
                          </label>
                        <?php endforeach; ?>
                      </div>

                      <?php $coThe = array_filter($dsKT, fn($k) => $k['SoCau'] >= $soCau); ?>
                      <?php if (!$coThe): ?>
                        <div class="alert-box-warning">⚠️ Môn này chưa đủ <?= $soCau ?> câu hỏi để thi đấu.</div>
                      <?php endif; ?>
                    </form>
                  <?php else: ?>
                    <div class="control-disabled-notice">
                      <span class="lock-icon">🔒</span> Vui lòng chọn môn học ở Bước 1 để mở khóa hạng mục kỳ thi
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

              <!-- Chọn chế độ thi đấu -->
              <div class="deck-form-group deck-mode-group">
                <div class="deck-group-header">
                  <span class="step-num-badge">BƯỚC 03</span>
                  <label class="deck-group-title">CHẾ ĐỘ THI ĐẤU</label>
                  <span class="deck-group-status ready" id="modeSelectedStatusText">⚔️ Đấu Hạng PvP</span>
                </div>

                <div class="mode-cards-grid">
                  <div class="mode-selection-card active" id="modeCardPvp" data-mode="pvp" role="button" tabindex="0">
                    <div class="mode-card-radio-indicator">
                      <span class="mode-radio-dot"></span>
                    </div>
                    <div class="mode-card-content">
                      <div class="mode-card-header">
                        <span class="mode-card-icon">⚔️</span>
                        <div class="mode-card-title-wrap">
                          <span class="mode-card-title">Đấu Hạng PvP</span>
                          <span class="mode-card-badge rank">Người thật 100%</span>
                        </div>
                      </div>
                      <p class="mode-card-desc">Ghép ngẫu nhiên với người chơi cùng bậc Elo trên toàn máy chủ.</p>
                    </div>
                  </div>

                  <div class="mode-selection-card" id="modeCardBot" data-mode="bot" role="button" tabindex="0">
                    <div class="mode-card-radio-indicator">
                      <span class="mode-radio-dot"></span>
                    </div>
                    <div class="mode-card-content">
                      <div class="mode-card-header">
                        <span class="mode-card-icon">🤖</span>
                        <div class="mode-card-title-wrap">
                          <span class="mode-card-title">Đấu Với Máy</span>
                          <span class="mode-card-badge instant">Vào trận ngay</span>
                        </div>
                      </div>
                      <p class="mode-card-desc">Luyện tập ngay tức thì với AI thông minh, không cần chờ đối thủ.</p>
                    </div>
                  </div>

                  <div class="mode-selection-card" id="modeCardPin" data-mode="pin" role="button" tabindex="0">
                    <div class="mode-card-radio-indicator">
                      <span class="mode-radio-dot"></span>
                    </div>
                    <div class="mode-card-content">
                      <div class="mode-card-header">
                        <span class="mode-card-icon">🔑</span>
                        <div class="mode-card-title-wrap">
                          <span class="mode-card-title">Thách Đấu PIN</span>
                          <span class="mode-card-badge pin">Solo Bạn Bè 1v1</span>
                        </div>
                      </div>
                      <p class="mode-card-desc">Tạo mã riêng hoặc nhập PIN 6 số để thách đấu trực tiếp bạn bè.</p>
                    </div>
                  </div>
                </div>

                <!-- Bảng điều khiển thách đấu PIN -->
                <div class="pin-challenge-drawer" id="pinChallengePanel" style="display: none;"
                     data-active-pin="<?= e($phongPinDangCho['MaPin'] ?? '') ?>"
                     data-active-mon-ten="<?= e($phongPinDangCho['TenMon'] ?? '') ?>"
                     data-active-kt-ten="<?= e($phongPinDangCho['TenLoaiKT'] ?? '') ?>"
                     data-active-remain="<?= (int) ($phongPinDangCho['ConLaiGiay'] ?? 0) ?>"
                     data-moi-ban="<?= (int) $moiBanId ?>">
                  <div class="pin-drawer-tabs">
                    <button type="button" class="btn-pin-tab active" id="btnPinTabCreate">⚔️ TẠO PHÒNG MỚI</button>
                    <button type="button" class="btn-pin-tab" id="btnPinTabJoin">🔑 NHẬP MÃ PIN</button>
                  </div>
                  <div class="pin-tab-pane active" id="pinTabPaneCreate">
                    <div class="pin-create-initial" id="pinCreateInitial">
                      <p class="pin-hint">Tạo phòng riêng 6 số theo môn &amp; kỳ thi đã chọn. Bạn bè vào phòng là chiến ngay — hoặc bấm mời trực tiếp danh sách bạn bè bên dưới!</p>
                      <button type="button" class="btn-pin-action" id="btnActionCreateRoom">⚡ KHỞI TẠO PHÒNG NGAY</button>
                      <div class="pin-error-notice" id="pinCreateErrorNotice" style="display: none;"></div>
                    </div>
                    <div class="pin-create-active" id="pinCreateActive" style="display: none;" data-qr-base-url="<?= e(layUrlGocChoQr()) ?>">
                      <div class="pin-active-topbar">
                        <span class="pin-match-badge" id="pinActiveMatchInfo">📚 Đang mở phòng</span>
                        <span class="pin-countdown-badge" id="pinCountdownTimer" title="Thời gian hiệu lực còn lại của mã PIN">⏱ 10:00</span>
                      </div>
                      <div class="pin-code-showcase">
                        <span class="pin-label">MÃ PIN CỦA BẠN:</span>
                        <span class="pin-number" id="displayPinCode">------</span>
                        <div class="pin-copy-btns">
                          <button type="button" class="btn-copy-chip" id="btnCopyPinCode" title="Sao chép 6 số PIN">📋 Sao chép PIN</button>
                          <button type="button" class="btn-copy-chip" id="btnCopyPinLink" title="Sao chép liên kết vào phòng">🔗 Sao chép Link</button>
                          <button type="button" class="btn-copy-chip" id="btnRefreshPinRoom" title="Tạo mã PIN mới">🔄 Đổi mã</button>
                        </div>
                      </div>
                      <div class="pin-qr-box" id="pinQrBox">
                        <div class="pin-qr-frame" id="pinQrCanvas"></div>
                        <div class="pin-qr-meta">
                          <strong>Quét mã QR để vào phòng ngay</strong>
                          <span>Dùng camera điện thoại hoặc Zalo cùng mạng Wi-Fi để tham gia 1v1 tức thì.</span>
                          <button type="button" class="btn-copy-chip btn-download-qr" id="btnDownloadPinQr">⬇ Tải ảnh QR</button>
                        </div>
                      </div>
                      <div class="pin-wait-footer">
                        <div class="pin-wait-status">
                          <span class="pin-spin-ring"></span>
                          <span id="pinWaitMsg">Đang chờ bạn bè kết nối vào phòng...</span>
                        </div>
                        <button type="button" class="btn-cancel-pin-room" id="btnCancelPinRoom">✕ Hủy phòng</button>
                      </div>

                      <!-- Mời bạn bè vào phòng PIN -->
                      <?php if ($maND !== null): ?>
                        <div class="pin-friend-invite-box" id="pinFriendInviteSection">
                          <div class="pin-invite-header">
                            <span>🤝 Mời bạn bè trực tiếp (1 chạm)</span>
                            <a href="<?= e(BASE_URL) ?>/client/banbe.php" class="pin-invite-manage-link">Quản lý bạn bè &rsaquo;</a>
                          </div>
                          <?php if ($dsBanBePin): ?>
                            <div class="pin-invite-list">
                              <?php foreach ($dsBanBePin as $bb):
                                $isHighlighted = ((int) $bb['MaND'] === $moiBanId);
                              ?>
                                <div class="pin-invite-item<?= $isHighlighted ? ' is-target' : '' ?>">
                                  <div class="pin-invite-user">
                                    <?php if (!empty($bb['AnhDaiDien'])): ?>
                                      <img src="<?= e(BASE_URL . '/' . ltrim((string) $bb['AnhDaiDien'], '/')) ?>" alt="" class="pin-invite-av">
                                    <?php else: ?>
                                      <span class="pin-invite-av pin-invite-av-txt"><?= e(mb_strtoupper(mb_substr((string) $bb['HoTen'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                    <div>
                                      <div class="pin-invite-name"><?= e($bb['HoTen']) ?></div>
                                      <div class="pin-invite-elo">⚡ Elo <?= number_format((int) $bb['EloCao']) ?></div>
                                    </div>
                                  </div>
                                  <button type="button" class="btn-invite-friend" data-invite-friend-id="<?= (int) $bb['MaND'] ?>">
                                    📨 Thách đấu
                                  </button>
                                </div>
                              <?php endforeach; ?>
                            </div>
                          <?php else: ?>
                            <div class="pin-invite-empty">
                              Bạn chưa có bạn bè nào. Hãy <a href="<?= e(BASE_URL) ?>/client/congdong.php">kết bạn ở Cộng đồng</a> hoặc <a href="<?= e(BASE_URL) ?>/client/banbe.php">tìm bạn bè</a> để thách đấu nhanh!
                            </div>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="pin-tab-pane" id="pinTabPaneJoin" style="display: none;">
                    <div class="pin-join-box">
                      <p class="pin-hint">Nhập mã PIN 6 số hoặc dán link phòng bạn bè gửi (không cần chọn môn trước):</p>
                      <div class="pin-input-group">
                        <input type="text" id="inputPinCode" class="input-pin-digits" maxlength="120" placeholder="VD: 123456" autocomplete="off">
                        <button type="button" class="btn-pin-action" id="btnActionJoinRoom">CHẤP NHẬN THÁCH ĐẤU ⚔️</button>
                      </div>
                      <div class="pin-room-preview" id="pinRoomPreviewCard" style="display: none;"></div>
                      <div class="pin-error-notice" id="pinJoinErrorNotice" style="display: none;"></div>
                    </div>
                  </div>
                </div>

                <input type="hidden" name="che_do_ghep" id="inputCheDoGhep" form="formVaoHang" value="<?= $choPhepBot ? 'auto_bot' : 'pvp_only' ?>">
                <input type="hidden" name="dau_bot" id="inputDauBot" form="formVaoHang" value="">
              </div>

            <!-- Nút bắt đầu tìm trận -->
            <div class="deck-cta-block" id="deckCtaBlock">
              <?php if ($monChon): ?>
                <?php if ($maND === null): ?>
                  <a class="btn-quick-match vip-pro-btn" href="<?= e(BASE_URL) ?>/client/dangnhap.php">
                    <span class="btn-light-sweep"></span>
                    <span>ĐĂNG NHẬP ĐỂ THI ĐẤU →</span>
                  </a>
                <?php else: ?>
                  <?php $coThe = array_filter($dsKT, fn($k) => $k['SoCau'] >= $soCau); ?>
                  <div class="deck-single-action-row">
                    <button type="submit" form="formVaoHang" class="btn-quick-match vip-pro-btn" id="btnSubmitQuickMatch" <?= ($coThe && !$afkTT['biPhat']) ? '' : 'disabled' ?>>
                      <span class="btn-light-sweep"></span>
                      <span class="btn-sword-svg" id="ctaBtnIcon">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none">
                          <path d="M14.5 17.5L3 6V3h3l11.5 11.5M13 19l2 2 4-4-2-2" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                          <path d="M9.5 6.5L18 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                          <path d="M16 3h5v5l-4 4-5-5 4-4z" fill="currentColor"/>
                        </svg>
                      </span>
                      <span id="ctaBtnText">BẮT ĐẦU TÌM ĐỐI THỦ (PVP) →</span>
                    </button>
                  </div>
                <?php endif; ?>
              <?php else: ?>
                <button type="button" class="btn-quick-match vip-pro-btn disabled" disabled>
                  <span>HÃY CHỌN MÔN ĐỂ BẮT ĐẦU</span>
                </button>
              <?php endif; ?>

              <div class="deck-rule-sublink-bar">
                <span class="rule-hint-icon">📖</span>
                <span>Chưa rõ quy chế tính điểm &amp; Elo?</span>
                <button type="button" class="btn-link-rulebook" id="btnOpenRulebookSub">Xem Cẩm nang Luật đấu &rarr;</button>
              </div>
            </div>
          </div>

          <!-- Sân khấu hiển thị nhân vật đã chọn -->
          <div class="deck-right-stage" style="--champ-color: <?= e($tuongHienTai['mauSac']) ?>; --champ-rgb: <?= e($tuongHienTai['mauRgb'] ?? '251, 191, 36') ?>;">
            <div class="stage-aura" style="background: radial-gradient(circle, rgba(<?= e($tuongHienTai['mauRgb'] ?? '251, 191, 36') ?>, 0.14) 0%, transparent 70%);"></div>

            <div class="stage-champ-card">
              <div class="pet-corner tl"></div><div class="pet-corner tr"></div>
              <div class="pet-corner bl"></div><div class="pet-corner br"></div>

              <div class="stage-avatar-container">
                <img src="<?= e(BASE_URL . $tuongHienTai['avatar'] . '?v=' . (file_exists(__DIR__ . '/..' . $tuongHienTai['avatar']) ? filemtime(__DIR__ . '/..' . $tuongHienTai['avatar']) : '2')) ?>" alt="<?= e($tuongHienTai['ten']) ?>" class="stage-champ-avatar">
              </div>

              <div class="stage-champ-caption">
                <span class="stage-champ-faction-pill <?= $tuongHienTai['phe'] === 'plant' ? 'is-plant' : 'is-zombie' ?>">
                  <?= $tuongHienTai['pheIcon'] ?> <?= e($tuongHienTai['pheTen']) ?>
                </span>
                <h3 class="stage-champ-name" style="color: <?= e($tuongHienTai['mauSac']) ?>;"><?= e($tuongHienTai['ten']) ?></h3>
                <span class="stage-champ-title"><?= e($tuongHienTai['danhHieu']) ?></span>
                <div class="stage-champ-buff-badge">
                  <span class="buff-icon">⚡</span>
                  <strong><?= e($tuongHienTai['tacDungMatch']) ?></strong>
                </div>
                <div class="stage-champ-role"><?= e($tuongHienTai['vaiTro']) ?> &middot; <?= e($tuongHienTai['monHoc']) ?></div>

                <!-- Tiến độ thông thạo và EXP -->
                <div class="stage-champ-mastery-box" title="Quy tắc EXP: Chỉ khi CHIẾN THẮNG mới nhận được +160 EXP để nâng cấp/tiến hóa Đấu Thần. Thua hoặc Hòa nhận +0 EXP.">
                  <div class="sc-mastery-top">
                    <span class="sc-mastery-pill <?= e($thongThaoHienTai['cssClass']) ?>">
                      <?= $thongThaoHienTai['iconCap'] ?> Cấp <?= $thongThaoHienTai['capDo'] ?> &middot; <?= e($thongThaoHienTai['danhHieuCap']) ?>
                    </span>
                    <span class="sc-exp-val"><?= (int) $thongThaoHienTai['diemEXP'] ?> / <?= (int) $thongThaoHienTai['expKeMoc'] ?> EXP</span>
                  </div>
                  <div class="sc-exp-track">
                    <div class="sc-exp-fill <?= e($thongThaoHienTai['cssClass']) ?>" style="width: <?= (int) $thongThaoHienTai['phanTram'] ?>%;"></div>
                  </div>
                  <div class="sc-exp-rule-hint" style="font-size: 0.68rem; color: #94A3B8; margin-top: 4px; display: flex; align-items: center; justify-content: space-between;">
                    <span>⚡ Nâng cấp: <strong>Chỉ thắng mới cộng EXP</strong> (+160 EXP)</span>
                    <span>Thắng: <?= (int) $thongThaoHienTai['soTranThang'] ?>/<?= (int) $thongThaoHienTai['soTranDau'] ?></span>
                  </div>
                </div>
              </div>

              <a href="#champSelectSection" class="btn-change-champ-stage" id="btnChangeChamp">
                <span>ĐỔI ĐẤU THẦN KHÁC ▾</span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Khu vực chọn nhân vật -->
    <div class="champ-select-section" id="champSelectSection">
      <div class="section-badge-wrap">
        <span class="section-badge">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" style="vertical-align: text-bottom; margin-right: 4px;">
            <path d="M14.5 17.5L3 6V3h3l11.5 11.5M13 19l2 2 4-4-2-2" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M9.5 6.5L18 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
          </svg>
          PLANTS VS ZOMBIES &middot; ĐẤU THẦN 3D BẢN MỆNH
        </span>
        <h2 class="section-title">CHỌN ĐẤU THẦN XUẤT TRẬN</h2>
        <p class="section-desc">Mỗi Đấu Thần sở hữu một năng lực chuyên biệt hỗ trợ tìm trận và chiến đấu. Chọn phe Cây Thủ 🌱 hoặc phe Thây Ma 🧟 để đồng hành!</p>

        <div class="champ-faction-filters">
          <button type="button" class="btn-faction-filter active" data-filter="all">TẤT CẢ (6 ĐẤU THẦN)</button>
          <button type="button" class="btn-faction-filter" data-filter="plant">🌱 PHE CÂY THỦ (3 CÂY)</button>
          <button type="button" class="btn-faction-filter" data-filter="zombie">🧟 PHE THÂY MA (3 ZOMBIE)</button>
        </div>
      </div>

      <div class="champ-grid">
        <?php foreach ($tatCaTuong as $cid => $c): ?>
          <?php $isChon = ($cid === $tuongChonId); ?>
          <div class="champ-card <?= $isChon ? 'is-selected' : '' ?> faction-<?= e($c['phe']) ?>" style="--champ-color: <?= e($c['mauSac']) ?>; --champ-rgb: <?= e($c['mauRgb'] ?? '251, 191, 36') ?>;" data-champ-id="<?= e($cid) ?>" data-faction="<?= e($c['phe']) ?>">
            <div class="champ-card-inner">
              <div class="champ-avatar-wrap">
                <div class="champ-avatar-ring">
                  <img src="<?= e(BASE_URL . $c['avatar'] . '?v=' . (file_exists(__DIR__ . '/..' . $c['avatar']) ? filemtime(__DIR__ . '/..' . $c['avatar']) : '2')) ?>" alt="<?= e($c['ten']) ?>" class="champ-avatar-img">
                </div>
                <?php if ($isChon): ?>
                  <span class="champ-status-badge selected-badge">✓ ĐÃ CHỌN</span>
                <?php endif; ?>
              </div>

              <div class="champ-details">
                <div class="champ-header-block">
                  <div class="champ-header-meta">
                    <span class="champ-faction-tag <?= $c['phe'] === 'plant' ? 'is-plant' : 'is-zombie' ?>">
                      <?= $c['pheIcon'] ?> <?= e($c['pheTen']) ?>
                    </span>
                    <span class="champ-title-tag" title="<?= e($c['danhHieu']) ?>"><?= e($c['danhHieu']) ?></span>
                  </div>
                  <h3 class="champ-name" title="<?= e($c['ten']) ?>"><?= e($c['ten']) ?></h3>
                </div>

                <div class="champ-buff-showcase">
                  <div class="buff-showcase-item" title="⚡ Tìm trận: <?= e($c['tacDungMatch']) ?>">
                    <span class="buff-lbl match-lbl">⚡ TÌM TRẬN:</span>
                    <span class="buff-val"><?= e($c['tacDungMatch']) ?></span>
                  </div>
                  <div class="buff-showcase-item" title="⚔️ Trong phòng: <?= e($c['tacDungArena']) ?>">
                    <span class="buff-lbl arena-lbl">⚔️ TRONG PHÒNG:</span>
                    <span class="buff-val"><?= e($c['tacDungArena']) ?></span>
                  </div>
                </div>

                <form method="post" action="" class="form-chon-tuong">
                  <?= csrf_field() ?>
                  <input type="hidden" name="hanh_dong" value="chon_tuong">
                  <input type="hidden" name="tuong_id" value="<?= e($cid) ?>">
                  <?php if ($isChon): ?>
                    <button type="button" class="btn-select-champ active" disabled>
                      <span class="btn-glow-icon">★</span> ĐANG ĐỒNG HÀNH
                    </button>
                  <?php else: ?>
                    <button type="submit" class="btn-select-champ">
                      <span>CHỌN CHIẾN BINH NÀY</span>
                    </button>
                  <?php endif; ?>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/timtran/modals.php'; ?>

<script src="<?= e(BASE_URL) ?>/assets/js/qr_svg.js"></script>
<?php require __DIR__ . '/layout/footer.php'; ?>
