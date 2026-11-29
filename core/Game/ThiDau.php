<?php
// Diễn biến trận đấu: luôn khóa dòng TRANDAU trước ở mọi thao tác để tránh deadlock.
// Mốc thời gian lấy theo giờ máy chủ NOW(3); đồng hồ trình duyệt chỉ để hiển thị.
class ThiDau
{
    public const DEM_NGUOC_GIAY = 3;   // đếm ngược trước khi câu 1 hiện, để hai người bắt đầu gần như cùng lúc
    private const SO_CAU_HET_GIO_LIEN_TIEP_AFK = 3;

    private static function khoaTran(PDO $pdo, int $maTran): ?string
    {
        $st = $pdo->prepare('SELECT TrangThai FROM TRANDAU WHERE MaTran = ? FOR UPDATE');
        $st->execute([$maTran]);
        $v = $st->fetchColumn();
        return $v === false ? null : (string) $v;
    }

    // Câu người này đang làm dở: đã được gửi (có ThoiDiemBatDau) nhưng chưa trả lời, chưa hết giờ
    private static function dongDangLam(PDO $pdo, int $maTran, int $maND): ?array
    {
        $st = $pdo->prepare(
            "SELECT c.MaCauHoi, c.ThuTu, c.ThoiGianQuyDinh, c.DiemCoBan, c.HeSoThuong,
                    TIMESTAMPDIFF(MICROSECOND, t.ThoiDiemBatDau, NOW(3)) / 1000000 AS DaDung
               FROM CHITIETTRALOI t
               JOIN CAUHOITRANDAU c ON c.MaTran = t.MaTran AND c.MaCauHoi = t.MaCauHoi
              WHERE t.MaTran = ? AND t.MaND = ? AND t.ThoiDiemBatDau IS NOT NULL AND t.TrangThai = 'Không làm'
              ORDER BY c.ThuTu DESC LIMIT 1"
        );
        $st->execute([$maTran, $maND]);
        $r = $st->fetch();
        return $r ?: null;
    }

    private static function capNhatDiem(PDO $pdo, int $maTran, int $maND): void
    {
        $pdo->prepare(
            'UPDATE NGUOICHOITRANDAU
                SET DiemSo = (SELECT COALESCE(SUM(DiemNhanDuoc), 0) FROM CHITIETTRALOI WHERE MaTran = ? AND MaND = ?)
              WHERE MaTran = ? AND MaND = ?'
        )->execute([$maTran, $maND, $maTran, $maND]);
    }

    private static function capNhatDiemCaHai(PDO $pdo, int $maTran): void
    {
        $st = $pdo->prepare('SELECT MaND FROM NGUOICHOITRANDAU WHERE MaTran = ?');
        $st->execute([$maTran]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $nd) {
            self::capNhatDiem($pdo, $maTran, (int) $nd);
        }
    }

    private static function chotHetGio(PDO $pdo, int $maTran, int $maND, int $maCau, int $thoiGian): void
    {
        $pdo->prepare(
            "UPDATE CHITIETTRALOI SET TrangThai = 'Hết giờ', ThoiGianTraLoi = ?, DiemNhanDuoc = 0
              WHERE MaTran = ? AND MaND = ? AND MaCauHoi = ? AND TrangThai = 'Không làm'"
        )->execute([$thoiGian, $maTran, $maND, $maCau]);
    }

    // Trận kết thúc sớm: chốt câu đang làm dở là hết giờ và tạo bù dòng "Không làm" cho màn xem lại
    private static function chotVaTaoBu(PDO $pdo, int $maTran): void
    {
        $pdo->prepare(
            "UPDATE CHITIETTRALOI t
               JOIN CAUHOITRANDAU c ON c.MaTran = t.MaTran AND c.MaCauHoi = t.MaCauHoi
                SET t.TrangThai = 'Hết giờ', t.ThoiGianTraLoi = c.ThoiGianQuyDinh
              WHERE t.MaTran = ? AND t.ThoiDiemBatDau IS NOT NULL AND t.TrangThai = 'Không làm'"
        )->execute([$maTran]);
        $pdo->prepare(
            'INSERT INTO CHITIETTRALOI (MaTran, MaND, MaCauHoi)
             SELECT n.MaTran, n.MaND, c.MaCauHoi
               FROM NGUOICHOITRANDAU n JOIN CAUHOITRANDAU c ON c.MaTran = n.MaTran
              WHERE n.MaTran = ?
                AND NOT EXISTS (SELECT 1 FROM CHITIETTRALOI t
                                 WHERE t.MaTran = n.MaTran AND t.MaND = n.MaND AND t.MaCauHoi = c.MaCauHoi)'
        )->execute([$maTran]);
    }

