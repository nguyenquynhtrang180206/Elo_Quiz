<?php
// Án phạt AFK khi tìm trận (lưu trong bảng PHATAFK).
// Người chơi không bấm Sẵn sàng khi tìm thấy trận sẽ bị khóa tìm trận trong 3 phút.
class PhatAfk
{
    public const THOI_GIAN_PHAT_MAC_DINH = 180;  // 3 phút
    public const THOI_GIAN_PHAT_TOI_DA   = 3600; // Trần 1 giờ
    public const CUA_SO_TANG_DAN_GIO     = 24;   // Cửa sổ đếm tái phạm (24 giờ)
    private static array $cache = [];

    /** @return array{soGiay: int, lanThu: int} */
    public static function tinhMucPhat(int $maND): array
    {
        if ($maND <= 0) {
            return ['soGiay' => self::THOI_GIAN_PHAT_MAC_DINH, 'lanThu' => 1];
        }
        $st = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM PHATAFK WHERE MaND = ? AND DaGo = 0 AND NgayTao >= DATE_SUB(NOW(), INTERVAL ? HOUR)'
        );
        $st->execute([$maND, self::CUA_SO_TANG_DAN_GIO]);
        $soLanTruoc = (int) $st->fetchColumn();
        $soGiay = min(self::THOI_GIAN_PHAT_TOI_DA, self::THOI_GIAN_PHAT_MAC_DINH * (1 << min($soLanTruoc, 10)));
        return ['soGiay' => $soGiay, 'lanThu' => $soLanTruoc + 1];
    }

    public static function phat(int $maND, ?int $soGiay = null, string $lyDo = 'Không xác nhận sẵn sàng khi tìm thấy trận'): int
    {
        if ($maND <= 0) {
            return 0;
        }
        if ($soGiay === null) {
            $soGiay = self::tinhMucPhat($maND)['soGiay'];
        }
        if ($soGiay <= 0) {
            return 0;
        }
        Database::pdo()->prepare(
            'INSERT INTO PHATAFK (MaND, LyDo, SoGiay, HetHan) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))'
        )->execute([$maND, mb_substr($lyDo, 0, 255), $soGiay, $soGiay]);
        unset(self::$cache[$maND]);
        return $soGiay;
    }

    /** @return array ['biPhat' => bool, 'conLai' => int, 'lyDo' => ?string] */
    public static function kiemTra(int $maND): array
    {
        if ($maND <= 0) {
            return ['biPhat' => false, 'conLai' => 0, 'lyDo' => null];
        }
        if (isset(self::$cache[$maND])) {
            return self::$cache[$maND];
        }
        $st = Database::pdo()->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, NOW(), HetHan) AS ConLai, LyDo
               FROM PHATAFK
              WHERE MaND = ? AND DaGo = 0 AND HetHan > NOW()
              ORDER BY HetHan DESC, MaPhat DESC
              LIMIT 1'
        );
        $st->execute([$maND]);
        $r = $st->fetch();
        $conLai = $r ? max(0, (int) $r['ConLai']) : 0;
        $res = [
            'biPhat' => $conLai > 0,
            'conLai' => $conLai,
            'lyDo'   => ($conLai > 0 && $r) ? (string) $r['LyDo'] : null,
        ];
        self::$cache[$maND] = $res;
        return $res;
    }

    /** Gỡ án phạt đang hiệu lực (quản trị / reset), vẫn giữ lịch sử. */
    public static function xoa(int $maND): void
    {
        Database::pdo()->prepare('UPDATE PHATAFK SET DaGo = 1 WHERE MaND = ? AND DaGo = 0 AND HetHan > NOW()')
            ->execute([$maND]);
        unset(self::$cache[$maND]);
    }

    public static function dinhDangThoiGian(int $giay): string
    {
        if (class_exists('GioiHanTanSuat')) {
            return GioiHanTanSuat::dinhDangThoiGian($giay);
        }
        return RateLimiter::dinhDangThoiGian($giay);
    }
}

// Alias giữ tương thích tên lớp cũ
if (!class_exists('AfkPenalty', false)) {
    class_alias('PhatAfk', 'AfkPenalty');
}
