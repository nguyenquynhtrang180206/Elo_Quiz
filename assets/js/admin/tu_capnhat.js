// Tự động cập nhật dữ liệu mới tại chỗ trên các trang Admin (không F5, không làm nhảy màn hình).
(function () {
  'use strict';

  var TRANG_THEO_DOI = [
    'index.php', 'congdong.php', 'congdong_baidang.php',
    'trandau.php', 'trandau_chitiet.php', 'nguoidung.php',
    'monhoc.php', 'cauhoi.php', 'elo.php', 'nhatky.php'
  ];

  var path = (window.location.pathname || '').split('/').pop() || 'index.php';
  if (TRANG_THEO_DOI.indexOf(path) === -1) {
    return;
  }

  var SELECTORS = [
    '.dash-the',
    '.dash-trangthai',
    '.dash-tron-giua',
    '.dash-chuthich',
    '.dash-hoatdong',
    '.dash-top',
    '.td-bt',
    '.td-ds',
    '.cdm-the-so',
    '.cdm-ds',
    '.nd-dau',
    '.nd-chuthich',
    'main table tbody',
    '.phantrang',
    '.phan-trang'
  ];

  var docCho = null;
  var chuKyBoQua = '';
  var dangKiemTra = false;
  var pill = null;

  function dangBanThaoTac() {
    if (document.hidden) { return true; }
    if (document.querySelector('dialog[open]')) { return true; }
    if (document.querySelector('.modal-nen:not([hidden]), .tx-nen:not([hidden]), #admTbHop:not([hidden])')) { return true; }
    if (document.querySelector('.cdm-chon-hang:checked, input[type="checkbox"]:checked')) {
      if (document.querySelector('.cdm-chon-hang:checked, .ch-chon:checked')) { return true; }
    }
    var sel = window.getSelection ? String(window.getSelection()) : '';
    if (sel.trim().length > 0) { return true; }
    var active = document.activeElement;
    if (active && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName)) { return true; }
    return false;
  }

  function khongAnToan(el) {
    if (!el) { return true; }
    if (el.closest('dialog, .modal-nen, .tx-nen, #admTbHop, #cdmFormXuLy')) { return true; }
    if (el.querySelector('canvas, dialog, .modal-nen, .tx-nen')) { return true; }
    if (document.activeElement && el.contains(document.activeElement) && /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
      return true;
    }
    return false;
  }

  function chuanHoaNoiDung(el) {
    var ban = el.cloneNode(true);
    ban.querySelectorAll('script, style, input[name="csrf"]').forEach(function (x) { x.remove(); });
    return (ban.innerHTML || '')
      .replace(/vừa xong|\d+\s*(?:giây|phút|giờ|ngày)\s*trước/gi, '#TG#')
      .replace(/\b\d+p\s*\d{2}s\b/g, '#TL#')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function timCacKhoiThayDoi(docMoi) {
    var thayDoi = [];
    var coAnhHuongTrenMan = false;
    var daChon = new Set();

    SELECTORS.forEach(function (sel) {
      var dsCu = document.querySelectorAll(sel);
      var dsMoi = docMoi.querySelectorAll(sel);
      if (!dsCu.length || dsCu.length !== dsMoi.length) { return; }

      for (var i = 0; i < dsCu.length; i++) {
        var elCu = dsCu[i];
        var elMoi = dsMoi[i];
        if (daChon.has(elCu) || khongAnToan(elCu) || khongAnToan(elMoi)) { continue; }
        // Tránh trùng lồng nhau giữa khối cha và con
        var biLong = false;
        daChon.forEach(function (x) { if (x.contains(elCu) || elCu.contains(x)) { biLong = true; } });
        if (biLong) { continue; }

        if (chuanHoaNoiDung(elCu) !== chuanHoaNoiDung(elMoi)) {
          daChon.add(elCu);
          thayDoi.push([elCu, elMoi]);
          var rect = elCu.getBoundingClientRect();
          if (rect.top < 20) {
            coAnhHuongTrenMan = true;
          }
        }
      }
    });

    return { ds: thayDoi, coAnhHuongTrenMan: coAnhHuongTrenMan };
  }

  function layChuKyTuDs(ds) {
    return ds.map(function (c) { return chuanHoaNoiDung(c[1]); }).join('||');
  }

  function apDungVaGiunY(ds) {
    if (!ds || !ds.length) { return; }
    var y = window.scrollY;
    for (var i = 0; i < ds.length; i++) {
      ds[i][0].innerHTML = ds[i][1].innerHTML;
    }
    window.scrollTo(0, y);
  }

  function anPill() {
    if (pill) { pill.hidden = true; }
  }

  function taoPill() {
    if (pill) { return pill; }
    pill = document.createElement('div');
    pill.id = 'admUpdatePill';
    pill.hidden = true;
    pill.style.cssText = 'position:fixed;top:18px;right:20px;z-index:950;' +
      'display:flex;align-items:center;gap:6px;padding:7px 10px 7px 14px;border-radius:999px;' +
      'background:rgba(10,20,52,0.95);border:1.5px solid rgba(56,189,248,0.75);' +
      'box-shadow:0 10px 28px rgba(0,0,0,0.45),0 0 16px rgba(56,189,248,0.28);backdrop-filter:blur(8px);';

    var btnTai = document.createElement('button');
    btnTai.type = 'button';
    btnTai.textContent = '🔄 Có dữ liệu mới — Bấm để cập nhật';
    btnTai.style.cssText = 'background:none;border:0;color:#7DD3FC;font-weight:700;font-size:13px;cursor:pointer;padding:2px 4px;white-space:nowrap;';
    btnTai.addEventListener('click', function () {
      if (docCho) {
        var kq = timCacKhoiThayDoi(docCho);
        apDungVaGiunY(kq.ds);
      }
      docCho = null;
      anPill();
    });

    var btnDong = document.createElement('button');
    btnDong.type = 'button';
    btnDong.setAttribute('aria-label', 'Đóng thông báo');
    btnDong.textContent = '×';
    btnDong.style.cssText = 'background:rgba(255,255,255,0.08);border:0;color:#cbd5e1;width:22px;height:22px;' +
      'border-radius:50%;cursor:pointer;font-size:15px;line-height:1;display:inline-flex;align-items:center;justify-content:center;';
    btnDong.addEventListener('click', function () {
      if (docCho) {
        chuKyBoQua = layChuKyTuDs(timCacKhoiThayDoi(docCho).ds);
      }
      docCho = null;
      anPill();
    });

    pill.appendChild(btnTai);
    pill.appendChild(btnDong);
    document.body.appendChild(pill);
    return pill;
  }

  function kiemTraAdmin() {
    if (dangKiemTra || dangBanThaoTac()) { return; }

    dangKiemTra = true;
    fetch(window.location.href, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (res) {
        if (!res.ok || (res.headers.get('content-type') || '').indexOf('html') === -1) { return null; }
        return res.text();
      })
      .then(function (html) {
        if (!html || dangBanThaoTac()) { return; }
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var kq = timCacKhoiThayDoi(doc);
        if (!kq.ds.length) {
          docCho = null;
          anPill();
          return;
        }
        var sig = layChuKyTuDs(kq.ds);
        if (sig === chuKyBoQua) { return; }

        // Nếu đang ở đầu trang hoặc vùng đổi nằm trong/dưới màn hình: tự vá tại chỗ không cần F5 và không nhảy màn hình
        if (window.scrollY < 200 || !kq.coAnhHuongTrenMan) {
          apDungVaGiunY(kq.ds);
          docCho = null;
          anPill();
        } else {
          // Đang cuộn đọc sâu và phần đổi nằm phía trên: hiện pill để tránh xô chữ đang đọc
          docCho = doc;
          taoPill().hidden = false;
        }
      })
      .catch(function () {})
      .finally(function () { dangKiemTra = false; });
  }

  window.addEventListener('load', function () {
    setInterval(kiemTraAdmin, 10000);
  });
})();
