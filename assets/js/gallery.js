/**
 * Vadiva Creative Labs — Public Gallery Controller (v3.0)
 * Loads live server-backed media, albums, and interactive flipbooks from /api/gallery.php?action=list.
 */
(function () {
  'use strict';

  const FALLBACK_DATA = {
    categories: ['Tech Events', 'Workshops', 'Competitions', 'Student Activities', 'Achievements'],
    flipbooks: [
      {
        id: 'fb_malaysia_painted',
        title: "Protospark Malaysia — Painted Collector's Edition",
        subtitle: 'Interactive 16-Page Illustrated Flipbook',
        description: 'Hand-crafted painted edition documenting student innovators, robotics prototypes, cultural exchange, and international finals in Kuala Lumpur.',
        badge: 'Collector Edition',
        coverUrl: '/assets/flipbooks/cover-painted.jpg',
        flipbookUrl: '/assets/flipbooks/protospark-malaysia-painted.html',
        year: '2026'
      },
      {
        id: 'fb_malaysia_photobook',
        title: 'Protospark Malaysia — Photo Book Flipbook',
        subtitle: 'Official Event Photography Journal',
        description: 'High-resolution photography book capturing jury pitches, hardware demos, team collaboration, and award ceremony moments in Malaysia.',
        badge: 'Photo Journal',
        coverUrl: '/assets/flipbooks/cover-photobook.png',
        flipbookUrl: '/assets/flipbooks/protospark-malaysia-photobook.html',
        year: '2026'
      }
    ],
    albums: [
      {
        id: 'alb_techfest26',
        title: 'Vadiva Tech & Design Fest 2026',
        category: 'Tech Events',
        year: '2026',
        location: 'Chennai',
        description: '3 electrifying days of robotics arenas, RC flight lines, hardware builds, and student exhibitions.',
        coverUrl: '/assets/techfest/Vadiva Tech&Design Fest.jpeg'
      },
      {
        id: 'alb_protospark26',
        title: 'Protospark 2026 Grand Finale',
        category: 'Competitions',
        year: '2026',
        location: 'Chennai & Kuala Lumpur',
        description: 'Student founders defending physical prototypes before industry jury panels for innovation grants.',
        coverUrl: '/assets/protospark/Vadiva tech&design Fest 2.jpeg'
      },
      {
        id: 'alb_maayavanam',
        title: 'Camp Maayavanam Eco-Tech Immersions',
        category: 'Student Activities',
        year: '2026',
        location: 'Maayavanam Campus',
        description: 'Outdoor aerial robotics, telemetry labs, and sustainable engineering under open skies.',
        coverUrl: '/assets/maayvanam/Drone.jpeg'
      }
    ],
    media: [
      {
        id: 'med_01',
        type: 'photo',
        title: 'Robotics Arena Live Matches - Tech Fest 2026',
        description: 'High-velocity soccer robotics and maze obstacle navigation challenge during day 2 of Vadiva Tech Fest.',
        fileUrl: '/assets/techfest/Vadiva Tech&Design Fest.jpeg',
        thumbnailUrl: '/assets/techfest/Vadiva Tech&Design Fest.jpeg',
        albumId: 'alb_techfest26',
        albumName: 'Vadiva Tech & Design Fest 2026',
        categoryName: 'Tech Events',
        year: '2026'
      },
      {
        id: 'med_02',
        type: 'photo',
        title: 'Protospark Pitch Arena Jury Defense',
        description: 'Student founders defending physical thermodynamic prototypes before industry jury panel for startup grant funding.',
        fileUrl: '/assets/protospark/Vadiva tech&design Fest 2.jpeg',
        thumbnailUrl: '/assets/protospark/Vadiva tech&design Fest 2.jpeg',
        albumId: 'alb_protospark26',
        albumName: 'Protospark 2026 Grand Finale',
        categoryName: 'Competitions',
        year: '2026'
      },
      {
        id: 'med_03',
        type: 'photo',
        title: 'Custom RC Aeroplane Flight Line Demonstration',
        description: 'Aviation flight dynamics line showing custom built lightweight RC planes engineered by high-school students.',
        fileUrl: '/assets/techfest/Vadiva Tech&design 3.jpeg',
        thumbnailUrl: '/assets/techfest/Vadiva Tech&design 3.jpeg',
        albumId: 'alb_techfest26',
        albumName: 'Vadiva Tech & Design Fest 2026',
        categoryName: 'Tech Events',
        year: '2026'
      },
      {
        id: 'med_04',
        type: 'photo',
        title: 'Camp Maayavanam Quadcopter Telemetry Lab',
        description: 'Outdoor aerial robotics and sensor telemetry calibration under open skies during Camp Maayavanam.',
        fileUrl: '/assets/maayvanam/Drone.jpeg',
        thumbnailUrl: '/assets/maayvanam/Drone.jpeg',
        albumId: 'alb_maayavanam',
        albumName: 'Camp Maayavanam Eco-Tech Immersions',
        categoryName: 'Student Activities',
        year: '2026'
      },
      {
        id: 'med_05',
        type: 'video',
        title: 'Vadiva Tech Fest 2026 Official Highlight Reel',
        description: 'Cinematic recap of 3 electrifying days of innovation, 5000+ student delegates, and 17 hands-on competitive arenas.',
        fileUrl: 'https://assets.mixkit.co/videos/preview/mixkit-drone-flying-over-a-green-field-42416-large.mp4',
        thumbnailUrl: '/assets/techfest/national level.jpeg',
        albumId: 'alb_techfest26',
        albumName: 'Vadiva Tech & Design Fest 2026',
        categoryName: 'Tech Events',
        year: '2026'
      }
    ]
  };

  let state = {
    data: FALLBACK_DATA,
    type: 'all',
    albumId: 'all',
    category: 'all',
    year: 'all',
    search: '',
    filteredMedia: [],
    activeIndex: 0
  };

  const esc = s => String(s || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

  async function loadGallery() {
    try {
      const res = await fetch('/api/gallery.php?action=list');
      if (res.ok) {
        const json = await res.json();
        if (json.success && Array.isArray(json.media)) {
          state.data = {
            categories: json.categories || FALLBACK_DATA.categories,
            flipbooks: json.flipbooks || FALLBACK_DATA.flipbooks,
            albums: json.albums || FALLBACK_DATA.albums,
            media: json.media
          };
        }
      }
    } catch (err) {
      console.warn('Using fallback gallery seed:', err.message);
    }

    renderStats();
    renderFlipbooks();
    renderAlbums();
    populateFilterOptions();
    applyFilters();
  }

  function renderStats() {
    const mediaEl = document.getElementById('statMediaCount');
    const albumEl = document.getElementById('statAlbumCount');
    const fbEl = document.getElementById('statFlipbookCount');
    if (mediaEl) mediaEl.textContent = String((state.data.media || []).length);
    if (albumEl) albumEl.textContent = String((state.data.albums || []).length);
    if (fbEl) fbEl.textContent = String((state.data.flipbooks || []).length);
  }

  function renderFlipbooks() {
    const grid = document.getElementById('flipbooksGrid');
    if (!grid) return;
    const flipbooks = state.data.flipbooks || [];
    grid.innerHTML = flipbooks.map(fb => `
      <article class="gal-flipbook-card">
        <div class="gal-flipbook-cover">
          <img src="${esc(fb.coverUrl)}" alt="${esc(fb.title)}" loading="lazy">
        </div>
        <div class="gal-flipbook-body">
          <span class="gal-flipbook-badge">${esc(fb.badge || 'Flipbook')} • ${esc(fb.year || '2026')}</span>
          <h3>${esc(fb.title)}</h3>
          <p class="gal-flipbook-sub">${esc(fb.subtitle)}</p>
          <p class="gal-flipbook-desc">${esc(fb.description)}</p>
          <div class="gal-flipbook-actions">
            <button type="button" class="btn btn-sm btn-primary" data-open-flipbook="${esc(fb.id)}">Read Flipbook</button>
            <a href="${esc(fb.flipbookUrl)}" target="_blank" rel="noopener" class="btn btn-sm btn-secondary">New Tab &nearr;</a>
          </div>
        </div>
      </article>
    `).join('');

    grid.querySelectorAll('[data-open-flipbook]').forEach(btn => {
      btn.addEventListener('click', () => {
        const fb = flipbooks.find(f => f.id === btn.dataset.openFlipbook);
        if (fb) openFlipbookModal(fb);
      });
    });
  }

  function renderAlbums() {
    const grid = document.getElementById('albumsGrid');
    const resetBtn = document.getElementById('showAllAlbumsBtn');
    if (!grid) return;

    const albums = state.data.albums || [];
    grid.innerHTML = albums.map(alb => `
      <button type="button" class="gal-album-card ${state.albumId === alb.id ? 'is-selected' : ''}" data-album-id="${esc(alb.id)}">
        <img class="gal-album-thumb" src="${esc(alb.coverUrl)}" alt="${esc(alb.title)}" loading="lazy">
        <div class="gal-album-body">
          <div class="gal-album-meta">${esc(alb.category)} • ${esc(alb.year)}</div>
          <h3 class="gal-album-title">${esc(alb.title)}</h3>
          <p class="gal-album-desc">${esc(alb.description)}</p>
        </div>
      </button>
    `).join('');

    if (resetBtn) {
      resetBtn.hidden = state.albumId === 'all';
    }

    grid.querySelectorAll('[data-album-id]').forEach(card => {
      card.addEventListener('click', () => {
        const clicked = card.dataset.albumId;
        state.albumId = state.albumId === clicked ? 'all' : clicked;
        renderAlbums();
        applyFilters();
        document.getElementById('mediaArchiveSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });
  }

  function populateFilterOptions() {
    const catSelect = document.getElementById('categoryFilter');
    const yearSelect = document.getElementById('yearFilter');
    const cats = new Set(state.data.categories || []);
    const years = new Set();

    (state.data.media || []).forEach(m => {
      if (m.categoryName) cats.add(m.categoryName);
      if (m.year) years.add(String(m.year));
    });

    if (catSelect) {
      catSelect.innerHTML = '<option value="all">All Categories</option>' +
        Array.from(cats).map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
    }
    if (yearSelect) {
      yearSelect.innerHTML = '<option value="all">All Years</option>' +
        Array.from(years).sort().reverse().map(y => `<option value="${esc(y)}">${esc(y)}</option>`).join('');
    }
  }

  function applyFilters() {
    const q = state.search.toLowerCase().trim();
    state.filteredMedia = (state.data.media || []).filter(m => {
      if (state.type !== 'all' && m.type !== state.type) return false;
      if (state.albumId !== 'all' && m.albumId !== state.albumId) return false;
      if (state.category !== 'all' && m.categoryName !== state.category) return false;
      if (state.year !== 'all' && String(m.year) !== state.year) return false;
      if (q) {
        const text = `${m.title} ${m.description} ${m.albumName} ${m.categoryName}`.toLowerCase();
        if (!text.includes(q)) return false;
      }
      return true;
    });

    renderMediaGrid();
  }

  function renderMediaGrid() {
    const grid = document.getElementById('mediaGrid');
    const empty = document.getElementById('galleryEmpty');
    const countLabel = document.getElementById('resultCountLabel');
    if (!grid) return;

    const list = state.filteredMedia;
    if (countLabel) {
      countLabel.textContent = `${list.length} item${list.length === 1 ? '' : 's'} shown`;
    }

    if (!list.length) {
      grid.innerHTML = '';
      if (empty) empty.hidden = false;
      return;
    }

    if (empty) empty.hidden = true;
    grid.innerHTML = list.map((item, idx) => `
      <button type="button" class="gal-media-card" data-media-idx="${idx}">
        <div class="gal-media-thumb-wrap">
          <img src="${esc(item.thumbnailUrl || item.fileUrl)}" alt="${esc(item.title)}" loading="lazy">
          <span class="gal-media-pill">${item.type === 'video' ? '▶ Video' : 'Photo'}</span>
        </div>
        <div class="gal-media-body">
          <div class="gal-media-meta">${esc(item.albumName || item.categoryName)} • ${esc(item.year || '2026')}</div>
          <h3 class="gal-media-title">${esc(item.title)}</h3>
          <p class="gal-media-desc">${esc(item.description)}</p>
        </div>
      </button>
    `).join('');

    grid.querySelectorAll('[data-media-idx]').forEach(btn => {
      btn.addEventListener('click', () => {
        openLightbox(Number(btn.dataset.mediaIdx));
      });
    });
  }

  function openLightbox(idx) {
    const dialog = document.getElementById('mediaLightbox');
    const stage = document.getElementById('lightboxStage');
    const title = document.getElementById('lightboxTitle');
    const desc = document.getElementById('lightboxDesc');
    const pill = document.getElementById('lightboxMetaPill');
    if (!dialog || !state.filteredMedia.length) return;

    state.activeIndex = (idx + state.filteredMedia.length) % state.filteredMedia.length;
    const item = state.filteredMedia[state.activeIndex];

    pill.textContent = `${item.albumName || item.categoryName || 'Gallery'} • ${state.activeIndex + 1} / ${state.filteredMedia.length}`;
    title.textContent = item.title;
    desc.textContent = item.description || '';

    if (item.type === 'video') {
      stage.innerHTML = `<video src="${esc(item.fileUrl)}" poster="${esc(item.thumbnailUrl || '')}" controls autoplay playsinline></video>`;
    } else {
      stage.innerHTML = `<img src="${esc(item.fileUrl)}" alt="${esc(item.title)}">`;
    }

    if (!dialog.open) dialog.showModal();
  }

  function openFlipbookModal(fb) {
    const dialog = document.getElementById('flipbookDialog');
    const titleEl = document.getElementById('flipbookDialogTitle');
    const extEl = document.getElementById('flipbookExternalLink');
    const frame = document.getElementById('flipbookFrame');
    if (!dialog || !frame) return;

    titleEl.textContent = fb.title;
    extEl.href = fb.flipbookUrl;
    frame.src = fb.flipbookUrl;
    dialog.showModal();
  }

  function bindEvents() {
    document.querySelectorAll('.gal-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('.gal-tab').forEach(t => {
          t.classList.remove('is-active');
          t.setAttribute('aria-selected', 'false');
        });
        tab.classList.add('is-active');
        tab.setAttribute('aria-selected', 'true');
        state.type = tab.dataset.type || 'all';
        applyFilters();
      });
    });

    document.getElementById('categoryFilter')?.addEventListener('change', e => {
      state.category = e.target.value;
      applyFilters();
    });

    document.getElementById('yearFilter')?.addEventListener('change', e => {
      state.year = e.target.value;
      applyFilters();
    });

    document.getElementById('gallerySearch')?.addEventListener('input', e => {
      state.search = e.target.value;
      applyFilters();
    });

    const resetAll = () => {
      state.type = 'all';
      state.albumId = 'all';
      state.category = 'all';
      state.year = 'all';
      state.search = '';
      document.querySelectorAll('.gal-tab').forEach((t, i) => {
        t.classList.toggle('is-active', i === 0);
        t.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
      });
      const cat = document.getElementById('categoryFilter');
      const yr = document.getElementById('yearFilter');
      const srch = document.getElementById('gallerySearch');
      if (cat) cat.value = 'all';
      if (yr) yr.value = 'all';
      if (srch) srch.value = '';
      renderAlbums();
      applyFilters();
    };

    document.getElementById('showAllAlbumsBtn')?.addEventListener('click', resetAll);
    document.getElementById('clearFiltersBtn')?.addEventListener('click', resetAll);

    // Lightbox controls
    const lbDialog = document.getElementById('mediaLightbox');
    document.getElementById('lightboxPrevBtn')?.addEventListener('click', () => openLightbox(state.activeIndex - 1));
    document.getElementById('lightboxNextBtn')?.addEventListener('click', () => openLightbox(state.activeIndex + 1));
    document.getElementById('lightboxCloseBtn')?.addEventListener('click', () => {
      document.getElementById('lightboxStage').innerHTML = '';
      lbDialog?.close();
    });
    lbDialog?.addEventListener('close', () => {
      document.getElementById('lightboxStage').innerHTML = '';
    });

    // Flipbook dialog controls
    const fbDialog = document.getElementById('flipbookDialog');
    document.getElementById('flipbookCloseBtn')?.addEventListener('click', () => {
      document.getElementById('flipbookFrame').src = 'about:blank';
      fbDialog?.close();
    });
    fbDialog?.addEventListener('close', () => {
      document.getElementById('flipbookFrame').src = 'about:blank';
    });

    document.addEventListener('keydown', e => {
      if (lbDialog && lbDialog.open) {
        if (e.key === 'ArrowLeft') openLightbox(state.activeIndex - 1);
        if (e.key === 'ArrowRight') openLightbox(state.activeIndex + 1);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindEvents();
    loadGallery();
  });
})();