    // Xử thua do bỏ trận hoặc treo máy và phạt AFK nếu là trận xếp hạng PvP
    private static function xuThuaBoTran(PDO $pdo, int $maTran, int $maNDThua, string $lyDoPhat): void
    {
        self::chotVaTaoBu($pdo, $maTran);
        self::capNhatDiemCaHai($pdo, $maTran);

        $pdo->prepare("UPDATE NGUOICHOITRANDAU SET TrangThaiThamGia = 'Bỏ trận', KetQua = 'Thua' WHERE MaTran = ? AND MaND = ?")
            ->execute([$maTran, $maNDThua]);
        $pdo->prepare("UPDATE NGUOICHOITRANDAU SET TrangThaiThamGia = 'Đã xong', KetQua = 'Thắng' WHERE MaTran = ? AND MaND <> ?")
            ->execute([$maTran, $maNDThua]);
        $pdo->prepare("UPDATE TRANDAU SET TrangThai = 'Kết thúc', LyDoKetThuc = 'Đối thủ bỏ trận (xử thua)', ThoiGianKetThuc = NOW(3) WHERE MaTran = ?")
            ->execute([$maTran]);
        Elo::capNhatSauTran($pdo, $maTran);
        self::congExpSauTran($pdo, $maTran);

        // Phạt AFK mọi trận giữa 2 người thật (cả xếp hạng lẫn phòng PIN), chỉ miễn khi đấu Bot
        if (!GhepDoi::laBot($pdo, $maNDThua)) {
            $st = $pdo->prepare('SELECT MaND FROM NGUOICHOITRANDAU WHERE MaTran = ? AND MaND <> ? LIMIT 1');
            $st->execute([$maTran, $maNDThua]);
            $doiThu = (int) $st->fetchColumn();
            if ($doiThu > 0 && !GhepDoi::laBot($pdo, $doiThu)) {
                PhatAfk::phat($maNDThua, null, $lyDoPhat);
            }
        }
    }

    // Kiểm tra người chơi đã hết giờ N câu gần nhất liên tiếp chưa
    private static function daHetGioLienTiep(PDO $pdo, int $maTran, int $maND, int $soCau): bool
    {
        $limit = max(1, $soCau);
        $st = $pdo->prepare(
            "SELECT t.TrangThai
               FROM CHITIETTRALOI t
               JOIN CAUHOITRANDAU c ON c.MaTran = t.MaTran AND c.MaCauHoi = t.MaCauHoi
              WHERE t.MaTran = ? AND t.MaND = ? AND t.TrangThai IN ('Đã trả lời', 'Hết giờ')
              ORDER BY c.ThuTu DESC
              LIMIT {$limit}"
        );
        $st->execute([$maTran, $maND]);
        $rows = $st->fetchAll(PDO::FETCH_COLUMN);
        if (count($rows) < $limit) {
            return false;
        }
        foreach ($rows as $tt) {
            if ($tt !== 'Hết giờ') {
                return false;
            }
        }
        return true;
    }

    // Quá hạn mất kết nối thì xử thua; cả hai cùng mất kết nối thì hủy trận, không đổi Elo
    private static function kiemTraBoTran(PDO $pdo, int $maTran): void
    {
        $han = max(1, Config::int('THOI_GIAN_CHO_PHEP_MAT_KET_NOI', 30));
        $st = $pdo->prepare(
            "SELECT MaND FROM NGUOICHOITRANDAU
              WHERE MaTran = ? AND TrangThaiThamGia = 'Đang chơi' AND LanHoatDongCuoi IS NOT NULL
                AND TIMESTAMPDIFF(SECOND, LanHoatDongCuoi, NOW(3)) > ?"
        );
        $st->execute([$maTran, $han]);
        $mat = $st->fetchAll(PDO::FETCH_COLUMN);
        if (!$mat) {
            return;
        }
        if (count($mat) >= 2) {
            self::chotVaTaoBu($pdo, $maTran);
            self::capNhatDiemCaHai($pdo, $maTran);
            $pdo->prepare("UPDATE TRANDAU SET TrangThai = 'Hủy', LyDoKetThuc = 'Hủy do lỗi hệ thống', ThoiGianKetThuc = NOW(3) WHERE MaTran = ?")
                ->execute([$maTran]);
            return;
        }
        self::xuThuaBoTran($pdo, $maTran, (int) $mat[0], 'Thoát trận hoặc mất kết nối quá thời gian quy định');
    }

