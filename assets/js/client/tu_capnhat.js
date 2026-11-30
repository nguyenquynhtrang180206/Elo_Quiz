// Tự động cập nhật mềm tại chỗ cho các trang Client còn lại (không F5, không nhảy màn hình).
(function () {
  'use strict';

  if (document.querySelector('[data-mem-vung]')) {
    return; // Đã có capnhat_mem.js xử lý
  }

  var MAP_VUNG = {
    'index.php':      ['.hero-thong-ke', '.arena-hai-cot'],
    'banbe.php':      ['.bb-so', '#danhsach', '#loimoi', '#loimoigui', '.bb-ketqua'],
    'lichsutran.php': ['main table tbody', '.phantrang', '.phan-trang'],
    'hoso.php':       ['#elo-theo-mon']
  };

  var path = (window.location.pathname || '').split('/').pop() || 'index.php';
  var selectors = MAP_VUNG[path];
  if (!selectors || !selectors.length) {
    return;
  }

  var docCho = null;
  var chuKyBoQua = '';
  var dangKiemTra = false;
  var pill = null;

  function dangBanThaoTac() {
    if (document.hidden) { return true; }
    if (document.querySelector('dialog[open], .notif-dropdown:not([hidden])')) { return true; }
    var sel = window.getSelection ? String(window.getSelection()) : '';
    if (sel.trim().length > 0) { return true; }
    var active = document.activeElement;
    if (active && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName)) { return true; }
    return false;
  }

  function khongAnToan(el) {
    if (!el) { return true; }
    if (el.querySelector('canvas, dialog')) { return true; }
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
      .replace(/\s+/g, ' ')
      .trim();
  }

  function timCacKhoiThayDoi(docMoi) {
    var ds = [];
    var coTrenMan = false;
    var daChon = new Set();

    selectors.forEach(function (sel) {
      var cu = document.querySelectorAll(sel);
      var moi = docMoi.querySelectorAll(sel);
      if (!cu.length || cu.length !== moi.length) { return; }

      for (var i = 0; i < cu.length; i++) {
        var elCu = cu[i];
        var elMoi = moi[i];
        if (daChon.has(elCu) || khongAnToan(elCu) || khongAnToan(elMoi)) { continue; }
        if (chuanHoaNoiDung(elCu) !== chuanHoaNoiDung(elMoi)) {
          daChon.add(elCu);
          ds.push([elCu, elMoi]);
          if (elCu.getBoundingClientRect().top < 20) {
            coTrenMan = true;
          }
        }
      }
    });

    return { ds: ds, coTrenMan: coTrenMan };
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
    pill.id = 'cliUpdatePill';
    pill.hidden = true;
    pill.style.cssText = 'position:fixed;top:74px;left:50%;transform:translateX(-50%);z-index:950;' +
      'display:flex;align-items:center;gap:6px;padding:6px 10px 6px 14px;border-radius:999px;' +
      'background:rgba(8,20,56,0.94);border:1.5px solid rgba(0,217,255,0.75);' +
      'box-shadow:0 10px 28px rgba(0,0,0,0.55),0 0 18px rgba(0,217,255,0.3);backdrop-filter:blur(10px);';

    var btnTai = document.createElement('button');
    btnTai.type = 'button';
    btnTai.textContent = '✨ Có cập nhật mới — Bấm để xem';
    btnTai.style.cssText = 'background:none;border:0;color:#8AF5FF;font-weight:700;font-size:13px;cursor:pointer;padding:2px 4px;white-space:nowrap;';
    btnTai.addEventListener('click', function () {
      if (docCho) {
        apDungVaGiunY(timCacKhoiThayDoi(docCho).ds);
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
        chuKyBoQua = timCacKhoiThayDoi(docCho).ds.map(function (c) { return chuanHoaNoiDung(c[1]); }).join('||');
      }
      docCho = null;
      anPill();
    });

    pill.appendChild(btnTai);
    pill.appendChild(btnDong);
    document.body.appendChild(pill);
    return pill;
  }

  function kiemTraClient() {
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
        var sig = kq.ds.map(function (c) { return chuanHoaNoiDung(c[1]); }).join('||');
        if (sig === chuKyBoQua) { return; }

        if (window.scrollY < 200 || !kq.coTrenMan) {
          apDungVaGiunY(kq.ds);
          docCho = null;
          anPill();
        } else {
          docCho = doc;
          taoPill().hidden = false;
        }
      })
      .catch(function () {})
      .finally(function () { dangKiemTra = false; });
  }

  window.addEventListener('load', function () {
    setInterval(kiemTraClient, 12000);
  });
})();
