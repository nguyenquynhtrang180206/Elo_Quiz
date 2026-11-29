// Trang Tìm trận (client/timtran.php): chọn môn, phòng PIN, hàng chờ và xác nhận vào trận.
(function () {
  function taoFormDataCsrf(duLieu) {
    var fd = new FormData();
    var meta = document.querySelector('meta[name="csrf-token"]');
    fd.append('csrf', meta ? meta.getAttribute('content') : '');
    if (duLieu) {
      Object.keys(duLieu).forEach(function (k) { fd.append(k, duLieu[k]); });
    }
    return fd;
  }

  // Hiệu ứng âm thanh Web Audio
  var audioCtx = null;
  function getAudioCtx() {
    if (!audioCtx) {
      var AudioContext = window.AudioContext || window.webkitAudioContext;
      if (AudioContext) { audioCtx = new AudioContext(); }
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume();
    }
    return audioCtx;
  }

  function playPickSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.type = 'triangle';
    osc.frequency.setValueAtTime(320, now);
    osc.frequency.exponentialRampToValueAtTime(740, now + 0.18);
    gain.gain.setValueAtTime(0.2, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + 0.35);
  }

  function playLaunchQueueSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    [180, 240, 360, 480].forEach(function(f, i) {
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = 'sawtooth';
      osc.frequency.setValueAtTime(f, now + i * 0.05);
      gain.gain.setValueAtTime(0.18, now + i * 0.05);
      gain.gain.exponentialRampToValueAtTime(0.001, now + 0.6);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(now + i * 0.05);
      osc.stop(now + 0.6);
    });
  }

  function playPetClickSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(580, now);
    osc.frequency.exponentialRampToValueAtTime(1100, now + 0.12);
    gain.gain.setValueAtTime(0.2, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + 0.18);
  }

  function playReadyCheckHorn() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    [261.63, 329.63, 392.00, 523.25].forEach(function (f, i) {
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = 'sawtooth';
      osc.frequency.setValueAtTime(f, now + i * 0.08);
      gain.gain.setValueAtTime(0.22, now + i * 0.08);
      gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.08 + 0.7);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(now + i * 0.08);
      osc.stop(now + i * 0.08 + 0.7);
    });
  }

  function playLockInSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.type = 'triangle';
    osc.frequency.setValueAtTime(440, now);
    osc.frequency.exponentialRampToValueAtTime(880, now + 0.08);
    gain.gain.setValueAtTime(0.35, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.4);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + 0.4);
  }

  function playOpponentAcceptedSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(880, now);
    osc.frequency.setValueAtTime(1174.66, now + 0.08);
    gain.gain.setValueAtTime(0.18, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + 0.3);
  }

  function playVsThunderSlashSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.type = 'triangle';
    osc.frequency.setValueAtTime(160, now);
    osc.frequency.exponentialRampToValueAtTime(45, now + 0.6);
    gain.gain.setValueAtTime(0.4, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.8);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + 0.8);
  }

  // Chọn tướng
  var champCards = document.querySelectorAll('.champ-card');
  champCards.forEach(function (card) {
    card.addEventListener('click', function (e) {
      if (card.classList.contains('is-selected')) return;
      var form = card.querySelector('form.form-chon-tuong');
      if (form) {
        playPickSound();
        form.submit();
      }
    });
  });

  // Chọn loại kỳ thi
  function ganSuKienExamQuizCards() {
    var examQuizCards = document.querySelectorAll('.exam-quiz-card');
    examQuizCards.forEach(function (card) {
      card.onclick = function (e) {
        if (card.classList.contains('is-disabled')) return;
        examQuizCards.forEach(function (c) { c.classList.remove('is-selected'); });
        card.classList.add('is-selected');
        var radio = card.querySelector('input[type="radio"]');
        if (radio) {
          radio.checked = true;
        }
        playPickSound();
      };
    });
  }
  ganSuKienExamQuizCards();

  // Modal đề xuất môn học
  function openProposeModal(prefillName) {
    var modal = document.getElementById('cyberProposeModal');
    if (!modal) return;
    modal.classList.add('is-open');
    modal.style.setProperty('display', 'flex', 'important');
    document.body.classList.add('modal-open');
    try { playPickSound(); } catch (err) {}
    setTimeout(function () {
      var input = document.getElementById('modal_ten_mon');
      if (input) {
        if (typeof prefillName === 'string' && prefillName.trim() !== '') {
          input.value = prefillName.trim();
        }
        input.focus();
        input.select();
      }
    }, 120);
  }

  function closeProposeModal() {
    var modal = document.getElementById('cyberProposeModal');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.style.setProperty('display', 'none', 'important');
    document.body.classList.remove('modal-open');
  }

  window.openProposeModal = openProposeModal;
  window.closeProposeModal = closeProposeModal;

  var btnOpenPropose = document.getElementById('btnOpenProposeModal');
  var pillOpenPropose = document.getElementById('proposeQuickPill');
  var btnClosePropose = document.getElementById('btnCloseProposeModal');
  var btnCancelPropose = document.getElementById('btnCancelProposeModal');
  var proposeBackdrop = document.getElementById('proposeModalBackdrop');

  if (btnOpenPropose) {
    btnOpenPropose.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      openProposeModal();
    });
  }
  if (pillOpenPropose) {
    pillOpenPropose.addEventListener('click', function (e) {
      if (e.target.closest('a')) return;
      openProposeModal();
    });
  }
  if (btnClosePropose) {
    btnClosePropose.addEventListener('click', function (e) {
      e.preventDefault();
      closeProposeModal();
    });
  }
  if (btnCancelPropose) {
    btnCancelPropose.addEventListener('click', function (e) {
      e.preventDefault();
      closeProposeModal();
    });
  }
  if (proposeBackdrop) {
    proposeBackdrop.addEventListener('click', function (e) {
      e.preventDefault();
      closeProposeModal();
    });
  }
  window.addEventListener('keydown', function (e) {
    var modal = document.getElementById('cyberProposeModal');
    if (e.key === 'Escape' && modal && (modal.classList.contains('is-open') || modal.style.display !== 'none')) {
      closeProposeModal();
    }
  });

  // Bộ chọn môn học có tìm kiếm (#vipMonPicker)
  var chonMon = document.getElementById('mon');
  var vipMonPicker = document.getElementById('vipMonPicker');
  var vipMonTrigger = document.getElementById('vipMonTrigger');
  var vipMonTriggerText = document.getElementById('vipMonTriggerText');
  var vipMonDropdown = document.getElementById('vipMonDropdown');
  var vipMonSearch = document.getElementById('vipMonSearch');
  var vipMonSearchClear = document.getElementById('vipMonSearchClear');
  var vipMonList = document.getElementById('vipMonList');
  var vipMonEmpty = document.getElementById('vipMonEmpty');
  var btnVipMonMore = document.getElementById('btnVipMonMore');
  var btnDropdownProposeMon = document.getElementById('btnDropdownProposeMon');
  var btnEmptyProposeMon = document.getElementById('btnEmptyProposeMon');

  function boDauTiengViet(str) {
    return String(str || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/Đ/g, 'D')
      .toLowerCase();
  }

  var vipMonExpanded = false;

  function capNhatHienThiMon() {
    if (!vipMonList) return;
    var items = vipMonList.querySelectorAll('.vip-mon-item');
    var qRaw = vipMonSearch ? vipMonSearch.value.trim() : '';
    var qNorm = boDauTiengViet(qRaw);
    var visibleCount = 0;

    if (vipMonSearchClear) {
      vipMonSearchClear.hidden = (qRaw === '');
    }

    items.forEach(function (item) {
      var opt = item.querySelector('.vip-mon-option');
      var ten = opt ? (opt.getAttribute('data-ten') || opt.textContent) : '';
      var isExtra = item.hasAttribute('data-extra');
      if (qNorm !== '') {
        var matched = boDauTiengViet(ten).indexOf(qNorm) !== -1;
        item.hidden = !matched;
        if (matched) visibleCount++;
      } else {
        var show = !isExtra || vipMonExpanded;
        item.hidden = !show;
        if (show) visibleCount++;
      }
    });

    if (vipMonEmpty) {
      vipMonEmpty.hidden = !(qNorm !== '' && visibleCount === 0);
    }

    if (btnVipMonMore) {
      var moreCount = btnVipMonMore.getAttribute('data-more-count') || '0';
      btnVipMonMore.hidden = (qNorm !== '');
      btnVipMonMore.classList.toggle('is-expanded', vipMonExpanded);
      var moreText = btnVipMonMore.querySelector('.more-text');
      if (moreText) {
        moreText.textContent = vipMonExpanded ? 'Thu gọn danh sách' : 'Xem thêm +' + moreCount + ' môn khác';
      }
    }
  }

  function layCheDoLobbyHienTai() {
    var botCard = document.getElementById('modeCardBot');
    var pinCard = document.getElementById('modeCardPin');
    if (botCard && botCard.classList.contains('active')) return 'bot';
    if (pinCard && pinCard.classList.contains('active')) return 'pin';
    return 'pvp';
  }

  function chonMonHocSmooth(monId, monTen) {
    if (!monId) return;
    if (chonMon) chonMon.value = monId;
    if (vipMonTriggerText && monTen) {
      vipMonTriggerText.textContent = monTen;
      vipMonTriggerText.classList.remove('is-placeholder');
    }

    // Cập nhật trạng thái active trong dropdown môn
    if (vipMonList) {
      var allOpts = vipMonList.querySelectorAll('.vip-mon-option');
      allOpts.forEach(function (o) {
        var isThis = (o.getAttribute('data-id') === String(monId));
        o.classList.toggle('is-selected', isThis);
        o.setAttribute('aria-selected', isThis ? 'true' : 'false');
        var tag = o.querySelector('.vip-mon-opt-tag');
        if (isThis && !tag) {
          var newTag = document.createElement('span');
          newTag.className = 'vip-mon-opt-tag';
          newTag.textContent = '✓ Đang chọn';
          o.appendChild(newTag);
        } else if (!isThis && tag) {
          tag.remove();
        }
      });
    }

    // Cập nhật trạng thái active trên các nút chọn nhanh
    var qTags = document.querySelectorAll('.quick-mon-tag');
    qTags.forEach(function (tag) {
      tag.classList.toggle('is-active', tag.getAttribute('data-mon-id') === String(monId));
    });

    moHopChonMon(false);
    try { playPickSound(); } catch (err) {}

    var step2Container = document.getElementById('deckStep2Container');
    if (step2Container) {
      step2Container.classList.add('is-loading');
    }

    var targetUrl = window.location.pathname + '?mon=' + encodeURIComponent(monId);

    // Tải lại vùng bước 2 và CTA qua fetch không tải lại trang
    fetch(targetUrl, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function (res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.text();
    })
    .then(function (html) {
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');

      var newStep1Status = doc.getElementById('step1HeaderStatus');
      var curStep1Status = document.getElementById('step1HeaderStatus');
      if (curStep1Status) {
        if (newStep1Status && newStep1Status.innerHTML.trim() !== '') {
          curStep1Status.innerHTML = newStep1Status.innerHTML;
          curStep1Status.style.display = '';
        } else {
          curStep1Status.style.display = 'none';
        }
      }

      var newStep2Status = doc.getElementById('step2HeaderStatus');
      var curStep2Status = document.getElementById('step2HeaderStatus');
      if (curStep2Status) {
        if (newStep2Status && newStep2Status.innerHTML.trim() !== '') {
          curStep2Status.innerHTML = newStep2Status.innerHTML;
          curStep2Status.style.display = '';
        } else {
          curStep2Status.style.display = 'none';
        }
      }

      var newStep2Container = doc.getElementById('deckStep2Container');
      var curStep2Container = document.getElementById('deckStep2Container');
      if (newStep2Container && curStep2Container) {
        curStep2Container.innerHTML = newStep2Container.innerHTML;
      }

      var newCtaBlock = doc.getElementById('deckCtaBlock');
      var curCtaBlock = document.getElementById('deckCtaBlock');
      if (newCtaBlock && curCtaBlock) {
        curCtaBlock.innerHTML = newCtaBlock.innerHTML;
      }

      if (typeof ganSuKienExamQuizCards === 'function') {
        ganSuKienExamQuizCards();
      }

      btnSubmitQuickMatch = document.getElementById('btnSubmitQuickMatch');
      ctaBtnText = document.getElementById('ctaBtnText');
      ctaBtnIcon = document.getElementById('ctaBtnIcon');
      if (btnSubmitQuickMatch) {
        btnSubmitQuickMatch.addEventListener('click', function () {
          try { playLaunchQueueSound(); } catch (err) {}
        });
      }

      var currentMode = layCheDoLobbyHienTai();
      if (typeof setLobbyMode === 'function') {
        setLobbyMode(currentMode);
      }

      if (curStep2Container) {
        curStep2Container.classList.remove('is-loading');
      }

      try {
        window.history.pushState({ mon: monId }, '', targetUrl);
      } catch (e) {}
    })
    .catch(function (err) {
      console.warn('AJAX tải môn học mềm không thành công, tải lại trang:', err);
      if (step2Container) step2Container.classList.remove('is-loading');
      if (chonMon && chonMon.form) {
        chonMon.form.submit();
      }
    });
  }

  function moHopChonMon(mo) {
    if (!vipMonPicker || !vipMonDropdown || !vipMonTrigger) return;
    vipMonDropdown.hidden = !mo;
    vipMonPicker.classList.toggle('is-open', mo);
    var parentGroup = vipMonPicker.closest('.deck-form-group');
    if (parentGroup) parentGroup.classList.toggle('is-picker-open', mo);
    vipMonTrigger.setAttribute('aria-expanded', mo ? 'true' : 'false');
    if (mo) {
      vipMonExpanded = false;
      if (vipMonSearch) vipMonSearch.value = '';
      capNhatHienThiMon();
      if (vipMonSearch) {
        setTimeout(function () { vipMonSearch.focus(); }, 30);
      }
    }
  }

  if (vipMonPicker && vipMonTrigger && vipMonDropdown) {
    vipMonTrigger.addEventListener('click', function (e) {
      e.preventDefault();
      moHopChonMon(vipMonDropdown.hidden);
    });

    if (vipMonSearch) {
      vipMonSearch.addEventListener('input', capNhatHienThiMon);
      vipMonSearch.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
        }
      });
    }

    if (vipMonSearchClear) {
      vipMonSearchClear.addEventListener('click', function () {
        if (vipMonSearch) {
          vipMonSearch.value = '';
          capNhatHienThiMon();
          vipMonSearch.focus();
        }
      });
    }

    if (btnVipMonMore) {
      btnVipMonMore.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        vipMonExpanded = !vipMonExpanded;
        capNhatHienThiMon();
      });
    }

    if (vipMonList) {
      vipMonList.addEventListener('click', function (e) {
        var opt = e.target.closest('.vip-mon-option');
        if (!opt || !chonMon) return;
        var monId = opt.getAttribute('data-id') || '';
        var monTen = opt.getAttribute('data-ten') || opt.textContent;
        chonMonHocSmooth(monId, monTen);
      });
    }

    [btnDropdownProposeMon, btnEmptyProposeMon].forEach(function (btn) {
      if (!btn) return;
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var kw = vipMonSearch ? vipMonSearch.value.trim() : '';
        moHopChonMon(false);
        openProposeModal(kw);
      });
    });

    document.addEventListener('click', function (e) {
      if (!vipMonDropdown.hidden && !vipMonPicker.contains(e.target)) {
        moHopChonMon(false);
      }
    });

    vipMonPicker.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !vipMonDropdown.hidden) {
        e.preventDefault();
        moHopChonMon(false);
        vipMonTrigger.focus();
      }
    });
  } else if (chonMon && chonMon.tagName === 'SELECT') {
    var previousMonVal = chonMon.value;
    chonMon.addEventListener('change', function () {
      if (chonMon.value === '__propose__') {
        chonMon.value = previousMonVal;
        openProposeModal();
        return;
      }
      if (chonMon.value) {
        previousMonVal = chonMon.value;
        var monTen = (chonMon.options && chonMon.selectedIndex >= 0) ? chonMon.options[chonMon.selectedIndex].text : '';
        chonMonHocSmooth(chonMon.value, monTen);
      }
    });
  }

  // Nút chọn nhanh môn học
  var quickTags = document.querySelectorAll('.quick-mon-tag');
  quickTags.forEach(function (tag) {
    tag.addEventListener('click', function () {
      var monId = tag.getAttribute('data-mon-id');
      var monTen = tag.textContent.trim();
      if (monId) {
        chonMonHocSmooth(monId, monTen);
      }
    });
  });

  window.addEventListener('popstate', function () {
    var params = new URLSearchParams(window.location.search);
    var m = params.get('mon');
    if (m && chonMon && m !== chonMon.value) {
      window.location.reload();
    }
  });

  function playMatchFoundSound() {
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    [261.63, 329.63, 392.00, 523.25, 659.25].forEach(function(f, i) {
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = 'triangle';
      osc.frequency.setValueAtTime(f, now + i * 0.08);
      gain.gain.setValueAtTime(0.28, now + i * 0.08);
      gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.08 + 0.45);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(now + i * 0.08);
      osc.stop(now + i * 0.08 + 0.45);
    });
  }

  var btnChangeChamp = document.getElementById('btnChangeChamp');
  if (btnChangeChamp) {
    btnChangeChamp.addEventListener('click', function (e) {
      e.preventDefault();
      var target = document.getElementById('champSelectSection');
      if (target) {
        target.scrollIntoView({ behavior: 'smooth' });
      }
    });
  }

  var btnSubmitQuickMatch = document.getElementById('btnSubmitQuickMatch');
  if (btnSubmitQuickMatch) {
    btnSubmitQuickMatch.addEventListener('click', function () {
      try {
        playLaunchQueueSound();
      } catch (err) {}
    });
  }

  // Chọn chế độ chơi (PvP / Bot / PIN)
  var modeCardPvp = document.getElementById('modeCardPvp');
  var modeCardBot = document.getElementById('modeCardBot');
  var modeCardPin = document.getElementById('modeCardPin');
  var pinChallengePanel = document.getElementById('pinChallengePanel');
  var inputCheDoGhep = document.getElementById('inputCheDoGhep');
  var inputDauBot = document.getElementById('inputDauBot');
  var modeSelectedStatusText = document.getElementById('modeSelectedStatusText');
  var ctaBtnText = document.getElementById('ctaBtnText');
  var ctaBtnIcon = document.getElementById('ctaBtnIcon');

  function setLobbyMode(mode) {
    if (mode === 'pin') {
      if (modeCardPin) modeCardPin.classList.add('active');
      if (modeCardPvp) modeCardPvp.classList.remove('active');
      if (modeCardBot) modeCardBot.classList.remove('active');
      if (pinChallengePanel) pinChallengePanel.style.display = 'block';
      if (inputDauBot) inputDauBot.value = '';
      if (modeSelectedStatusText) {
        modeSelectedStatusText.textContent = '🔑 Thách Đấu PIN (Bạn Bè)';
      }
      if (btnSubmitQuickMatch) {
        btnSubmitQuickMatch.style.display = 'none';
      }
    } else if (mode === 'bot') {
      if (modeCardBot) modeCardBot.classList.add('active');
      if (modeCardPvp) modeCardPvp.classList.remove('active');
      if (modeCardPin) modeCardPin.classList.remove('active');
      if (pinChallengePanel) pinChallengePanel.style.display = 'none';
      if (inputDauBot) inputDauBot.value = '1';
      if (modeSelectedStatusText) {
        modeSelectedStatusText.textContent = '🤖 Đấu Với Máy';
      }
      if (btnSubmitQuickMatch) {
        btnSubmitQuickMatch.style.display = '';
        btnSubmitQuickMatch.classList.add('btn-mode-bot');
        btnSubmitQuickMatch.setAttribute('title', 'Vào thi đấu ngay lập tức với Đấu Thần Máy');
      }
      if (ctaBtnText) {
        ctaBtnText.textContent = 'VÀO ĐẤU VỚI MÁY NGAY →';
      }
      if (ctaBtnIcon) {
        ctaBtnIcon.innerHTML = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
      }
    } else {
      if (modeCardPvp) modeCardPvp.classList.add('active');
      if (modeCardBot) modeCardBot.classList.remove('active');
      if (modeCardPin) modeCardPin.classList.remove('active');
      if (pinChallengePanel) pinChallengePanel.style.display = 'none';
      if (inputDauBot) inputDauBot.value = '';
      if (modeSelectedStatusText) {
        modeSelectedStatusText.textContent = '⚔️ Đấu Hạng PvP';
      }
      if (btnSubmitQuickMatch) {
        btnSubmitQuickMatch.style.display = '';
        btnSubmitQuickMatch.classList.remove('btn-mode-bot');
        btnSubmitQuickMatch.setAttribute('title', 'Bắt đầu xếp hàng tìm kiếm đối thủ người thật');
      }
      if (ctaBtnText) {
        ctaBtnText.textContent = 'BẮT ĐẦU TÌM ĐỐI THỦ (PVP) →';
      }
      if (ctaBtnIcon) {
        ctaBtnIcon.innerHTML = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none"><path d="M14.5 17.5L3 6V3h3l11.5 11.5M13 19l2 2 4-4-2-2" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.5 6.5L18 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M16 3h5v5l-4 4-5-5 4-4z" fill="currentColor"/></svg>';
      }
    }
  }

  if (modeCardPvp) {
    modeCardPvp.addEventListener('click', function () {
      setLobbyMode('pvp');
      playPickSound();
    });
    modeCardPvp.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        setLobbyMode('pvp');
        playPickSound();
      }
    });
  }

  if (modeCardBot) {
    modeCardBot.addEventListener('click', function () {
      setLobbyMode('bot');
      playPickSound();
    });
    modeCardBot.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        setLobbyMode('bot');
        playPickSound();
      }
    });
  }

  if (modeCardPin) {
    modeCardPin.addEventListener('click', function () {
      setLobbyMode('pin');
      playPickSound();
    });
    modeCardPin.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        setLobbyMode('pin');
        playPickSound();
      }
    });
  }

  // Phòng thách đấu mã PIN
  var currentRoomPin = null;
  var pinPollInterval = null;
  var pinCountdownInterval = null;
  var pinRemainSec = 0;
  var lastPreviewPin = '';

  var btnPinTabCreate = document.getElementById('btnPinTabCreate');
  var btnPinTabJoin = document.getElementById('btnPinTabJoin');
  var pinTabPaneCreate = document.getElementById('pinTabPaneCreate');
  var pinTabPaneJoin = document.getElementById('pinTabPaneJoin');
  var btnActionCreateRoom = document.getElementById('btnActionCreateRoom');
  var btnRefreshPinRoom = document.getElementById('btnRefreshPinRoom');
  var pinCreateInitial = document.getElementById('pinCreateInitial');
  var pinCreateActive = document.getElementById('pinCreateActive');
  var pinCreateErrorNotice = document.getElementById('pinCreateErrorNotice');
  var pinActiveMatchInfo = document.getElementById('pinActiveMatchInfo');
  var pinCountdownTimer = document.getElementById('pinCountdownTimer');
  var displayPinCode = document.getElementById('displayPinCode');
  var pinWaitMsg = document.getElementById('pinWaitMsg');
  var btnCopyPinCode = document.getElementById('btnCopyPinCode');
  var btnCopyPinLink = document.getElementById('btnCopyPinLink');
  var pinQrCanvas = document.getElementById('pinQrCanvas');
  var btnDownloadPinQr = document.getElementById('btnDownloadPinQr');
  var currentQrUrl = '';
  var btnCancelPinRoom = document.getElementById('btnCancelPinRoom');
  var inputPinCode = document.getElementById('inputPinCode');
  var btnActionJoinRoom = document.getElementById('btnActionJoinRoom');
  var pinRoomPreviewCard = document.getElementById('pinRoomPreviewCard');
  var pinJoinErrorNotice = document.getElementById('pinJoinErrorNotice');

  function escPinHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function extractSixDigitPin(val) {
    var raw = String(val || '').trim();
    var m = raw.match(/(\d{6})/);
    if (m) return m[1];
    return raw.replace(/\D/g, '').slice(0, 6);
  }

  function formatMmSs(sec) {
    sec = Math.max(0, parseInt(sec, 10) || 0);
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
  }

  function stopPinTimers() {
    if (pinPollInterval) {
      clearInterval(pinPollInterval);
      pinPollInterval = null;
    }
    if (pinCountdownInterval) {
      clearInterval(pinCountdownInterval);
      pinCountdownInterval = null;
    }
  }

  function kichHoatPhongDangMo(pin, tenMon, tenKT, conLaiGiay) {
    currentRoomPin = pin;
    pinRemainSec = Math.max(1, parseInt(conLaiGiay, 10) || 600);

    if (pinCreateErrorNotice) pinCreateErrorNotice.style.display = 'none';
    if (pinCreateInitial) pinCreateInitial.style.display = 'none';
    if (pinCreateActive) pinCreateActive.style.display = 'block';
    if (displayPinCode) displayPinCode.textContent = pin;
    if (pinQrCanvas && window.QrSvg) {
      var qrBase = pinCreateActive ? pinCreateActive.getAttribute('data-qr-base-url') : '';
      currentQrUrl = (qrBase ? (qrBase.replace(/\/+$/, '') + '/client/timtran.php') : window.location.href.split('?')[0])
        + '?phong=' + encodeURIComponent(pin);
      try {
        pinQrCanvas.innerHTML = window.QrSvg.toSvg(currentQrUrl, 148);
      } catch (err) {
        pinQrCanvas.innerHTML = '';
      }
    }
    if (pinActiveMatchInfo) {
      pinActiveMatchInfo.textContent = '📚 ' + (tenMon || 'Phòng đấu riêng') + (tenKT ? ' • ' + tenKT : '');
    }
    if (pinWaitMsg) {
      pinWaitMsg.textContent = 'Đang chờ bạn bè kết nối vào phòng...';
    }
    if (pinCountdownTimer) {
      pinCountdownTimer.textContent = '⏱ ' + formatMmSs(pinRemainSec);
    }

    stopPinTimers();

    // Đếm ngược mỗi giây trên giao diện
    pinCountdownInterval = setInterval(function () {
      pinRemainSec--;
      if (pinCountdownTimer) {
        pinCountdownTimer.textContent = '⏱ ' + formatMmSs(pinRemainSec);
      }
      if (pinRemainSec <= 0) {
        stopPinTimers();
        currentRoomPin = null;
        currentQrUrl = '';
        if (pinQrCanvas) pinQrCanvas.innerHTML = '';
        if (pinCreateActive) pinCreateActive.style.display = 'none';
        if (pinCreateInitial) pinCreateInitial.style.display = 'block';
        if (pinCreateErrorNotice) {
          pinCreateErrorNotice.textContent = 'Mã PIN đã hết hạn sau 10 phút. Vui lòng khởi tạo mã mới!';
          pinCreateErrorNotice.style.display = 'block';
        }
      }
    }, 1000);

    // Quét định kỳ 1.5s xem đối thủ đã vào phòng chưa
    pinPollInterval = setInterval(function () {
      if (!currentRoomPin) return;
      fetch('timtran.php?ajax_thachdau_kiemtra=1&pin=' + encodeURIComponent(currentRoomPin))
        .then(function (r) { return r.json(); })
        .then(function (kq) {
          if (kq.hetHan || kq.tonTai === false) {
            stopPinTimers();
            currentRoomPin = null;
            if (pinCreateActive) pinCreateActive.style.display = 'none';
            if (pinCreateInitial) pinCreateInitial.style.display = 'block';
            if (pinCreateErrorNotice && kq.hetHan) {
              pinCreateErrorNotice.textContent = 'Mã PIN đã hết hạn. Vui lòng tạo phòng mới!';
              pinCreateErrorNotice.style.display = 'block';
            }
            return;
          }
          if ((kq.coTran || kq.daGhep) && kq.phongUrl) {
            stopPinTimers();
            if (pinWaitMsg) {
              pinWaitMsg.textContent = '🔥 ' + (kq.tenKhach || 'Đối thủ') + ' đã nhận kèo! Đang vào đấu trường...';
            }
            try { playLaunchQueueSound(); } catch (err) {}
            setTimeout(function () {
              window.location.href = kq.phongUrl;
            }, 420);
          }
        })
        .catch(function () {});
    }, 1500);
  }

  function thucHienTaoPhong(btnTrigger, defaultLabel) {
    var selMon = document.getElementById('mon');
    var maMon = selMon ? parseInt(selMon.value, 10) : 0;
    var selKt = document.querySelector('input[name="loaikt"]:checked');
    var maKt = selKt ? parseInt(selKt.value, 10) : 0;

    if (!maMon) {
      if (pinCreateErrorNotice) {
        pinCreateErrorNotice.textContent = '⚠️ Vui lòng chọn Môn học ở Bước 01 trước khi tạo phòng PIN!';
        pinCreateErrorNotice.style.display = 'block';
      }
      if (vipMonTrigger) {
        vipMonTrigger.scrollIntoView({ behavior: 'smooth', block: 'center' });
        moHopChonMon(true);
      } else if (selMon) {
        selMon.focus();
        selMon.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      return;
    }

    if (!maKt) {
      if (pinCreateErrorNotice) {
        pinCreateErrorNotice.textContent = '⚠️ Vui lòng chọn Hạng mục kỳ thi đủ câu hỏi ở Bước 02!';
        pinCreateErrorNotice.style.display = 'block';
      }
      return;
    }

    if (pinCreateErrorNotice) pinCreateErrorNotice.style.display = 'none';
    if (btnTrigger) {
      btnTrigger.disabled = true;
      btnTrigger.textContent = 'Đang khởi tạo...';
    }

    var fd = taoFormDataCsrf({ mon: maMon, loaikt: maKt });

    fetch('timtran.php?ajax_thachdau_tao=1', {
      method: 'POST',
      credentials: 'same-origin',
      body: fd
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (btnTrigger) {
          btnTrigger.disabled = false;
          btnTrigger.textContent = defaultLabel;
        }
        var pinCode = res.pin || res.maPin;
        if (res.ok && pinCode) {
          kichHoatPhongDangMo(pinCode, res.tenMon, res.tenLoaiKT, res.conLaiGiay);
        } else if (pinCreateErrorNotice) {
          pinCreateErrorNotice.textContent = res.loi || 'Không thể tạo phòng thách đấu. Vui lòng thử lại!';
          pinCreateErrorNotice.style.display = 'block';
        }
      })
      .catch(function () {
        if (btnTrigger) {
          btnTrigger.disabled = false;
          btnTrigger.textContent = defaultLabel;
        }
        if (pinCreateErrorNotice) {
          pinCreateErrorNotice.textContent = 'Lỗi kết nối khi khởi tạo phòng.';
          pinCreateErrorNotice.style.display = 'block';
        }
      });
  }

  function moTabPin(tab) {
    if (tab === 'join') {
      if (btnPinTabJoin) btnPinTabJoin.classList.add('active');
      if (btnPinTabCreate) btnPinTabCreate.classList.remove('active');
      if (pinTabPaneJoin) pinTabPaneJoin.style.display = 'block';
      if (pinTabPaneCreate) pinTabPaneCreate.style.display = 'none';
      if (inputPinCode) inputPinCode.focus();
    } else {
      if (btnPinTabCreate) btnPinTabCreate.classList.add('active');
      if (btnPinTabJoin) btnPinTabJoin.classList.remove('active');
      if (pinTabPaneCreate) pinTabPaneCreate.style.display = 'block';
      if (pinTabPaneJoin) pinTabPaneJoin.style.display = 'none';
    }
  }

  if (btnPinTabCreate && btnPinTabJoin) {
    btnPinTabCreate.addEventListener('click', function () { moTabPin('create'); });
    btnPinTabJoin.addEventListener('click', function () { moTabPin('join'); });
  }

  if (btnActionCreateRoom) {
    btnActionCreateRoom.addEventListener('click', function () {
      thucHienTaoPhong(btnActionCreateRoom, '⚡ KHỞI TẠO PHÒNG NGAY');
    });
  }

  if (btnRefreshPinRoom) {
    btnRefreshPinRoom.addEventListener('click', function () {
      thucHienTaoPhong(btnRefreshPinRoom, '🔄 Đổi mã');
    });
  }

  // Sao chép mã PIN
  if (btnCopyPinCode) {
    btnCopyPinCode.addEventListener('click', function () {
      if (!currentRoomPin) return;
      navigator.clipboard.writeText(currentRoomPin).then(function () {
        btnCopyPinCode.textContent = '✓ Đã chép!';
        setTimeout(function () { btnCopyPinCode.textContent = '📋 Sao chép PIN'; }, 2000);
      });
    });
  }

  // Sao chép Link mời trực tiếp
  if (btnCopyPinLink) {
    btnCopyPinLink.addEventListener('click', function () {
      if (!currentRoomPin) return;
      var link = window.location.origin + window.location.pathname + '?phong=' + encodeURIComponent(currentRoomPin);
      navigator.clipboard.writeText(link).then(function () {
        btnCopyPinLink.textContent = '✓ Đã chép Link!';
        setTimeout(function () { btnCopyPinLink.textContent = '🔗 Sao chép Link'; }, 2000);
      });
    });
  }

  // Hủy phòng thách đấu
  if (btnDownloadPinQr) {
    btnDownloadPinQr.addEventListener('click', function () {
      if (!currentQrUrl || !window.QrSvg) return;
      window.QrSvg.downloadPng(currentQrUrl, 'quizup-pin-' + (currentRoomPin || 'qr') + '.png', 360);
    });
  }

  if (btnCancelPinRoom) {
    btnCancelPinRoom.addEventListener('click', function () {
      if (!currentRoomPin) return;
      var fd = taoFormDataCsrf({ pin: currentRoomPin });
      fetch('timtran.php?ajax_thachdau_huy=1', { method: 'POST', credentials: 'same-origin', body: fd }).catch(function () {});

      stopPinTimers();
      currentRoomPin = null;
      currentQrUrl = '';
      if (pinQrCanvas) pinQrCanvas.innerHTML = '';
      if (pinCreateActive) pinCreateActive.style.display = 'none';
      if (pinCreateInitial) pinCreateInitial.style.display = 'block';
    });
  }

  // Mời bạn bè trực tiếp 1 chạm
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-invite-friend-id]') : null;
    if (!btn) return;
    if (!currentRoomPin) return;

    var banId = btn.getAttribute('data-invite-friend-id');
    if (!banId || btn.disabled) return;

    btn.disabled = true;
    var oldTxt = btn.textContent;
    btn.textContent = 'Đang gửi...';

    var fd = taoFormDataCsrf({ pin: currentRoomPin, ban_id: banId });

    fetch('timtran.php?ajax_thachdau_moiban=1', { method: 'POST', credentials: 'same-origin', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          btn.textContent = '✓ Đã mời!';
          btn.classList.add('is-invited');
          if (window.CosmicUI && window.CosmicUI.toast) {
            window.CosmicUI.toast(res.msg || 'Đã gửi lời mời thách đấu!', 'thanhcong');
          }
          setTimeout(function () {
            btn.disabled = false;
            btn.textContent = oldTxt;
            btn.classList.remove('is-invited');
          }, 4000);
        } else {
          btn.disabled = false;
          btn.textContent = oldTxt;
          if (window.CosmicUI && window.CosmicUI.toast) {
            window.CosmicUI.toast(res.loi || 'Không gửi được lời mời.', 'loi');
          }
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = oldTxt;
      });
  });

  // Xem trước thông tin phòng khi đủ 6 số PIN
  function taiXemTruocPhong(pin6) {
    if (!pinRoomPreviewCard) return;
    if (pin6.length !== 6) {
      lastPreviewPin = '';
      pinRoomPreviewCard.style.display = 'none';
      pinRoomPreviewCard.innerHTML = '';
      if (btnActionJoinRoom) btnActionJoinRoom.disabled = false;
      return;
    }
    if (lastPreviewPin === pin6) return;
    lastPreviewPin = pin6;

    if (pinJoinErrorNotice) pinJoinErrorNotice.style.display = 'none';
    pinRoomPreviewCard.style.display = 'flex';
    pinRoomPreviewCard.innerHTML = '<div class="pin-preview-loading">🔍 Đang kiểm tra thông tin phòng #' + escPinHtml(pin6) + '...</div>';

    fetch('timtran.php?ajax_thachdau_xem=1&pin=' + encodeURIComponent(pin6))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (lastPreviewPin !== pin6) return;
        if (!res.ok || !res.phong) {
          pinRoomPreviewCard.style.display = 'none';
          pinRoomPreviewCard.innerHTML = '';
          if (pinJoinErrorNotice) {
            pinJoinErrorNotice.textContent = res.loi || 'Không tìm thấy phòng hợp lệ hoặc mã PIN đã hết hạn.';
            pinJoinErrorNotice.style.display = 'block';
          }
          return;
        }

        var p = res.phong;
        var avHtml = p.AnhChuPhongUrl
          ? '<img src="' + escPinHtml(p.AnhChuPhongUrl) + '" alt="" class="pin-prev-av">'
          : '<span class="pin-prev-av pin-prev-av-txt">' + escPinHtml((p.TenChuPhong || 'U').charAt(0).toUpperCase()) + '</span>';

        var ownerNote = res.laChuPhong
          ? '<div class="pin-prev-self-warn">👑 Đây là phòng do chính bạn tạo — hãy gửi mã cho bạn bè!</div>'
          : '';

        pinRoomPreviewCard.innerHTML =
          '<div class="pin-prev-left">' + avHtml + '</div>' +
          '<div class="pin-prev-body">' +
            '<div class="pin-prev-host"><span>' + escPinHtml(p.TenChuPhong) + '</span>' +
              '<span class="pin-prev-elo">⚡ Elo ' + escPinHtml(p.EloChuPhong) + '</span></div>' +
            '<div class="pin-prev-match">📚 <strong>' + escPinHtml(p.TenMon) + '</strong> &middot; ' + escPinHtml(p.TenLoaiKT) + '</div>' +
            '<div class="pin-prev-meta">⚖️ ' + escPinHtml(p.SoCau) + ' câu &middot; ' + escPinHtml(p.ThoiGianCau) + 's/câu &middot; Còn ' + escPinHtml(formatMmSs(p.ConLaiGiay)) + '</div>' +
            ownerNote +
          '</div>';
        if (btnActionJoinRoom) {
          btnActionJoinRoom.disabled = !!res.laChuPhong;
        }
      })
      .catch(function () {
        pinRoomPreviewCard.style.display = 'none';
      });
  }

  if (inputPinCode) {
    inputPinCode.addEventListener('input', function () {
      var clean = extractSixDigitPin(inputPinCode.value);
      if (inputPinCode.value !== clean) {
        inputPinCode.value = clean;
      }
      if (pinJoinErrorNotice) pinJoinErrorNotice.style.display = 'none';
      taiXemTruocPhong(clean);
    });
    inputPinCode.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && btnActionJoinRoom && !btnActionJoinRoom.disabled) {
        e.preventDefault();
        btnActionJoinRoom.click();
      }
    });
  }

  // Vào phòng bằng mã PIN
  if (btnActionJoinRoom && inputPinCode) {
    btnActionJoinRoom.addEventListener('click', function () {
      var pinVal = extractSixDigitPin(inputPinCode.value);
      inputPinCode.value = pinVal;
      if (pinVal.length !== 6) {
        if (pinJoinErrorNotice) {
          pinJoinErrorNotice.textContent = 'Vui lòng nhập đủ mã PIN gồm 6 chữ số!';
          pinJoinErrorNotice.style.display = 'block';
        }
        inputPinCode.focus();
        return;
      }

      btnActionJoinRoom.disabled = true;
      btnActionJoinRoom.textContent = 'Đang kết nối...';
      if (pinJoinErrorNotice) pinJoinErrorNotice.style.display = 'none';

      var fd = taoFormDataCsrf({ pin: pinVal });

      fetch('timtran.php?ajax_thachdau_vao=1', { method: 'POST', credentials: 'same-origin', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.yeuCauLogin && res.redirect) {
            window.location.href = res.redirect;
            return;
          }
          btnActionJoinRoom.disabled = false;
          btnActionJoinRoom.textContent = 'CHẤP NHẬN THÁCH ĐẤU ⚔️';
          if (res.ok && res.phongUrl) {
            try { playLaunchQueueSound(); } catch (err) {}
            window.location.href = res.phongUrl;
          } else {
            if (pinJoinErrorNotice) {
              pinJoinErrorNotice.textContent = res.loi || 'Mã PIN không đúng hoặc phòng đã bắt đầu!';
              pinJoinErrorNotice.style.display = 'block';
            }
          }
        })
        .catch(function () {
          btnActionJoinRoom.disabled = false;
          btnActionJoinRoom.textContent = 'CHẤP NHẬN THÁCH ĐẤU ⚔️';
          if (pinJoinErrorNotice) {
            pinJoinErrorNotice.textContent = 'Lỗi kết nối khi vào phòng.';
            pinJoinErrorNotice.style.display = 'block';
          }
        });
    });
  }

  // Tự kích hoạt chế độ PIN theo URL hoặc khôi phục phòng đang mở khi tải lại trang
  (function () {
    var urlParams = new URLSearchParams(window.location.search);
    var pinParam = extractSixDigitPin(urlParams.get('phong') || '');
    var cheDoParam = urlParams.get('che_do');
    var moiBanParam = urlParams.get('moi_ban');

    var activePin = pinChallengePanel ? (pinChallengePanel.getAttribute('data-active-pin') || '') : '';
    var activeMonTen = pinChallengePanel ? (pinChallengePanel.getAttribute('data-active-mon-ten') || '') : '';
    var activeKtTen = pinChallengePanel ? (pinChallengePanel.getAttribute('data-active-kt-ten') || '') : '';
    var activeRemain = pinChallengePanel ? parseInt(pinChallengePanel.getAttribute('data-active-remain') || '0', 10) : 0;

    if (pinParam && inputPinCode) {
      setLobbyMode('pin');
      moTabPin('join');
      inputPinCode.value = pinParam;
      taiXemTruocPhong(pinParam);
      if (pinChallengePanel) {
        pinChallengePanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    } else if (activePin && activeRemain > 0) {
      setLobbyMode('pin');
      moTabPin('create');
      kichHoatPhongDangMo(activePin, activeMonTen, activeKtTen, activeRemain);
    } else if (cheDoParam === 'pin' || moiBanParam) {
      setLobbyMode('pin');
      moTabPin('create');
    }
  })();

  // Hàng chờ tìm trận và đồng hồ đếm
  var radarCard = document.getElementById('radarCard');
  var dachoClock = document.getElementById('dachoClock');
  var dachoRawInput = document.getElementById('dachoRaw');
  var logLine2 = document.getElementById('logLine2');
  var matchFoundOverlay = document.getElementById('matchFoundOverlay');
  var pvpTimeoutOverlay = document.getElementById('pvpTimeoutOverlay');
  var radarTimerFill = document.getElementById('radarTimerFill');
  var btnRadarModeToggle = document.getElementById('btnRadarModeToggle');
  var modeLiveIcon = document.getElementById('modeLiveIcon');
  var modeLiveName = document.getElementById('modeLiveName');
  var logModeText = document.getElementById('logModeText');
  var btnPvpRetry = document.getElementById('btnPvpRetry');

  if (radarCard && dachoClock) {
    var ajaxUrl = radarCard.getAttribute('data-ajax-url');
    var toggleBotUrl = radarCard.getAttribute('data-toggle-bot-url');
    var resetTimerUrl = radarCard.getAttribute('data-reset-timer-url');
    var phongUrl = radarCard.getAttribute('data-phong-url');
    var choToiDaSec = parseInt(radarCard.getAttribute('data-cho-toi-da') || 60, 10) || 60;
    var nguongEloVal = parseInt(radarCard.getAttribute('data-nguong-elo') || 100, 10) || 100;
    var choPhepBot = (radarCard.getAttribute('data-cho-phep-bot') === '1');
    var daChoSec = parseInt(dachoRawInput ? dachoRawInput.value : 0, 10) || 0;
    var matchFound = false;
    var isPvpTimeoutPaused = false;

    function formatTime(s) {
      var m = Math.floor(s / 60);
      var sec = s % 60;
      return (m < 10 ? '0' : '') + m + ':' + (sec < 10 ? '0' : '') + sec;
    }

    // Đồng bộ cấu hình giới hạn chờ từ Admin
    function syncConfigUI() {
      var radarMaxLimit = document.getElementById('radarMaxLimit');
      if (radarMaxLimit) {
        radarMaxLimit.textContent = '/ ' + formatTime(choToiDaSec);
      }
      var radarMaxBadge = document.getElementById('radarMaxBadge');
      if (radarMaxBadge) {
        radarMaxBadge.textContent = 'GIỚI HẠN: ' + choToiDaSec + ' GIÂY';
      }
      var pvpTimeoutTitle = document.querySelector('.pvp-timeout-title');
      if (pvpTimeoutTitle) {
        pvpTimeoutTitle.textContent = 'HẾT ' + choToiDaSec + ' GIÂY TÌM KIẾM NGƯỜI THẬT';
      }
      var btnPvpRetryText = document.querySelector('#btnPvpRetry strong');
      if (btnPvpRetryText) {
        btnPvpRetryText.textContent = 'TÌM TIẾP ' + choToiDaSec + ' GIÂY NỮA';
      }
      if (choPhepBot) {
        if (modeLiveName) modeLiveName.textContent = 'Tự ghép Máy sau ' + choToiDaSec + 's';
        if (logModeText) logModeText.textContent = 'Tự động ghép Đấu Thần Máy nếu sau ' + choToiDaSec + 's không có người thật';
      }
      updateProgressBar();
    }

    syncConfigUI();

    function updateProgressBar() {
      if (radarTimerFill) {
        var pct = Math.min(100, Math.round((daChoSec / choToiDaSec) * 100));
        radarTimerFill.style.width = pct + '%';
        if (pct >= 80) {
          radarTimerFill.classList.add('urgent');
        } else {
          radarTimerFill.classList.remove('urgent');
        }
      }
    }

    // Đồng hồ đếm từng giây trên giao diện
    dachoClock.textContent = formatTime(daChoSec);
    updateProgressBar();

    var timerInterval = setInterval(function () {
      if (matchFound || isPvpTimeoutPaused) return;
      daChoSec++;
      dachoClock.textContent = formatTime(daChoSec);
      updateProgressBar();

      // Mở rộng bán kính Elo theo thời gian chờ
      if (logLine2) {
        var radius = nguongEloVal * (1 + Math.floor(daChoSec / 10));
        if (daChoSec < choToiDaSec - 4) {
          if (daChoSec <= 6) {
            logLine2.innerHTML = '<span class="log-bullet pulse"></span> Đang quét đối thủ trong bán kính Elo ±' + radius + '...';
          } else if (daChoSec <= 15) {
            logLine2.innerHTML = '<span class="log-bullet pulse"></span> Mở rộng bán kính tìm kiếm Elo ±' + radius + '...';
          } else {
            logLine2.innerHTML = '<span class="log-bullet pulse"></span> Tăng tốc rà quét toàn máy chủ (Elo ±' + radius + ')...';
          }
        } else {
          logLine2.innerHTML = '<span class="log-bullet pulse" style="background:#F59E0B;"></span> Sắp chạm mốc ' + choToiDaSec + ' giây...';
        }
      }

      // Check client-side timeout for PvP mode
      if (!choPhepBot && daChoSec >= choToiDaSec) {
        triggerPvpTimeout();
      }
    }, 1000);

    function triggerPvpTimeout() {
      if (isPvpTimeoutPaused || matchFound) return;
      isPvpTimeoutPaused = true;
      if (pvpTimeoutOverlay) {
        pvpTimeoutOverlay.style.display = 'flex';
      }
      if (logLine2) {
        logLine2.innerHTML = '<span class="log-bullet" style="background:#F59E0B;box-shadow:0 0 10px #F59E0B;"></span> <strong>Đã hết ' + choToiDaSec + 's tìm người. Vui lòng chọn hướng xử lý bên trên!</strong>';
      }
    }

    // Polling trạng thái tìm trận mỗi 1.2s
    var isPolling = false;
    function pollQueue() {
      if (matchFound || isPolling || isPvpTimeoutPaused) return;
      isPolling = true;

      fetch(ajaxUrl, { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          isPolling = false;
          if (data.choToiDa) {
            var newChoToiDa = parseInt(data.choToiDa, 10);
            if (newChoToiDa && newChoToiDa !== choToiDaSec) {
              choToiDaSec = newChoToiDa;
              syncConfigUI();
            }
          }
          if (data.nguongElo) {
            nguongEloVal = parseInt(data.nguongElo, 10) || nguongEloVal;
          }
          if (data.coTran && data.maTran) {
            matchFound = true;
            clearInterval(timerInterval);
            clearInterval(pollInterval);

            if (logLine2) {
              logLine2.innerHTML = '<span class="log-bullet" style="background:#10B981;box-shadow:0 0 10px #10B981;"></span> <strong>ĐÃ TÌM THẤY ĐỐI THỦ! Vui lòng xác nhận thi đấu...</strong>';
            }

            if (window.triggerEsportsMatchFound) {
              window.triggerEsportsMatchFound(data);
            } else {
              setTimeout(function () {
                window.location.href = data.phongUrl || (phongUrl + data.maTran);
              }, 1200);
            }
          } else if (data.pvpTimeout) {
            // PvP timeout expired without bot
            triggerPvpTimeout();
          } else if (!data.dangCho) {
            // Cancelled or removed
            window.location.reload();
          }
        })
        .catch(function () {
          isPolling = false;
        });
    }

    var pollInterval = setInterval(pollQueue, 1200);

    // Chuyển chế độ PvP/Bot ngay trên màn hình chờ
    if (btnRadarModeToggle && toggleBotUrl) {
      btnRadarModeToggle.addEventListener('click', function () {
        playPickSound();
        fetch(toggleBotUrl, { method: 'POST', credentials: 'same-origin', body: taoFormDataCsrf() })
          .then(function (res) { return res.json(); })
          .then(function (resData) {
            if (resData.ok) {
              choPhepBot = resData.choPhepBot;
              radarCard.setAttribute('data-cho-phep-bot', choPhepBot ? '1' : '0');
              if (choPhepBot) {
                btnRadarModeToggle.classList.remove('is-pvp');
                btnRadarModeToggle.classList.add('is-bot');
                if (modeLiveIcon) modeLiveIcon.textContent = '🤖';
                if (modeLiveName) modeLiveName.textContent = 'Tự ghép Máy sau ' + choToiDaSec + 's';
                if (logModeText) logModeText.textContent = 'Tự động ghép Đấu Thần Máy nếu sau ' + choToiDaSec + 's không có người thật';
              } else {
                btnRadarModeToggle.classList.remove('is-bot');
                btnRadarModeToggle.classList.add('is-pvp');
                if (modeLiveIcon) modeLiveIcon.textContent = '⚔️';
                if (modeLiveName) modeLiveName.textContent = 'Chỉ đấu Người thật (PvP)';
                if (logModeText) logModeText.textContent = 'Chế độ PvP: Chỉ tìm người chơi thật, không ghép Máy';
              }
            }
          })
          .catch(function () {});
      });
    }

    // Gia hạn tìm kiếm PvP
    if (btnPvpRetry && resetTimerUrl) {
      btnPvpRetry.addEventListener('click', function () {
        playPickSound();
        btnPvpRetry.disabled = true;
        fetch(resetTimerUrl, { method: 'POST', credentials: 'same-origin', body: taoFormDataCsrf() })
          .then(function (res) { return res.json(); })
          .then(function (resData) {
            btnPvpRetry.disabled = false;
            if (resData.ok) {
              daChoSec = 0;
              dachoClock.textContent = '00:00';
              updateProgressBar();
              if (pvpTimeoutOverlay) {
                pvpTimeoutOverlay.style.display = 'none';
              }
              isPvpTimeoutPaused = false;
              if (logLine2) {
                logLine2.innerHTML = '<span class="log-bullet pulse"></span> Đã gia hạn hàng chờ ' + choToiDaSec + ' giây! Đang tiếp tục quét...';
              }
            }
          })
          .catch(function () {
            btnPvpRetry.disabled = false;
          });
      });
    }
  }

  // Lọc phe phái tướng
  var factionBtns = document.querySelectorAll('.btn-faction-filter');
  var champCardsList = document.querySelectorAll('.champ-card');
  if (factionBtns.length > 0) {
    factionBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        playPickSound();
        factionBtns.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        var filter = btn.getAttribute('data-filter');
        champCardsList.forEach(function (card) {
          var cardFaction = card.getAttribute('data-faction');
          if (filter === 'all' || cardFaction === filter) {
            card.style.display = '';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });
  }

  // Xoay vòng phụ kiện zombie
  var pvzZombieHeadgears = [
    // 1. Conehead Zombie (Nón chóp giao thông cam)
    '<polygon points="50,-8 34,16 66,16" fill="#F97316" stroke="#C2410C" stroke-width="2"/><ellipse cx="50" cy="16" rx="18" ry="4" fill="#EA580C"/><rect x="42" y="4" width="16" height="3" fill="#FFF" opacity="0.85"/>',
    // 2. Buckethead Zombie (Xô sắt xám bóng)
    '<path d="M34,-4 L66,-4 L63,18 L37,18 Z" fill="#94A3B8" stroke="#475569" stroke-width="2"/><ellipse cx="50" cy="-4" rx="16" ry="4" fill="#CBD5E1"/><path d="M32,8 Q50,22 68,8" stroke="#64748B" stroke-width="2" fill="none"/>',
    // 3. Flag Zombie (Cờ não đỏ)
    '<g transform="translate(68, -25)"><line x1="0" y1="0" x2="0" y2="80" stroke="#78350F" stroke-width="3"/><polygon points="0,0 28,10 0,20" fill="#EF4444"/><circle cx="12" cy="10" r="5" fill="#F472B6"/><path d="M10,8 Q12,12 14,8" stroke="#DB2777" stroke-width="1.5" fill="none"/></g>',
    // 4. Classic Walker (Zombie thường)
    '<path d="M46,14 Q44,6 42,10 M54,12 Q56,4 58,8" stroke="#000" stroke-width="2"/>'
  ];

  var pvzHeadgearSlots = document.querySelectorAll('.pvz-headgear-slot');
  if (pvzHeadgearSlots.length > 0) {
    var currentZIdx = 0;
    setInterval(function () {
      currentZIdx = (currentZIdx + 1) % pvzZombieHeadgears.length;
      var newGear = pvzZombieHeadgears[currentZIdx];
      pvzHeadgearSlots.forEach(function (slot) {
        slot.innerHTML = newGear;
      });
    }, 4000);
  }

  document.addEventListener('click', function unlock() {
    getAudioCtx();
    document.removeEventListener('click', unlock);
  }, { once: true });

  // Modal cẩm nang luật đấu
  var rulebookModal = document.getElementById('cyberRulebookModal');
  var btnOpenRulebook = document.getElementById('btnOpenRulebook');
  var btnRibbonRulebook = document.getElementById('btnRibbonRulebook');
  var btnOpenRulebookSub = document.getElementById('btnOpenRulebookSub');
  var btnCloseRulebookModal = document.getElementById('btnCloseRulebookModal');
  var rulebookModalBackdrop = document.getElementById('rulebookModalBackdrop');
  var btnRulebookUnderstood = document.getElementById('btnRulebookUnderstood');

  window.openRulebookModal = function () {
    if (!rulebookModal) return;
    rulebookModal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
  };

  window.closeRulebookModal = function () {
    if (!rulebookModal) return;
    rulebookModal.style.display = 'none';
    document.body.style.overflow = '';
  };

  if (btnOpenRulebook) {
    btnOpenRulebook.addEventListener('click', function (e) {
      e.preventDefault();
      window.openRulebookModal();
    });
  }

  if (btnRibbonRulebook) {
    btnRibbonRulebook.addEventListener('click', function (e) {
      e.preventDefault();
      window.openRulebookModal();
    });
  }

  if (btnOpenRulebookSub) {
    btnOpenRulebookSub.addEventListener('click', function (e) {
      e.preventDefault();
      window.openRulebookModal();
    });
  }

  if (btnCloseRulebookModal) {
    btnCloseRulebookModal.addEventListener('click', window.closeRulebookModal);
  }

  if (rulebookModalBackdrop) {
    rulebookModalBackdrop.addEventListener('click', window.closeRulebookModal);
  }

  if (btnRulebookUnderstood) {
    btnRulebookUnderstood.addEventListener('click', function () {
      window.closeRulebookModal();
      var ctaBtn = document.getElementById('btnSubmitQuickMatch');
      if (ctaBtn && !ctaBtn.disabled) {
        ctaBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && rulebookModal && rulebookModal.style.display !== 'none') {
      window.closeRulebookModal();
    }
  });

  // Chuyển 3 Tab trong Cẩm nang
  var ruleTabBtns = document.querySelectorAll('.rulebook-tab-btn');
  var ruleTabPanes = document.querySelectorAll('.rulebook-tab-pane');
  ruleTabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-tab');
      ruleTabBtns.forEach(function (b) {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
      });
      ruleTabPanes.forEach(function (p) {
        p.classList.remove('active');
      });

      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
      var targetPane = document.getElementById(targetId);
      if (targetPane) {
        targetPane.classList.add('active');
      }
    });
  });

  // Mô phỏng tính điểm theo tốc độ
  var speedSlider = document.getElementById('rulebookSpeedSlider');
  if (speedSlider) {
    var sliderSecDisplay = document.getElementById('sliderSecDisplay');
    var calcRemainSec = document.getElementById('calcRemainSec');
    var calcBonusPts = document.getElementById('calcBonusPts');
    var calcTotalPts = document.getElementById('calcTotalPts');
    var calcSpeedRating = document.getElementById('calcSpeedRating');
    var calcLiveEquation = document.getElementById('calcLiveEquation');

    function updateSpeedSimulator() {
      var sec = parseFloat(speedSlider.value) || 0;
      var base = parseInt(speedSlider.dataset.base, 10) || 10;
      var bonus = parseInt(speedSlider.dataset.bonus, 10) || 10;
      var maxSec = parseInt(speedSlider.dataset.maxsec, 10) || 15;

      var remain = Math.max(0, maxSec - sec);
      var bonusPts = Math.floor(bonus * remain / maxSec);
      var totalPts = base + bonusPts;

      if (sliderSecDisplay) sliderSecDisplay.textContent = sec.toFixed(1) + ' giây';
      if (calcRemainSec) calcRemainSec.textContent = remain.toFixed(1) + 's';
      if (calcBonusPts) calcBonusPts.textContent = '+' + bonusPts + ' đ';
      if (calcTotalPts) calcTotalPts.textContent = totalPts + ' ĐIỂM';

      if (calcSpeedRating) {
        calcSpeedRating.className = 'calc-rate-badge';
        if (sec <= 2.0) {
          calcSpeedRating.classList.add('badge-godlike');
          calcSpeedRating.textContent = '⚡ ' + sec.toFixed(1) + 's: THẦN TỐC (MAX ĐIỂM)';
        } else if (sec <= 6.0) {
          calcSpeedRating.classList.add('badge-fast');
          calcSpeedRating.textContent = '🚀 ' + sec.toFixed(1) + 's: BỨT PHÁ (THƯỞNG LỚN)';
        } else if (sec <= 11.0) {
          calcSpeedRating.classList.add('badge-normal');
          calcSpeedRating.textContent = '⏱️ ' + sec.toFixed(1) + 's: ỔN ĐỊNH (AN TOÀN)';
        } else {
          calcSpeedRating.classList.add('badge-slow');
          calcSpeedRating.textContent = '🐢 ' + sec.toFixed(1) + 's: SÁT NÚT (VỪA KỊP)';
        }
      }

      if (calcLiveEquation) {
        calcLiveEquation.textContent = base + ' + ⌊ ' + bonus + ' × (' + maxSec + ' - ' + sec.toFixed(1) + ') / ' + maxSec + ' ⌋ = ' + base + ' + ' + bonusPts + ' = ' + totalPts + ' điểm';
      }
    }

    speedSlider.addEventListener('input', updateSpeedSimulator);
  }

  // Lọc phe phái Đấu Thần PvZ trong Tab 3 Cẩm nang
  var pvzFilterBtns = document.querySelectorAll('.pvz-modal-filter-btn');
  var pvzBuffCards = document.querySelectorAll('.pvz-buff-card');
  if (pvzFilterBtns.length > 0) {
    pvzFilterBtns.forEach(function (fBtn) {
      fBtn.addEventListener('click', function () {
        var faction = fBtn.getAttribute('data-faction') || 'all';
        pvzFilterBtns.forEach(function (b) { b.classList.remove('active'); });
        fBtn.classList.add('active');

        pvzBuffCards.forEach(function (card) {
          var cardFaction = card.getAttribute('data-champ-faction');
          if (faction === 'all' || cardFaction === faction) {
            card.style.display = 'flex';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });
  }

  // Xoay vòng mẹo thi đấu
  (function initTipsRotator() {
    var tipContent = document.getElementById('radarTipContent');
    var rankTips = [
      "⚡ Mẹo Tốc Độ: Trả lời đúng trong 3 giây đầu để giật trọn vẹn điểm thưởng tốc độ tối đa!",
      "🛡️ Luật Chống AFK: Sau khi vào phòng, bạn có thời gian đếm ngược để sẵn sàng bảo toàn Elo.",
      "🔥 Cân Trình Elo: Hệ thống ưu tiên ghép đối thủ có trình độ tương đương ±100 điểm.",
      "🎯 Thưởng Chuỗi Thắng: Đạt chuỗi 3 trận thắng liên tiếp sẽ được cộng thêm Elo danh dự.",
      "⏱️ Giờ Vàng Đấu Trường: Thi đấu buổi tối có tỉ lệ gặp người thật nhanh gấp 3 lần!",
      "🧠 Đọc Kỹ Đề Bài: Trả lời sai bị 0 điểm, độ chính xác luôn là ưu tiên hàng đầu."
    ];

    if (tipContent) {
      var tipIndex = 0;
      setInterval(function () {
        tipIndex = (tipIndex + 1) % rankTips.length;
        tipContent.style.opacity = '0';
        tipContent.style.transform = 'translateY(4px)';
        setTimeout(function () {
          tipContent.textContent = rankTips[tipIndex];
          tipContent.style.opacity = '1';
          tipContent.style.transform = 'translateY(0)';
        }, 250);
      }, 4200);
    }
  })();

  // Xác nhận sẵn sàng và màn hình VS trước khi vào trận
  var rcModal = document.getElementById('esportsReadyCheckModal');
  var vsModal = document.getElementById('esportsVsShowdownModal');

  window.triggerEsportsMatchFound = function (data) {
    if (!rcModal) {
      window.location.href = data.phongUrl || (phongUrl + data.maTran);
      return;
    }

    // Xóa class rung sau khi chạy xong để không giữ transform
    try { playReadyCheckHorn(); } catch (err) {}
    var radarCard = document.getElementById('radarCard');
    if (radarCard) {
      radarCard.classList.add('screen-shake-anim');
      setTimeout(function () {
        radarCard.classList.remove('screen-shake-anim');
      }, 700);
      radarCard.style.opacity = '0.15';
      radarCard.style.pointerEvents = 'none';
    }

    var rcSubjectName = document.getElementById('rcSubjectName');
    var rcExamName = document.getElementById('rcExamName');
    var rcNameYou = document.getElementById('rcNameYou');
    var rcAvatarYou = document.getElementById('rcAvatarYou');
    var rcNameOpp = document.getElementById('rcNameOpp');
    var rcAvatarOpp = document.getElementById('rcAvatarOpp');
    var rcStatusChipYou = document.getElementById('rcStatusChipYou');
    var rcCheckYou = document.getElementById('rcCheckYou');
    var rcStatusChipOpp = document.getElementById('rcStatusChipOpp');
    var rcCheckOpp = document.getElementById('rcCheckOpp');
    var btnRcAccept = document.getElementById('btnRcAccept');
    var btnRcText = document.getElementById('btnRcText');
    var rcTimerDigits = document.getElementById('rcTimerDigits');
    var rcTimerBar = document.getElementById('rcTimerBar');

    if (rcSubjectName) rcSubjectName.textContent = data.tenMon || 'Môn Thi Đấu';
    if (rcExamName) rcExamName.textContent = data.tenLoaiKT || 'Chính thức';
    if (rcNameYou && data.toi) rcNameYou.textContent = data.toi.ten;
    if (rcAvatarYou && data.toi) rcAvatarYou.src = data.toi.tuongAvatar;
    if (rcNameOpp && data.doiThu) rcNameOpp.textContent = data.doiThu.ten;
    if (rcAvatarOpp && data.doiThu) rcAvatarOpp.src = data.doiThu.tuongAvatar;

    if (rcStatusChipYou) {
      rcStatusChipYou.textContent = 'Chờ bạn xác nhận...';
      rcStatusChipYou.className = 'rc-status-chip';
    }
    if (rcCheckYou) rcCheckYou.classList.remove('is-active');

    if (rcStatusChipOpp) {
      rcStatusChipOpp.textContent = 'Đang kết nối...';
      rcStatusChipOpp.className = 'rc-status-chip';
    }
    if (rcCheckOpp) rcCheckOpp.classList.remove('is-active');

    if (btnRcAccept) {
      btnRcAccept.disabled = false;
      btnRcAccept.className = 'btn-rc-accept pulse-anim';
    }
    if (btnRcText) btnRcText.textContent = 'CHẤP NHẬN TRANH HÙNG (10s)';

    rcModal.style.display = 'flex';
    document.body.classList.add('modal-open');

    var remainSec = (data.conLai !== undefined) ? Math.max(0, parseInt(data.conLai, 10) || 0) : 10;
    var userAccepted = !!data.toiSanSang;
    var oppAccepted = !!data.doiThuSanSang;
    var fullDash = 326.7; // 2 * PI * 52
    if (rcTimerDigits) rcTimerDigits.textContent = remainSec;
    if (rcTimerBar) {
      rcTimerBar.style.strokeDasharray = fullDash;
      rcTimerBar.style.strokeDashoffset = fullDash * (1 - (remainSec / 10));
    }

    if (userAccepted) {
      if (btnRcAccept) {
        btnRcAccept.disabled = true;
        btnRcAccept.classList.remove('pulse-anim');
        btnRcAccept.classList.add('is-accepted');
      }
      if (btnRcText) btnRcText.textContent = '✓ BẠN ĐÃ SẴN SÀNG';
      if (rcStatusChipYou) {
        rcStatusChipYou.textContent = 'ĐÃ SẴN SÀNG ✓';
        rcStatusChipYou.classList.add('chip-ready');
      }
      if (rcCheckYou) rcCheckYou.classList.add('is-active');
    } else if (btnRcText) {
      btnRcText.textContent = 'CHẤP NHẬN TRANH HÙNG (' + remainSec + 's)';
    }

    if (oppAccepted) {
      if (rcStatusChipOpp) {
        rcStatusChipOpp.textContent = 'ĐÃ CHẤP NHẬN ✓';
        rcStatusChipOpp.classList.add('chip-ready');
      }
      if (rcCheckOpp) rcCheckOpp.classList.add('is-active');
    }

    var fallbackReloadTimer = null;

    function veLaiSanh(msg) {
      if (logLine2 && msg) {
        logLine2.innerHTML = '<span class="log-bullet" style="background:#F59E0B;"></span> <strong>' + msg + '</strong>';
      }
      setTimeout(function () {
        window.location.reload();
      }, 1500);
    }

    function checkBothAccepted() {
      if (userAccepted && oppAccepted) {
        clearInterval(rcInterval);
        clearInterval(rcSyncPoller);
        clearTimeout(fallbackReloadTimer);
        setTimeout(function () {
          startVsShowdown(data);
        }, 500);
      }
    }

    function doUserAccept() {
      if (userAccepted) return;
      userAccepted = true;
      try { playLockInSound(); } catch (err) {}

      if (btnRcAccept) {
        btnRcAccept.disabled = true;
        btnRcAccept.classList.remove('pulse-anim');
        btnRcAccept.classList.add('is-accepted');
      }
      if (btnRcText) btnRcText.textContent = '✓ BẠN ĐÃ SẴN SÀNG';
      if (rcStatusChipYou) {
        rcStatusChipYou.textContent = 'ĐÃ SẴN SÀNG ✓';
        rcStatusChipYou.classList.add('chip-ready');
      }
      if (rcCheckYou) rcCheckYou.classList.add('is-active');

      // Gửi xác nhận sẵn sàng lên server
      var fd = taoFormDataCsrf({ tran: data.maTran || 0 });
      fetch('timtran.php?ajax_ready_accept=1', {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.ok && res.hetHan) {
            // Hết hạn: giữ trạng thái chờ, poller sẽ nhận kết quả afkPhat
          }
        })
        .catch(function () {});

      checkBothAccepted();
    }

    if (btnRcAccept) {
      btnRcAccept.onclick = function (e) {
        e.preventDefault();
        doUserAccept();
      };
    }

    // Polling đồng bộ trạng thái Ready Check mỗi 1s
    var rcSyncPoller = setInterval(function () {
      fetch('timtran.php?ajax_check=1')
        .then(function (r) { return r.json(); })
        .then(function (syncData) {
          if (syncData.afkPhat) {
            clearInterval(rcInterval);
            clearInterval(rcSyncPoller);
            clearTimeout(fallbackReloadTimer);
            alert(syncData.thongBao || 'Bạn bị phạt tạm cấm tìm trận do không bấm sẵn sàng (AFK)!');
            window.location.href = 'timtran.php';
            return;
          }
          if (syncData.caHaiSanSang) {
            clearInterval(rcInterval);
            clearInterval(rcSyncPoller);
            clearTimeout(fallbackReloadTimer);
            startVsShowdown(data);
            return;
          }
          if (syncData.doiThuAfk || (!syncData.coTran && syncData.dangCho)) {
            clearInterval(rcInterval);
            clearInterval(rcSyncPoller);
            clearTimeout(fallbackReloadTimer);
            rcModal.style.display = 'none';
            document.body.classList.remove('modal-open');
            var radarCardEl = document.getElementById('radarCard');
            if (radarCardEl) {
              radarCardEl.style.opacity = '1';
              radarCardEl.style.pointerEvents = 'auto';
            }
            veLaiSanh(syncData.thongBao || 'Đối thủ bỏ lỡ xác nhận! Đã đưa bạn lại hàng đợi ưu tiên...');
            return;
          }
          if (!syncData.coTran) {
            clearInterval(rcInterval);
            clearInterval(rcSyncPoller);
            clearTimeout(fallbackReloadTimer);
            window.location.reload();
            return;
          }
          if (syncData.doiThuSanSang && !oppAccepted) {
            oppAccepted = true;
            if (rcStatusChipOpp) {
              rcStatusChipOpp.textContent = 'ĐÃ CHẤP NHẬN ✓';
              rcStatusChipOpp.classList.add('chip-ready');
            }
            if (rcCheckOpp) rcCheckOpp.classList.add('is-active');
            try { playOpponentAcceptedSound(); } catch (err) {}
            checkBothAccepted();
          }
        })
        .catch(function () {});
    }, 1000);

    var rcInterval = setInterval(function () {
      remainSec = Math.max(0, remainSec - 1);
      if (rcTimerDigits) rcTimerDigits.textContent = remainSec;
      if (rcTimerBar) {
        var offset = fullDash * (1 - (remainSec / 10));
        rcTimerBar.style.strokeDashoffset = offset;
      }
      if (btnRcText && !userAccepted) {
        btnRcText.textContent = 'CHẤP NHẬN TRANH HÙNG (' + remainSec + 's)';
      }

      if (remainSec <= 0) {
        clearInterval(rcInterval);
        if (!userAccepted && btnRcAccept) {
          btnRcAccept.disabled = true;
          btnRcAccept.classList.remove('pulse-anim');
        }
        if (btnRcText) {
          btnRcText.textContent = userAccepted ? '✓ Đang chờ đối thủ...' : 'Hết thời gian xác nhận';
        }
        // Bảo hiểm nếu kết nối chập chờn
        fallbackReloadTimer = setTimeout(function () {
          window.location.reload();
        }, 8000);
      }
    }, 1000);
  };

  function startVsShowdown(data) {
    if (rcModal) rcModal.style.display = 'none';

    // Ẩn radarCard để màn hình VS hiển thị độc lập
    var radarCard = document.getElementById('radarCard');
    if (radarCard) {
      radarCard.style.display = 'none';
    }

    if (!vsModal) {
      window.location.href = data.phongUrl || (phongUrl + data.maTran);
      return;
    }

    try { playVsThunderSlashSound(); } catch (err) {}

    var vsSubjectTitle = document.getElementById('vsSubjectTitle');
    var vsAvatarYou = document.getElementById('vsAvatarYou');
    var vsNameYou = document.getElementById('vsNameYou');
    var vsChampYou = document.getElementById('vsChampYou');
    var vsEloYou = document.getElementById('vsEloYou');
    var vsQuoteYou = document.getElementById('vsQuoteYou');

    var vsAvatarOpp = document.getElementById('vsAvatarOpp');
    var vsNameOpp = document.getElementById('vsNameOpp');
    var vsChampOpp = document.getElementById('vsChampOpp');
    var vsEloOpp = document.getElementById('vsEloOpp');
    var vsQuoteOpp = document.getElementById('vsQuoteOpp');

    if (vsSubjectTitle) {
      vsSubjectTitle.textContent = (data.tenMon || 'ĐẤU TRƯỜNG TRANH TÀI') + ' · ' + (data.tenLoaiKT || 'CHÍNH THỨC');
    }

    if (data.toi) {
      if (vsAvatarYou) vsAvatarYou.src = data.toi.tuongAvatar;
      if (vsNameYou) vsNameYou.textContent = data.toi.ten;
      if (vsChampYou) vsChampYou.textContent = data.toi.tuongTen;
      if (vsEloYou) vsEloYou.textContent = (data.toi.elo || 1000) + ' ELO';
      if (vsQuoteYou) vsQuoteYou.textContent = '“' + (data.toi.cauNoi || 'Sẵn sàng tranh tài!') + '”';
      var vsMasteryYou = document.getElementById('vsMasteryYou');
      if (vsMasteryYou && data.toi.capDo) {
        vsMasteryYou.className = 'fighter-mastery-tag ' + (data.toi.cssClass || 'mastery-cap-1');
        vsMasteryYou.innerHTML = (data.toi.iconCap || '🌱') + ' Cấp ' + data.toi.capDo + ' · ' + (data.toi.danhHieuCap || '');
      }
    }

    if (data.doiThu) {
      if (vsAvatarOpp) vsAvatarOpp.src = data.doiThu.tuongAvatar;
      if (vsNameOpp) vsNameOpp.textContent = data.doiThu.ten;
      if (vsChampOpp) vsChampOpp.textContent = data.doiThu.tuongTen;
      if (vsEloOpp) vsEloOpp.textContent = (data.doiThu.elo || 1000) + ' ELO';
      if (vsQuoteOpp) vsQuoteOpp.textContent = '“' + (data.doiThu.cauNoi || 'Nãooo... chuẩn bị tinh thần bại trận!') + '”';
      var vsMasteryOpp = document.getElementById('vsMasteryOpp');
      if (vsMasteryOpp && data.doiThu.capDo) {
        vsMasteryOpp.className = 'fighter-mastery-tag ' + (data.doiThu.cssClass || 'mastery-cap-1');
        vsMasteryOpp.innerHTML = (data.doiThu.iconCap || '⚔️') + ' Cấp ' + data.doiThu.capDo + ' · ' + (data.doiThu.danhHieuCap || '');
      }
    }

    vsModal.style.display = 'flex';

    var vsFighterYou = document.getElementById('vsFighterYou');
    var vsFighterOpp = document.getElementById('vsFighterOpp');
    var vsCenterBurst = document.getElementById('vsCenterBurst');
    var vsLoadingProgress = document.getElementById('vsLoadingProgress');

    if (vsFighterYou) vsFighterYou.classList.add('slide-in-left');
    if (vsFighterOpp) vsFighterOpp.classList.add('slide-in-right');
    if (vsCenterBurst) vsCenterBurst.classList.add('burst-appear');

    if (vsLoadingProgress) {
      vsLoadingProgress.style.transition = 'width 2.4s cubic-bezier(0.16, 1, 0.3, 1)';
      setTimeout(function () {
        vsLoadingProgress.style.width = '100%';
      }, 50);
    }

    setTimeout(function () {
      vsModal.classList.add('fade-out-exit');
      setTimeout(function () {
        window.location.href = data.phongUrl || (phongUrl + data.maTran);
      }, 350);
    }, 2500);
  }
})();

// Đếm ngược thời gian bị khóa tìm trận do AFK
(function () {
  var banner = document.getElementById('afkBanner');
  if (!banner) { return; }
  var con = parseInt(banner.getAttribute('data-con-lai'), 10) || 0;
  var oTime = document.getElementById('afkBannerTime');
  var t = setInterval(function () {
    con--;
    if (con <= 0) { clearInterval(t); window.location.reload(); return; }
    if (oTime) { oTime.textContent = String(Math.floor(con / 60)).padStart(2, '0') + ':' + String(con % 60).padStart(2, '0'); }
  }, 1000);
})();