    // Cả hai đã xong mọi câu thì kết thúc trận và tính Elo
    private static function ketThucNeuXong(PDO $pdo, int $maTran): void
    {
        $st = $pdo->prepare("SELECT COUNT(*) FROM NGUOICHOITRANDAU WHERE MaTran = ? AND TrangThaiThamGia <> 'Đã xong'");
        $st->execute([$maTran]);
        if ((int) $st->fetchColumn() > 0) {
            return;
        }
        $st = $pdo->prepare('SELECT MaND, DiemSo FROM NGUOICHOITRANDAU WHERE MaTran = ? ORDER BY MaND');
        $st->execute([$maTran]);
        $ds = $st->fetchAll();
        if (count($ds) !== 2) {
            return;
        }
        $a = (int) $ds[0]['DiemSo'];
        $b = (int) $ds[1]['DiemSo'];
        $kq = $a > $b ? ['Thắng', 'Thua'] : ($a < $b ? ['Thua', 'Thắng'] : ['Hòa', 'Hòa']);
        $up = $pdo->prepare('UPDATE NGUOICHOITRANDAU SET KetQua = ? WHERE MaTran = ? AND MaND = ?');
        $up->execute([$kq[0], $maTran, (int) $ds[0]['MaND']]);
        $up->execute([$kq[1], $maTran, (int) $ds[1]['MaND']]);
        $pdo->prepare("UPDATE TRANDAU SET TrangThai = 'Kết thúc', LyDoKetThuc = 'Hoàn thành', ThoiGianKetThuc = NOW(3) WHERE MaTran = ?")
            ->execute([$maTran]);
        Elo::capNhatSauTran($pdo, $maTran);
        self::congExpSauTran($pdo, $maTran);
    }

    // Cộng điểm thông thạo & EXP tiến hóa cho người chơi sau trận
    private static function congExpSauTran(PDO $pdo, int $maTran): void
    {
        try {
            $st = $pdo->prepare('SELECT MaND, KetQua FROM NGUOICHOITRANDAU WHERE MaTran = ?');
            $st->execute([$maTran]);
            $ds = $st->fetchAll();
            foreach ($ds as $r) {
                $nd = (int) $r['MaND'];
                if (GhepDoi::laBot($pdo, $nd)) {
                    continue;
                }
                $laThang = ($r['KetQua'] === 'Thắng');
                // Chỉ cộng EXP khi thắng trận
                $exp = $laThang ? 160 : 0;
                $stT = $pdo->prepare('SELECT TuongChon FROM NGUOIDUNG WHERE MaND = ?');
                $stT->execute([$nd]);
                $tuongId = (string) ($stT->fetchColumn() ?: 'sunflower');   // tướng xuất chiến lưu trong CSDL
                LoLChampions::congEXP($pdo, $nd, $tuongId, $exp, $laThang);
            }
        } catch (Throwable $e) {
            error_log('Lỗi cộng EXP thông thạo: ' . $e->getMessage());
        }
    }

    // Thời gian cộng thêm từ nội tại tướng (Snow Pea +4s mỗi câu)
    private static function giayCongThemTuong(PDO $pdo, int $maND): int
    {
        if (GhepDoi::laBot($pdo, $maND)) {
            return 0;
        }
        $st = $pdo->prepare('SELECT TuongChon FROM NGUOIDUNG WHERE MaND = ?');
        $st->execute([$maND]);
        $tuongId = (string) ($st->fetchColumn() ?: ($_SESSION['tuong_chon'] ?? 'sunflower'));
        return (LoLChampions::layTuong($tuongId)['buffLoai'] ?? '') === 'extra_time' ? 4 : 0;
    }

