<?php
if (!defined('BASE_URL')) {
    http_response_code(403);
    exit;
}
?>
<!-- Hộp thoại cẩm nang luật đấu -->
<div id="cyberRulebookModal" class="cyber-rulebook-modal" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="rulebookModalTitle">
  <div class="cyber-modal-backdrop" id="rulebookModalBackdrop"></div>
  <div class="cyber-modal-dialog rulebook-dialog">
    <div class="pet-corner tl"></div>
    <div class="pet-corner tr"></div>
    <div class="pet-corner bl"></div>
    <div class="pet-corner br"></div>

    <div class="rulebook-compact-header">
      <div class="rb-header-left">
        <span class="rb-header-icon" aria-hidden="true">📖</span>
        <div class="rb-header-titles">
          <div class="rb-header-sub">QUIZUP ARENA &bull; BỘ QUY CHẾ ĐẤU TRƯỜNG CHÍNH THỨC</div>
          <h3 class="rb-header-main" id="rulebookModalTitle">CẨM NANG LUẬT ĐẤU &amp; CÁCH TÍNH ĐIỂM</h3>
        </div>
      </div>
      <div class="rb-header-chips">
        <span class="h-chip"><i class="chip-dot dot-cyan"></i> Live Admin</span>
        <span class="h-chip"><i class="chip-dot dot-gold"></i> Thưởng tốc độ +<?= (int) $heSoThuong ?>đ</span>
        <span class="h-chip"><i class="chip-dot dot-red"></i> Chống AFK</span>
      </div>
      <button type="button" class="btn-close-cyber-modal rb-header-close" id="btnCloseRulebookModal" aria-label="Đóng Cẩm nang">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>

    <div class="rulebook-tabs-nav" role="tablist">
      <button type="button" class="rulebook-tab-btn active" data-tab="tab-the-thuc" role="tab" aria-selected="true">
        <span class="tab-btn-icon">⚔️</span>
        <span class="tab-btn-title">1. THỂ THỨC 1 VS 1 &bull; 4 BƯỚC TRANH HÙNG</span>
      </button>
      <button type="button" class="rulebook-tab-btn" data-tab="tab-tinh-diem" role="tab" aria-selected="false">
        <span class="tab-btn-icon">⚡</span>
        <span class="tab-btn-title">2. CÔNG THỨC &bull; MÔ PHỎNG ĐIỂM TỐC ĐỘ</span>
      </button>
      <button type="button" class="rulebook-tab-btn" data-tab="tab-elo-rank" role="tab" aria-selected="false">
        <span class="tab-btn-icon">🏆</span>
        <span class="tab-btn-title">3. BẬC HUY HIỆU ELO &bull; BÙA LỢI PvZ</span>
      </button>
    </div>

    <div class="rulebook-tabs-body">
      <!-- Tab thể thức 1v1 -->
      <div class="rulebook-tab-pane active" id="tab-the-thuc" role="tabpanel">
        <div class="rule-pillars-3">
          <div class="rule-pillar-card">
            <div class="pillar-header">
              <span class="pillar-icon">🎯</span>
              <div>
                <h4 class="pillar-title">QUY MÔ &amp; THỜI GIAN</h4>
                <span class="pillar-sub">Quy chuẩn 1 trận tranh tài</span>
              </div>
            </div>
            <div class="pillar-metrics">
              <div class="metric-pill">
                <span class="m-val text-cyan"><?= (int) $soCau ?></span>
                <span class="m-lbl">Câu hỏi trắc nghiệm</span>
              </div>
              <div class="metric-pill">
                <span class="m-val text-gold"><?= (int) $thoiGianMoiCau ?>s</span>
                <span class="m-lbl">Thời gian mỗi câu</span>
              </div>
            </div>
            <ul class="pillar-bullets">
              <li>Câu hỏi bốc ngẫu nhiên từ ngân hàng đã duyệt, không trùng lặp.</li>
              <li>Đồng hồ đếm ngược độc lập từng câu, hết <?= (int) $thoiGianMoiCau ?>s tự động chốt đáp án.</li>
              <li>Trả lời đúng càng nhanh thưởng càng nhiều điểm bứt phá.</li>
            </ul>
          </div>

          <div class="rule-pillar-card">
            <div class="pillar-header">
              <span class="pillar-icon">⚖️</span>
              <div>
                <h4 class="pillar-title">GHÉP CẶP CÂN TRÌNH</h4>
                <span class="pillar-sub">Thuật toán xếp cặp công bằng</span>
              </div>
            </div>
            <div class="pillar-metrics">
              <div class="metric-pill">
                <span class="m-val text-cyan">&plusmn;<?= (int) $nguongElo ?></span>
                <span class="m-lbl">Chênh lệch Elo tối đa</span>
              </div>
              <div class="metric-pill">
                <span class="m-val text-gold"><?= (int) $choToiDa ?>s</span>
                <span class="m-lbl">Hạn mức chờ ghép</span>
              </div>
            </div>
            <ul class="pillar-bullets">
              <li>Hệ thống ưu tiên tìm người chơi có điểm Elo tương đương.</li>
              <li>Nếu quá <?= (int) $choToiDa ?>s chưa có đối thủ, tự động đề xuất <strong>Đấu Thần Máy (Bot AI)</strong>.</li>
              <li>Bạn có thể chọn chỉ đấu người thật hoặc cho phép tự ghép máy.</li>
            </ul>
          </div>

          <div class="rule-pillar-card">
            <div class="pillar-header">
              <span class="pillar-icon">🛡️</span>
              <div>
                <h4 class="pillar-title">CHỐNG AFK &amp; BỎ CUỘC</h4>
                <span class="pillar-sub">Bảo vệ an toàn điểm số</span>
              </div>
            </div>
            <div class="pillar-metrics">
              <div class="metric-pill">
                <span class="m-val text-cyan"><?= (int) $thoiGianVaoPhong ?>s</span>
                <span class="m-lbl">Giới hạn vào phòng</span>
              </div>
              <div class="metric-pill">
                <span class="m-val text-gold"><?= (int) $thoiGianMatKetNoi ?>s</span>
                <span class="m-lbl">Chờ kết nối lại</span>
              </div>
            </div>
            <ul class="pillar-bullets">
              <li>Đối thủ không vào phòng trong <?= (int) $thoiGianVaoPhong ?>s ➔ Hủy phòng, <strong>bảo toàn 100% Elo</strong>.</li>
              <li>Thoát trình duyệt hoặc mất kết nối quá <?= (int) $thoiGianMatKetNoi ?>s ➔ <strong>Tự động xử thua</strong>.</li>
              <li>Chống hack, gian lận qua hệ thống xác thực trực tiếp trên server.</li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Tab tính điểm tốc độ -->
      <div class="rulebook-tab-pane" id="tab-tinh-diem" role="tabpanel">
        <div class="rule-tab2-grid">
          <div class="tab2-left-col">
            <div class="formula-cards-row-compact">
              <div class="eq-card-mini card-base">
                <span class="eq-tag-mini">ĐIỂM CƠ BẢN</span>
                <div class="eq-val-mini">+<?= (int) $diemCoBan ?> đ</div>
                <div class="eq-sub-mini">Chắc chắn nhận khi trả lời đúng</div>
              </div>
              <div class="eq-op-mini">+</div>
              <div class="eq-card-mini card-bonus">
                <span class="eq-tag-mini tag-gold">THƯỞNG TỐC ĐỘ</span>
                <div class="eq-val-mini">0 ~ +<?= (int) $heSoThuong ?> đ</div>
                <div class="eq-sub-mini">⌊ <?= (int) $heSoThuong ?> &times; (Còn lại / <?= (int) $thoiGianMoiCau ?>s) ⌋</div>
              </div>
              <div class="eq-op-mini">=</div>
              <div class="eq-card-mini card-total">
                <span class="eq-tag-mini tag-cyan">TỔNG NHẬN / CÂU</span>
                <div class="eq-val-mini text-cyan"><?= (int) ($diemCoBan + $heSoThuong) ?> đ <small>max</small></div>
                <div class="eq-sub-mini">Tối đa <strong><?= (int) ($soCau * ($diemCoBan + $heSoThuong)) ?>đ</strong> / <?= (int) $soCau ?> câu</div>
              </div>
            </div>

            <div class="speed-calc-box-compact">
              <div class="calc-top-row">
                <div class="calc-top-title">
                  <span class="calc-ico">⚡</span>
                  <strong>MÔ PHỎNG ĐIỂM THƯỞNG LIVE:</strong>
                </div>
                <span class="calc-rate-badge badge-godlike" id="calcSpeedRating">⚡ 1.0s: THẦN TỐC (MAX ĐIỂM)</span>
              </div>

              <div class="calc-slider-compact">
                <div class="slider-row-compact">
                  <span>Kéo thử thời gian bấm đúng:</span>
                  <strong id="sliderSecDisplay" class="text-gold">1.0 giây</strong>
                </div>
                <input type="range" id="rulebookSpeedSlider" min="0" max="<?= (int) $thoiGianMoiCau ?>" step="0.5" value="1" class="cyber-range-slider"
                       data-base="<?= (int) $diemCoBan ?>" data-bonus="<?= (int) $heSoThuong ?>" data-maxsec="<?= (int) $thoiGianMoiCau ?>">
                <div class="slider-ticks-compact">
                  <span>0s (Vừa hiện)</span>
                  <span><?= round($thoiGianMoiCau / 2, 1) ?>s</span>
                  <span><?= (int) $thoiGianMoiCau ?>s (Hết giờ)</span>
                </div>
              </div>

              <div class="calc-dyn-compact">
                <span class="dyn-tag">Công thức:</span>
                <code id="calcLiveEquation"><?= (int) $diemCoBan ?> + ⌊ <?= (int) $heSoThuong ?> &times; (<?= (int) $thoiGianMoiCau ?> - 1.0) / <?= (int) $thoiGianMoiCau ?> ⌋ = <?= (int) $diemCoBan + (int) floor($heSoThuong * ($thoiGianMoiCau - 1) / $thoiGianMoiCau) ?> điểm</code>
              </div>

              <div class="calc-res-strip">
                <div class="res-box">
                  <span class="res-lbl">Còn lại:</span>
                  <strong class="res-val" id="calcRemainSec"><?= (int) $thoiGianMoiCau - 1 ?>s</strong>
                </div>
                <div class="res-box">
                  <span class="res-lbl">Thưởng:</span>
                  <strong class="res-val text-gold" id="calcBonusPts">+<?= (int) floor($heSoThuong * ($thoiGianMoiCau - 1) / $thoiGianMoiCau) ?> đ</strong>
                </div>
                <div class="res-box total-box">
                  <span class="res-lbl">TỔNG ĐIỂM:</span>
                  <strong class="res-val text-cyan" id="calcTotalPts"><?= (int) $diemCoBan + (int) floor($heSoThuong * ($thoiGianMoiCau - 1) / $thoiGianMoiCau) ?> ĐIỂM</strong>
                </div>
              </div>
            </div>
          </div>

          <div class="tab2-right-col">
            <div class="sample-table-card">
              <div class="table-caption-mini">BẢNG VÍ DỤ TÍNH ĐIỂM MỖI CÂU THAM KHẢO</div>
              <table class="rulebook-table-compact">
                <thead>
                  <tr>
                    <th>Tốc độ</th>
                    <th>Thời gian</th>
                    <th>Cơ bản</th>
                    <th>Thưởng</th>
                    <th>Tổng nhận</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><span class="speed-pill speed-god">⚡ SIÊU TỐC</span></td>
                    <td>1.0s</td>
                    <td>+<?= (int) $diemCoBan ?></td>
                    <td>+<?= (int) floor($heSoThuong * ($thoiGianMoiCau - 1) / $thoiGianMoiCau) ?></td>
                    <td><strong class="pts-glow-gold"><?= (int) $diemCoBan + (int) floor($heSoThuong * ($thoiGianMoiCau - 1) / $thoiGianMoiCau) ?> đ</strong></td>
                  </tr>
                  <tr>
                    <td><span class="speed-pill speed-fast">🏃 NHANH</span></td>
                    <td>5.0s</td>
                    <td>+<?= (int) $diemCoBan ?></td>
                    <td>+<?= (int) floor($heSoThuong * max(0, $thoiGianMoiCau - 5) / $thoiGianMoiCau) ?></td>
                    <td><strong class="pts-glow-cyan"><?= (int) $diemCoBan + (int) floor($heSoThuong * max(0, $thoiGianMoiCau - 5) / $thoiGianMoiCau) ?> đ</strong></td>
                  </tr>
                  <tr>
                    <td><span class="speed-pill speed-mid">⏱️ VỪA</span></td>
                    <td>10.0s</td>
                    <td>+<?= (int) $diemCoBan ?></td>
                    <td>+<?= (int) floor($heSoThuong * max(0, $thoiGianMoiCau - 10) / $thoiGianMoiCau) ?></td>
                    <td><strong><?= (int) $diemCoBan + (int) floor($heSoThuong * max(0, $thoiGianMoiCau - 10) / $thoiGianMoiCau) ?> đ</strong></td>
                  </tr>
                  <tr>
                    <td><span class="speed-pill speed-slow">🐢 SÁT NÚT</span></td>
                    <td><?= (int) $thoiGianMoiCau ?>s</td>
                    <td>+<?= (int) $diemCoBan ?></td>
                    <td>+0</td>
                    <td><strong><?= (int) $diemCoBan ?> đ</strong></td>
                  </tr>
                  <tr>
                    <td><span class="speed-pill speed-fail">❌ SAI</span></td>
                    <td>Bất kỳ</td>
                    <td>0</td>
                    <td>0</td>
                    <td><strong class="text-red">0 đ</strong></td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="pro-tip-box">
              <span class="pro-tip-ico">💡</span>
              <div class="pro-tip-content">
                <strong>CHIẾN THUẬT VÀNG LEO RANK:</strong>
                <p>Bấm chọn đáp án đúng trong <strong>2 giây đầu</strong> để giữ điểm thưởng từ <strong>+9đ ~ +10đ</strong> trọn vẹn mỗi câu. 10 câu có thể giành tối đa <strong><?= (int) ($soCau * ($diemCoBan + $heSoThuong)) ?> điểm</strong> bỏ xa đối thủ!</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab bậc Elo và nhân vật -->
      <div class="rulebook-tab-pane" id="tab-elo-rank" role="tabpanel">
        <div class="rule-tab3-grid">
          <div class="tab3-left-col">
            <div class="elo-kpi-compact">
              <div class="kpi-item">
                <span class="kpi-lbl">ELO KHỞI TẠO</span>
                <strong class="kpi-val text-gold"><?= number_format($eloKhoiTao) ?> ELO</strong>
              </div>
              <div class="kpi-divider"></div>
              <div class="kpi-item">
                <span class="kpi-lbl">K TÂN THỦ (&lt; <?= (int) $nguongSoTranDoiK ?> TRẬN)</span>
                <strong class="kpi-val text-cyan">K = <?= (int) $kMoi ?></strong>
              </div>
              <div class="kpi-divider"></div>
              <div class="kpi-item">
                <span class="kpi-lbl">K KỲ CỰU (&ge; <?= (int) $nguongSoTranDoiK ?> TRẬN)</span>
                <strong class="kpi-val text-cyan">K = <?= (int) $kCu ?></strong>
              </div>
            </div>

            <div class="rank-list-compact">
              <div class="rank-list-header">4 PHÂN HẠNG HUY HIỆU ELO (TỐI THIỂU <?= (int) $toiThieuTranHH ?> TRẬN HIỂN THỊ)</div>
              <?php foreach ($bangHangElo as $h): ?>
                <div class="rank-item-compact <?= e($h['css']) ?>">
                  <div class="rank-ico"><?= $h['icon'] ?></div>
                  <div class="rank-info">
                    <strong class="rank-title"><?= e($h['ten']) ?></strong>
                    <span class="rank-range">Elo <?= e($h['khoang']) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="tab3-right-col">
            <div class="pvz-filter-bar-compact">
              <span class="pvz-bar-lbl">BÙA LỢI ĐẤU THẦN PvZ:</span>
              <div class="pvz-btns-group">
                <button type="button" class="pvz-modal-filter-btn active" data-faction="all">TẤT CẢ (6)</button>
                <button type="button" class="pvz-modal-filter-btn" data-faction="plant">🌱 CÂY (3)</button>
                <button type="button" class="pvz-modal-filter-btn" data-faction="zombie">🧟 ZOMBIE (3)</button>
              </div>
            </div>

            <div class="pvz-cards-grid-compact">
              <?php foreach (LoLChampions::DANH_SACH as $c): ?>
                <div class="pvz-card-compact pvz-buff-card" data-champ-faction="<?= e($c['phe']) ?>" style="--c-rgb: <?= e($c['mauRgb'] ?? '251, 191, 36') ?>; --c-hex: <?= e($c['mauSac']) ?>;">
                  <div class="pvz-card-avatar-wrap">
                    <img src="<?= e(BASE_URL . $c['avatar']) ?>" alt="<?= e($c['ten']) ?>" class="pvz-card-avatar">
                  </div>
                  <div class="pvz-card-body">
                    <div class="pvz-card-headline">
                      <strong class="pvz-card-name" style="color: <?= e($c['mauSac']) ?>;"><?= e($c['ten']) ?></strong>
                      <span class="pvz-faction-badge <?= $c['phe'] === 'plant' ? 'is-plant' : 'is-zombie' ?>"><?= $c['pheIcon'] ?> <?= e($c['pheTen']) ?></span>
                    </div>
                    <div class="pvz-card-effect" title="<?= e($c['tacDungMatch']) ?>">
                      <span class="ef-tag tag-match">⚡ Tìm trận:</span>
                      <span class="ef-desc"><?= e($c['tacDungMatch']) ?></span>
                    </div>
                    <div class="pvz-card-effect" title="<?= e($c['tacDungArena']) ?>">
                      <span class="ef-tag tag-arena">⚔️ Đấu trường:</span>
                      <span class="ef-desc"><?= e($c['tacDungArena']) ?></span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="rulebook-compact-footer">
      <div class="rb-footer-hint">
        <span>💡 Bấm <strong>ESC</strong> hoặc nhấp ngoài để đóng &bull; Thông số đồng bộ Live thời gian thực</span>
      </div>
      <button type="button" class="btn-rulebook-close-primary-compact" id="btnRulebookUnderstood">
        <span>ĐÃ HIỂU LUẬT &bull; CHIẾN NGAY &rarr;</span>
      </button>
    </div>
  </div>
