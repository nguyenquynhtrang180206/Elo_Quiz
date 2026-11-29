<?php
if (!defined('BASE_URL')) {
    http_response_code(403);
    exit;
}
?>
    <!-- Màn hình quét tìm đối thủ -->
    <div class="radar-card card" id="radarCard"
         data-ajax-url="<?= e(BASE_URL . '/client/timtran.php?ajax_check=1') ?>"
         data-toggle-bot-url="<?= e(BASE_URL . '/client/timtran.php?ajax_toggle_bot=1') ?>"
         data-reset-timer-url="<?= e(BASE_URL . '/client/timtran.php?ajax_reset_timer=1') ?>"
         data-phong-url="<?= e(BASE_URL . '/client/phong.php?tran=') ?>"
         data-cho-toi-da="<?= (int) $choToiDa ?>"
         data-nguong-elo="<?= (int) $nguongElo ?>"
         data-cho-phep-bot="<?= $choPhepBot ? '1' : '0' ?>">
      <div class="pet-corner tl"></div><div class="pet-corner tr"></div>
      <div class="pet-corner bl"></div><div class="pet-corner br"></div>
      <div class="deck-top-glow-line"></div>
      <?= renderPvzTopBattle() ?>

      <div class="radar-hud-header">
        <span class="radar-hud-tag">HỆ THỐNG GHÉP ĐỐI ESPORTS</span>
        <h2 class="radar-title">ĐANG TÌM KIẾM ĐỐI THỦ XỨNG TẦM</h2>
        <p class="radar-sub">Hệ thống đang rà soát dữ liệu người chơi tương đồng Elo trên toàn đấu trường &middot; Giới hạn <?= (int) $choToiDa ?>s</p>
      </div>

      <div class="radar-core-stage">
        <div class="radar-visual">
          <div class="radar-ring r1"></div>
          <div class="radar-ring r2"></div>
          <div class="radar-ring r3"></div>
          <div class="radar-crosshair-h"></div>
          <div class="radar-crosshair-v"></div>
          <div class="radar-sweep-beam"></div>
          
          <div class="radar-champ-center" id="radarChampCenter">
            <div class="champ-avatar-glow" id="champAvatarGlow" style="border-color: <?= e($tuongHienTai['mauSac']) ?>; box-shadow: 0 0 25px <?= e($tuongHienTai['mauSac']) ?>88;">
              <img src="<?= e(BASE_URL . $tuongHienTai['avatar'] . '?v=' . (file_exists(__DIR__ . '/../../..' . $tuongHienTai['avatar']) ? filemtime(__DIR__ . '/../../..' . $tuongHienTai['avatar']) : '2')) ?>" alt="<?= e($tuongHienTai['ten']) ?>" class="champ-radar-img" id="champRadarImg">
            </div>
            <div class="champ-radar-name" style="color: <?= e($tuongHienTai['mauSac']) ?>;"><?= e($tuongHienTai['ten']) ?></div>
            <div class="champ-mastery-pedestal-pill <?= e($thongThaoHienTai['cssClass']) ?>">
              <?= $thongThaoHienTai['iconCap'] ?> Cấp <?= $thongThaoHienTai['capDo'] ?> &middot; <?= e($thongThaoHienTai['danhHieuCap']) ?>
            </div>
            <div class="champ-radar-badge"><?= e($tuongHienTai['vaiTro']) ?></div>
          </div>
        </div>

        <div class="radar-stats-panel">
          <div class="radar-match-info-strip">
            <div class="radar-mini-stat">
              <span class="mini-lbl">MÔN THI ĐẤU</span>
              <strong class="mini-val text-cyan"><?= e($dangCho['TenMon']) ?></strong>
            </div>
            <div class="radar-mini-stat">
              <span class="mini-lbl">HẠNG MỤC KỲ THI</span>
              <strong class="mini-val text-gold"><?= e($dangCho['TenLoaiKT']) ?></strong>
            </div>
            <div class="radar-mini-stat">
              <span class="mini-lbl">ELO HIỆN TẠI</span>
              <strong class="mini-val text-neon-blue"><?= (int) $dangCho['EloTaiThoiDiemCho'] ?> PTS</strong>
            </div>
          </div>

          <div class="radar-queue-core-card">
            <div class="radar-timer-main-row">
              <div class="timer-display-left">
                <span class="timer-clock-icon">⏱</span>
                <span class="stat-val timer-digits" id="dachoClock"><?= sprintf('%02d:%02d', intdiv((int)$dangCho['DaCho'], 60), (int)$dangCho['DaCho'] % 60) ?></span>
                <span class="timer-max-limit" id="radarMaxLimit">/ <?= sprintf('%02d:%02d', intdiv((int)$choToiDa, 60), (int)$choToiDa % 60) ?></span>
                <input type="hidden" id="dachoRaw" value="<?= (int) $dangCho['DaCho'] ?>">
                <input type="hidden" id="choToiDaVal" value="<?= (int) $choToiDa ?>">
              </div>
              <span class="est-badge" id="radarMaxBadge">GIỚI HẠN: <?= (int) $choToiDa ?> GIÂY</span>
            </div>

            <div class="radar-timer-bar-wrap">
              <div class="radar-timer-bar-fill" id="radarTimerFill" style="width: <?= min(100, round(((int)$dangCho['DaCho'] / $choToiDa) * 100)) ?>%;"></div>
            </div>

            <div class="radar-mode-segmented-block">
              <div class="mode-seg-header">
                <span class="mode-seg-title">CHẾ ĐỘ GHÉP ĐỐI</span>
                <span class="mode-seg-hint">Chạm để chuyển chế độ</span>
              </div>
              <button type="button" class="btn-radar-mode-segmented <?= $choPhepBot ? 'is-bot' : 'is-pvp' ?>" id="btnRadarModeToggle" title="Bấm để chuyển đổi giữa tự ghép máy hoặc chỉ đấu người thật">
                <div class="seg-item seg-item-pvp">
                  <span class="seg-item-icon">⚔️</span>
                  <span class="seg-item-name">Chỉ đấu Người thật (PvP)</span>
                </div>
                <div class="seg-item seg-item-bot">
                  <span class="seg-item-icon">🤖</span>
                  <span class="seg-item-name">Tự ghép Máy sau <?= (int) $choToiDa ?>s</span>
                </div>
                <!-- Giữ lại phần tử ẩn để đồng bộ cập nhật bằng JS -->
                <span id="modeLiveIcon" style="display:none;"><?= $choPhepBot ? '🤖' : '⚔️' ?></span>
                <span id="modeLiveName" style="display:none;"><?= $choPhepBot ? ('Tự ghép Máy sau ' . $choToiDa . 's') : 'Chỉ đấu Người thật (PvP)' ?></span>
                <span id="logModeText" style="display:none;"></span>
              </button>
            </div>

            <div class="radar-live-status-line">
              <span class="log-bullet pulse"></span>
              <span id="logLine2">Đang quét đối thủ trong bán kính Elo ±<?= (int) $nguongElo ?>...</span>
            </div>
          </div>

          <div class="radar-action-btns">
            <form method="post" action="" class="form-instant-ai">
              <?= csrf_field() ?>
              <input type="hidden" name="hanh_dong" value="vao_ngay_ai">
              <button type="submit" class="btn btn-instant-ai-btn" title="Không cần chờ, vào thi đấu ngay với Bot AI">
                <span class="instant-ai-icon">⚡</span>
                <span class="instant-ai-text">ĐẤU VỚI MÁY NGAY (AI)</span>
              </button>
            </form>

            <form method="post" action="" class="form-huy-radar">
              <?= csrf_field() ?>
              <input type="hidden" name="hanh_dong" value="huy">
              <button type="submit" class="btn btn-cancel-queue" title="Hủy tìm trận và quay về bảng chọn môn">
                <span class="cancel-icon">✕</span>
                <span class="cancel-text">RÚT KHỎI HÀNG ĐỢI</span>
              </button>
            </form>
          </div>

          <div class="radar-tip-subtle" title="Mẹo leo rank">
            <span class="tip-subtle-icon">💡</span>
            <span class="tip-subtle-text" id="radarTipContent">Trả lời đúng trong 3 giây đầu để giật trọn vẹn điểm thưởng tốc độ tối đa!</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Hộp thoại xác nhận sẵn sàng (10s) -->
    <div class="ready-check-overlay" id="esportsReadyCheckModal" style="display: none;" aria-hidden="true">
      <div class="ready-check-backdrop"></div>
      <div class="ready-check-dialog">
        <div class="rc-scanner-beam"></div>
        
        <div class="rc-top-tag">
          <span class="live-dot pulse-red"></span>
          <span>MATCH READY &middot; ĐÃ TÌM THẤY ĐỐI THỦ XỨNG TẦM</span>
        </div>

        <h2 class="rc-title">CHẤP NHẬN TRANH HÙNG</h2>
        <p class="rc-sub" id="rcSubInfo">Môn: <strong class="text-cyan" id="rcSubjectName"><?= e($dangCho['TenMon'] ?? 'Đang tải...') ?></strong> &middot; Hạng mục: <strong class="text-gold" id="rcExamName"><?= e($dangCho['TenLoaiKT'] ?? 'Chính thức') ?></strong></p>

        <div class="rc-timer-box">
          <svg class="rc-timer-svg" viewBox="0 0 120 120">
            <circle class="rc-timer-track" cx="60" cy="60" r="52"></circle>
            <circle class="rc-timer-bar" id="rcTimerBar" cx="60" cy="60" r="52"></circle>
          </svg>
          <div class="rc-timer-center">
            <span class="rc-timer-digits" id="rcTimerDigits">10</span>
            <span class="rc-timer-lbl">GIÂY</span>
          </div>
        </div>

        <div class="rc-players-status">
          <div class="rc-player-item is-you" id="rcPlayerYou">
            <div class="rc-avatar-wrap">
              <img src="<?= e(BASE_URL . $tuongHienTai['avatar']) ?>" alt="Bạn" id="rcAvatarYou" class="rc-avatar-img">
              <div class="rc-confirmed-check" id="rcCheckYou">✓</div>
            </div>
            <div class="rc-player-desc">
              <strong class="rc-player-name" id="rcNameYou">Bạn</strong>
              <span class="rc-status-chip" id="rcStatusChipYou">Chờ bạn xác nhận...</span>
            </div>
          </div>

          <div class="rc-vs-badge">VS</div>

          <div class="rc-player-item is-opp" id="rcPlayerOpp">
            <div class="rc-avatar-wrap">
              <img src="<?= e(BASE_URL . '/assets/images/champions/buckethead.png') ?>" alt="Đối thủ" id="rcAvatarOpp" class="rc-avatar-img">
              <div class="rc-confirmed-check" id="rcCheckOpp">✓</div>
            </div>
            <div class="rc-player-desc">
              <strong class="rc-player-name" id="rcNameOpp">Đối thủ</strong>
              <span class="rc-status-chip" id="rcStatusChipOpp">Đang kết nối...</span>
            </div>
          </div>
        </div>

        <div class="rc-btn-container">
          <button type="button" class="btn-rc-accept pulse-anim" id="btnRcAccept">
            <span class="btn-rc-glare"></span>
            <span class="btn-rc-icon">⚔️</span>
            <span class="btn-rc-text" id="btnRcText">CHẤP NHẬN TRANH HÙNG (10s)</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Màn hình đối đầu trước khi vào phòng -->
    <div class="vs-showdown-overlay" id="esportsVsShowdownModal" style="display: none;" aria-hidden="true">
      <div class="vs-showdown-bg-effects">
        <div class="vs-laser-grid"></div>
        <div class="vs-energy-burst"></div>
      </div>

      <div class="vs-showdown-card">
        <div class="vs-header-banner">
          <span class="vs-mode-pill">⚡ ĐỐI KHÁNG TRANH HÙNG 1 VS 1</span>
          <h3 class="vs-subject-title" id="vsSubjectTitle"><?= e($dangCho['TenMon'] ?? 'ĐẤU TRƯỜNG TRANH TÀI') ?></h3>
        </div>

        <div class="vs-stage-container">
          <div class="vs-fighter vs-side-blue" id="vsFighterYou">
            <div class="fighter-glow-ring ring-blue"></div>
            <div class="fighter-avatar-box">
              <img src="<?= e(BASE_URL . $tuongHienTai['avatar']) ?>" alt="Bạn" id="vsAvatarYou" class="fighter-avatar-img">
            </div>
            <div class="fighter-info-panel">
              <div class="fighter-faction-badge faction-blue">🛡️ BẠN &middot; CHIẾN TUYẾN XANH</div>
              <h2 class="fighter-name" id="vsNameYou">Bạn</h2>
              <div class="fighter-champ-badge" id="vsChampYou"><?= e($tuongHienTai['ten']) ?></div>
              <div class="fighter-mastery-tag <?= e($thongThaoHienTai['cssClass']) ?>" id="vsMasteryYou">
                <?= $thongThaoHienTai['iconCap'] ?> Cấp <?= $thongThaoHienTai['capDo'] ?> &middot; <?= e($thongThaoHienTai['danhHieuCap']) ?>
              </div>
              <div class="fighter-elo-tag" id="vsEloYou"><?= (int) ($dangCho['EloTaiThoiDiemCho'] ?? 1000) ?> ELO</div>
            </div>
          </div>

          <div class="vs-center-burst" id="vsCenterBurst">
            <div class="vs-electric-circle"></div>
            <div class="vs-letters-wrap">
              <span class="vs-letter-v">V</span>
              <span class="vs-letter-s">S</span>
            </div>
            <div class="vs-match-tag">CHIẾN ĐẤU!</div>
          </div>

          <div class="vs-fighter vs-side-red" id="vsFighterOpp">
            <div class="fighter-glow-ring ring-red"></div>
            <div class="fighter-avatar-box">
              <img src="<?= e(BASE_URL . '/assets/images/champions/buckethead.png') ?>" alt="Đối thủ" id="vsAvatarOpp" class="fighter-avatar-img">
            </div>
            <div class="fighter-info-panel">
              <div class="fighter-faction-badge faction-red">⚔️ ĐỐI THỦ &middot; CHIẾN TUYẾN ĐỎ</div>
              <h2 class="fighter-name" id="vsNameOpp">Đối thủ bí ẩn</h2>
              <div class="fighter-champ-badge" id="vsChampOpp">Zombie Xô Sắt</div>
              <div class="fighter-mastery-tag mastery-cap-1" id="vsMasteryOpp">
                ⚔️ Cấp 1 &middot; Tập Sự
              </div>
              <div class="fighter-elo-tag" id="vsEloOpp">1,000 ELO</div>
            </div>
          </div>
        </div>

        <div class="vs-loading-status-bar">
          <div class="vs-loading-track">
            <div class="vs-loading-progress" id="vsLoadingProgress"></div>
          </div>
          <div class="vs-loading-caption">
            <span class="vs-caption-pulse"></span>
            <span>ĐANG KHÓA ĐẤU TRƯỜNG &amp; VÀO PHÒNG THI...</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Hộp thoại hết thời gian chờ PvP -->
    <div class="pvp-timeout-overlay" id="pvpTimeoutOverlay" style="display: none;">
      <div class="pvp-timeout-card">
        <div class="pet-corner tl"></div><div class="pet-corner tr"></div>
        <div class="pet-corner bl"></div><div class="pet-corner br"></div>
        <div class="pvp-timeout-icon">⌛</div>
        <h3 class="pvp-timeout-title">HẾT <?= (int) $choToiDa ?> GIÂY TÌM KIẾM NGƯỜI THẬT</h3>
        <p class="pvp-timeout-desc">
          Hiện chưa có đối thủ người thật nào đang online cùng môn <strong class="text-cyan"><?= e($dangCho['TenMon']) ?></strong> ở mức Elo của bạn.
        </p>
        <div class="pvp-timeout-actions">
          <button type="button" class="btn btn-pvp-action btn-pvp-retry" id="btnPvpRetry">
            <span class="btn-pvp-icon">⚔️</span>
            <div class="btn-pvp-text">
              <strong>TÌM TIẾP <?= (int) $choToiDa ?> GIÂY NỮA</strong>
              <small>Tiếp tục quét đối thủ người thật trên đấu trường</small>
            </div>
          </button>

          <form method="post" action="" class="form-pvp-action">
            <?= csrf_field() ?>
            <input type="hidden" name="hanh_dong" value="vao_ngay_ai">
            <button type="submit" class="btn btn-pvp-action btn-pvp-bot">
              <span class="btn-pvp-icon">⚡</span>
              <div class="btn-pvp-text">
                <strong>ĐẤU VỚI ĐẤU THẦN MÁY (BOT)</strong>
                <small>Vào phòng ngay lập tức với AI thông minh</small>
              </div>
            </button>
          </form>

          <form method="post" action="" class="form-pvp-action">
            <?= csrf_field() ?>
            <input type="hidden" name="hanh_dong" value="huy">
            <button type="submit" class="btn btn-pvp-action btn-pvp-cancel">
              <span class="btn-pvp-icon">✕</span>
              <div class="btn-pvp-text">
                <strong>RÚT KHỎI HÀNG ĐỢI</strong>
                <small>Quay về bảng chọn môn thi đấu khác</small>
              </div>
            </button>
          </form>
        </div>
      </div>
    </div>