    // Đẩy tiến trình: chốt câu quá hạn, gửi câu kế tiếp, đánh dấu xong khi hết câu
    private static function tienTrinh(PDO $pdo, int $maTran, int $maND): void
    {
        $dungSai = max(0, Config::int('DUNG_SAI_DO_TRE', 1));
        $dong = self::dongDangLam($pdo, $maTran, $maND);
        if ($dong) {
            $gioiHanThuc = (int) $dong['ThoiGianQuyDinh'] + self::giayCongThemTuong($pdo, $maND);
            if ((float) $dong['DaDung'] > $gioiHanThuc + $dungSai) {
                self::chotHetGio($pdo, $maTran, $maND, (int) $dong['MaCauHoi'], $gioiHanThuc);
                self::capNhatDiem($pdo, $maTran, $maND);
                $dong = null;
                if (!GhepDoi::laBot($pdo, $maND) && self::daHetGioLienTiep($pdo, $maTran, $maND, self::SO_CAU_HET_GIO_LIEN_TIEP_AFK)) {
                    self::xuThuaBoTran($pdo, $maTran, $maND, 'Treo máy không trả lời 3 câu liên tiếp trong trận');
                    return;
                }
            }
        }
        if ($dong) {
            return;
        }
        // Chỉ gửi câu kế tiếp sau khi câu trước đã được chốt
        $st = $pdo->prepare(
            'SELECT c.MaCauHoi FROM CAUHOITRANDAU c
              WHERE c.MaTran = ?
                AND NOT EXISTS (SELECT 1 FROM CHITIETTRALOI t
                                 WHERE t.MaTran = c.MaTran AND t.MaND = ? AND t.MaCauHoi = c.MaCauHoi)
              ORDER BY c.ThuTu LIMIT 1'
        );
        $st->execute([$maTran, $maND]);
        $tiep = $st->fetchColumn();
        if ($tiep !== false) {
            $pdo->prepare('INSERT INTO CHITIETTRALOI (MaTran, MaND, MaCauHoi, ThoiDiemBatDau) VALUES (?, ?, ?, NOW(3))')
                ->execute([$maTran, $maND, (int) $tiep]);
            return;
        }
        $pdo->prepare("UPDATE NGUOICHOITRANDAU SET TrangThaiThamGia = 'Đã xong' WHERE MaTran = ? AND MaND = ? AND TrangThaiThamGia = 'Đang chơi'")
            ->execute([$maTran, $maND]);
        self::capNhatDiem($pdo, $maTran, $maND);
        self::ketThucNeuXong($pdo, $maTran);
    }