</div>
</div>

<!-- Hộp thoại đề xuất môn học mới -->
<div id="cyberProposeModal" class="cyber-propose-modal" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="proposeModalTitle">
  <div class="cyber-modal-backdrop" id="proposeModalBackdrop"></div>
  <div class="cyber-modal-dialog">
    <div class="pet-corner tl"></div>
    <div class="pet-corner tr"></div>
    <div class="pet-corner bl"></div>
    <div class="pet-corner br"></div>

    <button type="button" class="btn-close-cyber-modal" id="btnCloseProposeModal" aria-label="Đóng hộp thoại">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>

    <div class="cyber-modal-header">
      <div class="cyber-modal-crest">
        <span class="crest-icon">💡</span>
        <div class="crest-ring"></div>
      </div>
      <div class="cyber-modal-subtag">VŨ ĐÀI TRI THỨC &bull; TRƯNG CẦU SĨ TỬ</div>
      <h3 class="cyber-modal-title" id="proposeModalTitle">ĐỀ XUẤT MÔN THI ĐẤU MỚI</h3>
      <p class="cyber-modal-desc">Chưa tìm thấy môn sở trường? Hãy gửi tên môn để Hội đồng Quản trị thẩm định và mở rộng sàn đấu tranh hạng Elo cho toàn thể sĩ tử!</p>
    </div>

    <?php if ($maND === null): ?>
      <!-- Khách chưa đăng nhập: yêu cầu đăng nhập -->
      <div class="cyber-modal-guest-box" style="text-align: center; padding: 16px 12px 10px;">
        <div style="font-size: 2.2rem; margin-bottom: 8px;">🔒</div>
        <h4 style="color: #FDE047; font-size: 1.15rem; margin-bottom: 8px; font-weight: 800;">BẠN CẦN ĐĂNG NHẬP</h4>
        <p style="color: #94A3B8; font-size: 0.88rem; line-height: 1.5; margin-bottom: 22px;">
          Để đề xuất môn thi đấu mới và nhận thông báo khi Ban Quản Trị phê duyệt mở phòng, vui lòng đăng nhập vào tài khoản Sĩ tử.
        </p>
        <div class="modal-footer-actions" style="justify-content: center;">
          <button type="button" class="btn-modal-cancel" id="btnCancelProposeGuest" onclick="window.closeProposeModal ? window.closeProposeModal() : (document.getElementById('cyberProposeModal').style.display='none')">HỦY BỎ</button>
          <a href="<?= e(BASE_URL) ?>/client/dangnhap.php" class="btn-modal-submit" style="text-decoration: none;">
            <span>ĐĂNG NHẬP NGAY &rarr;</span>
          </a>
        </div>
      </div>
    <?php else: ?>
      <!-- Form đề xuất môn mới -->
      <form method="post" action="" class="cyber-modal-form" id="formCyberPropose">
        <?= csrf_field() ?>
        <input type="hidden" name="hanh_dong" value="dexuat">

        <div class="modal-form-group">
          <label for="modal_ten_mon" class="modal-form-label">
            <span class="label-star">★</span> TÊN MÔN HỌC ĐỀ XUẤT <span class="required-mark">(Bắt buộc)</span>
          </label>
          <div class="modal-input-wrap">
            <input type="text" id="modal_ten_mon" name="ten_mon" maxlength="150" class="modal-cosmic-input" placeholder="VD: Lập Trình Python, Triết Học Mác - Lênin, Hóa Hữu Cơ..." required autocomplete="off">
          </div>
          <span class="modal-field-hint">Tối đa 150 ký tự &bull; Không trùng tên với môn đã có trên sàn đấu.</span>
        </div>

        <div class="modal-form-group">
          <label for="modal_mo_ta" class="modal-form-label">
            <span class="label-icon">📝</span> MÔ TẢ PHẠM VI HOẶC KIẾN THỨC <span class="optional-mark">(Tùy chọn)</span>
          </label>
          <div class="modal-textarea-wrap">
            <textarea id="modal_mo_ta" name="mo_ta" rows="3" maxlength="500" class="modal-cosmic-textarea" placeholder="Gợi ý phạm vi kiến thức câu hỏi, giáo trình hoặc đối tượng phù hợp..."></textarea>
          </div>
        </div>

        <?php if (!empty($choDuyet)): ?>
          <div class="modal-pending-box">
            <span class="pending-lead">⏳ Bạn đang có <?= count($choDuyet) ?>/<?= TOI_DA_DE_XUAT_CHO ?> đề xuất chờ duyệt:</span>
            <div class="pending-item-list">
              <?php foreach ($choDuyet as $cm): ?>
                <span class="pending-item-pill"><?= e($cm) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="modal-footer-actions">
          <button type="button" class="btn-modal-cancel" id="btnCancelProposeModal" onclick="window.closeProposeModal ? window.closeProposeModal() : (document.getElementById('cyberProposeModal').style.display='none')">HỦY BỎ</button>
          <button type="submit" class="btn-modal-submit">
            <span class="btn-glow-orbit"></span>
            <span class="btn-submit-icon">🚀</span>
            <span>GỬI ĐỀ XUẤT NGAY</span>
          </button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
