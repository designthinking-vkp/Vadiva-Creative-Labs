/**
 * Vadiva Creative Labs — A-to-Z Admin Panel Controller
 * Manages Authentication, Events & Workshops (Fees, Status, Posters),
 * Registrations & CSV Export, Gallery Media, Albums, and Interactive Flipbooks.
 */
(function () {
  'use strict';

  const TOKEN_KEY = 'vadiva_admin_token_v3';

  let state = {
    token: localStorage.getItem(TOKEN_KEY) || '',
    events: [],
    registrations: [],
    gallery: { media: [], albums: [], flipbooks: [], categories: [] },
    dashboard: null
  };

  const esc = s => String(s || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

  function showToast(msg, isError = false) {
    const bar = document.getElementById('toastBar');
    if (!bar) return;
    bar.textContent = msg;
    bar.style.background = isError ? '#b91c1c' : '#0f172a';
    bar.hidden = false;
    clearTimeout(bar._timer);
    bar._timer = setTimeout(() => { bar.hidden = true; }, 3500);
  }

  async function apiFetch(url, options = {}) {
    const headers = Object.assign({}, options.headers || {});
    if (state.token) {
      headers['Authorization'] = 'Bearer ' + state.token;
    }
    if (!(options.body instanceof FormData) && options.body && !headers['Content-Type']) {
      headers['Content-Type'] = 'application/json';
    }
    const res = await fetch(url, Object.assign({}, options, { headers }));
    const data = await res.json().catch(() => ({}));
    if (res.status === 401) {
      handleLogout();
      throw new Error(data.error || 'Session expired. Please sign in again.');
    }
    if (!res.ok || data.success === false) {
      throw new Error(data.error || 'Request failed');
    }
    return data;
  }

  async function uploadAssetFile(file) {
    const fd = new FormData();
    fd.append('action', 'upload');
    fd.append('file', file);
    const data = await apiFetch('/api/gallery.php?action=upload', {
      method: 'POST',
      body: fd
    });
    return data;
  }

  // ── Auth ────────────────────────────────────────────────────────────────
  async function checkSession() {
    if (!state.token) {
      showLogin();
      return;
    }
    try {
      await apiFetch('/api/admin-api.php?action=verify');
      showApp();
      await loadAllData();
    } catch (e) {
      showLogin();
    }
  }

  function showLogin() {
    document.getElementById('loginView').hidden = false;
    document.getElementById('appShell').hidden = true;
  }

  function showApp() {
    document.getElementById('loginView').hidden = true;
    document.getElementById('appShell').hidden = false;
  }

  function handleLogout() {
    state.token = '';
    localStorage.removeItem(TOKEN_KEY);
    showLogin();
  }

  // ── Data Loading ────────────────────────────────────────────────────────
  async function loadAllData() {
    const [dashRes, eventsRes, regsRes, galRes] = await Promise.all([
      apiFetch('/api/admin-api.php?action=dashboard'),
      apiFetch('/api/admin-api.php?action=events'),
      apiFetch('/api/admin-api.php?action=registrations'),
      apiFetch('/api/gallery.php?action=list')
    ]);

    state.dashboard = dashRes;
    state.events = eventsRes.events || [];
    state.registrations = regsRes.registrations || [];
    state.gallery = {
      media: galRes.media || [],
      albums: galRes.albums || [],
      flipbooks: galRes.flipbooks || [],
      categories: galRes.categories || []
    };

    renderOverview();
    renderEvents();
    renderRegistrations();
    renderMedia();
    renderAlbumsAndFlipbooks();
  }

  // ── Renderers ───────────────────────────────────────────────────────────
  function renderOverview() {
    const stats = state.dashboard?.stats || {};
    const kpiGrid = document.getElementById('kpiGrid');
    const cards = [
      { label: 'Events & Workshops', val: stats.totalEvents ?? 0 },
      { label: 'Open for Registration', val: stats.openEvents ?? 0 },
      { label: 'Total Registrations', val: stats.totalRegistrations ?? 0 },
      { label: 'Paid Revenue (₹)', val: '₹' + Number(stats.totalRevenueINR || 0).toLocaleString('en-IN') },
      { label: 'Gallery Photos & Videos', val: stats.mediaCount ?? 0 },
      { label: 'Albums & Flipbooks', val: (stats.albumCount ?? 0) + (stats.flipbookCount ?? 0) }
    ];
    kpiGrid.innerHTML = cards.map(c => `
      <div class="adm-kpi">
        <div class="adm-kpi-label">${esc(c.label)}</div>
        <div class="adm-kpi-val">${esc(c.val)}</div>
      </div>
    `).join('');

    const recent = state.dashboard?.recentRegistrations || [];
    const tbody = document.getElementById('recentRegsBody');
    tbody.innerHTML = recent.length ? recent.map(r => `
      <tr>
        <td><strong>${esc(r.uid || r.participantUID)}</strong></td>
        <td>${esc(r.studentName)}</td>
        <td>${esc(r.eventName || r.tabName || r.eventSlug || r.event)}</td>
        <td>₹${Number(r.amountINR ?? r.amountPaid ?? r.feeINR ?? 0).toLocaleString('en-IN')}</td>
        <td>${esc(r.paymentStatus || r.registrationStatus || r.status || 'Confirmed')}</td>
        <td>${esc((r.createdAt || r.timestamp || '').slice(0, 10) || '—')}</td>
      </tr>
    `).join('') : '<tr><td colspan="6">No registrations recorded yet.</td></tr>';
  }

  function renderEvents() {
    const grid = document.getElementById('eventsCardsGrid');
    const regFilter = document.getElementById('regEventFilter');

    if (regFilter) {
      const current = regFilter.value;
      regFilter.innerHTML = '<option value="all">All Events &amp; Workshops</option>' +
        state.events.map(ev => `<option value="${esc(ev.slug)}">${esc(ev.title)}</option>`).join('');
      if (current) regFilter.value = current;
    }

    grid.innerHTML = state.events.map(ev => {
      const status = ev.status || 'open';
      const pillCls = status === 'open' ? 'adm-pill-open' : (status === 'opening_soon' ? 'adm-pill-soon' : 'adm-pill-closed');
      const statusLabel = status === 'open' ? 'Open' : (status === 'opening_soon' ? 'Opening Soon' : 'Closed');
      const fee = Number(ev.feeINR || 0);
      const feeStr = fee > 0 ? '₹' + fee.toLocaleString('en-IN') : 'Free';
      const url = ev.url || ('/event.html?slug=' + encodeURIComponent(ev.slug));

      return `
        <article class="adm-item-card">
          <img class="adm-item-thumb" src="${esc(ev.poster || '/assets/techfest/Vadiva Tech&Design Fest.jpeg')}" alt="${esc(ev.title)}">
          <div class="adm-item-body">
            <div>
              <span class="adm-pill ${pillCls}">${statusLabel}</span>
              <span class="adm-pill" style="background:#e2e8f0;color:#334155;">${esc(ev.type || 'workshop')} • ${feeStr}</span>
            </div>
            <h4 class="adm-item-title">${esc(ev.title)}</h4>
            <div class="adm-item-meta">${esc(ev.date)} • ${esc(ev.venue)}</div>
            <div class="adm-item-meta"><strong>${ev.registrationCount || 0}</strong> registrations • Revenue: <strong>₹${Number(ev.revenueINR || 0).toLocaleString('en-IN')}</strong></div>
            <div class="adm-item-actions">
              <button type="button" class="adm-btn adm-btn-sm adm-btn-primary" data-edit-event="${esc(ev.slug)}">Edit / Fee</button>
              <button type="button" class="adm-btn adm-btn-sm adm-btn-secondary" data-toggle-event="${esc(ev.slug)}">${status === 'open' ? 'Close Reg' : 'Open Reg'}</button>
              <a href="${esc(url)}" target="_blank" rel="noopener" class="adm-btn adm-btn-sm adm-btn-secondary">Page &nearr;</a>
              ${ev.builtIn ? '' : `<button type="button" class="adm-btn adm-btn-sm adm-btn-danger" data-delete-event="${esc(ev.slug)}">Delete</button>`}
            </div>
          </div>
        </article>
      `;
    }).join('');

    grid.querySelectorAll('[data-edit-event]').forEach(b => b.addEventListener('click', () => openEventModal(b.dataset.editEvent)));
    grid.querySelectorAll('[data-toggle-event]').forEach(b => b.addEventListener('click', () => toggleEventStatus(b.dataset.toggleEvent)));
    grid.querySelectorAll('[data-delete-event]').forEach(b => b.addEventListener('click', () => deleteEvent(b.dataset.deleteEvent)));
  }

  function renderRegistrations() {
    const filterEv = document.getElementById('regEventFilter')?.value || 'all';
    const q = (document.getElementById('regSearchInput')?.value || '').toLowerCase().trim();
    const tbody = document.getElementById('regsTableBody');

    const rows = state.registrations.filter(r => {
      const evSlug = r.eventSlug || r.event || '';
      if (filterEv !== 'all' && evSlug !== filterEv) return false;
      if (q) {
        const hay = `${r.uid} ${r.participantUID} ${r.studentName} ${r.parentName} ${r.schoolName} ${r.email} ${r.razorpayPaymentId || r.paymentId} ${r.eventName}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    tbody.innerHTML = rows.length ? rows.map(r => `
      <tr>
        <td><strong>${esc(r.uid || r.participantUID)}</strong></td>
        <td>${esc(r.studentName)}<br><small style="color:#64748b">${esc(r.schoolName)}</small></td>
        <td>${esc(r.parentName)}<br><small style="color:#64748b">${esc(r.email)}</small></td>
        <td>${esc(r.eventName || r.tabName || r.eventSlug || r.event)}</td>
        <td>₹${Number(r.amountINR ?? r.amountPaid ?? r.feeINR ?? 0).toLocaleString('en-IN')}</td>
        <td><small>${esc(r.razorpayPaymentId || r.paymentId || '—')}</small></td>
        <td><small>${esc((r.createdAt || r.timestamp || '').slice(0, 10) || '—')}</small></td>
      </tr>
    `).join('') : '<tr><td colspan="7">No matching registrations found.</td></tr>';
  }

  function renderMedia() {
    const grid = document.getElementById('adminMediaGrid');
    const medAlbum = document.getElementById('medAlbum');
    if (medAlbum) {
      medAlbum.innerHTML = '<option value="">General Gallery</option>' +
        state.gallery.albums.map(a => `<option value="${esc(a.id)}">${esc(a.title)}</option>`).join('');
    }

    grid.innerHTML = state.gallery.media.map(m => `
      <article class="adm-item-card">
        <img class="adm-item-thumb" src="${esc(m.thumbnailUrl || m.fileUrl)}" alt="${esc(m.title)}">
        <div class="adm-item-body">
          <div class="adm-item-meta">${esc(m.type.toUpperCase())} • ${esc(m.categoryName)} • ${esc(m.year)}</div>
          <h4 class="adm-item-title">${esc(m.title)}</h4>
          <div class="adm-item-meta">${esc(m.albumName || 'General')}</div>
          <div class="adm-item-actions">
            <button type="button" class="adm-btn adm-btn-sm adm-btn-primary" data-edit-media="${esc(m.id)}">Edit / Replace Photo</button>
            <button type="button" class="adm-btn adm-btn-sm adm-btn-danger" data-delete-media="${esc(m.id)}">Delete</button>
          </div>
        </div>
      </article>
    `).join('');

    grid.querySelectorAll('[data-edit-media]').forEach(b => b.addEventListener('click', () => openMediaModal(b.dataset.editMedia)));
    grid.querySelectorAll('[data-delete-media]').forEach(b => b.addEventListener('click', () => deleteMedia(b.dataset.deleteMedia)));
  }

  function renderAlbumsAndFlipbooks() {
    const albGrid = document.getElementById('adminAlbumsGrid');
    albGrid.innerHTML = state.gallery.albums.map(a => `
      <article class="adm-item-card">
        <img class="adm-item-thumb" src="${esc(a.coverUrl)}" alt="${esc(a.title)}">
        <div class="adm-item-body">
          <div class="adm-item-meta">${esc(a.category)} • ${esc(a.year)}</div>
          <h4 class="adm-item-title">${esc(a.title)}</h4>
          <div class="adm-item-actions">
            <button type="button" class="adm-btn adm-btn-sm adm-btn-primary" data-edit-album="${esc(a.id)}">Edit</button>
            <button type="button" class="adm-btn adm-btn-sm adm-btn-danger" data-delete-album="${esc(a.id)}">Delete</button>
          </div>
        </div>
      </article>
    `).join('');

    albGrid.querySelectorAll('[data-edit-album]').forEach(b => b.addEventListener('click', () => openAlbumModal(b.dataset.editAlbum)));
    albGrid.querySelectorAll('[data-delete-album]').forEach(b => b.addEventListener('click', () => deleteAlbum(b.dataset.deleteAlbum)));

    const fbGrid = document.getElementById('adminFlipbooksGrid');
    fbGrid.innerHTML = state.gallery.flipbooks.map(f => `
      <article class="adm-item-card">
        <img class="adm-item-thumb" src="${esc(f.coverUrl)}" alt="${esc(f.title)}">
        <div class="adm-item-body">
          <div class="adm-item-meta">${esc(f.badge)} • ${esc(f.year || '2026')}</div>
          <h4 class="adm-item-title">${esc(f.title)}</h4>
          <div class="adm-item-actions">
            <button type="button" class="adm-btn adm-btn-sm adm-btn-primary" data-edit-fb="${esc(f.id)}">Edit</button>
            <a href="${esc(f.flipbookUrl)}" target="_blank" rel="noopener" class="adm-btn adm-btn-sm adm-btn-secondary">Open &nearr;</a>
            <button type="button" class="adm-btn adm-btn-sm adm-btn-danger" data-delete-fb="${esc(f.id)}">Delete</button>
          </div>
        </div>
      </article>
    `).join('');

    fbGrid.querySelectorAll('[data-edit-fb]').forEach(b => b.addEventListener('click', () => openFlipbookModal(b.dataset.editFb)));
    fbGrid.querySelectorAll('[data-delete-fb]').forEach(b => b.addEventListener('click', () => deleteFlipbook(b.dataset.deleteFb)));
  }

  // ── Event Actions ───────────────────────────────────────────────────────
  function openEventModal(slug = '') {
    const ev = state.events.find(e => e.slug === slug);
    document.getElementById('eventModalTitle').textContent = ev ? 'Edit Event / Workshop' : 'Add New Event / Workshop';
    document.getElementById('evSlug').value = ev ? ev.slug : '';
    document.getElementById('evTitle').value = ev ? ev.title : '';
    document.getElementById('evType').value = ev ? (ev.type || 'workshop') : 'workshop';
    document.getElementById('evStatus').value = ev ? (ev.status || 'open') : 'open';
    document.getElementById('evFee').value = ev ? Number(ev.feeINR || 0) : 500;
    document.getElementById('evPrefix').value = ev ? (ev.prefix || '') : '';
    document.getElementById('evDate').value = ev ? (ev.date || '') : '';
    document.getElementById('evTime').value = ev ? (ev.time || '') : '';
    document.getElementById('evVenue').value = ev ? (ev.venue || '') : 'Vadiva Creative Labs, Chennai';
    document.getElementById('evAge').value = ev ? (ev.ageGroup || '') : 'Grades 5–12';
    document.getElementById('evTagline').value = ev ? (ev.tagline || '') : '';
    document.getElementById('evBadge').value = ev ? (ev.badge || '') : '';
    document.getElementById('evHighlights').value = ev && Array.isArray(ev.highlights) ? ev.highlights.join(', ') : '';
    document.getElementById('evDesc').value = ev ? (ev.description || '') : '';
    document.getElementById('evPoster').value = ev ? (ev.poster || '') : '';
    document.getElementById('eventModal').showModal();
  }

  async function toggleEventStatus(slug) {
    const ev = state.events.find(e => e.slug === slug);
    if (!ev) return;
    const nextStatus = (ev.status || 'open') === 'open' ? 'closed' : 'open';
    try {
      await apiFetch('/api/admin-api.php?action=save-event', {
        method: 'POST',
        body: JSON.stringify(Object.assign({}, ev, { status: nextStatus }))
      });
      showToast(`${ev.title} marked as ${nextStatus.toUpperCase()}`);
      await loadAllData();
    } catch (err) {
      showToast(err.message, true);
    }
  }

  async function deleteEvent(slug) {
    if (!confirm('Delete this event/workshop?')) return;
    try {
      await apiFetch('/api/admin-api.php?action=delete-event', {
        method: 'POST',
        body: JSON.stringify({ slug })
      });
      showToast('Event deleted');
      await loadAllData();
    } catch (err) {
      showToast(err.message, true);
    }
  }

  // ── Gallery Actions ─────────────────────────────────────────────────────
  function openMediaModal(id = '') {
    const m = state.gallery.media.find(x => x.id === id);
    document.getElementById('mediaModalTitle').textContent = m ? 'Edit / Replace Gallery Item' : 'Add New Photo / Video';
    document.getElementById('medId').value = m ? m.id : '';
    document.getElementById('medTitle').value = m ? m.title : '';
    document.getElementById('medType').value = m ? (m.type || 'photo') : 'photo';
    document.getElementById('medAlbum').value = m ? (m.albumId || '') : '';
    document.getElementById('medCategory').value = m ? (m.categoryName || 'Tech Events') : 'Tech Events';
    document.getElementById('medYear').value = m ? (m.year || '2026') : '2026';
    document.getElementById('medFileUrl').value = m ? (m.fileUrl || '') : '';
    document.getElementById('medThumbUrl').value = m ? (m.thumbnailUrl || '') : '';
    document.getElementById('medDesc').value = m ? (m.description || '') : '';
    document.getElementById('mediaModal').showModal();
  }

  async function deleteMedia(id) {
    if (!confirm('Delete this gallery item?')) return;
    try {
      await apiFetch('/api/gallery.php?action=delete-media', {
        method: 'POST',
        body: JSON.stringify({ id })
      });
      showToast('Gallery item deleted');
      await loadAllData();
    } catch (err) {
      showToast(err.message, true);
    }
  }

  function openAlbumModal(id = '') {
    const a = state.gallery.albums.find(x => x.id === id);
    document.getElementById('albumModalTitle').textContent = a ? 'Edit Album' : 'Add New Album';
    document.getElementById('albId').value = a ? a.id : '';
    document.getElementById('albTitle').value = a ? a.title : '';
    document.getElementById('albCategory').value = a ? (a.category || 'Tech Events') : 'Tech Events';
    document.getElementById('albYear').value = a ? (a.year || '2026') : '2026';
    document.getElementById('albCover').value = a ? (a.coverUrl || '') : '';
    document.getElementById('albDesc').value = a ? (a.description || '') : '';
    document.getElementById('albumModal').showModal();
  }

  async function deleteAlbum(id) {
    if (!confirm('Delete this album?')) return;
    try {
      await apiFetch('/api/gallery.php?action=delete-album', {
        method: 'POST',
        body: JSON.stringify({ id })
      });
      showToast('Album deleted');
      await loadAllData();
    } catch (err) {
      showToast(err.message, true);
    }
  }

  function openFlipbookModal(id = '') {
    const f = state.gallery.flipbooks.find(x => x.id === id);
    document.getElementById('flipbookModalTitle').textContent = f ? 'Edit Flipbook' : 'Add Interactive Flipbook';
    document.getElementById('fbId').value = f ? f.id : '';
    document.getElementById('fbTitle').value = f ? f.title : '';
    document.getElementById('fbSubtitle').value = f ? (f.subtitle || '') : '';
    document.getElementById('fbBadge').value = f ? (f.badge || '') : '';
    document.getElementById('fbUrl').value = f ? (f.flipbookUrl || '') : '';
    document.getElementById('fbCover').value = f ? (f.coverUrl || '') : '';
    document.getElementById('fbDesc').value = f ? (f.description || '') : '';
    document.getElementById('flipbookModal').showModal();
  }

  async function deleteFlipbook(id) {
    if (!confirm('Delete this flipbook?')) return;
    try {
      await apiFetch('/api/gallery.php?action=delete-flipbook', {
        method: 'POST',
        body: JSON.stringify({ id })
      });
      showToast('Flipbook deleted');
      await loadAllData();
    } catch (err) {
      showToast(err.message, true);
    }
  }

  const TAB_TITLES = {
    overview: ['Dashboard Overview', 'Live stats across workshops, Razorpay registrations, and gallery assets.'],
    events: ['Events & Workshops', 'Create workshops with custom fees, open or close registrations, and update posters.'],
    registrations: ['Registrations & Fees', 'Search participants, check payment status, and export CSV records.'],
    media: ['Gallery Media', 'Upload, replace, or organize photos and videos shown on the public gallery.'],
    albums: ['Albums & Flipbooks', 'Manage curated event albums and interactive flipbook editions.'],
    settings: ['Security Settings', 'Update your Admin Portal password.']
  };

  function switchTab(tabName) {
    document.querySelectorAll('.adm-nav-btn').forEach(btn => {
      btn.classList.toggle('is-active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.adm-tab-panel').forEach(panel => {
      panel.hidden = panel.dataset.panel !== tabName;
    });
    const meta = TAB_TITLES[tabName];
    if (meta) {
      document.getElementById('pageTitle').textContent = meta[0];
      document.getElementById('pageSubtitle').textContent = meta[1];
    }
  }

  function bindAllEvents() {
    document.getElementById('adminLoginForm').addEventListener('submit', async e => {
      e.preventDefault();
      const errEl = document.getElementById('loginError');
      errEl.hidden = true;
      try {
        const res = await fetch('/api/admin-api.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            username: document.getElementById('loginUsername').value.trim(),
            password: document.getElementById('loginPassword').value
          })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          throw new Error(data.error || 'Login failed');
        }
        state.token = data.token;
        localStorage.setItem(TOKEN_KEY, state.token);
        showApp();
        await loadAllData();
      } catch (err) {
        errEl.textContent = err.message;
        errEl.hidden = false;
      }
    });

    document.getElementById('logoutBtn').addEventListener('click', handleLogout);

    document.querySelectorAll('.adm-nav-btn').forEach(btn => {
      btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });
    document.querySelectorAll('[data-jump-tab]').forEach(btn => {
      btn.addEventListener('click', () => switchTab(btn.dataset.jumpTab));
    });
    document.querySelectorAll('[data-close-modal]').forEach(btn => {
      btn.addEventListener('click', () => document.getElementById(btn.dataset.closeModal)?.close());
    });

    document.getElementById('quickAddEventBtn').addEventListener('click', () => openEventModal());
    document.getElementById('addEventBtn').addEventListener('click', () => openEventModal());
    document.getElementById('quickAddMediaBtn').addEventListener('click', () => openMediaModal());
    document.getElementById('addMediaBtn').addEventListener('click', () => openMediaModal());
    document.getElementById('addAlbumBtn').addEventListener('click', () => openAlbumModal());
    document.getElementById('addFlipbookBtn').addEventListener('click', () => openFlipbookModal());

    // File upload bindings
    const bindUpload = (inputId, targetTextId, typeSelectId) => {
      document.getElementById(inputId)?.addEventListener('change', async e => {
        const file = e.target.files?.[0];
        if (!file) return;
        try {
          showToast('Uploading file...');
          const res = await uploadAssetFile(file);
          document.getElementById(targetTextId).value = res.url;
          if (typeSelectId && res.type) {
            document.getElementById(typeSelectId).value = res.type;
          }
          showToast('File uploaded!');
        } catch (err) {
          showToast(err.message, true);
        }
      });
    };
    bindUpload('evPosterFile', 'evPoster');
    bindUpload('medFileUpload', 'medFileUrl', 'medType');
    bindUpload('albCoverFile', 'albCover');
    bindUpload('fbCoverFile', 'fbCover');

    // Save Event Form
    document.getElementById('eventForm').addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await apiFetch('/api/admin-api.php?action=save-event', {
          method: 'POST',
          body: JSON.stringify({
            slug: document.getElementById('evSlug').value.trim(),
            title: document.getElementById('evTitle').value.trim(),
            type: document.getElementById('evType').value,
            status: document.getElementById('evStatus').value,
            feeINR: Number(document.getElementById('evFee').value || 0),
            prefix: document.getElementById('evPrefix').value.trim(),
            date: document.getElementById('evDate').value.trim(),
            time: document.getElementById('evTime').value.trim(),
            venue: document.getElementById('evVenue').value.trim(),
            ageGroup: document.getElementById('evAge').value.trim(),
            tagline: document.getElementById('evTagline').value.trim(),
            badge: document.getElementById('evBadge').value.trim(),
            highlights: document.getElementById('evHighlights').value,
            description: document.getElementById('evDesc').value.trim(),
            poster: document.getElementById('evPoster').value.trim()
          })
        });
        document.getElementById('eventModal').close();
        showToast('Event / Workshop saved live!');
        await loadAllData();
      } catch (err) {
        showToast(err.message, true);
      }
    });

    // Save Media Form
    document.getElementById('mediaForm').addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await apiFetch('/api/gallery.php?action=save-media', {
          method: 'POST',
          body: JSON.stringify({
            id: document.getElementById('medId').value.trim(),
            title: document.getElementById('medTitle').value.trim(),
            type: document.getElementById('medType').value,
            albumId: document.getElementById('medAlbum').value,
            categoryName: document.getElementById('medCategory').value,
            year: document.getElementById('medYear').value.trim(),
            fileUrl: document.getElementById('medFileUrl').value.trim(),
            thumbnailUrl: document.getElementById('medThumbUrl').value.trim(),
            description: document.getElementById('medDesc').value.trim()
          })
        });
        document.getElementById('mediaModal').close();
        showToast('Gallery item saved!');
        await loadAllData();
      } catch (err) {
        showToast(err.message, true);
      }
    });

    // Save Album Form
    document.getElementById('albumForm').addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await apiFetch('/api/gallery.php?action=save-album', {
          method: 'POST',
          body: JSON.stringify({
            id: document.getElementById('albId').value.trim(),
            title: document.getElementById('albTitle').value.trim(),
            category: document.getElementById('albCategory').value.trim(),
            year: document.getElementById('albYear').value.trim(),
            coverUrl: document.getElementById('albCover').value.trim(),
            description: document.getElementById('albDesc').value.trim()
          })
        });
        document.getElementById('albumModal').close();
        showToast('Album saved!');
        await loadAllData();
      } catch (err) {
        showToast(err.message, true);
      }
    });

    // Save Flipbook Form
    document.getElementById('flipbookForm').addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await apiFetch('/api/gallery.php?action=save-flipbook', {
          method: 'POST',
          body: JSON.stringify({
            id: document.getElementById('fbId').value.trim(),
            title: document.getElementById('fbTitle').value.trim(),
            subtitle: document.getElementById('fbSubtitle').value.trim(),
            badge: document.getElementById('fbBadge').value.trim(),
            flipbookUrl: document.getElementById('fbUrl').value.trim(),
            coverUrl: document.getElementById('fbCover').value.trim(),
            description: document.getElementById('fbDesc').value.trim()
          })
        });
        document.getElementById('flipbookModal').close();
        showToast('Flipbook saved!');
        await loadAllData();
      } catch (err) {
        showToast(err.message, true);
      }
    });

    // Change Password
    document.getElementById('changePasswordForm').addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await apiFetch('/api/admin-api.php?action=change-password', {
          method: 'POST',
          body: JSON.stringify({
            currentPassword: document.getElementById('currentPwd').value,
            newPassword: document.getElementById('newPwd').value
          })
        });
        e.target.reset();
        showToast('Admin password updated!');
      } catch (err) {
        showToast(err.message, true);
      }
    });

    // Registrations filters & CSV
    document.getElementById('regEventFilter').addEventListener('change', renderRegistrations);
    document.getElementById('regSearchInput').addEventListener('input', renderRegistrations);
    document.getElementById('exportCsvBtn').addEventListener('click', () => {
      const headers = ['UID', 'Student', 'Parent', 'School', 'Email', 'Event', 'FeeINR', 'PaymentID', 'Status', 'Timestamp'];
      const lines = [headers.join(',')].concat(state.registrations.map(r => [
        r.uid || r.participantUID || '',
        r.studentName || '',
        r.parentName || '',
        r.schoolName || '',
        r.email || '',
        r.eventName || r.event || '',
        r.amountPaid ?? r.feeINR ?? 0,
        r.paymentId || '',
        r.paymentStatus || r.status || '',
        r.timestamp || ''
      ].map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')));
      const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `vadiva-registrations-${new Date().toISOString().slice(0, 10)}.csv`;
      a.click();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindAllEvents();
    checkSession();
  });
})();
