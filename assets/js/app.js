(() => {
  const state = {
    rooms: [],
    filter: 'semua',
    managerPin: '',
    managerVerified: false,
  };

  const navButtons = document.querySelectorAll('.nav-btn');
  const sections = document.querySelectorAll('.page-section');
  const filterButtons = document.querySelectorAll('[data-filter]');
  const btnOpenManager = document.getElementById('btn-open-manager');
  const navToggle = document.getElementById('nav-toggle');
  const navMenu = document.getElementById('main-nav-menu');
  const brandHomeLink = document.getElementById('brand-home-link');

  function setMobileMenuOpen(open) {
    if (!navToggle || !navMenu) return;
    navMenu.classList.toggle('is-open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    const icon = navToggle.querySelector('.material-symbols-outlined');
    if (icon) icon.textContent = open ? 'close' : 'menu';
  }

  if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => {
      const isOpen = navMenu.classList.contains('is-open');
      setMobileMenuOpen(!isOpen);
    });
  }

  function showSection(targetId, scrollToTop = true) {
    sections.forEach((sec) => {
      sec.classList.toggle('is-active', sec.id === targetId);
    });
    navButtons.forEach((btn) => {
      btn.classList.toggle('is-active', btn.dataset.target === targetId);
    });
    setMobileMenuOpen(false);
    if (scrollToTop) {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  navButtons.forEach((btn) => {
    btn.addEventListener('click', () => showSection(btn.dataset.target));
  });

  if (brandHomeLink) {
    brandHomeLink.addEventListener('click', (e) => {
      e.preventDefault();
      showSection('sec-beranda');
    });
  }

  if (btnOpenManager) {
    btnOpenManager.addEventListener('click', () => showSection('sec-pengelola'));
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
  }

  function formatCheckoutLabel(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleDateString('id-ID', {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
    }) + ', pukul 12.00 WIB';
  }

  function formatTimeShort(iso) {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleString('id-ID', {
      day: '2-digit',
      month: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    }) + ' WIB';
  }

  function statusBadgeMeta(status) {
    if (status === 'Tersedia') {
      return { cls: 'status-tersedia', icon: 'check_circle' };
    }
    if (status === 'Sedang dirapikan') {
      return { cls: 'status-dirapikan', icon: 'cleaning_services' };
    }
    return { cls: 'status-terisi', icon: 'hotel' };
  }

  function renderStatusBadge(status, extraStyle = '') {
    const meta = statusBadgeMeta(status);
    const styleAttr = extraStyle ? ` style="${extraStyle}"` : '';
    return `
      <span class="status-badge ${meta.cls}" role="status"${styleAttr}>
        <span class="material-symbols-outlined" aria-hidden="true">${meta.icon}</span>
        <span>${escapeHtml(status)}</span>
      </span>
    `;
  }

  function renderRooms() {
    const gridStandar = document.getElementById('grid-standar');
    const gridKeluarga = document.getElementById('grid-keluarga');
    const summaryEl = document.getElementById('status-summary');

    const counts = { Tersedia: 0, Terisi: 0, 'Sedang dirapikan': 0 };
    let standarTotal = 0;
    let keluargaTotal = 0;

    state.rooms.forEach((r) => {
      if (counts[r.status] !== undefined) counts[r.status]++;
      if (r.type === 'keluarga') {
        keluargaTotal++;
      } else {
        standarTotal++;
      }
    });

    const btnAll = document.querySelector('[data-filter="semua"]');
    const btnAvail = document.querySelector('[data-filter="Tersedia"]');
    if (btnAll) btnAll.textContent = `Semua (${state.rooms.length})`;
    if (btnAvail) btnAvail.textContent = `Tersedia Saja (${counts.Tersedia})`;

    const badgeStandar = document.getElementById('badge-count-standar');
    const badgeKeluarga = document.getElementById('badge-count-keluarga');
    if (badgeStandar) badgeStandar.textContent = `${standarTotal} Kamar`;
    if (badgeKeluarga) badgeKeluarga.textContent = `${keluargaTotal} Kamar`;

    summaryEl.innerHTML = `
      <span class="summary-chip status-tersedia">Tersedia: ${counts.Tersedia}</span>
      <span class="summary-chip status-dirapikan">Sedang dirapikan: ${counts['Sedang dirapikan']}</span>
      <span class="summary-chip status-terisi">Terisi: ${counts.Terisi}</span>
    `;

    const visibleRooms = state.rooms.filter((r) =>
      state.filter === 'semua' ? true : r.status === state.filter
    );

    const renderGroup = (container, typeName) => {
      const items = visibleRooms.filter((r) => r.type === typeName);
      if (items.length === 0) {
        container.innerHTML = `<div class="room-meta">Tidak ada kamar yang cocok dengan filter "${escapeHtml(state.filter)}".</div>`;
        return;
      }

      container.innerHTML = items.map((room) => {
        let statusInfoHtml = '';
        if (room.status === 'Tersedia') {
          statusInfoHtml = '<div class="room-checkout">Siap ditempati hari ini</div>';
        } else if (room.status === 'Terisi' && room.expected_checkout_at) {
          statusInfoHtml = `<div class="room-checkout tabular">Diperkirakan kosong setelah ${escapeHtml(formatCheckoutLabel(room.expected_checkout_at))}</div>`;
        } else if (room.status === 'Sedang dirapikan') {
          statusInfoHtml = '<div class="room-checkout">Baru check-out dan sedang disiapkan petugas.</div>';
        }

        const upcomingHtml = room.upcoming_booking && room.upcoming_booking.check_in_date
          ? `<div class="room-meta-sm tabular">Jadwal masuk mendatang: ${escapeHtml(room.upcoming_booking.check_in_date)}</div>`
          : '';

        return `
          <article class="room-card">
            <header class="room-card-top">
              <div>
                <h4 class="room-number tabular">${escapeHtml(room.name)}</h4>
                <p class="room-meta" style="margin:2px 0 0;">${escapeHtml(room.capacity)} · ${escapeHtml(room.facilities)}</p>
              </div>
              ${renderStatusBadge(room.status)}
            </header>
            <div class="room-card-footer">
              ${statusInfoHtml}
              ${upcomingHtml}
              <span class="room-meta-sm tabular">Diperbarui: ${escapeHtml(formatTimeShort(room.updated_at))}</span>
            </div>
          </article>
        `;
      }).join('');
    };

    renderGroup(gridStandar, 'standar');
    renderGroup(gridKeluarga, 'keluarga');

    if (state.managerVerified) {
      renderManagerRooms();
    }
  }

  async function fetchStatus(syncRemote = false) {
    try {
      const res = await fetch(`api/status.php${syncRemote ? '?sync=1' : ''}`);
      const data = await res.json();
      if (data.ok) {
        state.rooms = data.rooms || [];
        const syncMeta = document.getElementById('sync-meta');
        if (syncMeta) {
          syncMeta.textContent = `Terakhir diperbarui: ${formatTimeShort(data.last_sync_at || data.server_time)} (${data.last_sync_source || 'Lokal'})`;
        }
        renderRooms();
      }
    } catch (err) {
      console.error('Gagal memuat status kamar:', err);
    }
  }

  filterButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      state.filter = btn.dataset.filter;
      filterButtons.forEach((b) => {
        const active = b === btn;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      renderRooms();
    });
  });

  document.getElementById('btn-refresh-status').addEventListener('click', () => fetchStatus(true));

  // Floating Action Buttons & Pop-up WhatsApp
  const fabAssistant = document.getElementById('fab-assistant');
  const fabWhatsapp = document.getElementById('fab-whatsapp');
  const popupWhatsapp = document.getElementById('popup-whatsapp');
  const closeWhatsappModal = document.getElementById('close-whatsapp-modal');

  if (fabAssistant) {
    fabAssistant.addEventListener('click', () => {
      showSection('sec-beranda', false);
      const aiEl = document.getElementById('asisten-ai');
      if (aiEl) {
        aiEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      const inputEl = document.getElementById('guest-chat-input');
      if (inputEl) {
        setTimeout(() => inputEl.focus({ preventScroll: true }), 350);
      }
    });
  }

  function setWhatsappModalOpen(open) {
    if (!popupWhatsapp) return;
    popupWhatsapp.classList.toggle('hidden', !open);
  }

  if (fabWhatsapp && popupWhatsapp) {
    fabWhatsapp.addEventListener('click', () => setWhatsappModalOpen(true));
  }
  if (closeWhatsappModal) {
    closeWhatsappModal.addEventListener('click', () => setWhatsappModalOpen(false));
  }
  if (popupWhatsapp) {
    popupWhatsapp.addEventListener('click', (e) => {
      if (e.target === popupWhatsapp) {
        setWhatsappModalOpen(false);
      }
    });
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && popupWhatsapp && !popupWhatsapp.classList.contains('hidden')) {
      setWhatsappModalOpen(false);
    }
  });

  // Chat Helper (dipakai oleh Guest & Manager agar tidak duplikasi logika)
  function appendChatBubble(logEl, role, text, meta = {}) {
    const emptyMsg = logEl.querySelector('.chat-empty');
    if (emptyMsg) emptyMsg.remove();

    const bubble = document.createElement('div');
    bubble.className = `chat-bubble ${role === 'user' ? 'chat-user' : 'chat-ai'}`;
    bubble.textContent = text;

    if (role === 'ai' && meta.wa_card) {
      const waBox = document.createElement('div');
      waBox.className = 'wa-card-inline';
      waBox.innerHTML = `
        <strong>${escapeHtml(meta.wa_card.title)}</strong>
        <span>${escapeHtml(meta.wa_card.summary)}</span>
        <a href="${escapeHtml(meta.wa_card.url)}" target="_blank" rel="noopener" class="btn btn-primary btn-small">Hubungi Bu Indri (WhatsApp)</a>
      `;
      bubble.appendChild(waBox);
    }

    if (role === 'ai' && meta.source_label) {
      const src = document.createElement('div');
      src.className = 'chat-source';
      src.textContent = meta.source_label;
      bubble.appendChild(src);
    }

    logEl.appendChild(bubble);
    logEl.scrollTop = logEl.scrollHeight;
    return bubble;
  }

  async function sendAgentMessage({ message, mode, logEl, submitBtn }) {
    appendChatBubble(logEl, 'user', message);
    const loadingBubble = appendChatBubble(logEl, 'ai', 'Sedang memeriksa informasi resmi dan status kamar...');
    submitBtn.disabled = true;

    try {
      const res = await fetch('api/agent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          message,
          mode,
          pin: mode === 'manager' ? state.managerPin : '',
        }),
      });
      const data = await res.json();
      loadingBubble.remove();

      if (!data.ok) {
        appendChatBubble(logEl, 'ai', data.message || 'Maaf, terjadi kendala saat memproses permintaan.');
        return;
      }

      appendChatBubble(logEl, 'ai', data.reply, {
        source_label: data.source_label,
        wa_card: data.wa_card || null,
      });

      if (data.rooms_updated) {
        await fetchStatus(false);
        if (state.managerVerified) {
          await refreshManagerLogs();
        }
      }
    } catch (err) {
      loadingBubble.remove();
      appendChatBubble(logEl, 'ai', 'Koneksi terganggu. Silakan lihat daftar status kamar di atas atau hubungi Bu Indri langsung via WhatsApp.');
    } finally {
      submitBtn.disabled = false;
    }
  }

  // Guest Chat & Starter Prompts
  const guestForm = document.getElementById('guest-chat-form');
  const guestInput = document.getElementById('guest-chat-input');
  const guestLog = document.getElementById('guest-chat-log');
  const guestSubmit = document.getElementById('guest-chat-submit');

  guestForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const msg = guestInput.value.trim();
    if (!msg) return;
    guestInput.value = '';
    sendAgentMessage({ message: msg, mode: 'guest', logEl: guestLog, submitBtn: guestSubmit });
  });

  document.querySelectorAll('.starter-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const prompt = btn.dataset.prompt;
      sendAgentMessage({ message: prompt, mode: 'guest', logEl: guestLog, submitBtn: guestSubmit });
    });
  });

  // Manager Mode
  function renderManagerRooms() {
    const listEl = document.getElementById('manager-rooms-list');
    // Urutkan agar kamar Sedang dirapikan & Terisi tampil di paling atas
    const priority = { 'Sedang dirapikan': 1, Terisi: 2, Tersedia: 3 };
    const sorted = [...state.rooms].sort((a, b) => (priority[a.status] || 9) - (priority[b.status] || 9));

    listEl.innerHTML = sorted.map((room) => `
      <div class="manager-room-row">
        <div>
          <strong class="tabular">${escapeHtml(room.name)}</strong>
          ${renderStatusBadge(room.status, 'margin-left:8px;')}
          <div class="room-meta tabular">Diperbarui: ${escapeHtml(formatTimeShort(room.updated_at))}</div>
        </div>
        <div class="manager-actions">
          <button type="button" class="btn btn-primary btn-small js-mgr-status" data-code="${escapeHtml(room.code)}" data-status="Tersedia">Tandai Tersedia</button>
          <button type="button" class="btn btn-secondary btn-small js-mgr-status" data-code="${escapeHtml(room.code)}" data-status="Sedang dirapikan">Sedang Dirapikan</button>
          <button type="button" class="btn btn-secondary btn-small js-mgr-status" data-code="${escapeHtml(room.code)}" data-status="Terisi">Terisi (1 Mlm)</button>
        </div>
      </div>
    `).join('');

    listEl.querySelectorAll('.js-mgr-status').forEach((btn) => {
      btn.addEventListener('click', async () => {
        await callManagerApi({
          action: 'update_status',
          room_code: btn.dataset.code,
          status: btn.dataset.status,
          nights: 1,
        }, `Status Kamar ${btn.dataset.code} diubah menjadi ${btn.dataset.status}`);
      });
    });
  }

  function renderLogs(logs) {
    const logEl = document.getElementById('manager-log-list');
    if (!logs || logs.length === 0) {
      logEl.innerHTML = '<div class="room-meta">Belum ada catatan perubahan.</div>';
      return;
    }
    logEl.innerHTML = logs.slice(0, 20).map((item) => `
      <div class="log-item tabular">
        <strong>${escapeHtml(formatTimeShort(item.time))}</strong> —
        Kamar <strong>${escapeHtml(item.room_code)}</strong>:
        ${escapeHtml(item.old_status)} → <strong>${escapeHtml(item.new_status)}</strong>
        (${escapeHtml(item.source)}) ${item.note ? '• ' + escapeHtml(item.note) : ''}
      </div>
    `).join('');
  }

  async function callManagerApi(payload, successMsg = '') {
    const feedback = document.getElementById('manager-feedback');
    const res = await fetch('api/manager.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, pin: state.managerPin }),
    });
    const data = await res.json();
    if (!data.ok) {
      feedback.textContent = data.message || 'Gagal menjalankan aksi pengelola.';
      return data;
    }
    if (data.state && data.state.rooms) {
      state.rooms = data.state.rooms;
      renderRooms();
    }
    if (data.logs) {
      renderLogs(data.logs);
    }
    feedback.textContent = successMsg || data.message || 'Perubahan tersimpan.';
    return data;
  }

  async function refreshManagerLogs() {
    await callManagerApi({ action: 'verify_pin' });
  }

  document.getElementById('manager-pin-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const pinVal = document.getElementById('manager-pin-input').value.trim();
    const errEl = document.getElementById('manager-pin-error');
    errEl.textContent = '';

    const res = await fetch('api/manager.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'verify_pin', pin: pinVal }),
    });
    const data = await res.json();
    if (!data.ok) {
      errEl.textContent = data.message || 'PIN salah.';
      return;
    }

    state.managerPin = pinVal;
    state.managerVerified = true;
    document.getElementById('manager-auth-box').classList.add('hidden');
    document.getElementById('manager-dashboard').classList.remove('hidden');
    if (data.state && data.state.rooms) {
      state.rooms = data.state.rooms;
      renderRooms();
    }
    renderLogs(data.logs || []);
  });

  document.getElementById('manager-chat-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const input = document.getElementById('manager-chat-input');
    const msg = input.value.trim();
    if (!msg) return;
    input.value = '';
    const logEl = document.getElementById('manager-chat-log');
    const submitBtn = e.target.querySelector('button[type="submit"]');
    sendAgentMessage({ message: msg, mode: 'manager', logEl, submitBtn });
  });

  document.getElementById('btn-sync-sheets').addEventListener('click', () => {
    callManagerApi({ action: 'sync_sheets' }, 'Sinkronisasi Google Sheets dijalankan.');
  });

  document.getElementById('btn-reset-demo').addEventListener('click', () => {
    callManagerApi({ action: 'reset_demo' }, 'Data demo berhasil dikembalikan ke kondisi awal.');
  });

  // Muat status awal (dan cek Google Sheets jika URL sudah diisi)
  fetchStatus(true);
})();
