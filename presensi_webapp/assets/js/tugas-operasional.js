/**
 * Tugas Operasional Marbot & OB - SD Mentari Islamic School (TemanMIS)
 * Conditional Portal Widget (/menu/home), Workspace Tugas 4-Zona Waktu,
 * Ibadah 5 Waktu Wajib Foto, & Live Camera Anti-Galeri dengan Auto-Watermark + Google Drive.
 */
(function(window) {
  'use strict';

  function getApiBase() {
    const host = window.location.hostname || '';
    const path = window.location.pathname || '/';
    const pwIdx = path.indexOf('/presensi_webapp/');
    const sdmisIdx = path.indexOf('/sdmis/');
    const detectedPrefix = pwIdx !== -1
      ? path.substring(0, pwIdx + 1)
      : (sdmisIdx !== -1 ? path.substring(0, sdmisIdx + 7) : '/mis_dev/sdmis/');

    const isLocal = host === 'localhost' || host === '127.0.0.1' ||
      host.startsWith('192.168.') || host.startsWith('10.') || host.startsWith('172.');
    if (isLocal) {
      return window.location.origin + detectedPrefix + 'api/';
    }
    if (/^presensi\./i.test(host)) {
      return window.location.protocol + '//' + host.replace(/^presensi\./i, '') + '/api/';
    }
    const prodPrefix = pwIdx !== -1
      ? path.substring(0, pwIdx + 1)
      : (sdmisIdx !== -1 ? path.substring(0, sdmisIdx + 7) : '/');
    return window.location.origin + prodPrefix + 'api/';
  }

  const API_BASE = getApiBase();

  const opState = {
    userId: null,
    dashboard: null,
    selectedUnitId: null,
    serverOffsetMs: 0,
    isLoading: false,
    lastRenderSig: '',
    nativeRefs: { masuk: null, pulang: null, izin: null },
    modalMode: null, // 'tugas' | 'custom' | 'ibadah' | 'rekap'
    modalTarget: null,
    stream: null,
    facingMode: 'environment',
    capturedBase64: '',
    isSubmitting: false,
    lastSubmitPayload: null
  };

  function toast(title, msg, type = 'success') {
    if (window.FaceBiometric && typeof window.FaceBiometric.showToast === 'function') {
      window.FaceBiometric.showToast(title, msg, type);
      return;
    }
    alert(title + ': ' + msg);
  }

  async function resolveCurrentUser() {
    if (window.FaceBiometric && typeof window.FaceBiometric.getCurrentUser === 'function') {
      return await window.FaceBiometric.getCurrentUser();
    }
    for (let i = 0; i < localStorage.length; i++) {
      const k = localStorage.key(i);
      if (k && k.includes('storage_auth')) {
        try {
          const val = JSON.parse(localStorage.getItem(k));
          if (val && val.pegawai_id) return val;
        } catch (e) {}
      }
    }
    return null;
  }

  async function apiPost(endpoint, payload, timeoutMs = 25000) {
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timer = controller ? setTimeout(() => controller.abort(), timeoutMs) : null;
    try {
      const res = await fetch(API_BASE + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        signal: controller ? controller.signal : undefined
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return await res.json();
    } catch (err) {
      if (err && err.name === 'AbortError') {
        throw new Error('Koneksi lambat / timeout. Tekan Kirim Ulang tanpa mengulang foto.');
      }
      throw err;
    } finally {
      if (timer) clearTimeout(timer);
    }
  }

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function fmtRupiah(n) {
    return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
  }

  function getSyncedNow() {
    return new Date(Date.now() + opState.serverOffsetMs);
  }

  function formatWibClock(dt) {
    const pad = n => String(n).padStart(2, '0');
    return pad(dt.getHours()) + ':' + pad(dt.getMinutes()) + ':' + pad(dt.getSeconds()) + ' WIB';
  }

  async function fetchDashboard(unitId = null) {
    if (!opState.userId || opState.isLoading) return;
    opState.isLoading = true;
    try {
      const data = await apiPost('rest_post/tugas_dashboard', {
        id: opState.userId,
        unit_id: unitId || opState.selectedUnitId || 0
      }, 15000);
      if (data && data.status && data.is_operasional) {
        opState.dashboard = data;
        opState.lastRenderSig = '';
        if (data.active_unit) opState.selectedUnitId = data.active_unit.unit_id;
        if (data.server_now && data.server_now.ts) {
          opState.serverOffsetMs = (data.server_now.ts * 1000) - Date.now();
        }
        renderHomeWidget(true);
        const ws = document.getElementById('op-workspace-overlay');
        if (ws && ws.classList.contains('active')) {
          renderWorkspaceBody();
        }
      } else {
        opState.dashboard = { is_operasional: false };
        opState.lastRenderSig = '';
        hideHomeWidget();
      }
    } catch (e) {
      console.warn('Operasional dashboard fetch error:', e);
    } finally {
      opState.isLoading = false;
    }
  }

  function isOwnPortalNode(el) {
    return !!(el && (
      el.id === 'face-id-home-card' ||
      el.id === 'op-home-card' ||
      el.id === 'op-inline-portal' ||
      el.id === 'op-workspace-overlay' ||
      el.id === 'op-submit-modal'
    ));
  }

  function normTxt(el) {
    return ((el && (el.innerText || el.textContent)) || '').replace(/\s+/g, ' ').trim();
  }

  function findNativeActionEl(contentCard, regex) {
    if (!contentCard) return null;
    const candidates = contentCard.querySelectorAll('ion-card, button, a, div, p, span');
    let best = null;
    for (let i = 0; i < candidates.length; i++) {
      const el = candidates[i];
      if (el.closest('#face-id-home-card, #op-home-card, #op-inline-portal')) continue;
      const t = normTxt(el);
      if (regex.test(t)) {
        // Naik ke parent card clickable terdekat jika parent teksnya masih hanya nama tombol ini
        let target = el;
        while (
          target.parentElement &&
          target.parentElement !== contentCard &&
          !isOwnPortalNode(target.parentElement) &&
          normTxt(target.parentElement).length <= 28 &&
          regex.test(normTxt(target.parentElement))
        ) {
          target = target.parentElement;
        }
        best = target;
        break;
      }
    }
    return best;
  }

  function toggleTeacherTiles(container, hide) {
    if (!container || !container.children) return;
    const tileRe = /Absen\s*(Masuk|Pulang|Istirahat|S\.?\s*Istirahat)|Request\s*Izin/i;
    const keepRe = /Tanggal\s|Status\s/i;
    for (let i = 0; i < container.children.length; i++) {
      const ch = container.children[i];
      if (isOwnPortalNode(ch)) continue;
      if (!hide) {
        ch.classList.remove('op-teacher-hidden');
        if (ch.querySelectorAll) {
          ch.querySelectorAll('.op-teacher-hidden').forEach(sub => sub.classList.remove('op-teacher-hidden'));
        }
        continue;
      }
      const hasOwn = !!(ch.querySelector && ch.querySelector('#face-id-home-card, #op-home-card, #op-inline-portal'));
      const txt = normTxt(ch);
      if (hasOwn || (tileRe.test(txt) && keepRe.test(txt))) {
        ch.classList.remove('op-teacher-hidden');
        toggleTeacherTiles(ch, true);
      } else if (tileRe.test(txt)) {
        ch.classList.add('op-teacher-hidden');
      }
    }
  }

  function syncNativeControlsAndVisibility(contentCard, shouldHide) {
    if (!contentCard) return;
    if (shouldHide) {
      const m = findNativeActionEl(contentCard, /^absen\s+masuk$/i);
      const p = findNativeActionEl(contentCard, /^absen\s+pulang$/i);
      const iz = findNativeActionEl(contentCard, /^request\s+izin$/i);
      if (m) opState.nativeRefs.masuk = m;
      if (p) opState.nativeRefs.pulang = p;
      if (iz) opState.nativeRefs.izin = iz;
    }
    toggleTeacherTiles(contentCard, shouldHide);
  }

  function triggerAbsen(mode) {
    const home = document.querySelector('app-home:not(.ion-page-hidden)') || document.querySelector('app-home');
    const contentCard = home ? home.querySelector('.content-card') : null;
    const rx = mode === 'pulang' ? /^absen\s+pulang$/i : /^absen\s+masuk$/i;
    let target = opState.nativeRefs[mode];
    if (!target || !document.contains(target)) {
      target = findNativeActionEl(contentCard, rx);
      opState.nativeRefs[mode] = target;
    }
    if (target) {
      target.click();
    } else {
      toast('Tombol Presensi Belum Siap', 'Tunggu sebentar agar modul presensi selesai dimuat, lalu coba lagi.', 'warning');
    }
  }

  function triggerTab(tabKey) {
    const candidates = Array.from(document.querySelectorAll('ion-tab-button'));
    let match = candidates.find(b => (b.getAttribute('tab') || '').toLowerCase() === tabKey);
    if (!match) {
      const labelRx = tabKey === 'request' ? /izin|request/i : /riwayat|history|kalender/i;
      match = candidates.find(b => labelRx.test(normTxt(b)));
    }
    if (match) {
      match.click();
      return;
    }
    if (tabKey === 'request' && opState.nativeRefs.izin && document.contains(opState.nativeRefs.izin)) {
      opState.nativeRefs.izin.click();
      return;
    }
    const targetPath = tabKey === 'request' ? '/menu/request' : '/menu/history';
    window.history.pushState({}, '', targetPath);
    window.dispatchEvent(new PopStateEvent('popstate'));
  }

  function hideHomeWidget() {
    const el = document.getElementById('op-home-card');
    if (el) el.style.display = 'none';
    const inlinePortal = document.getElementById('op-inline-portal');
    if (inlinePortal) inlinePortal.style.display = 'none';
    document.querySelectorAll('app-home .content-card').forEach(cc => toggleTeacherTiles(cc, false));
  }

  function buildDashboardSignature(d) {
    const u = d.active_unit || {};
    const tStr = (d.tugas || []).map(t => `${t.tugas_id}:${t.ui_state}:${t.log ? t.log.status_approval : ''}`).join('|');
    const iStr = (d.ibadah || []).map(i => `${i.waktu_sholat}:${i.ui_state}:${i.log ? i.log.status_approval : ''}`).join('|');
    const cStr = (d.custom_logs || []).map(c => `${c.log_id}:${c.status_approval}`).join('|');
    return `${d.pegawai ? d.pegawai.pegawai_id : ''}_${u.unit_id}_${tStr}_${iStr}_${cStr}_${d.gdrive_connected ? 1 : 0}`;
  }

  function renderHomeWidget(forceRender = false) {
    const d = opState.dashboard;
    if (!d || !d.is_operasional) {
      hideHomeWidget();
      return;
    }
    const home = document.querySelector('app-home:not(.ion-page-hidden)') || document.querySelector('app-home');
    if (!home) return;
    const contentCard = home.querySelector('.content-card');
    if (!contentCard) return;

    syncNativeControlsAndVisibility(contentCard, true);

    let card = document.getElementById('op-home-card');
    if (!card) {
      card = document.createElement('div');
      card.id = 'op-home-card';
      card.className = 'op-home-card';
    }
    let portal = document.getElementById('op-inline-portal');
    if (!portal) {
      portal = document.createElement('div');
      portal.id = 'op-inline-portal';
      portal.className = 'op-inline-portal';
    }

    const faceCard = document.getElementById('face-id-home-card');
    if (faceCard && faceCard.parentElement === contentCard) {
      if (card.previousElementSibling !== faceCard) {
        faceCard.insertAdjacentElement('afterend', card);
      }
    } else if (card.parentElement !== contentCard) {
      contentCard.insertBefore(card, contentCard.firstElementChild);
    }
    if (portal.previousElementSibling !== card) {
      card.insertAdjacentElement('afterend', portal);
    }

    const sig = buildDashboardSignature(d);
    if (!forceRender && sig === opState.lastRenderSig && card.innerHTML !== '' && portal.innerHTML !== '') {
      card.style.display = 'block';
      portal.style.display = 'block';
      return;
    }
    opState.lastRenderSig = sig;

    const u = d.active_unit;
    const sm = d.summary;
    const peg = d.pegawai || {};
    const showIbadahStat = !!(u.has_ibadah_5_waktu && peg.unit_is_marbot);

    let themeCls = 'op-home-card';
    let rolePillTxt = '🕌 PORTAL KHUSUS MARBOT MASJID';
    if (peg.unit_is_marbot && peg.unit_is_ob) {
      themeCls = 'op-home-card both-theme';
      rolePillTxt = '🕌🧹 PORTAL MARBOT & OFFICE BOY';
    } else if (!peg.unit_is_marbot && peg.unit_is_ob) {
      themeCls = 'op-home-card ob-theme';
      rolePillTxt = '🧹 PORTAL KHUSUS OFFICE BOY (OB)';
    }
    card.className = themeCls;

    const honorHtml = d.honor_summary
      ? `<div style="font-size:11.5px; margin-top:8px; background:rgba(0,0,0,0.18); padding:6px 10px; border-radius:8px;">
           💰 Estimasi Honor Sah (${escHtml(d.honor_summary.nama_periode)}): <b>${fmtRupiah(d.honor_summary.total_honor_valid)}</b> (${d.honor_summary.jumlah_tugas_valid} giat)
         </div>`
      : '';

    card.innerHTML = `
      <div class="op-home-top">
        <div>
          <span class="op-role-pill">${rolePillTxt}</span>
          <div class="op-home-title">${escHtml(u.nama_unit)}</div>
          <p class="op-home-sub">${escHtml(peg.nama_pegawai)} &bull; <span id="opLiveClockInline">${formatWibClock(getSyncedNow())}</span></p>
        </div>
        <span class="op-drive-pill ${d.gdrive_connected ? '' : 'off'}">${d.gdrive_connected ? '☁️ Drive OK' : '⚠️ Drive Off'}</span>
      </div>
      <div class="op-home-stats">
        ${showIbadahStat ? `
          <div class="op-stat-mini">
            <div class="lbl">🕌 Ibadah 5 Waktu</div>
            <div class="val">${sm.ibadah_done}/${sm.ibadah_total}</div>
          </div>` : ''}
        <div class="op-stat-mini" style="${showIbadahStat ? '' : 'grid-column: span 2;'}">
          <div class="lbl">${peg.unit_is_marbot && !peg.unit_is_ob ? '🕌🧹 Tugas Masjid Saya' : '🧹 Daftar Tugas Saya'}</div>
          <div class="val">${sm.tugas_done}/${sm.tugas_total}</div>
        </div>
      </div>
      ${honorHtml}
      <div class="op-quick-actions">
        <button type="button" class="op-qa-btn masuk" onclick="window.TugasOperasional.triggerAbsen('masuk')">
          <span class="qa-ico">🟢</span><span>Absen Masuk</span>
        </button>
        <button type="button" class="op-qa-btn pulang" onclick="window.TugasOperasional.triggerAbsen('pulang')">
          <span class="qa-ico">🟠</span><span>Absen Pulang</span>
        </button>
        <button type="button" class="op-qa-btn izin" onclick="window.TugasOperasional.triggerTab('request')">
          <span class="qa-ico">📝</span><span>Ajukan Izin</span>
        </button>
        <button type="button" class="op-qa-btn riwayat" onclick="window.TugasOperasional.triggerTab('history')">
          <span class="qa-ico">📅</span><span>Riwayat</span>
        </button>
      </div>
    `;
    card.style.display = 'block';

    portal.innerHTML = buildOperasionalSectionsHtml(d, true);
    portal.style.display = 'block';
  }

  function ensureShellElements() {
    if (!document.getElementById('op-workspace-overlay')) {
      const ws = document.createElement('div');
      ws.id = 'op-workspace-overlay';
      ws.className = 'op-overlay';
      ws.innerHTML = `
        <div class="op-ws-header">
          <div>
            <h3 class="op-ws-title" id="opWsUnitTitle">Tugas Operasional</h3>
            <p class="op-ws-sub" id="opWsUnitSub">Memuat...</p>
          </div>
          <div style="display:flex; align-items:center; gap:8px;">
            <span class="op-drive-pill" id="opWsDriveBadge">Drive: ...</span>
            <button type="button" class="op-close-btn" id="opWsCloseBtn">&times;</button>
          </div>
        </div>
        <div class="op-ws-body" id="opWsBody"></div>
        <div class="op-ws-footer">
          <button type="button" class="op-btn primary" style="flex:1; padding:11px;" id="opBtnViewRekap">📄 Lihat &amp; Salin Rekap Harian</button>
          <button type="button" class="op-btn outline" style="padding:11px;" id="opBtnRefreshWs">🔄</button>
        </div>
      `;
      document.body.appendChild(ws);
      document.getElementById('opWsCloseBtn').onclick = closeWorkspace;
      document.getElementById('opBtnRefreshWs').onclick = () => fetchDashboard(opState.selectedUnitId);
      document.getElementById('opBtnViewRekap').onclick = openRekapModal;
    }

    if (!document.getElementById('op-submit-modal')) {
      const mb = document.createElement('div');
      mb.id = 'op-submit-modal';
      mb.className = 'op-modal-backdrop';
      mb.innerHTML = `
        <div class="op-modal-sheet">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <div>
              <div style="font-size:11px; font-weight:800; color:#059669; text-transform:uppercase;" id="opModalTag">BUKTI KERJA LIVE</div>
              <h4 style="margin:2px 0 0 0; font-size:15px; font-weight:800; color:#0f172a;" id="opModalTitle">-</h4>
            </div>
            <button type="button" id="opModalCloseX" style="border:none; background:#f1f5f9; border-radius:50%; width:30px; height:30px; font-size:16px; cursor:pointer;">&times;</button>
          </div>
          <div id="opModalContent"></div>
        </div>
      `;
      document.body.appendChild(mb);
      document.getElementById('opModalCloseX').onclick = closeModal;
    }
  }

  function openWorkspace() {
    ensureShellElements();
    const ws = document.getElementById('op-workspace-overlay');
    ws.classList.add('active');
    renderWorkspaceBody();
    fetchDashboard(opState.selectedUnitId);
  }

  function closeWorkspace() {
    stopCamera();
    const ws = document.getElementById('op-workspace-overlay');
    if (ws) ws.classList.remove('active');
  }

  function buildOperasionalSectionsHtml(d, isInlineMode = false) {
    const u = d.active_unit;
    const peg = d.pegawai || {};
    const showIbadahSection = !!(u.has_ibadah_5_waktu && peg.unit_is_marbot && d.ibadah && d.ibadah.length > 0);

    let unitSwitcher = '';
    if (d.accessible_units && d.accessible_units.length > 1) {
      unitSwitcher = `<div class="op-unit-tabs">` +
        d.accessible_units.map(un =>
          `<button type="button" class="op-btn ${un.unit_id === u.unit_id ? 'primary' : 'outline'}" onclick="window.TugasOperasional.switchUnit(${un.unit_id})">${escHtml(un.nama_unit)}</button>`
        ).join('') + `</div>`;
    }

    const liburBanner = u.day_status && u.day_status.is_libur
      ? `<div style="background:#dbeafe; color:#1e40af; padding:10px 12px; border-radius:10px; font-size:12px; margin-bottom:12px;">
           🏖️ <strong>Hari Libur Operasional:</strong> ${escHtml(u.day_status.reason)}
         </div>`
      : '';

    let ibadahHtml = '';
    if (showIbadahSection) {
      const ibRows = d.ibadah.map(ib => {
        const lg = ib.log;
        let cls = 'op-item';
        let badge = `<span class="op-badge blue">⏰ ${ib.jam_mulai} - ${ib.jam_selesai} WIB</span>`;
        let actionHtml = '';

        if (lg && lg.status_approval !== 'ditolak') {
          cls += lg.status_approval === 'menunggu' ? ' late-pending' : ' done';
          const appBadge = lg.status_approval === 'disetujui'
            ? `<span class="op-badge green">✓ Disetujui (${fmtRupiah(lg.nominal_honor_snapshot)})</span>`
            : `<span class="op-badge amber">⏳ Telat — Menunggu ACC Admin</span>`;
          badge += ' ' + appBadge;
          if (lg.gdrive_web_view_link) {
            actionHtml = `<a href="${escHtml(lg.gdrive_web_view_link)}" target="_blank" class="op-btn outline">Lihat Foto Drive</a>`;
          }
        } else {
          if (lg && lg.status_approval === 'ditolak') {
            cls += ' rejected';
            badge += ` <span class="op-badge red">❌ Ditolak: ${escHtml(lg.alasan_tolak)}</span>`;
          }
          if (ib.ui_state === 'libur') {
            actionHtml = `<span class="op-badge blue">Libur</span>`;
          } else if (ib.ui_state === 'locked_early') {
            actionHtml = `<button type="button" class="op-btn locked" disabled>🔒 Buka ${ib.jam_mulai}</button>`;
          } else if (ib.ui_state === 'locked_expired') {
            actionHtml = `<span class="op-badge red">⛔ Terlewat</span>`;
          } else if (ib.ui_state === 'open_late') {
            actionHtml = `<button type="button" class="op-btn warning" onclick="window.TugasOperasional.openIbadah('${ib.waktu_sholat}')">⚠️ Lapor Telat</button>`;
          } else {
            actionHtml = `<button type="button" class="op-btn primary" onclick="window.TugasOperasional.openIbadah('${ib.waktu_sholat}')">📸 Lapor Sholat</button>`;
          }
        }

        const detLine = lg
          ? `Adzan: <b>${escHtml(lg.nama_adzan_snapshot)}</b> &bull; Imam: <b>${escHtml(lg.nama_imam || '-')}</b> (${String(lg.waktu_lapor).substring(11, 16)} WIB)`
          : (ib.nominal_honor > 0 ? `Honor Sah: <b>${fmtRupiah(ib.nominal_honor)}</b>` : 'Wajib foto bukti kamera live');

        return `
          <div class="${cls}">
            <div class="op-item-main">
              <div class="op-item-title">${escHtml(ib.label)}</div>
              <div class="op-item-meta">${detLine}</div>
              <div class="op-badges">${badge}</div>
            </div>
            <div>${actionHtml}</div>
          </div>`;
      }).join('');

      ibadahHtml = `
        <div class="op-card">
          <div class="op-card-hd">
            <div>
              <h4>🕌 IBADAH 5 WAKTU (ADZAN &amp; IMAM)</h4>
              <p>Wajib foto bukti kamera live sesuai jam sholat</p>
            </div>
          </div>
          ${ibRows}
        </div>`;
    }

    const tugasRows = (d.tugas || []).map(tk => {
      const lg = tk.log;
      let cls = 'op-item';
      const isFlex = tk.pakai_jam_tugas === 'n';
      let badge = isFlex
        ? `<span class="op-badge cyan">⏰ Fleksibel Sepanjang Hari</span>`
        : `<span class="op-badge blue">🕒 ${tk.jam_mulai} - ${tk.jam_selesai} WIB</span>`;

      if (tk.is_personal_target) {
        badge += ` <span class="op-badge purple">📌 Tugas Khusus Saya</span>`;
      } else {
        badge += ` <span class="op-badge gray">👥 Tim Unit</span>`;
      }
      if (tk.mode_klaim === 'per_orang') {
        badge += ` <span class="op-badge gray">👤 Lapor Individu</span>`;
      }
      if (tk.jenis_bukti === 'wajib_foto') {
        badge += ` <span class="op-badge gray">📷 Wajib Foto</span>`;
      }

      let actionHtml = '';
      if (lg && lg.status_approval !== 'ditolak') {
        cls += lg.status_approval === 'menunggu' ? ' late-pending' : ' done';
        badge += lg.status_approval === 'disetujui'
          ? ` <span class="op-badge green">✓ Sah (${fmtRupiah(lg.nominal_honor_snapshot)})</span>`
          : ` <span class="op-badge amber">⏳ Telat — Menunggu ACC Admin</span>`;
        if (lg.gdrive_web_view_link) {
          actionHtml = `<a href="${escHtml(lg.gdrive_web_view_link)}" target="_blank" class="op-btn outline">Lihat Foto Drive</a>`;
        } else {
          actionHtml = `<span class="op-badge green">✓ Selesai</span>`;
        }
      } else {
        if (lg && lg.status_approval === 'ditolak') {
          cls += ' rejected';
          badge += ` <span class="op-badge red">❌ Ditolak: ${escHtml(lg.alasan_tolak)}</span>`;
        }
        if (tk.ui_state === 'libur') {
          actionHtml = `<span class="op-badge blue">Libur</span>`;
        } else if (tk.ui_state === 'locked_early') {
          actionHtml = `<button type="button" class="op-btn locked" disabled>🔒 Buka ${tk.jam_mulai}</button>`;
        } else if (tk.ui_state === 'locked_expired') {
          actionHtml = `<span class="op-badge red">⛔ Terlewat (Rp 0)</span>`;
        } else if (tk.ui_state === 'open_late') {
          actionHtml = `<button type="button" class="op-btn warning" onclick="window.TugasOperasional.openTugas(${tk.tugas_id})">⚠️ Lapor Telat</button>`;
        } else {
          actionHtml = `<button type="button" class="op-btn primary" onclick="window.TugasOperasional.openTugas(${tk.tugas_id})">📸 Kerjakan</button>`;
        }
      }

      const defaultMeta = tk.nominal_honor > 0
        ? `Honor: <b>${fmtRupiah(tk.nominal_honor)}</b>`
        : escHtml(tk.deskripsi || (isFlex ? 'Fleksibel dikerjakan kapan saja hari ini' : 'Kerjakan sesuai rentang jam tugas'));
      const subLine = lg
        ? `Oleh <b>${escHtml(lg.nama_pelaksana)}</b> (${String(lg.waktu_selesai).substring(11, 16)} WIB)${lg.catatan ? ' — "' + escHtml(lg.catatan) + '"' : ''}`
        : defaultMeta;

      return `
        <div class="${cls}">
          <div class="op-item-main">
            <div class="op-item-title">${escHtml(tk.judul_tugas)}</div>
            <div class="op-item-meta">${subLine}</div>
            <div class="op-badges">${badge}</div>
          </div>
          <div>${actionHtml}</div>
        </div>`;
    }).join('');

    const customRows = (d.custom_logs || []).map(cl => `
      <div class="op-item ${cl.status_approval === 'disetujui' ? 'done' : 'late-pending'}">
        <div class="op-item-main">
          <div class="op-item-title">[Tambahan] ${escHtml(cl.judul_tugas_snapshot)}</div>
          <div class="op-item-meta">Oleh <b>${escHtml(cl.nama_pelaksana)}</b> (${String(cl.waktu_selesai).substring(11, 16)} WIB)</div>
          <div class="op-badges">
            <span class="op-badge ${cl.status_approval === 'disetujui' ? 'green' : 'amber'}">${cl.status_approval === 'disetujui' ? 'Disetujui' : 'Menunggu Tinjauan Admin'}</span>
          </div>
        </div>
        ${cl.gdrive_web_view_link ? `<a href="${escHtml(cl.gdrive_web_view_link)}" target="_blank" class="op-btn outline">Lihat Drive</a>` : ''}
      </div>
    `).join('');

    const taskHdClass = (!peg.unit_is_marbot && peg.unit_is_ob) ? 'op-card-hd ob-hd' : 'op-card-hd dark';
    const taskHdTitle = (!peg.unit_is_marbot && peg.unit_is_ob) ? '🧹 DAFTAR TUGAS OB & KEBERSIHAN' : '🧹 KEBERSIHAN & TUGAS OPERASIONAL';

    const inlineFooter = isInlineMode
      ? `<div class="op-inline-footer-bar">
           <button type="button" class="op-btn primary" style="flex:1;" onclick="window.TugasOperasional.openRekap()">📄 Salin Rekap Harian</button>
           <button type="button" class="op-btn outline" onclick="window.TugasOperasional.refresh()">🔄 Muat Ulang</button>
         </div>`
      : '';

    return `
      ${unitSwitcher}
      ${!isInlineMode ? `
        <div class="op-card" style="padding:10px 14px; background:#ffffff;">
          <div style="font-size:11px; color:#64748b; font-weight:700;">PETUGAS LOGIN AKTIF</div>
          <div style="font-size:14px; font-weight:800; color:#0f172a;">👤 ${escHtml(d.pegawai.nama_pegawai)}</div>
        </div>` : ''}
      ${liburBanner}
      ${ibadahHtml}
      <div class="op-card">
        <div class="${taskHdClass}">
          <div>
            <h4>${taskHdTitle}</h4>
            <p>Foto live ber-watermark otomatis tersimpan ke Google Drive</p>
          </div>
          ${d.config.allow_custom_tugas ? `<button type="button" class="op-btn primary" onclick="window.TugasOperasional.openCustom()">+ Custom Tugas</button>` : ''}
        </div>
        ${tugasRows || '<div style="padding:16px; text-align:center; font-size:12.5px; color:#64748b;">Tidak ada daftar tugas untuk Anda hari ini.</div>'}
        ${customRows}
      </div>
      ${inlineFooter}
    `;
  }

  function renderWorkspaceBody() {
    const d = opState.dashboard;
    if (!d || !d.is_operasional) return;
    const u = d.active_unit;
    const body = document.getElementById('opWsBody');
    document.getElementById('opWsUnitTitle').textContent = u.nama_unit;
    document.getElementById('opWsUnitSub').innerHTML = `${escHtml(u.keterangan_lokasi || '')} &bull; <span id="opLiveClock">${formatWibClock(getSyncedNow())}</span>`;
    const db = document.getElementById('opWsDriveBadge');
    db.textContent = d.gdrive_connected ? '☁️ Drive: Terhubung' : '⚠️ Drive Belum Aktif';
    db.className = 'op-drive-pill ' + (d.gdrive_connected ? '' : 'off');
    body.innerHTML = buildOperasionalSectionsHtml(d, false);
  }

  function openTugas(tugasId) {
    const tk = (opState.dashboard.tugas || []).find(t => t.tugas_id === tugasId);
    if (!tk) return;
    opState.modalMode = 'tugas';
    opState.modalTarget = tk;
    opState.capturedBase64 = '';
    const isLate = tk.window && tk.window.is_late;

    ensureShellElements();
    document.getElementById('opModalTag').textContent = isLate ? 'LAPORAN TELAT (BUTUH ACC ADMIN)' : 'BUKTI KERJA LAPANGAN';
    document.getElementById('opModalTitle').textContent = tk.judul_tugas;
    document.getElementById('opModalContent').innerHTML = `
      ${isLate ? `<div class="op-alert-late">⚠️ Anda melewati jam batas (<b>${tk.jam_selesai} WIB</b>). Laporan tetap tersimpan ke Google Drive, namun <b>wajib mengisi alasan telat</b> dan menunggu persetujuan Admin sebelum masuk hitungan honor.</div>` : ''}
      ${tk.jenis_bukti === 'wajib_foto' ? renderCameraBlockHtml() : `<div style="padding:8px 10px; background:#f8fafc; border-radius:8px; font-size:12px; margin-bottom:10px;">Tugas Checklist (Foto opsional — dapat jepret jika perlu)</div>` + renderCameraBlockHtml()}
      <div class="op-field">
        <label>${isLate ? 'Alasan Keterlambatan (Wajib diisi)*' : 'Catatan Kondisi Lapangan (Opsional)'}</label>
        <textarea id="opInputCatatan" rows="2" placeholder="${isLate ? 'Jelaskan mengapa melewati jam tugas...' : 'Misal: Lantai sudah dipel wangi & bersih'}"></textarea>
      </div>
      <button type="button" class="op-btn primary" style="width:100%; padding:12px;" id="opBtnSubmitForm">
        ☁️ Upload ke Google Drive &amp; Simpan
      </button>
      <div class="op-retry-box" id="opRetryBox"></div>
    `;
    document.getElementById('op-submit-modal').classList.add('active');
    startCamera();
    bindCameraAndSubmit(() => submitTugasForm());
  }

  function openCustom() {
    opState.modalMode = 'custom';
    opState.modalTarget = null;
    opState.capturedBase64 = '';
    ensureShellElements();
    document.getElementById('opModalTag').textContent = 'TUGAS TAMBAHAN INSIDENTAL';
    document.getElementById('opModalTitle').textContent = 'Tambah & Laporkan Tugas Ekstra';
    document.getElementById('opModalContent').innerHTML = `
      <div class="op-field">
        <label>Nama Pekerjaan Tambahan *</label>
        <input type="text" id="opCustomJudul" placeholder="Misal: Kuras Toren Air / Pasang Tenda Kegiatan">
      </div>
      ${renderCameraBlockHtml()}
      <div class="op-field">
        <label>Catatan Lapangan (Opsional)</label>
        <textarea id="opInputCatatan" rows="2" placeholder="Keterangan pekerjaan tambahan..."></textarea>
      </div>
      <button type="button" class="op-btn primary" style="width:100%; padding:12px;" id="opBtnSubmitForm">
        ☁️ Upload ke Google Drive &amp; Ajukan Tinjauan Admin
      </button>
      <div class="op-retry-box" id="opRetryBox"></div>
    `;
    document.getElementById('op-submit-modal').classList.add('active');
    startCamera();
    bindCameraAndSubmit(() => submitCustomForm());
  }

  function openIbadah(waktuSholat) {
    const ib = (opState.dashboard.ibadah || []).find(i => i.waktu_sholat === waktuSholat);
    if (!ib) return;
    opState.modalMode = 'ibadah';
    opState.modalTarget = ib;
    opState.capturedBase64 = '';
    const isLate = ib.window && ib.window.is_late;
    const d = opState.dashboard;

    const muadzinOpts = (d.staff_marbot || []).map(st =>
      `<option value="${st.pegawai_id}" ${Number(st.pegawai_id) === Number(d.pegawai.pegawai_id) ? 'selected' : ''}>${escHtml(st.nama_pegawai)}</option>`
    ).join('') || `<option value="${d.pegawai.pegawai_id}">${escHtml(d.pegawai.nama_pegawai)}</option>`;

    const imamOpts = (d.imam_options || []).map(im => `<option value="${escHtml(im)}">`).join('');

    ensureShellElements();
    document.getElementById('opModalTag').textContent = isLate ? 'IBADAH TELAT (BUTUH ACC ADMIN)' : 'LAPORAN IBADAH 5 WAKTU (WAJIB FOTO)';
    document.getElementById('opModalTitle').textContent = 'Waktu Sholat ' + ib.label + ` (${ib.jam_mulai} - ${ib.jam_selesai} WIB)`;
    document.getElementById('opModalContent').innerHTML = `
      ${isLate ? `<div class="op-alert-late">⚠️ Melewati jam batas (${ib.jam_selesai} WIB). Wajib mengisi alasan keterlambatan untuk Persetujuan Admin.</div>` : ''}
      <div class="op-field">
        <label>Petugas Adzan (Muadzin)</label>
        <select id="opIbAdzan">${muadzinOpts}</select>
      </div>
      <div class="op-field">
        <label>Imam Sholat Rawatib</label>
        <input type="text" id="opIbImam" list="opImamList" placeholder="Pilih atau ketik nama Imam...">
        <datalist id="opImamList">${imamOpts}</datalist>
      </div>
      ${ib.kebijakan_foto !== 'tanpa_foto' ? renderCameraBlockHtml() : ''}
      <div class="op-field">
        <label>${isLate ? 'Alasan Keterlambatan (Wajib diisi)*' : 'Status / Catatan (Opsional)'}</label>
        <input type="text" id="opInputCatatan" placeholder="${isLate ? 'Jelaskan alasan terlambat melapor...' : 'Contoh: Tepat waktu, jamaah ramai'}">
      </div>
      <button type="button" class="op-btn primary" style="width:100%; padding:12px;" id="opBtnSubmitForm">
        ☁️ Upload ke Google Drive &amp; Simpan Ibadah
      </button>
      <div class="op-retry-box" id="opRetryBox"></div>
    `;
    document.getElementById('op-submit-modal').classList.add('active');
    if (ib.kebijakan_foto !== 'tanpa_foto') {
      startCamera();
      bindCameraAndSubmit(() => submitIbadahForm());
    } else {
      document.getElementById('opBtnSubmitForm').onclick = submitIbadahForm;
    }
  }

  function renderCameraBlockHtml() {
    return `
      <div class="op-cam-box">
        <video id="opCamVideo" autoplay playsinline muted></video>
        <img id="opCamPreview" style="display:none;" alt="Pratinjau Watermark">
      </div>
      <div class="op-cam-actions">
        <button type="button" class="op-btn primary" style="flex:1;" id="opBtnSnap">📸 Jepret Foto Real-Time</button>
        <button type="button" class="op-btn outline" id="opBtnFlip">🔄 Balik Kamera</button>
        <button type="button" class="op-btn outline" id="opBtnRetake" style="display:none;">📷 Foto Ulang</button>
      </div>
      <div style="font-size:11px; color:#64748b; margin-bottom:10px;">
        🔒 Kamera langsung aktif tanpa opsi galeri. Watermark tanggal, jam WIB, petugas &amp; tugas tercetak otomatis sebelum masuk Google Drive.
      </div>
    `;
  }

  async function startCamera() {
    stopCamera();
    const vid = document.getElementById('opCamVideo');
    if (!vid || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      toast('Kamera Tidak Tersedia', 'Pastikan situs dibuka melalui HTTPS dan izin kamera browser diaktifkan.', 'error');
      return;
    }
    try {
      opState.stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: opState.facingMode }, width: { ideal: 1280 }, height: { ideal: 960 } },
        audio: false
      });
      vid.srcObject = opState.stream;
      vid.style.display = 'block';
      const prev = document.getElementById('opCamPreview');
      if (prev) prev.style.display = 'none';
    } catch (err) {
      toast('Akses Kamera Diblokir', 'Izinkan akses kamera pada browser untuk mengambil bukti foto langsung.', 'error');
    }
  }

  function stopCamera() {
    if (opState.stream) {
      opState.stream.getTracks().forEach(t => t.stop());
      opState.stream = null;
    }
  }

  function snapWithWatermark() {
    const vid = document.getElementById('opCamVideo');
    const prev = document.getElementById('opCamPreview');
    if (!vid || !vid.videoWidth) {
      toast('Kamera Belum Siap', 'Tunggu sejenak hingga gambar kamera tampil.', 'warning');
      return;
    }

    const cfg = (opState.dashboard && opState.dashboard.config) || { max_image_width: 1024, jpeg_quality: 80, watermark_enabled: true };
    const maxW = cfg.max_image_width || 1024;
    const scale = vid.videoWidth > maxW ? (maxW / vid.videoWidth) : 1;
    const w = Math.round(vid.videoWidth * scale);
    const h = Math.round(vid.videoHeight * scale);

    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(vid, 0, 0, w, h);

    if (cfg.watermark_enabled !== false) {
      const barH = Math.max(48, Math.round(h * 0.13));
      ctx.fillStyle = 'rgba(6, 78, 59, 0.82)';
      ctx.fillRect(0, h - barH, w, barH);
      ctx.fillStyle = '#ffffff';
      const dt = getSyncedNow();
      const tglStr = dt.toLocaleDateString('id-ID') + ' ' + formatWibClock(dt);
      const uName = opState.dashboard.active_unit.nama_unit;
      const pName = opState.dashboard.pegawai.nama_pegawai;
      const isLate = opState.modalTarget && opState.modalTarget.window && opState.modalTarget.window.is_late;
      const titleTxt = document.getElementById('opModalTitle') ? document.getElementById('opModalTitle').textContent : '';

      ctx.font = `bold ${Math.max(12, Math.round(w * 0.022))}px sans-serif`;
      ctx.fillText(`${uName} | ${tglStr}${isLate ? ' [TELAT]' : ''}`, 12, h - barH + Math.round(barH * 0.42));
      ctx.font = `${Math.max(11, Math.round(w * 0.019))}px sans-serif`;
      ctx.fillText(`${pName} • ${titleTxt}`.substring(0, 72), 12, h - barH + Math.round(barH * 0.80));
    }

    const q = Math.max(0.45, Math.min(0.95, (cfg.jpeg_quality || 80) / 100));
    opState.capturedBase64 = canvas.toDataURL('image/jpeg', q);

    prev.src = opState.capturedBase64;
    prev.style.display = 'block';
    vid.style.display = 'none';
    stopCamera();

    const bSnap = document.getElementById('opBtnSnap');
    const bFlip = document.getElementById('opBtnFlip');
    const bRet = document.getElementById('opBtnRetake');
    if (bSnap) bSnap.style.display = 'none';
    if (bFlip) bFlip.style.display = 'none';
    if (bRet) bRet.style.display = 'inline-block';
  }

  function bindCameraAndSubmit(submitFn) {
    const bSnap = document.getElementById('opBtnSnap');
    const bFlip = document.getElementById('opBtnFlip');
    const bRet = document.getElementById('opBtnRetake');
    const bSub = document.getElementById('opBtnSubmitForm');

    if (bSnap) bSnap.onclick = snapWithWatermark;
    if (bFlip) bFlip.onclick = () => {
      opState.facingMode = opState.facingMode === 'environment' ? 'user' : 'environment';
      startCamera();
    };
    if (bRet) bRet.onclick = () => {
      opState.capturedBase64 = '';
      if (bSnap) bSnap.style.display = 'inline-block';
      if (bFlip) bFlip.style.display = 'inline-block';
      bRet.style.display = 'none';
      startCamera();
    };
    if (bSub) bSub.onclick = submitFn;
  }

  async function sendPayloadWithRetry(endpoint, payload) {
    if (opState.isSubmitting) return;
    const btn = document.getElementById('opBtnSubmitForm');
    const retryBox = document.getElementById('opRetryBox');
    opState.isSubmitting = true;
    opState.lastSubmitPayload = { endpoint, payload };
    if (btn) {
      btn.disabled = true;
      btn.textContent = '⏳ Mengunggah ke Google Drive...';
    }
    if (retryBox) retryBox.style.display = 'none';

    try {
      const res = await apiPost(endpoint, payload, 40000);
      if (res && res.status) {
        toast('Tersimpan di Google Drive', res.msg || 'Laporan berhasil disimpan.', 'success');
        closeModal();
        await fetchDashboard(opState.selectedUnitId);
      } else {
        throw new Error((res && res.msg) ? res.msg : 'Gagal menyimpan laporan.');
      }
    } catch (err) {
      if (retryBox) {
        retryBox.style.display = 'block';
        retryBox.innerHTML = `<b>Gagal mengunggah:</b> ${escHtml(err.message)}<br><small>Foto bukti Anda masih tersimpan aman. Silakan tekan tombol Kirim Ulang di atas.</small>`;
      }
      toast('Gagal Mengirim', err.message, 'error');
    } finally {
      opState.isSubmitting = false;
      if (btn) {
        btn.disabled = false;
        btn.textContent = '🔄 Kirim Ulang ke Google Drive';
      }
    }
  }

  function submitTugasForm() {
    const tk = opState.modalTarget;
    const cat = (document.getElementById('opInputCatatan').value || '').trim();
    const isLate = tk.window && tk.window.is_late;
    if (tk.jenis_bukti === 'wajib_foto' && !opState.capturedBase64) {
      toast('Foto Wajib Diambil', 'Tekan "Jepret Foto Real-Time" terlebih dahulu sebelum menyimpan.', 'warning');
      return;
    }
    if (isLate && cat.length < 5) {
      toast('Alasan Wajib Diisi', 'Karena melewati jam batas, wajib menulis alasan keterlambatan minimal 5 karakter.', 'warning');
      return;
    }
    sendPayloadWithRetry('rest_post/tugas_submit', {
      pegawai_id: opState.userId,
      tugas_id: tk.tugas_id,
      catatan: cat,
      foto_base64: opState.capturedBase64,
      client_watermarked: true
    });
  }

  function submitCustomForm() {
    const judul = (document.getElementById('opCustomJudul').value || '').trim();
    const cat = (document.getElementById('opInputCatatan').value || '').trim();
    if (!judul) {
      toast('Judul Tugas Kosong', 'Isi nama tugas tambahan terlebih dahulu.', 'warning');
      return;
    }
    if (!opState.capturedBase64) {
      toast('Foto Wajib Diambil', 'Jepret foto bukti tugas tambahan terlebih dahulu.', 'warning');
      return;
    }
    sendPayloadWithRetry('rest_post/tugas_custom', {
      pegawai_id: opState.userId,
      unit_id: opState.selectedUnitId,
      judul_tugas: judul,
      catatan: cat,
      foto_base64: opState.capturedBase64,
      client_watermarked: true
    });
  }

  function submitIbadahForm() {
    const ib = opState.modalTarget;
    const cat = (document.getElementById('opInputCatatan').value || '').trim();
    const adzanId = document.getElementById('opIbAdzan').value;
    const imam = (document.getElementById('opIbImam').value || '').trim();
    const isLate = ib.window && ib.window.is_late;

    if (ib.kebijakan_foto === 'wajib_foto' && !opState.capturedBase64) {
      toast('Foto Wajib Diambil', 'Sholat 5 waktu wajib menyertakan foto kamera langsung (sebelum/sesudah sholat).', 'warning');
      return;
    }
    if (isLate && cat.length < 5) {
      toast('Alasan Wajib Diisi', 'Karena melewati jam batas sholat, wajib menulis alasan keterlambatan minimal 5 karakter.', 'warning');
      return;
    }
    sendPayloadWithRetry('rest_post/ibadah_submit', {
      pegawai_id: opState.userId,
      pegawai_id_adzan: adzanId,
      unit_id: opState.selectedUnitId,
      waktu_sholat: ib.waktu_sholat,
      nama_imam: imam,
      catatan: cat,
      foto_base64: opState.capturedBase64,
      client_watermarked: true
    });
  }

  async function openRekapModal() {
    ensureShellElements();
    document.getElementById('opModalTag').textContent = 'RINGKASAN LAPORAN HARIAN';
    document.getElementById('opModalTitle').textContent = opState.dashboard.active_unit.nama_unit;
    document.getElementById('opModalContent').innerHTML = `<div style="padding:16px; text-align:center;">Menyusun rekap harian...</div>`;
    document.getElementById('op-submit-modal').classList.add('active');

    try {
      const res = await apiPost('rest_post/tugas_rekap_harian', { unit_id: opState.selectedUnitId }, 15000);
      const txt = (res && res.text) ? res.text : '';
      document.getElementById('opModalContent').innerHTML = `
        <textarea id="opRekapTextarea" rows="12" style="width:100%; border:1px solid #cbd5e1; border-radius:10px; padding:10px; font-size:12px; font-family:monospace; background:#f8fafc;" readonly>${escHtml(txt)}</textarea>
        <div style="display:flex; gap:8px; margin-top:10px;">
          <button type="button" class="op-btn primary" style="flex:1;" id="opBtnCopyRekap">📋 Salin Teks Laporan</button>
          <button type="button" class="op-btn outline" id="opBtnCloseRekap">Tutup</button>
        </div>
      `;
      document.getElementById('opBtnCopyRekap').onclick = () => {
        navigator.clipboard.writeText(txt);
        toast('Tersalin', 'Teks rekap harian siap ditempel bila ingin dikirim manual ke grup.', 'success');
      };
      document.getElementById('opBtnCloseRekap').onclick = closeModal;
    } catch (e) {
      document.getElementById('opModalContent').innerHTML = `<div class="op-alert-late">${escHtml(e.message)}</div>`;
    }
  }

  function closeModal() {
    stopCamera();
    opState.capturedBase64 = '';
    const mb = document.getElementById('op-submit-modal');
    if (mb) mb.classList.remove('active');
  }

  async function init() {
    const user = await resolveCurrentUser();
    if (user && user.pegawai_id) {
      opState.userId = user.pegawai_id;
      fetchDashboard();
    }

    setInterval(async () => {
      const nowWibStr = formatWibClock(getSyncedNow());
      const clk = document.getElementById('opLiveClock');
      if (clk) clk.textContent = nowWibStr;
      const clkInl = document.getElementById('opLiveClockInline');
      if (clkInl) clkInl.textContent = nowWibStr;

      const uNow = await resolveCurrentUser();
      const newUid = (uNow && uNow.pegawai_id) ? uNow.pegawai_id : null;
      if (newUid !== opState.userId) {
        opState.userId = newUid;
        opState.dashboard = null;
        opState.lastRenderSig = '';
        opState.selectedUnitId = null;
        opState.nativeRefs = { masuk: null, pulang: null, izin: null };
        if (newUid) {
          fetchDashboard();
        } else {
          hideHomeWidget();
        }
        return;
      }

      if (opState.dashboard && opState.dashboard.is_operasional) {
        renderHomeWidget(false);
      }
    }, 1000);

    // Refresh dashboard status setiap 60 detik agar jam kunci otomatis update tanpa reload
    setInterval(() => {
      if (opState.userId) fetchDashboard(opState.selectedUnitId);
    }, 60000);

    window.addEventListener('popstate', () => {
      setTimeout(() => renderHomeWidget(false), 350);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.TugasOperasional = {
    openWorkspace,
    closeWorkspace,
    switchUnit: (uid) => { opState.selectedUnitId = uid; fetchDashboard(uid); },
    openTugas,
    openCustom,
    openIbadah,
    openRekap: openRekapModal,
    triggerAbsen,
    triggerTab,
    refresh: () => fetchDashboard(opState.selectedUnitId)
  };
})(window);