    // Polling trạng thái trận: ghi nhận hoạt động cuối, đẩy tiến trình (không trả về đáp án đúng).
    public static function trangThai(PDO $pdo, int $maTran, int $maND): array
    {
        $pdo->beginTransaction();
        try {
            $tt = self::khoaTran($pdo, $maTran);
            $st = $pdo->prepare('SELECT TIMESTAMPDIFF(MICROSECOND, ThoiGianBatDau, NOW(3)) / 1000000 FROM TRANDAU WHERE MaTran = ?');
            $st->execute([$maTran]);
            $daTroi = $st->fetchColumn();
            $daTroi = $daTroi === null || $daTroi === false ? null : (float) $daTroi;

            if ($tt === 'Đang diễn ra') {
                self::kiemTraBoTran($pdo, $maTran);   // kiểm tra trước khi ghi hoạt động của chính mình
                $tt = self::khoaTran($pdo, $maTran);
            }
            if ($tt === 'Đang diễn ra') {
                $pdo->prepare("UPDATE NGUOICHOITRANDAU SET LanHoatDongCuoi = NOW(3) WHERE MaTran = ? AND MaND = ? AND TrangThaiThamGia = 'Đang chơi'")
                    ->execute([$maTran, $maND]);
                if ($daTroi !== null && $daTroi >= self::DEM_NGUOC_GIAY) {
                    self::tienTrinh($pdo, $maTran, $maND);
                    $tt = self::khoaTran($pdo, $maTran);
                }

                // Nếu đối thủ là Đấu Thần Máy (Bot AI), xử lý hoạt động và đáp án tự động của Bot
                $stBot = $pdo->prepare('SELECT MaND FROM NGUOICHOITRANDAU WHERE MaTran = ? AND MaND <> ?');
                $stBot->execute([$maTran, $maND]);
                $maDoiThu = (int) $stBot->fetchColumn();
                if ($maDoiThu && GhepDoi::laBot($pdo, $maDoiThu)) {
                    self::xuLyBot($pdo, $maTran, $maDoiThu, $daTroi);
                    $tt = self::khoaTran($pdo, $maTran);
                }
            }
            $kq = self::dungTrangThai($pdo, $maTran, $maND, (string) $tt, $daTroi);
            $pdo->commit();
            return $kq;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    private static function dungTrangThai(PDO $pdo, int $maTran, int $maND, string $tt, ?float $daTroi): array
    {
        $st = $pdo->prepare('SELECT COUNT(*) FROM CAUHOITRANDAU WHERE MaTran = ?');
        $st->execute([$maTran]);
        $tong = (int) $st->fetchColumn();

        $st = $pdo->prepare(
            "SELECT n.MaND, u.HoTen, n.DiemSo, n.TrangThaiThamGia,
                    (SELECT COUNT(*) FROM CHITIETTRALOI t
                      WHERE t.MaTran = n.MaTran AND t.MaND = n.MaND AND t.TrangThai IN ('Đã trả lời', 'Hết giờ')) AS DaXong,
                    (SELECT CASE WHEN t.TrangThai = 'Hết giờ' THEN 'hetgio' WHEN t.DiemNhanDuoc > 0 THEN 'dung' ELSE 'sai' END
                       FROM CHITIETTRALOI t JOIN CAUHOITRANDAU c ON c.MaTran = t.MaTran AND c.MaCauHoi = t.MaCauHoi
                      WHERE t.MaTran = n.MaTran AND t.MaND = n.MaND AND t.TrangThai IN ('Đã trả lời', 'Hết giờ')
                      ORDER BY c.ThuTu DESC LIMIT 1) AS GanNhat
               FROM NGUOICHOITRANDAU n JOIN NGUOIDUNG u ON u.MaND = n.MaND
              WHERE n.MaTran = ?"
        );
        $st->execute([$maTran]);
        $toi = null;
        $kia = null;
        foreach ($st->fetchAll() as $r) {
            $o = [
                'ten'     => $r['HoTen'],
                'diem'    => (int) $r['DiemSo'],
                'daXong'  => (int) $r['DaXong'],
                'xong'    => $r['TrangThaiThamGia'] !== 'Đang chơi',
                'ganNhat' => $r['GanNhat'],
            ];
            if ((int) $r['MaND'] === $maND) {
                $toi = $o;
            } else {
                $kia = $o;
            }
        }

        $cau = null;
        $demNguoc = 0;
        if ($tt === 'Đang diễn ra') {
            if ($daTroi !== null && $daTroi < self::DEM_NGUOC_GIAY) {
                $demNguoc = (int) ceil(self::DEM_NGUOC_GIAY - $daTroi);
            } elseif (($dong = self::dongDangLam($pdo, $maTran, $maND)) !== null) {
                $st = $pdo->prepare('SELECT NoiDung FROM CAUHOI WHERE MaCauHoi = ?');
                $st->execute([(int) $dong['MaCauHoi']]);
                $noiDung = (string) $st->fetchColumn();
                // Xáo trộn đáp án đồng bộ theo MaTran; không trả LaDapAnDung về trình duyệt
                $st = $pdo->prepare("SELECT MaDapAn, NoiDungDapAn, LaDapAnDung FROM DAPAN WHERE MaCauHoi = ? ORDER BY MD5(CONCAT(?, '_', MaDapAn))");
                $st->execute([(int) $dong['MaCauHoi'], $maTran]);
                $dapAn = [];
                $dapAnSaiIds = [];
                foreach ($st->fetchAll() as $d) {
                    $idDapAn = (int) $d['MaDapAn'];
                    $dapAn[] = ['id' => $idDapAn, 'noiDung' => $d['NoiDungDapAn']];
                    if ((int) $d['LaDapAnDung'] === 0) {
                        $dapAnSaiIds[] = $idDapAn;
                    }
                }

                // Kỹ năng Dr. Zomboss (loại 1 đáp án sai trong 3 câu đầu) do máy chủ chỉ định
                $daNuot = null;
                $thuTu = (int) $dong['ThuTu'];
                if ($thuTu <= 3 && count($dapAn) > 2 && !empty($dapAnSaiIds)) {
                    $stT = $pdo->prepare('SELECT TuongChon FROM NGUOIDUNG WHERE MaND = ?');
                    $stT->execute([$maND]);
                    $tuongId = (string) ($stT->fetchColumn() ?: ($_SESSION['tuong_chon'] ?? 'sunflower'));
                    if ((LoLChampions::layTuong($tuongId)['buffLoai'] ?? '') === 'eliminate_wrong') {
                        $daNuot = $dapAnSaiIds[$thuTu % count($dapAnSaiIds)];
                    }
                }

                $gioiHan = (int) $dong['ThoiGianQuyDinh'];
                $cau = [
                    'maCau'    => (int) $dong['MaCauHoi'],
                    'thuTu'    => $thuTu,
                    'noiDung'  => $noiDung,
                    'dapAn'    => $dapAn,
                    'daNuot'   => $daNuot,
                    'thoiGian' => $gioiHan,
                    'conLai'   => max(0.0, $gioiHan - (float) $dong['DaDung']),
                ];
            }
        }

        // Lấy thông tin Vòng Quay Đột Biến & Trạng thái Phá Rối đang hiệu lực
        $stTran = $pdo->prepare('SELECT DotBien, PhaRoi FROM TRANDAU WHERE MaTran = ?');
        $stTran->execute([$maTran]);
        $tranRow = $stTran->fetch() ?: [];
        $dotBienKey = (string) ($tranRow['DotBien'] ?? 'chuan');
        $dotBienInfo = DotBien::layDotBien($dotBienKey);

        $phaRoiBiDinh = null;
        if (!empty($tranRow['PhaRoi'])) {
            $pr = json_decode($tranRow['PhaRoi'], true);
            if (is_array($pr) && (int) ($pr['mucTieu'] ?? 0) === $maND) {
                $tgTroi = microtime(true) - (float) ($pr['thoiGian'] ?? 0);
                if ($tgTroi >= 0 && $tgTroi <= 4.0) {
                    $phaRoiBiDinh = [
                        'loai'     => $pr['loai'],
                        'conLai'   => max(0.1, round(4.0 - $tgTroi, 1)),
                        'nguoiBan' => (int) $pr['nguoiBan'],
                    ];
                }
            }
        }

        return [
            'tran'         => ['trangThai' => $tt, 'tongCau' => $tong],
            'toi'          => $toi,
            'doiThu'       => $kia,
            'demNguoc'     => $demNguoc,
            'cau'          => $cau,
            'dotBien'      => $dotBienInfo,
            'phaRoiBiDinh' => $phaRoiBiDinh,
        ];
    }

    // Tung chiêu Phá Rối / Sabotage nhắm vào đối thủ
    public static function phongChieuPhaRoi(PDO $pdo, int $maTran, int $maND, string $loai): array
    {
        $hopLe = ['loc_xoay', 'suong_mu', 'dong_bang'];
        if (!in_array($loai, $hopLe, true)) {
            return ['loi' => 'Chiêu phá rối không hợp lệ.'];
        }
        $pdo->beginTransaction();
        try {
            $tt = self::khoaTran($pdo, $maTran);
            if ($tt !== 'Đang diễn ra') {
                $pdo->commit();
                return ['loi' => 'Trận không còn diễn ra.'];
            }
            $st = $pdo->prepare('SELECT MaND FROM NGUOICHOITRANDAU WHERE MaTran = ? AND MaND <> ?');
            $st->execute([$maTran, $maND]);
            $mucTieu = (int) $st->fetchColumn();
            if (!$mucTieu) {
                $pdo->commit();
                return ['loi' => 'Không tìm thấy đối thủ.'];
            }
            $payload = json_encode([
                'nguoiBan' => $maND,
                'mucTieu'  => $mucTieu,
                'loai'     => $loai,
                'thoiGian' => microtime(true),
            ], JSON_UNESCAPED_UNICODE);
            $pdo->prepare('UPDATE TRANDAU SET PhaRoi = ? WHERE MaTran = ?')->execute([$payload, $maTran]);
            $pdo->commit();
            return ['thanhCong' => true, 'loai' => $loai];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Người chơi gửi đáp án; chỉ trả về đúng/sai và điểm của câu vừa chốt.
    public static function traLoi(PDO $pdo, int $maTran, int $maND, int $maCau, int $maDapAn): array
    {
        $dungSai = max(0, Config::int('DUNG_SAI_DO_TRE', 1));
        $batDauTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $batDauTx = true;
        }
        try {
            if (self::khoaTran($pdo, $maTran) !== 'Đang diễn ra') {
                if ($batDauTx) $pdo->commit();
                return ['loi' => 'Trận không còn diễn ra.'];
            }
            $dong = self::dongDangLam($pdo, $maTran, $maND);
            if (!$dong || (int) $dong['MaCauHoi'] !== $maCau) {
                if ($batDauTx) $pdo->commit();
                return ['loi' => 'Câu hỏi này đã được chốt.'];
            }
            $gioiHan = (int) $dong['ThoiGianQuyDinh'] + self::giayCongThemTuong($pdo, $maND);
            $daDung  = (float) $dong['DaDung'];

            // Đến muộn quá dung sai độ trễ hoặc gửi 0 (hết giờ): tính hết giờ, 0 điểm (bảo mật: không gửi đáp án đúng)
            if ($maDapAn === 0 || $daDung > $gioiHan + $dungSai) {
                self::chotHetGio($pdo, $maTran, $maND, $maCau, $gioiHan);
                self::capNhatDiem($pdo, $maTran, $maND);
                $biXuThuaAfk = false;
                if (!GhepDoi::laBot($pdo, $maND) && self::daHetGioLienTiep($pdo, $maTran, $maND, self::SO_CAU_HET_GIO_LIEN_TIEP_AFK)) {
                    self::xuThuaBoTran($pdo, $maTran, $maND, 'Treo máy không trả lời 3 câu liên tiếp trong trận');
                    $biXuThuaAfk = true;
                }
                if ($batDauTx) $pdo->commit();
                return [
                    'hetGio'    => true,
                    'dung'      => false,
                    'diem'      => 0,
                    'xuThuaAfk' => $biXuThuaAfk,
                ];
            }

            // Đáp án phải thuộc đúng câu này
            $st = $pdo->prepare('SELECT LaDapAnDung FROM DAPAN WHERE MaDapAn = ? AND MaCauHoi = ?');
            $st->execute([$maDapAn, $maCau]);
            $la = $st->fetchColumn();
            if ($la === false) {
                if ($batDauTx) $pdo->commit();
                return ['loi' => 'Đáp án không hợp lệ.'];
            }

            // Kiểm tra Đột Biến hiện tại của trận đấu
            $stDB = $pdo->prepare('SELECT DotBien FROM TRANDAU WHERE MaTran = ?');
            $stDB->execute([$maTran]);
            $dotBienKey = (string) ($stDB->fetchColumn() ?: 'chuan');

            $conLai = max(0.0, $gioiHan - $daDung);
            $dung   = ((int) $la === 1);

            // Điểm cơ bản + thưởng tốc độ theo thời gian còn lại, làm tròn xuống
            $diem = $dung ? (int) floor((int) $dong['DiemCoBan'] + (int) $dong['HeSoThuong'] * $conLai / $gioiHan) : 0;

            $pdo->prepare(
                "UPDATE CHITIETTRALOI
                    SET MaDapAn = ?, ThoiGianTraLoi = ?, DiemNhanDuoc = ?, TrangThai = 'Đã trả lời', ThoiDiemGui = NOW(3)
                  WHERE MaTran = ? AND MaND = ? AND MaCauHoi = ? AND TrangThai = 'Không làm'"
            )->execute([$maDapAn, round($daDung, 3), $diem, $maTran, $maND, $maCau]);
            self::capNhatDiem($pdo, $maTran, $maND);
            if ($batDauTx) $pdo->commit();
            return [
                'hetGio' => false,
                'dung'   => $dung,
                'diem'   => $diem,
            ];
        } catch (Throwable $ex) {
            if ($batDauTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Người chơi chủ động chịu thua: người bấm thua, đối thủ thắng (xử lý như xử thua do bỏ trận, vẫn tính Elo).
    // Chỉ làm được khi trận đang diễn ra và người này chưa hoàn thành mọi câu.
    public static function chiuThua(PDO $pdo, int $maTran, int $maND): array
    {
        $pdo->beginTransaction();
        try {
            if (self::khoaTran($pdo, $maTran) !== 'Đang diễn ra') {
                $pdo->commit();
                return ['loi' => 'Trận không còn diễn ra.'];
            }
            // Nếu đã có người bị xử thua do mất kết nối thì để kết quả đó, không ghi đè
            self::kiemTraBoTran($pdo, $maTran);
            if (self::khoaTran($pdo, $maTran) !== 'Đang diễn ra') {
                $pdo->commit();
                return ['ketThuc' => true];
            }
            $st = $pdo->prepare('SELECT TrangThaiThamGia FROM NGUOICHOITRANDAU WHERE MaTran = ? AND MaND = ? FOR UPDATE');
            $st->execute([$maTran, $maND]);
            if ($st->fetchColumn() !== 'Đang chơi') {
                $pdo->commit();
                return ['loi' => 'Bạn đã hoàn thành mọi câu nên không thể chịu thua.'];
            }
            self::chotVaTaoBu($pdo, $maTran);
            self::capNhatDiemCaHai($pdo, $maTran);
            $pdo->prepare("UPDATE NGUOICHOITRANDAU SET TrangThaiThamGia = 'Bỏ trận', KetQua = 'Thua' WHERE MaTran = ? AND MaND = ?")
                ->execute([$maTran, $maND]);
            $pdo->prepare("UPDATE NGUOICHOITRANDAU SET TrangThaiThamGia = 'Đã xong', KetQua = 'Thắng' WHERE MaTran = ? AND MaND <> ?")
                ->execute([$maTran, $maND]);
            $pdo->prepare("UPDATE TRANDAU SET TrangThai = 'Kết thúc', LyDoKetThuc = 'Chịu thua', ThoiGianKetThuc = NOW(3) WHERE MaTran = ?")
                ->execute([$maTran]);
            Elo::capNhatSauTran($pdo, $maTran);
            self::congExpSauTran($pdo, $maTran);
            $pdo->commit();
            return ['ketThuc' => true];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Admin hủy trận chưa kết thúc trong cùng transaction của nơi gọi; trận Hủy không đổi Elo.
    public static function huyBoiQuanTri(PDO $pdo, int $maTran): bool
    {
        $tt = self::khoaTran($pdo, $maTran);
        if ($tt !== 'Đã ghép' && $tt !== 'Đang diễn ra') {
            return false;
        }
        self::chotVaTaoBu($pdo, $maTran);
        self::capNhatDiemCaHai($pdo, $maTran);
        $pdo->prepare("UPDATE TRANDAU SET TrangThai = 'Hủy', LyDoKetThuc = 'Quản trị viên hủy', ThoiGianKetThuc = NOW(3) WHERE MaTran = ?")
            ->execute([$maTran]);
        return true;
    }

    // Tự động xử lý lượt chơi của Bot, tự điều chỉnh tốc độ & độ chính xác theo Elo người chơi
    public static function xuLyBot(PDO $pdo, int $maTran, int $botId, ?float $daTroi): void
    {
        // Cập nhật hoạt động để Bot không bị xử thua bỏ trận
        $pdo->prepare("UPDATE NGUOICHOITRANDAU SET LanHoatDongCuoi = NOW(3) WHERE MaTran = ? AND MaND = ? AND TrangThaiThamGia = 'Đang chơi'")
            ->execute([$maTran, $botId]);

        if ($daTroi === null || $daTroi < self::DEM_NGUOC_GIAY) {
            return;
        }

        self::tienTrinh($pdo, $maTran, $botId);

        $dong = self::dongDangLam($pdo, $maTran, $botId);
        if (!$dong) {
            return;
        }

        // Xác định Elo của người chơi để chia bậc sức mạnh thích nghi cho Bot
        $stElo = $pdo->prepare(
            'SELECT COALESCE(e.DiemElo, n.EloTruoc, 1000)
               FROM TRANDAU t
               JOIN NGUOICHOITRANDAU n ON n.MaTran = t.MaTran AND n.MaND <> ?
               LEFT JOIN ELOMONHOC e ON e.MaND = n.MaND AND e.MaMon = t.MaMon
              WHERE t.MaTran = ?
              LIMIT 1'
        );
        $stElo->execute([$botId, $maTran]);
        $eloNguoi = (int) ($stElo->fetchColumn() ?: 1000);

        if ($eloNguoi < 950) {
            $tyLeDung = 55;
            $tgMin = 4.5;
            $bienDo = 31; // 4.5s - 7.5s
        } elseif ($eloNguoi < 1100) {
            $tyLeDung = 70;
            $tgMin = 3.2;
            $bienDo = 27; // 3.2s - 5.8s
        } elseif ($eloNguoi < 1300) {
            $tyLeDung = 82;
            $tgMin = 2.4;
            $bienDo = 23; // 2.4s - 4.6s
        } else {
            $tyLeDung = 90;
            $tgMin = 1.8;
            $bienDo = 18; // 1.8s - 3.5s
        }

        // Thời gian suy nghĩ của Bot; nếu bị Phá Rối (đóng băng/mù), Bot bị trễ thêm 2.5s
        $daDung = (float) $dong['DaDung'];
        $stPR = $pdo->prepare('SELECT PhaRoi, DotBien FROM TRANDAU WHERE MaTran = ?');
        $stPR->execute([$maTran]);
        $rowTran = $stPR->fetch() ?: [];
        $pr = !empty($rowTran['PhaRoi']) ? json_decode($rowTran['PhaRoi'], true) : null;
        $botBiPhaRoi = false;
        if (is_array($pr) && (int) ($pr['mucTieu'] ?? 0) === $botId) {
            $tgTroi = microtime(true) - (float) ($pr['thoiGian'] ?? 0);
            if ($tgTroi >= 0 && $tgTroi <= 4.0) {
                $botBiPhaRoi = true;
            }
        }

        $tgNghi = $tgMin + ((((int) $dong['MaCauHoi'] * 7 + $maTran * 3) % $bienDo) / 10.0) + ($botBiPhaRoi ? 2.5 : 0.0);

        if ($daDung >= $tgNghi) {
            $maCau = (int) $dong['MaCauHoi'];
            // Tìm đáp án đúng
            $stD = $pdo->prepare('SELECT MaDapAn FROM DAPAN WHERE MaCauHoi = ? AND LaDapAnDung = 1 LIMIT 1');
            $stD->execute([$maCau]);
            $dapAnDung = (int) $stD->fetchColumn();

            $seed = ((int) $dong['MaCauHoi'] * 13 + $maTran * 17) % 100;
            if ($seed < $tyLeDung && $dapAnDung > 0) {
                $dapAnChon = $dapAnDung;
            } else {
                // Chọn một đáp án sai ngẫu nhiên
                $stS = $pdo->prepare('SELECT MaDapAn FROM DAPAN WHERE MaCauHoi = ? AND LaDapAnDung = 0 ORDER BY RAND() LIMIT 1');
                $stS->execute([$maCau]);
                $dapAnChon = (int) $stS->fetchColumn() ?: $dapAnDung;
            }

            self::traLoi($pdo, $maTran, $botId, $maCau, $dapAnChon);
            self::capNhatDiem($pdo, $maTran, $botId);
            self::tienTrinh($pdo, $maTran, $botId);
        }
    }
}