<?php
if (!defined('BASE_URL')) {
    http_response_code(403);
    exit;
}

function timtranRequirePostCsrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'loi' => 'Phương thức không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $gui = $_POST['csrf'] ?? '';
    $luu = $_SESSION['csrf'] ?? '';
    if (!is_string($gui) || $gui === '' || !is_string($luu) || $luu === '' || !hash_equals($luu, $gui)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'loi' => 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Hãy tải lại trang.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// AJAX: bật/tắt tự ghép máy khi đang chờ
if (isset($_GET['ajax_toggle_bot']) || isset($_POST['ajax_toggle_bot'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    $current = isset($_SESSION['cho_phep_bot']) ? (bool) $_SESSION['cho_phep_bot'] : true;
    $_SESSION['cho_phep_bot'] = !$current;
    luuTuyChonTimTran($pdo, $maND);
    echo json_encode([
        'ok' => true,
        'choPhepBot' => $_SESSION['cho_phep_bot'],
        'cheDo' => $_SESSION['cho_phep_bot'] ? 'auto_bot' : 'pvp_only',
        'nhan' => $_SESSION['cho_phep_bot'] ? ('Tự ghép Máy sau ' . $choToiDa . 's') : 'Chỉ đấu Người thật (PvP)'
    ]);
    exit;
}

// AJAX: khởi động lại bộ đếm khi tìm tiếp PvP
if (isset($_GET['ajax_reset_timer']) || isset($_POST['ajax_reset_timer'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    if ($maND !== null) {
        $pdo->prepare('UPDATE HANGDOIGHEPDOI SET ThoiGianVaoHang = NOW() WHERE MaND = ?')->execute([$maND]);
        echo json_encode(['ok' => true]);
        exit;
    }
    echo json_encode(['ok' => false]);
    exit;
}

// AJAX: xác nhận sẵn sàng trong 10s Ready Check
if (isset($_GET['ajax_ready_accept']) || isset($_POST['ajax_ready_accept'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    $tranId = (int) ($_POST['tran'] ?? $_GET['tran'] ?? 0);
    if ($maND !== null && $tranId > 0) {
        $st = $pdo->prepare(
            "SELECT t.TrangThai,
                    TIMESTAMPDIFF(SECOND, (SELECT MIN(x.LanHoatDongCuoi) FROM NGUOICHOITRANDAU x WHERE x.MaTran = t.MaTran), NOW(3)) AS Giay
               FROM TRANDAU t
               JOIN NGUOICHOITRANDAU n ON n.MaTran = t.MaTran AND n.MaND = ?
              WHERE t.MaTran = ?"
        );
        $st->execute([$maND, $tranId]);
        $r = $st->fetch();
        if (!$r || $r['TrangThai'] !== 'Đã ghép' || (int) $r['Giay'] > GhepDoi::THOI_GIAN_SAN_SANG) {
            echo json_encode(['ok' => false, 'hetHan' => true]);
            exit;
        }
        $pdo->prepare(
            "UPDATE NGUOICHOITRANDAU SET TrangThaiThamGia = 'Đang chơi', LanHoatDongCuoi = NOW(3)
              WHERE MaTran = ? AND MaND = ? AND TrangThaiThamGia = 'Chưa vào'"
        )->execute([$tranId, $maND]);
        echo json_encode(['ok' => true, 'toiSanSang' => true]);
        exit;
    }
    echo json_encode(['ok' => false]);
    exit;
}

// AJAX: tạo phòng thách đấu mã PIN
if (isset($_GET['ajax_thachdau_tao']) || isset($_POST['ajax_thachdau_tao'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    if ($maND === null) {
        echo json_encode(['ok' => false, 'loi' => 'Vui lòng đăng nhập để tạo phòng thách đấu.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $maMon = (int) ($_POST['mon'] ?? $_GET['mon'] ?? 0);
    $maKT  = (int) ($_POST['loaikt'] ?? $_GET['loaikt'] ?? 0);
    echo json_encode(ThachDau::taoPhong($pdo, $maND, $maMon, $maKT), JSON_UNESCAPED_UNICODE);
    exit;
}

// AJAX: xem trước thông tin phòng thách đấu qua mã PIN
if (isset($_GET['ajax_thachdau_xem']) || isset($_POST['ajax_thachdau_xem'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $pin = (string) ($_GET['pin'] ?? $_POST['pin'] ?? $_GET['phong'] ?? $_POST['phong'] ?? '');
    $info = ThachDau::layThongTinPhong($pdo, $pin);
    if (!$info) {
        echo json_encode(['ok' => false, 'loi' => 'Không tìm thấy phòng hợp lệ hoặc mã PIN đã hết hạn.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode([
        'ok'         => true,
        'laChuPhong' => ($maND !== null && (int) $info['ChuPhongND'] === (int) $maND),
        'phong'      => $info,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// AJAX: tham gia phòng thách đấu qua mã PIN
if (isset($_GET['ajax_thachdau_vao']) || isset($_POST['ajax_thachdau_vao'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    $pin = trim((string) ($_POST['pin'] ?? $_GET['pin'] ?? $_GET['phong'] ?? $_GET['phong'] ?? ''));
    if ($maND === null) {
        $pin6 = ThachDau::chuanHoaPin($pin);
        if (strlen($pin6) === 6) {
            $_SESSION['pending_pin'] = ['pin' => $pin6, 'time' => time()];
        }
        echo json_encode([
            'ok' => false,
            'yeuCauLogin' => true,
            'redirect' => BASE_URL . '/client/dangnhap.php',
            'loi' => 'Vui lòng đăng nhập để tham gia phòng đấu!'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($pin !== '') {
        echo json_encode(ThachDau::vaoPhong($pdo, $maND, $pin), JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['ok' => false, 'loi' => 'Vui lòng nhập mã PIN 6 chữ số hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// AJAX: chủ phòng kiểm tra người chơi vào phòng PIN
if (isset($_GET['ajax_thachdau_kiemtra'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $pin = trim((string) ($_GET['pin'] ?? $_GET['phong'] ?? ''));
    if ($maND !== null && $pin !== '') {
        echo json_encode(ThachDau::kiemTraPhongChu($pdo, $maND, $pin), JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['tonTai' => false, 'hetHan' => false, 'daGhep' => false, 'coTran' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

// AJAX: mời bạn bè vào phòng PIN
if (isset($_GET['ajax_thachdau_moiban']) || isset($_POST['ajax_thachdau_moiban'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    if ($maND === null) {
        echo json_encode(['ok' => false, 'loi' => 'Chưa đăng nhập.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pin   = (string) ($_POST['pin'] ?? $_GET['pin'] ?? $_GET['phong'] ?? '');
    $banId = (int) ($_POST['ban_id'] ?? $_GET['ban_id'] ?? 0);
    echo json_encode(ThachDau::moiBanBe($pdo, $maND, $banId, $pin), JSON_UNESCAPED_UNICODE);
    exit;
}

// AJAX: hủy phòng thách đấu PIN
if (isset($_GET['ajax_thachdau_huy']) || isset($_POST['ajax_thachdau_huy'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    timtranRequirePostCsrf();
    $pin = trim((string) ($_POST['pin'] ?? $_GET['pin'] ?? $_GET['phong'] ?? $_GET['phong'] ?? ''));
    if ($maND !== null) {
        ThachDau::huyPhong($pdo, $maND, $pin !== '' ? $pin : null);
        echo json_encode(['ok' => true]);
        exit;
    }
    echo json_encode(['ok' => false]);
    exit;
}

// Dữ liệu màn hình xác nhận trận và đối đầu
function layDuLieuShowdown(PDO $pdo, int $maTran, int $maND): array
{
    $stOpp = $pdo->prepare(
        "SELECT n.MaND, n.EloTruoc, n.TrangThaiThamGia, n.LanHoatDongCuoi, u.HoTen, u.AnhDaiDien,
                e.DiemElo AS EloMon,
                t.MaMon, t.MaLoaiKT, t.TrangThai AS TrangThaiTran,
                TIMESTAMPDIFF(SECOND, (SELECT MIN(x.LanHoatDongCuoi) FROM NGUOICHOITRANDAU x WHERE x.MaTran = t.MaTran), NOW(3)) AS GiayTuLucTao,
                m.TenMon, l.TenLoaiKT
           FROM NGUOICHOITRANDAU n
           JOIN TRANDAU t ON t.MaTran = n.MaTran
           JOIN NGUOIDUNG u ON u.MaND = n.MaND
           JOIN MONHOC m ON m.MaMon = t.MaMon
           JOIN LOAIKYTHI l ON l.MaLoaiKT = t.MaLoaiKT
           LEFT JOIN ELOMONHOC e ON e.MaND = n.MaND AND e.MaMon = t.MaMon
          WHERE n.MaTran = ?"
    );
    $stOpp->execute([$maTran]);
    $players = $stOpp->fetchAll();

    if (!$players) {
        return ['coTran' => false, 'dangCho' => false];
    }

    $toiPlayer = null;
    $doiThuPlayer = null;
    foreach ($players as $pRow) {
        if ((int) $pRow['MaND'] === $maND) {
            $toiPlayer = $pRow;
        } else {
            $doiThuPlayer = $pRow;
        }
    }

    $tuongChonId = $_SESSION['tuong_chon'] ?? 'sunflower';
    $tuongToi = LoLChampions::layTuong($tuongChonId);
    $thongThaoToi = LoLChampions::layThongThao($pdo, $maND, $tuongChonId);

    $tuongKeys = array_keys(LoLChampions::DANH_SACH);
    $doiThuTuongId = 'buckethead';
    $laBot = false;
    if ($doiThuPlayer) {
        $laBot = GhepDoi::laBot($pdo, (int) $doiThuPlayer['MaND']);
        if ($laBot) {
            $doiThuTuongId = 'buckethead';
        } else {
            $otherKeys = array_values(array_filter($tuongKeys, fn($k) => $k !== $tuongChonId));
            $doiThuTuongId = !empty($otherKeys) ? $otherKeys[array_rand($otherKeys)] : 'buckethead';
        }
    }
    $tuongDoiThu = LoLChampions::layTuong($doiThuTuongId);
    $doiThuND = $doiThuPlayer ? (int) $doiThuPlayer['MaND'] : 0;
    $thongThaoDoiThu = LoLChampions::layThongThao($pdo, $doiThuND, $doiThuTuongId);

    $toiSanSang = ($toiPlayer && $toiPlayer['TrangThaiThamGia'] === 'Đang chơi');
    $doiThuSanSang = ($doiThuPlayer && ($doiThuPlayer['TrangThaiThamGia'] === 'Đang chơi' || $laBot));
    $trangThaiTran = $players[0]['TrangThaiTran'] ?? 'Đã ghép';

    $giayTuLucTao = max(0, (int) ($players[0]['GiayTuLucTao'] ?? 0));
    $conLai = max(0, GhepDoi::THOI_GIAN_SAN_SANG - $giayTuLucTao);

    // Cả hai người chơi đã sẵn sàng: bắt đầu trận
    if ($toiSanSang && $doiThuSanSang) {
        if ($trangThaiTran === 'Đã ghép') {
            $pdo->prepare("UPDATE TRANDAU SET TrangThai = 'Đang diễn ra', ThoiGianBatDau = NOW(3) WHERE MaTran = ? AND TrangThai = 'Đã ghép'")
                ->execute([$maTran]);
            $trangThaiTran = 'Đang diễn ra';
        }
        return [
            'coTran'        => true,
            'readyCheck'    => false,
            'caHaiSanSang'  => true,
            'toiSanSang'    => true,
            'doiThuSanSang' => true,
            'maTran'        => $maTran,
            'phongUrl'      => BASE_URL . '/client/phong.php?tran=' . $maTran,
            'toi' => [
                'ten' => $toiPlayer ? $toiPlayer['HoTen'] : 'Bạn',
                'elo' => (int) ($toiPlayer['EloMon'] ?? $toiPlayer['EloTruoc'] ?? 1000),
                'tuongId' => $tuongToi['id'],
                'tuongTen' => $tuongToi['ten'],
                'tuongAvatar' => BASE_URL . $tuongToi['avatar'],
                'mau' => $tuongToi['mauSac'],
                'cauNoi' => $tuongToi['cauNoi'],
                'capDo' => $thongThaoToi['capDo'],
                'danhHieuCap' => $thongThaoToi['danhHieuCap'],
                'iconCap' => $thongThaoToi['iconCap'],
                'cssClass' => $thongThaoToi['cssClass'],
            ],
            'doiThu' => [
                'ten' => $doiThuPlayer ? $doiThuPlayer['HoTen'] : 'Đối thủ bí ẩn',
                'elo' => (int) ($doiThuPlayer['EloMon'] ?? $doiThuPlayer['EloTruoc'] ?? 1000),
                'tuongId' => $tuongDoiThu['id'],
                'tuongTen' => $tuongDoiThu['ten'],
                'tuongAvatar' => BASE_URL . $tuongDoiThu['avatar'],
                'mau' => $tuongDoiThu['mauSac'],
                'cauNoi' => $tuongDoiThu['cauNoi'],
                'capDo' => $thongThaoDoiThu['capDo'],
                'danhHieuCap' => $thongThaoDoiThu['danhHieuCap'],
                'iconCap' => $thongThaoDoiThu['iconCap'],
                'cssClass' => $thongThaoDoiThu['cssClass'],
            ],
            'tenMon' => $toiPlayer ? $toiPlayer['TenMon'] : '',
            'tenLoaiKT' => $toiPlayer ? $toiPlayer['TenLoaiKT'] : '',
        ];
    }

    // Quá hạn Ready Check: máy chủ chốt phạt AFK và hủy trận (chỉ chạy một lần)
    if ($trangThaiTran === 'Đã ghép' && $giayTuLucTao >= GhepDoi::THOI_GIAN_SAN_SANG + 1) {
        $kq = GhepDoi::xuLyHetHanSanSang($pdo, $maTran);
        if ($kq !== null) {
            if (in_array($maND, $kq['afk'], true)) {
                $giayPhat = (int) ($kq['phatGiay'][$maND] ?? PhatAfk::THOI_GIAN_PHAT_MAC_DINH);
                return [
                    'coTran'       => false,
                    'afkPhat'      => true,
                    'thoiGianPhat' => $giayPhat,
                    'thongBao'     => 'Bạn đã không xác nhận sẵn sàng đúng giờ! Tài khoản bị tạm khóa tìm trận trong '
                        . PhatAfk::dinhDangThoiGian($giayPhat) . '.'
                ];
            }
            return [
                'coTran'    => false,
                'dangCho'   => true,
                'doiThuAfk' => true,
                'thongBao'  => 'Đối thủ không sẵn sàng. Bạn đã được tự động đưa trở lại hàng đợi ưu tiên!'
            ];
        }
    }

    // Đang trong 10s chờ cả hai xác nhận
    return [
        'coTran'        => true,
        'readyCheck'    => true,
        'caHaiSanSang'  => false,
        'conLai'        => $conLai,
        'toiSanSang'    => $toiSanSang,
        'doiThuSanSang' => $doiThuSanSang,
        'maTran'        => $maTran,
        'phongUrl'      => BASE_URL . '/client/phong.php?tran=' . $maTran,
        'toi' => [
            'ten' => $toiPlayer ? $toiPlayer['HoTen'] : 'Bạn',
            'elo' => (int) ($toiPlayer['EloMon'] ?? $toiPlayer['EloTruoc'] ?? 1000),
            'tuongId' => $tuongToi['id'],
            'tuongTen' => $tuongToi['ten'],
            'tuongAvatar' => BASE_URL . $tuongToi['avatar'],
            'mau' => $tuongToi['mauSac'],
            'cauNoi' => $tuongToi['cauNoi'],
            'capDo' => $thongThaoToi['capDo'],
            'danhHieuCap' => $thongThaoToi['danhHieuCap'],
            'iconCap' => $thongThaoToi['iconCap'],
            'cssClass' => $thongThaoToi['cssClass'],
        ],
        'doiThu' => [
            'ten' => $doiThuPlayer ? $doiThuPlayer['HoTen'] : 'Đối thủ bí ẩn',
            'elo' => (int) ($doiThuPlayer['EloMon'] ?? $doiThuPlayer['EloTruoc'] ?? 1000),
            'tuongId' => $tuongDoiThu['id'],
            'tuongTen' => $tuongDoiThu['ten'],
            'tuongAvatar' => BASE_URL . $tuongDoiThu['avatar'],
            'mau' => $tuongDoiThu['mauSac'],
            'cauNoi' => $tuongDoiThu['cauNoi'],
            'capDo' => $thongThaoDoiThu['capDo'],
            'danhHieuCap' => $thongThaoDoiThu['danhHieuCap'],
            'iconCap' => $thongThaoDoiThu['iconCap'],
            'cssClass' => $thongThaoDoiThu['cssClass'],
        ],
        'tenMon' => $toiPlayer ? $toiPlayer['TenMon'] : '',
        'tenLoaiKT' => $toiPlayer ? $toiPlayer['TenLoaiKT'] : '',
    ];
}

// AJAX polling kiểm tra trạng thái ghép đôi
if (isset($_GET['ajax_check'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if ($maND === null) {
        echo json_encode(['coTran' => false, 'dangCho' => false]);
        exit;
    }

    // Kiểm tra án phạt AFK
    $afk = AfkPenalty::kiemTra($maND);
    if ($afk['biPhat']) {
        echo json_encode([
            'coTran'   => false,
            'dangCho'  => false,
            'afkPhat'  => true,
            'afkCon'   => (int) $afk['conLai'],
            'thongBao' => 'Bạn đang bị phạt cấm tìm trận do không bấm sẵn sàng (AFK). Còn lại: ' . (int) $afk['conLai'] . 's.'
        ]);
        exit;
    }

    // Kiểm tra trận đang diễn ra
    $maTran = GhepDoi::tranDangCo($pdo, $maND);
    if ($maTran !== null) {
        echo json_encode(layDuLieuShowdown($pdo, $maTran, $maND));
        exit;
    }
    // Kiểm tra trạng thái hàng đợi
    $st = $pdo->prepare('SELECT TIMESTAMPDIFF(SECOND, ThoiGianVaoHang, NOW()) AS DaCho FROM HANGDOIGHEPDOI WHERE MaND = ?');
    $st->execute([$maND]);
    $daCho = $st->fetchColumn();
    if ($daCho === false) {
        echo json_encode(['coTran' => false, 'dangCho' => false]);
        exit;
    }

    $choPhepBot = isset($_SESSION['cho_phep_bot']) ? (bool) $_SESSION['cho_phep_bot'] : true;

    // Hết thời gian chờ ở chế độ chỉ đấu người thật
    if (!$choPhepBot && (int) $daCho >= $choToiDa) {
        echo json_encode([
            'coTran' => false,
            'dangCho' => true,
            'pvpTimeout' => true,
            'daCho' => (int) $daCho,
            'choToiDa' => $choToiDa,
            'nguongElo' => $nguongElo,
            'choPhepBot' => false
        ]);
        exit;
    }

    // Thử ghép đôi (người thật hoặc bot khi đủ thời gian chờ)
    $maTranMoi = GhepDoi::thuGhep($pdo, $maND, $choPhepBot);
    if ($maTranMoi !== null) {
        echo json_encode(layDuLieuShowdown($pdo, $maTranMoi, $maND));
        exit;
    }
    echo json_encode([
        'coTran' => false,
        'dangCho' => true,
        'pvpTimeout' => false,
        'daCho' => (int) $daCho,
        'choToiDa' => $choToiDa,
        'nguongElo' => $nguongElo,
        'choPhepBot' => $choPhepBot
    ]);
    exit;
}
