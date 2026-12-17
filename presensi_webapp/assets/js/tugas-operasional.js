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
    riwayat: null,
    riwayatBulan: '',
    riwayatStatus: 'semua',
    riwayatTab: 'tugas', // 'tugas' | 'absensi'
    isLoadingRiwayat: false,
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

  function getCachedRoleHint(uid) {
    try {
      const raw = sessionStorage.getItem('op_role_hint_' + uid);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function setCachedRoleHint(uid, isOp) {
    try {
      sessionStorage.setItem('op_role_hint_' + uid, JSON.stringify({ is_operasional: !!isOp, ts: Date.now() }));
    } catch (e) {}
  }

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
        setCachedRoleHint(opState.userId, true);
        opState.lastRenderSig = '';
        if (data.active_unit) opState.selectedUnitId = data.active_unit.unit_id;
        if (data.server_now && data.server_now.ts) {
          opState.serverOffsetMs = (data.server_now.ts * 1000) - Date.now();
        }
        syncAllActiveViews(true);
        const ws = document.getElementById('op-workspace-overlay');
        if (ws && ws.classList.contains('active')) {
          renderWorkspaceBody();
        }
      } else {
        opState.dashboard = { is_operasional: false };
        setCachedRoleHint(opState.userId, false);
        opState.lastRenderSig = '';
        clearAllOperationalModes();
      }
    } catch (e) {
      console.warn('Operasional dashboard fetch error:', e);
    } finally {
      opState.isLoading = false;
    }
  }

  async function fetchRiwayat(forceReload = false) {
    if (!opState.userId || opState.isLoadingRiwayat) return;
    if (!forceReload && opState.riwayat && opState.riwayat.bulan === (opState.riwayatBulan || opState.riwayat.bulan)) {
      renderHistoryPortal();
      return;
    }
    opState.isLoadingRiwayat = true;
    renderHistoryPortal();
    try {
      const res = await apiPost('rest_post/tugas_riwayat', {
        id: opState.userId,
        bulan: opState.riwayatBulan || '',
        status: opState.riwayatStatus || 'semua'
      }, 20000);
      if (res && res.status && res.is_operasional) {
        opState.riwayat = res;
        if (!opState.riwayatBulan && res.bulan) opState.riwayatBulan = res.bulan;
      } else if (res && res.is_operasional === false) {
        opState.dashboard = { is_operasional: false };
        clearAllOperationalModes();
      }
    } catch (e) {
      console.warn('Operasional riwayat error:', e);
    } finally {
      opState.isLoadingRiwayat = false;
      renderHistoryPortal();
    }
  }

  function isOwnPortalNode(el) {
    return !!(el && (
      el.id === 'face-id-home-card' ||
      el.id === 'op-home-card' ||
      el.id === 'op-inline-portal' ||
      el.id === 'op-history-portal' ||
      el.id === 'op-profile-portal' ||
      el.id === 'op-workspace-overlay' ||
      el.id === 'op-submit-modal'
    ));
  }

  function normTxt(el) {
    return ((el && (el.innerText || el.textContent)) || '').replace(/\s+/g, ' ').trim();
  }

  function findNativeActionEl(contentCard, modeOrRegex) {
    if (!contentCard) return null;
    if (modeOrRegex === 'masuk') {
      const imgIn = contentCard.querySelector('img[src*="others/in.png"]');
      if (imgIn) return imgIn.closest('.sys-att-img') || imgIn;
    }
    if (modeOrRegex === 'pulang') {
      const imgOut = contentCard.querySelector('img[src*="others/out.png"]');
      if (imgOut) return imgOut.closest('.sys-att-img') || imgOut;
    }
    if (modeOrRegex === 'izin') {
      const btns = contentCard.querySelectorAll('ion-button, button');
      for (let i = 0; i < btns.length; i++) {
        if (!btns[i].closest('#face-id-home-card, #op-home-card, #op-inline-portal') && /Request\s*Izin/i.test(normTxt(btns[i]))) {
          return btns[i];
        }
      }
    }
    return null;
  }

  function syncNativeControlsAndVisibility(homeEl, contentCard, shouldHide) {
    if (!homeEl || !contentCard) return;
    if (shouldHide) {
      homeEl.classList.add('op-role-mode');
      const m = findNativeActionEl(contentCard, 'masuk');
      const p = findNativeActionEl(contentCard, 'pulang');
      const iz = findNativeActionEl(contentCard, 'izin');
      if (m) opState.nativeRefs.masuk = m;
      if (p) opState.nativeRefs.pulang = p;
      if (iz) opState.nativeRefs.izin = iz;

      // Sembunyikan eksplisit container 4 kartu absensi guru (.pb-10), tombol Request Izin (.pb-15),
      // dan alert teacher "Belum setting pola kerja" di Home
      contentCard.querySelectorAll('.pb-10, .pb-15, .sys-att-img').forEach(node => {
        if (!node.closest('#face-id-home-card, #op-home-card, #op-inline-portal')) {
          node.classList.add('op-teacher-hidden');
        }
      });
      contentCard.querySelectorAll('.ion-alert-warning').forEach(al => {
        if (!al.closest('#face-id-home-card, #op-home-card, #op-inline-portal') && /pola kerja/i.test(normTxt(al))) {
          al.classList.add('op-teacher-hidden');
        }
      });
    } else {
      homeEl.classList.remove('op-role-mode');
      contentCard.querySelectorAll('.op-teacher-hidden').forEach(node => node.classList.remove('op-teacher-hidden'));
    }
  }

  function triggerAbsen(mode) {
    const home = document.querySelector('app-home:not(.ion-page-hidden)') || document.querySelector('app-home');
    const contentCard = home ? home.querySelector('.content-card') : null;
    let target = opState.nativeRefs[mode];
    if (!target || !document.contains(target)) {
      target = findNativeActionEl(contentCard, mode);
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
      const labelRx = tabKey === 'request' ? /izin|request/i : (tabKey === 'profile' ? /profil|profile/i : /riwayat|history|kalender/i);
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
    const targetPath = '/menu/' + tabKey;
    window.history.pushState({}, '', targetPath);
    window.dispatchEvent(new PopStateEvent('popstate'));
  }

  function clearAllOperationalModes() {
    const el = document.getElementById('op-home-card');
    if (el) el.style.display = 'none';
    const inlinePortal = document.getElementById('op-inline-portal');
    if (inlinePortal) inlinePortal.style.display = 'none';
    document.querySelectorAll('app-home').forEach(home => {
      const cc = home.querySelector('.content-card');
      if (cc) syncNativeControlsAndVisibility(home, cc, false);
    });
    document.querySelectorAll('app-history').forEach(hist => {
      hist.classList.remove('op-role-mode');
      const titleEl = hist.querySelector('ion-title');
      if (titleEl && titleEl.dataset.origTitle) {
        titleEl.textContent = titleEl.dataset.origTitle;
      }
      const hp = document.getElementById('op-history-portal');
      if (hp) hp.style.display = 'none';
    });
    document.querySelectorAll('app-profile').forEach(prof => {
      prof.classList.remove('op-role-mode');
      prof.querySelectorAll('.op-teacher-pola-hidden').forEach(elP => elP.classList.remove('op-teacher-pola-hidden'));
      const pp = document.getElementById('op-profile-portal');
      if (pp) pp.style.display = 'none';
    });
  }

  function hideHomeWidget() {
    clearAllOperationalModes();
  }

  function syncAllActiveViews(forceRender = false) {
    const d = opState.dashboard;
    if (!d || !d.is_operasional) {
      // Cepat sembunyikan kartu guru jika cache hint menyatakan operasional agar tidak berkedip
      if (opState.userId) {
        const hint = getCachedRoleHint(opState.userId);
        if (hint && hint.is_operasional) {
          document.querySelectorAll('app-home').forEach(home => {
            const cc = home.querySelector('.content-card');
            if (cc) syncNativeControlsAndVisibility(home, cc, true);
          });
        }
      }
      return;
    }

    renderHomeWidget(forceRender);

    const activeHist = document.querySelector('app-history:not(.ion-page-hidden)');
    if (activeHist) {
      activeHist.classList.add('op-role-mode');
      if (!opState.riwayat && !opState.isLoadingRiwayat) {
        fetchRiwayat(true);
      } else {
        renderHistoryPortal();
      }
    }

    const activeProf = document.querySelector('app-profile:not(.ion-page-hidden)');
    if (activeProf) {
      renderProfilePortal(activeProf);
    }
  }

  function buildDashboardSignature(d) {
    const u = d.active_unit || {};
    const peg = d.pegawai || {};
    const tStr = (d.tugas || []).map(t => `${t.tugas_id}:${t.ui_state}:${t.log ? t.log.status_approval : ''}`).join('|');
    const iStr = (d.ibadah || []).map(i => `${i.waktu_sholat}:${i.ui_state}:${i.log ? i.log.status_approval : ''}`).join('|');
    const cStr = (d.custom_logs || []).map(c => `${c.log_id}:${c.status_approval}`).join('|');
    return `${peg.pegawai_id || ''}_${peg.has_pola_kerja ? 1 : 0}_${u.unit_id}_${tStr}_${iStr}_${cStr}_${d.gdrive_connected ? 1 : 0}`;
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

    syncNativeControlsAndVisibility(home, contentCard, true);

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
    const hasPola = !!peg.has_pola_kerja;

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

    const quickBtnsHtml = hasPola
      ? `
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
          <span class="qa-ico">📋</span><span>Riwayat Tugas</span>
        </button>`
      : `
        <button type="button" class="op-qa-btn izin" onclick="window.TugasOperasional.triggerTab('request')">
          <span class="qa-ico">📝</span><span>Ajukan Izin</span>
        </button>
        <button type="button" class="op-qa-btn riwayat" onclick="window.TugasOperasional.triggerTab('history')">
          <span class="qa-ico">📋</span><span>Riwayat Tugas</span>
        </button>
        <button type="button" class="op-qa-btn masuk" onclick="window.TugasOperasional.openRekap()">
          <span class="qa-ico">📄</span><span>Salin Rekap</span>
        </button>
        <button type="button" class="op-qa-btn pulang" onclick="window.TugasOperasional.triggerTab('profile')">
          <span class="qa-ico">📅</span><span>Jadwal Saya</span>
        </button>`;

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
        ${quickBtnsHtml}
      </div>
    `;
    card.style.display = 'block';

    portal.innerHTML = buildOperasionalSectionsHtml(d, true);
    portal.style.display = 'block';
  }

  function renderHistoryPortal() {
    const d = opState.dashboard;
    if (!d || !d.is_operasional) return;
    const histEl = document.querySelector('app-history:not(.ion-page-hidden)') || document.querySelector('app-history');
    if (!histEl) return;

    histEl.classList.add('op-role-mode');
    const peg = d.pegawai || {};
    const titleEl = histEl.querySelector('ion-title');
    if (titleEl) {
      if (!titleEl.dataset.origTitle) titleEl.dataset.origTitle = titleEl.textContent || 'Riwayat Absensi Kamu';
      titleEl.textContent = (peg.is_marbot && peg.is_ob)
        ? 'Riwayat Tugas & Ibadah Saya'
        : (peg.is_marbot ? 'Riwayat Tugas & Ibadah Marbot' : 'Riwayat Tugas OB & Kebersihan');
    }

    const ionContent = histEl.querySelector('ion-content');
    if (!ionContent) return;

    let portal = document.getElementById('op-history-portal');
    if (!portal) {
      portal = document.createElement('div');
      portal.id = 'op-history-portal';
      ionContent.appendChild(portal);
    } else if (portal.parentElement !== ionContent) {
      ionContent.appendChild(portal);
    }
    portal.style.display = 'block';

    if (opState.isLoadingRiwayat && !opState.riwayat) {
      portal.innerHTML = `<div class="op-hist-empty">⏳ Memuat riwayat tugas &amp; laporan Anda...</div>`;
      return;
    }

    const rw = opState.riwayat;
    const sm = (rw && rw.summary) ? rw.summary : { total_laporan: 0, disetujui: 0, menunggu: 0, ditolak: 0, tepat_jadwal: 0, terlambat: 0, total_honor: 0 };
    const items = (rw && rw.items) ? rw.items : [];
    const absensi = (rw && rw.absensi) ? rw.absensi : [];
    const curBulan = opState.riwayatBulan || (rw && rw.bulan) || new Date().toISOString().substring(0, 7);

    const heroTheme = peg.is_marbot ? 'op-hist-hero marbot-theme' : 'op-hist-hero';
    const roleDesc = peg.is_marbot
      ? 'Catatan laporan tugas kebersihan, ibadah 5 waktu & arsip foto Google Drive'
      : 'Catatan pelaksanaan tugas kebersihan OB & arsip foto Google Drive';

    let bodyListHtml = '';
    if (opState.riwayatTab === 'absensi') {
      if (absensi.length === 0) {
        bodyListHtml = `<div class="op-hist-empty">Belum ada catatan presensi masuk/pulang pada bulan ini.</div>`;
      } else {
        bodyListHtml = `<div class="op-card">` + absensi.map(ab => {
          const stLabel = ab.is_status === 'l' ? 'Libur' : (ab.is_pending ? 'Menunggu ACC Radius' : 'Tercatat');
          return `
            <div class="op-item">
              <div class="op-item-main">
                <div class="op-item-title">${escHtml(ab.tanggal_fmt)}</div>
                <div class="op-item-meta">
                  Masuk: <b>${ab.jam_masuk ? escHtml(ab.jam_masuk) + ' WIB' : 'Belum absen'}</b> &bull;
                  Pulang: <b>${ab.jam_keluar ? escHtml(ab.jam_keluar) + ' WIB' : 'Belum absen'}</b>
                </div>
                <div class="op-badges">
                  <span class="op-badge ${ab.is_pending ? 'amber' : 'gray'}">${escHtml(stLabel)}</span>
                </div>
              </div>
            </div>`;
        }).join('') + `</div>`;
      }
    } else {
      if (items.length === 0) {
        bodyListHtml = `<div class="op-hist-empty">Belum ada riwayat laporan tugas${peg.is_marbot ? ' / ibadah' : ''} pada bulan &amp; filter status ini.<br><small>Silakan kerjakan tugas melalui menu Beranda agar tercatat di sini.</small></div>`;
      } else {
        bodyListHtml = `<div class="op-card">` + items.map(it => {
          let cls = 'op-item ';
          let stBadge = '';
          if (it.status_approval === 'disetujui') {
            cls += 'done';
            stBadge = `<span class="op-badge green">✓ Disetujui${it.nominal_honor_snapshot !== null ? ' (' + fmtRupiah(it.nominal_honor_snapshot) + ')' : ''}</span>`;
          } else if (it.status_approval === 'menunggu') {
            cls += 'late-pending';
            stBadge = `<span class="op-badge amber">⏳ Menunggu ACC Admin</span>`;
          } else {
            cls += 'rejected';
            stBadge = `<span class="op-badge red">❌ Ditolak</span>`;
          }
          const timeBadge = it.pakai_jam_tugas === 'n'
            ? `<span class="op-badge cyan">⏰ Fleksibel</span>`
            : (it.status_waktu === 'terlambat'
              ? `<span class="op-badge red">Telat +${it.menit_terlambat} mnt</span>`
              : `<span class="op-badge blue">Tepat Jadwal</span>`);

          const extraLines = [];
          extraLines.push(`📅 <b>${escHtml(it.tanggal_fmt)}</b> &bull; 🕒 ${escHtml(it.jam_wib)} &bull; ${escHtml(it.nama_unit)}`);
          if (it.nama_imam) extraLines.push(`Imam: <b>${escHtml(it.nama_imam)}</b>`);
          if (it.alasan_telat) extraLines.push(`Alasan telat: "<i>${escHtml(it.alasan_telat)}</i>"`);
          else if (it.catatan) extraLines.push(`Catatan: "${escHtml(it.catatan)}"`);
          if (it.status_approval === 'ditolak' && it.alasan_tolak) {
            extraLines.push(`<span style="color:#b91c1c;">Alasan ditolak: ${escHtml(it.alasan_tolak)}</span>`);
          }

          return `
            <div class="${cls}">
              <div class="op-item-main">
                <div class="op-item-title">${escHtml(it.judul)}</div>
                <div class="op-item-meta">${extraLines.join('<br>')}</div>
                <div class="op-badges">
                  <span class="op-badge gray">${escHtml(it.kategori)}</span>
                  ${timeBadge}
                  ${stBadge}
                </div>
              </div>
              <div>
                ${it.gdrive_web_view_link ? `<a href="${escHtml(it.gdrive_web_view_link)}" target="_blank" class="op-btn outline">☁️ Lihat Foto Drive</a>` : '<span class="op-badge gray">Tanpa Foto</span>'}
              </div>
            </div>`;
        }).join('') + `</div>`;
      }
    }

    portal.innerHTML = `
      <div class="${heroTheme}">
        <div style="font-size:15px; font-weight:800;">${peg.is_marbot ? '🕌' : '🧹'} ${escHtml(peg.role_label || 'Petugas Operasional')}</div>
        <div style="font-size:12px; opacity:0.9; margin-top:2px;">${roleDesc}</div>
        <div class="op-hist-stats">
          <div class="op-hist-stat">
            <div class="lbl">Total Laporan</div>
            <div class="val">${sm.total_laporan}</div>
          </div>
          <div class="op-hist-stat">
            <div class="lbl">Disetujui</div>
            <div class="val">${sm.disetujui}</div>
          </div>
          <div class="op-hist-stat">
            <div class="lbl">Menunggu ACC</div>
            <div class="val">${sm.menunggu}</div>
          </div>
          ${rw && rw.show_honor ? `
            <div class="op-hist-stat">
              <div class="lbl">Total Honor Sah</div>
              <div class="val">${fmtRupiah(sm.total_honor)}</div>
            </div>` : ''}
        </div>
      </div>

      <div class="op-filter-bar">
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
          <input type="month" id="opHistMonthInput" value="${escHtml(curBulan)}" style="border:1px solid #cbd5e1; border-radius:8px; padding:6px 10px; font-size:12.5px; font-weight:700; color:#0f172a;">
          <button type="button" class="op-chip ${opState.riwayatTab === 'tugas' ? 'active' : ''}" onclick="window.TugasOperasional.setHistoryTab('tugas')">📋 Riwayat Tugas</button>
          <button type="button" class="op-chip ${opState.riwayatTab === 'absensi' ? 'active' : ''}" onclick="window.TugasOperasional.setHistoryTab('absensi')">🕒 Masuk &amp; Pulang</button>
        </div>
        ${opState.riwayatTab === 'tugas' ? `
          <div class="op-chip-row">
            <button type="button" class="op-chip ${opState.riwayatStatus === 'semua' ? 'active' : ''}" onclick="window.TugasOperasional.setHistoryStatus('semua')">Semua</button>
            <button type="button" class="op-chip ${opState.riwayatStatus === 'disetujui' ? 'active' : ''}" onclick="window.TugasOperasional.setHistoryStatus('disetujui')">Disetujui</button>
            <button type="button" class="op-chip ${opState.riwayatStatus === 'menunggu' ? 'active' : ''}" onclick="window.TugasOperasional.setHistoryStatus('menunggu')">Pending</button>
            <button type="button" class="op-chip ${opState.riwayatStatus === 'ditolak' ? 'active' : ''}" onclick="window.TugasOperasional.setHistoryStatus('ditolak')">Ditolak</button>
          </div>` : ''}
      </div>

      ${bodyListHtml}
    `;

    const mInp = document.getElementById('opHistMonthInput');
    if (mInp) {
      mInp.onchange = () => {
        opState.riwayatBulan = mInp.value;
        fetchRiwayat(true);
      };
    }
  }

  function renderProfilePortal(profEl) {
    const d = opState.dashboard;
    if (!d || !d.is_operasional || !profEl) return;
    const contentCard = profEl.querySelector('.content-card');
    if (!contentCard) return;

    profEl.classList.add('op-role-mode');
    const peg = d.pegawai || {};
    const u = d.active_unit || {};

    // Sembunyikan alert teacher "Belum setting pola kerja." jika petugas tidak menggunakan pola kerja reguler
    contentCard.querySelectorAll('.ion-alert-warning').forEach(al => {
      if (!al.closest('#op-profile-portal') && /pola kerja/i.test(normTxt(al))) {
        al.classList.add('op-teacher-pola-hidden');
      }
    });

    let pp = document.getElementById('op-profile-portal');
    if (!pp) {
      pp = document.createElement('div');
      pp.id = 'op-profile-portal';
      contentCard.insertBefore(pp, contentCard.firstElementChild);
    } else if (pp.parentElement !== contentCard) {
      contentCard.insertBefore(pp, contentCard.firstElementChild);
    }
    pp.style.display = 'block';

    const tugasSummaryRows = (d.tugas || []).map(tk => `
      <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding:7px 0; border-bottom:1px solid #f1f5f9; font-size:12.5px;">
        <span style="font-weight:700; color:#0f172a;">${escHtml(tk.judul_tugas)}</span>
        <span class="op-badge ${tk.pakai_jam_tugas === 'n' ? 'cyan' : 'blue'}" style="flex-shrink:0;">
          ${tk.pakai_jam_tugas === 'n' ? 'Fleksibel' : `${escHtml(tk.jam_mulai)} - ${escHtml(tk.jam_selesai)}`}
        </span>
      </div>
    `).join('');

    const polaStatusHtml = peg.has_pola_kerja
      ? `<div class="op-info-banner" style="background:#f0fdf4; border-color:#bbf7d0; color:#166534;">
           ✅ <strong>Pola Presensi Harian Aktif:</strong> ${escHtml(peg.nama_pola || 'Terhubung')} — tombol Absen Masuk &amp; Pulang tersedia di Beranda.
         </div>`
      : `<div class="op-info-banner">
           ℹ️ <strong>Mode Tugas Operasional Murni:</strong> Anda berfokus pada pelaporan checklist tugas harian di Beranda (tanpa pola jam guru). Bila sekolah mewajibkan Absen Masuk/Pulang harian, Admin dapat menekan <b>+ Set Pola Kerja</b> di menu <b>Karyawan &rarr; Waktu Kerja</b>.
         </div>`;

    pp.innerHTML = `
      <div class="op-profile-box">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
          <div>
            <div style="font-size:11px; font-weight:800; color:#047857; text-transform:uppercase;">${escHtml(peg.role_label || 'Petugas Operasional')}</div>
            <div style="font-size:15px; font-weight:800; color:#0f172a;">${escHtml(u.nama_unit || '-')}</div>
            <div style="font-size:12px; color:#64748b;">${escHtml(u.keterangan_lokasi || '')}</div>
          </div>
          <span class="op-badge ${d.gdrive_connected ? 'green' : 'amber'}">${d.gdrive_connected ? '☁️ Google Drive Aktif' : '⚠️ Drive Belum Aktif'}</span>
        </div>
        ${polaStatusHtml}
        <div style="font-size:12.5px; font-weight:800; color:#334155; margin-bottom:4px;">📋 Jadwal Tugas Hari Ini (${(d.tugas || []).length} Tugas)</div>
        ${tugasSummaryRows || '<div style="font-size:12px; color:#64748b;">Tidak ada tugas rutin terjadwal hari ini.</div>'}
      </div>
    `;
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
        opState.riwayat = null;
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
      syncAllActiveViews(false);
      fetchDashboard();
    }

    let domSyncQueued = false;
    if (typeof MutationObserver !== 'undefined') {
      const obs = new MutationObserver((mutations) => {
        if (!opState.userId) return;
        let shouldSync = false;
        for (let i = 0; i < mutations.length; i++) {
          const m = mutations[i];
          const tgt = m.target && m.target.nodeType === 1 ? m.target : (m.target && m.target.parentElement);
          if (!tgt) continue;
          if (tgt.closest('#op-home-card, #op-inline-portal, #op-history-portal, #op-profile-portal, #op-submit-modal, #op-workspace-overlay')) {
            continue;
          }
          if (m.type === 'attributes') {
            const tag = tgt.tagName;
            if (tag === 'APP-HOME' || tag === 'APP-HISTORY' || tag === 'APP-PROFILE') {
              const wasHidden = (m.oldValue || '').indexOf('ion-page-hidden') !== -1;
              const isHidden  = tgt.classList.contains('ion-page-hidden');
              if (wasHidden !== isHidden) {
                shouldSync = true;
                break;
              }
            }
          } else {
            shouldSync = true;
            break;
          }
        }
        if (!shouldSync) return;
        if (!domSyncQueued) {
          domSyncQueued = true;
          requestAnimationFrame(() => {
            domSyncQueued = false;
            syncAllActiveViews(false);
          });
        }
      });
      obs.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class'],
        attributeOldValue: true
      });
    }

    document.addEventListener('click', (ev) => {
      if (ev.target && ev.target.closest && ev.target.closest('ion-tab-button')) {
        setTimeout(() => syncAllActiveViews(false), 120);
      }
    }, true);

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
        opState.riwayat = null;
        opState.riwayatBulan = '';
        opState.riwayatStatus = 'semua';
        opState.riwayatTab = 'tugas';
        opState.lastRenderSig = '';
        opState.selectedUnitId = null;
        opState.nativeRefs = { masuk: null, pulang: null, izin: null };
        if (newUid) {
          syncAllActiveViews(false);
          fetchDashboard();
        } else {
          clearAllOperationalModes();
        }
        return;
      }

      syncAllActiveViews(false);
    }, 1000);

    // Refresh dashboard status setiap 60 detik agar jam kunci otomatis update tanpa reload
    setInterval(() => {
      if (opState.userId) fetchDashboard(opState.selectedUnitId);
    }, 60000);

    window.addEventListener('popstate', () => {
      setTimeout(() => syncAllActiveViews(false), 200);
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
    setHistoryTab: (t) => { opState.riwayatTab = t; renderHistoryPortal(); },
    setHistoryStatus: (s) => { opState.riwayatStatus = s; fetchRiwayat(true); },
    refreshHistory: () => fetchRiwayat(true),
    refresh: () => fetchDashboard(opState.selectedUnitId)
  };
})(window);
