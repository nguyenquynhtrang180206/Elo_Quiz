// Bộ tạo mã QR chuẩn ISO/IEC 18004 (Byte mode UTF-8, ECC mức M, Version 1–10) không phụ thuộc mạng.
(function (global) {
  'use strict';

  // Bảng GF(256) với đa thức nguyên thủy 0x11D
  var GF_EXP = new Uint8Array(512);
  var GF_LOG = new Uint8Array(256);
  (function () {
    var x = 1;
    for (var i = 0; i < 255; i++) {
      GF_EXP[i] = x;
      GF_LOG[x] = i;
      x <<= 1;
      if (x & 0x100) x ^= 0x11D;
    }
    for (var j = 255; j < 512; j++) {
      GF_EXP[j] = GF_EXP[j - 255];
    }
  })();

  function gfMul(a, b) {
    if (a === 0 || b === 0) return 0;
    return GF_EXP[GF_LOG[a] + GF_LOG[b]];
  }

  function rsGenerator(degree) {
    var poly = [1];
    for (var i = 0; i < degree; i++) {
      var next = new Array(poly.length + 1).fill(0);
      var factor = GF_EXP[i];
      for (var j = 0; j < poly.length; j++) {
        next[j] ^= poly[j];
        next[j + 1] ^= gfMul(poly[j], factor);
      }
      poly = next;
    }
    return poly;
  }

  function rsEncode(data, ecCount) {
    var gen = rsGenerator(ecCount);
    var res = new Uint8Array(data.length + ecCount);
    res.set(data, 0);
    for (var i = 0; i < data.length; i++) {
      var coef = res[i];
      if (coef !== 0) {
        for (var j = 0; j < gen.length; j++) {
          res[i + j] ^= gfMul(gen[j], coef);
        }
      }
    }
    return res.slice(data.length);
  }

  // Thông số ECC mức M cho Version 1..10: [dataBytesCap, ecPerBlock, g1Count, g1Data, g2Count, g2Data]
  var VER_M = [
    null,
    [16,  10, 1, 16, 0,  0], // V1 (max byte: 14)
    [28,  16, 1, 28, 0,  0], // V2 (max byte: 26)
    [44,  26, 1, 44, 0,  0], // V3 (max byte: 42)
    [64,  18, 2, 32, 0,  0], // V4 (max byte: 62)
    [86,  24, 2, 43, 0,  0], // V5 (max byte: 84)
    [108, 16, 4, 27, 0,  0], // V6 (max byte: 106)
    [124, 18, 4, 31, 0,  0], // V7 (max byte: 122)
    [154, 22, 2, 38, 2, 39], // V8 (max byte: 152)
    [182, 22, 3, 36, 2, 37], // V9 (max byte: 180)
    [216, 26, 4, 43, 1, 44]  // V10 (max byte: 213)
  ];

  var ALIGN_POS = [
    null,
    [],
    [6, 18],
    [6, 22],
    [6, 26],
    [6, 30],
    [6, 34],
    [6, 22, 38],
    [6, 24, 42],
    [6, 26, 46],
    [6, 28, 50]
  ];

  // Format Info đã XOR 0x5412 cho ECC M (00) + mask 0..7
  var FORMAT_M = [0x5412, 0x5125, 0x5E7C, 0x5B4B, 0x45F9, 0x40CE, 0x4F97, 0x4AA0];
  // Version Info 18-bit cho Version 7..10
  var VER_INFO = { 7: 0x07C94, 8: 0x085BC, 9: 0x09A99, 10: 0x0A4D3 };

  function toUtf8Bytes(str) {
    if (typeof TextEncoder !== 'undefined') {
      return Array.from(new TextEncoder().encode(String(str)));
    }
    var utf8 = unescape(encodeURIComponent(String(str)));
    var arr = [];
    for (var i = 0; i < utf8.length; i++) arr.push(utf8.charCodeAt(i));
    return arr;
  }

  function buildDataCodewords(bytes, version) {
    var spec = VER_M[version];
    var totalBytes = spec[0];
    var ccBits = version <= 9 ? 8 : 16;
    var bits = [];

    function pushBits(val, len) {
      for (var i = len - 1; i >= 0; i--) {
        bits.push((val >> i) & 1);
      }
    }

    pushBits(4, 4); // Byte mode = 0100
    pushBits(bytes.length, ccBits);
    for (var i = 0; i < bytes.length; i++) {
      pushBits(bytes[i], 8);
    }

    var totalBits = totalBytes * 8;
    var termLen = Math.min(4, totalBits - bits.length);
    for (var t = 0; t < termLen; t++) bits.push(0);
    while (bits.length % 8 !== 0) bits.push(0);

    var pad = [0xEC, 0x11];
    var pi = 0;
    while (bits.length < totalBits) {
      pushBits(pad[pi], 8);
      pi ^= 1;
    }

    var codewords = new Uint8Array(totalBytes);
    for (var b = 0; b < totalBytes; b++) {
      var val = 0;
      for (var k = 0; k < 8; k++) {
        val = (val << 1) | bits[b * 8 + k];
      }
      codewords[b] = val;
    }
    return codewords;
  }

  function buildFinalBits(codewords, version) {
    var spec = VER_M[version];
    var ecPerBlock = spec[1];
    var g1Count = spec[2], g1Data = spec[3];
    var g2Count = spec[4], g2Data = spec[5];

    var dataBlocks = [];
    var ecBlocks = [];
    var offset = 0;

    for (var i = 0; i < g1Count; i++) {
      var blk1 = codewords.slice(offset, offset + g1Data);
      offset += g1Data;
      dataBlocks.push(blk1);
      ecBlocks.push(rsEncode(blk1, ecPerBlock));
    }
    for (var j = 0; j < g2Count; j++) {
      var blk2 = codewords.slice(offset, offset + g2Data);
      offset += g2Data;
      dataBlocks.push(blk2);
      ecBlocks.push(rsEncode(blk2, ecPerBlock));
    }

    var maxData = Math.max(g1Data, g2Data);
    var outBytes = [];
    for (var c = 0; c < maxData; c++) {
      for (var b = 0; b < dataBlocks.length; b++) {
        if (c < dataBlocks[b].length) outBytes.push(dataBlocks[b][c]);
      }
    }
    for (var e = 0; e < ecPerBlock; e++) {
      for (var b2 = 0; b2 < ecBlocks.length; b2++) {
        outBytes.push(ecBlocks[b2][e]);
      }
    }

    var bits = [];
    for (var u = 0; u < outBytes.length; u++) {
      for (var bit = 7; bit >= 0; bit--) {
        bits.push((outBytes[u] >> bit) & 1);
      }
    }
    var remBits = (version >= 2 && version <= 6) ? 7 : 0;
    for (var r = 0; r < remBits; r++) bits.push(0);
    return bits;
  }

  function createMatrix(version) {
    var size = 17 + version * 4;
    var modules = Array.from({ length: size }, function () { return new Int8Array(size); });
    var isFunc = Array.from({ length: size }, function () { return new Uint8Array(size); });

    function setFunc(r, c, dark) {
      if (r >= 0 && r < size && c >= 0 && c < size) {
        modules[r][c] = dark ? 1 : 0;
        isFunc[r][c] = 1;
      }
    }

    function drawFinder(top, left) {
      for (var dr = -1; dr <= 7; dr++) {
        for (var dc = -1; dc <= 7; dc++) {
          var r = top + dr, c = left + dc;
          if (r < 0 || r >= size || c < 0 || c >= size) continue;
          var inBox = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
          var dark = inBox && (dr === 0 || dr === 6 || dc === 0 || dc === 6 || (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4));
          setFunc(r, c, dark);
        }
      }
    }

    function drawAlign(cr, cc) {
      for (var dr = -2; dr <= 2; dr++) {
        for (var dc = -2; dc <= 2; dc++) {
          var dark = (Math.abs(dr) === 2 || Math.abs(dc) === 2 || (dr === 0 && dc === 0));
          setFunc(cr + dr, cc + dc, dark);
        }
      }
    }

    drawFinder(0, 0);
    drawFinder(0, size - 7);
    drawFinder(size - 7, 0);

    var ap = ALIGN_POS[version];
    for (var i = 0; i < ap.length; i++) {
      for (var j = 0; j < ap.length; j++) {
        if ((i === 0 && j === 0) || (i === 0 && j === ap.length - 1) || (i === ap.length - 1 && j === 0)) continue;
        drawAlign(ap[i], ap[j]);
      }
    }

    for (var t = 8; t < size - 8; t++) {
      var darkTiming = (t % 2 === 0);
      setFunc(6, t, darkTiming);
      setFunc(t, 6, darkTiming);
    }

    // Dark module & dành chỗ Format Info
    setFunc(size - 8, 8, true);
    for (var f = 0; f < 9; f++) {
      if (f !== 6) { isFunc[8][f] = 1; isFunc[f][8] = 1; }
    }
    for (var f2 = 0; f2 < 8; f2++) {
      isFunc[8][size - 1 - f2] = 1;
      if (f2 < 7) isFunc[size - 1 - f2][8] = 1;
    }

    // Dành chỗ Version Info cho V7..V10
    if (version >= 7) {
      var vBits = VER_INFO[version];
      for (var v = 0; v < 18; v++) {
        var darkV = ((vBits >> v) & 1) === 1;
        var vr = Math.floor(v / 3);
        var vc = size - 11 + (v % 3);
        setFunc(vr, vc, darkV);
        setFunc(vc, vr, darkV);
      }
    }

    return { size: size, modules: modules, isFunc: isFunc };
  }

  function applyFormat(modules, size, maskId) {
    var fmt = FORMAT_M[maskId];
    // Copy 1 (quanh finder trên-trái): bit 14 (MSB) tại (8,0) -> bit 0 (LSB) tại (0,8)
    for (var i = 0; i <= 5; i++) modules[8][i] = (fmt >> (14 - i)) & 1;
    modules[8][7] = (fmt >> 8) & 1;
    modules[8][8] = (fmt >> 7) & 1;
    modules[7][8] = (fmt >> 6) & 1;
    for (var j = 0; j <= 5; j++) modules[5 - j][8] = (fmt >> (5 - j)) & 1;

    // Copy 2: dưới-trái (bit 14..8) và trên-phải (bit 7..0)
    for (var m = 0; m <= 6; m++) modules[size - 1 - m][8] = (fmt >> (14 - m)) & 1;
    for (var k = 0; k <= 7; k++) modules[8][size - 8 + k] = (fmt >> (7 - k)) & 1;
  }

  function placeData(mat, bits) {
    var size = mat.size;
    var bi = 0;
    var dir = -1;
    for (var col = size - 1; col >= 1; col -= 2) {
      if (col === 6) col--;
      for (var rowIdx = 0; rowIdx < size; rowIdx++) {
        var r = dir === -1 ? (size - 1 - rowIdx) : rowIdx;
        for (var dx = 0; dx < 2; dx++) {
          var c = col - dx;
          if (!mat.isFunc[r][c]) {
            mat.modules[r][c] = bi < bits.length ? bits[bi++] : 0;
          }
        }
      }
      dir = -dir;
    }
  }

  function maskMatch(maskId, r, c) {
    switch (maskId) {
      case 0: return (r + c) % 2 === 0;
      case 1: return r % 2 === 0;
      case 2: return c % 3 === 0;
      case 3: return (r + c) % 3 === 0;
      case 4: return (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0;
      case 5: return ((r * c) % 2 + (r * c) % 3) === 0;
      case 6: return (((r * c) % 2) + ((r * c) % 3)) % 2 === 0;
      case 7: return (((r + c) % 2) + ((r * c) % 3)) % 2 === 0;
    }
    return false;
  }

  function penaltyScore(modules, size) {
    var score = 0;
    var r, c, run, last;

    // Quy tắc 1: 5+ ô cùng màu liên tiếp theo hàng/cột
    for (r = 0; r < size; r++) {
      run = 1; last = modules[r][0];
      for (c = 1; c < size; c++) {
        if (modules[r][c] === last) { run++; if (run === 5) score += 3; else if (run > 5) score++; }
        else { run = 1; last = modules[r][c]; }
      }
    }
    for (c = 0; c < size; c++) {
      run = 1; last = modules[0][c];
      for (r = 1; r < size; r++) {
        if (modules[r][c] === last) { run++; if (run === 5) score += 3; else if (run > 5) score++; }
        else { run = 1; last = modules[r][c]; }
      }
    }

    // Quy tắc 2: khối 2x2 cùng màu
    for (r = 0; r < size - 1; r++) {
      for (c = 0; c < size - 1; c++) {
        var v = modules[r][c];
        if (v === modules[r][c + 1] && v === modules[r + 1][c] && v === modules[r + 1][c + 1]) score += 3;
      }
    }

    // Quy tắc 3: mẫu 1011101 + 4 trắng
    function match11(arr) {
      for (var i = 0; i <= arr.length - 11; i++) {
        if (arr[i] === 1 && arr[i + 1] === 0 && arr[i + 2] === 1 && arr[i + 3] === 1 && arr[i + 4] === 1 &&
            arr[i + 5] === 0 && arr[i + 6] === 1 && arr[i + 7] === 0 && arr[i + 8] === 0 && arr[i + 9] === 0 && arr[i + 10] === 0) return true;
        if (arr[i] === 0 && arr[i + 1] === 0 && arr[i + 2] === 0 && arr[i + 3] === 0 && arr[i + 4] === 1 &&
            arr[i + 5] === 0 && arr[i + 6] === 1 && arr[i + 7] === 1 && arr[i + 8] === 1 && arr[i + 9] === 0 && arr[i + 10] === 1) return true;
      }
      return false;
    }
    for (r = 0; r < size; r++) {
      if (match11(modules[r])) score += 40;
    }
    for (c = 0; c < size; c++) {
      var colArr = new Array(size);
      for (r = 0; r < size; r++) colArr[r] = modules[r][c];
      if (match11(colArr)) score += 40;
    }

    // Quy tắc 4: cân bằng tỉ lệ ô đen/trắng
    var dark = 0;
    for (r = 0; r < size; r++) for (c = 0; c < size; c++) if (modules[r][c]) dark++;
    var pct = (dark * 100) / (size * size);
    score += Math.floor(Math.abs(pct - 50) / 5) * 10;
    return score;
  }

  function encodeMatrix(text) {
    var bytes = toUtf8Bytes(text);
    var version = 0;
    for (var v = 1; v < VER_M.length; v++) {
      var headerBits = 4 + (v <= 9 ? 8 : 16);
      if (headerBits + bytes.length * 8 <= VER_M[v][0] * 8) {
        version = v;
        break;
      }
    }
    if (version === 0) {
      throw new Error('Nội dung QR quá dài (vượt quá Version 10).');
    }

    var cw = buildDataCodewords(bytes, version);
    var bits = buildFinalBits(cw, version);
    var base = createMatrix(version);
    placeData(base, bits);

    var bestMask = 0;
    var bestScore = Infinity;
    var bestModules = null;

    for (var m = 0; m < 8; m++) {
      var copy = base.modules.map(function (row) { return new Int8Array(row); });
      for (var r = 0; r < base.size; r++) {
        for (var c = 0; c < base.size; c++) {
          if (!base.isFunc[r][c] && maskMatch(m, r, c)) {
            copy[r][c] ^= 1;
          }
        }
      }
      applyFormat(copy, base.size, m);
      var sc = penaltyScore(copy, base.size);
      if (sc < bestScore) {
        bestScore = sc;
        bestMask = m;
        bestModules = copy;
      }
    }

    return { size: base.size, modules: bestModules };
  }

  function toSvg(text, pxSize) {
    var qr = encodeMatrix(text);
    var size = qr.size;
    var quiet = 4;
    var total = size + quiet * 2;
    var px = pxSize || 168;
    var parts = [];
    for (var r = 0; r < size; r++) {
      for (var c = 0; c < size; c++) {
        if (qr.modules[r][c]) {
          parts.push('M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z');
        }
      }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + total + ' ' + total + '" width="' + px + '" height="' + px + '" shape-rendering="crispEdges" role="img" aria-label="Mã QR vào phòng thách đấu">'
      + '<rect width="100%" height="100%" fill="#FFFFFF"/>'
      + '<path d="' + parts.join('') + '" fill="#000000"/>'
      + '</svg>';
  }

  function downloadPng(text, filename, pxSize) {
    var svgStr = toSvg(text, pxSize || 360);
    var blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = pxSize || 360;
      canvas.height = pxSize || 360;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      URL.revokeObjectURL(url);
      var a = document.createElement('a');
      a.download = filename || 'quizup-pin-qr.png';
      a.href = canvas.toDataURL('image/png');
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
    };
    img.src = url;
  }

  global.QrSvg = {
    toSvg: toSvg,
    downloadPng: downloadPng
  };
})(window);
