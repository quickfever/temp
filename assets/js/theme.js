(function () {
  'use strict';

  const liked = new Set(JSON.parse(localStorage.getItem('mimrot_liked') || '[]').map(Number));

  function toast(msg) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('on');
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove('on'), 2200);
  }

  function postAjax(params) {
    if (typeof mimrotData === 'undefined') return Promise.resolve(null);
    const body = new URLSearchParams({
      nonce: mimrotData.nonce,
      ...params
    });
    return fetch(mimrotData.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then((res) => res.json()).catch(() => null);
  }

  function updateSaveCounters(id, count) {
    if (typeof count !== 'number') return;
    document.querySelectorAll(`[data-save-count="${id}"]`).forEach((el) => {
      el.textContent = String(count);
    });
  }

  function syncLikedUI() {
    document.querySelectorAll('[data-like]').forEach((btn) => {
      const id = Number(btn.dataset.like);
      btn.classList.toggle('on', liked.has(id));
    });
    const singleLike = document.getElementById('lk');
    if (singleLike) {
      const id = Number(singleLike.dataset.likeSingle);
      const isLiked = liked.has(id);
      singleLike.classList.toggle('on', isLiked);
      singleLike.textContent = isLiked ? '♥ Saved' : '♡ Save';
    }
    const savedCountEl = document.getElementById('savedChipCount');
    if (savedCountEl) {
      savedCountEl.textContent = liked.size > 0 ? ` (${liked.size})` : '';
    }
  }

  function toggleLike(id, showFeedback) {
    if (!id) return;
    const willLike = !liked.has(id);
    if (willLike) liked.add(id);
    else liked.delete(id);

    localStorage.setItem('mimrot_liked', JSON.stringify(Array.from(liked)));
    syncLikedUI();

    if (showFeedback) {
      toast(willLike ? 'Saved to favorites' : 'Removed from favorites');
    }

    postAjax({
      action: 'mimrot_toggle_save',
      post_id: String(id),
      delta: willLike ? '1' : '-1'
    }).then((json) => {
      if (json && json.success && json.data && typeof json.data.saves === 'number') {
        updateSaveCounters(id, json.data.saves);
      }
    });

    if (activeCat === '__saved' && !willLike) {
      runFilter(false);
    }
  }

  // Mobile navigation drawer
  const menuToggle = document.getElementById('menuToggle');
  const mobileNav = document.getElementById('mobileNav');
  if (menuToggle && mobileNav) {
    function setMobileMenu(open) {
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuToggle.classList.toggle('is-open', open);
      mobileNav.hidden = !open;
    }

    menuToggle.addEventListener('click', () => {
      const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
      setMobileMenu(!isOpen);
    });

    mobileNav.addEventListener('click', (e) => {
      if (e.target.closest('a')) {
        setMobileMenu(false);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !mobileNav.hidden) {
        setMobileMenu(false);
      }
    });
  }

  // Card radial spotlight & Like toggle
  document.addEventListener('pointermove', (e) => {
    const card = e.target.closest?.('.card');
    if (!card) return;
    const r = card.getBoundingClientRect();
    card.style.setProperty('--x', `${e.clientX - r.left}px`);
    card.style.setProperty('--y', `${e.clientY - r.top}px`);
  });

  document.addEventListener('click', (e) => {
    const likeBtn = e.target.closest('[data-like]');
    if (!likeBtn) return;
    e.preventDefault();
    toggleLike(Number(likeBtn.dataset.like), false);
  });

  // Hero 3D Deck tilt
  const deck = document.getElementById('deck');
  if (deck) {
    deck.addEventListener('pointermove', (e) => {
      const r = deck.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5;
      const y = (e.clientY - r.top) / r.height - 0.5;
      deck.style.transform = `rotateY(${x * 14}deg) rotateX(${-y * 10}deg)`;
    });
    deck.addEventListener('pointerleave', () => {
      deck.style.transform = '';
    });
  }

  // Live AJAX Category, Saved, Color & Search filtering + Load More on front page
  const chips = document.getElementById('chips');
  const grid = document.getElementById('grid');
  const searchInput = document.getElementById('q');
  const colorFilters = document.getElementById('colorFilters');
  const colorClear = document.getElementById('colorClear');
  const colorClearDot = document.getElementById('colorClearDot');
  const colorClearLabel = document.getElementById('colorClearLabel');
  const loadMoreWrap = document.getElementById('loadMoreWrap');
  const loadMoreBtn = document.getElementById('loadMoreBtn');

  let activeCat = 'all';
  let activeColor = '';
  let currentPage = 1;
  let maxPages = loadMoreBtn ? Number(loadMoreBtn.dataset.max || 1) : 1;
  let searchTimer = null;
  let isLoading = false;

  function syncColorUI() {
    if (colorFilters) {
      colorFilters.querySelectorAll('.color-dot').forEach((dot) => {
        dot.classList.toggle(
          'on',
          activeColor !== '' && dot.dataset.color?.toLowerCase() === activeColor.toLowerCase()
        );
      });
    }
    if (colorClear) {
      colorClear.hidden = activeColor === '';
      if (colorClearDot) colorClearDot.style.background = activeColor;
      if (colorClearLabel) colorClearLabel.textContent = activeColor;
    }
  }

  function syncLoadMoreUI() {
    if (!loadMoreWrap || !loadMoreBtn) return;
    loadMoreBtn.dataset.page = String(currentPage);
    loadMoreBtn.dataset.max = String(maxPages);
    loadMoreWrap.hidden = currentPage >= maxPages;
    loadMoreBtn.disabled = isLoading;
    loadMoreBtn.textContent = isLoading ? 'Loading…' : 'Load more wallpapers';
  }

  async function runFilter(append) {
    if (!grid || typeof mimrotData === 'undefined') return;
    const nextPage = append ? currentPage + 1 : 1;
    const perPage = Number(grid.dataset.perPage || 8);

    isLoading = true;
    syncLoadMoreUI();

    const json = await postAjax({
      action: 'mimrot_filter',
      category: activeCat,
      search: searchInput ? searchInput.value.trim() : '',
      color: activeColor,
      saved_ids: Array.from(liked).join(','),
      paged: String(nextPage),
      per_page: String(perPage)
    });

    isLoading = false;

    if (json && json.success && json.data && json.data.html !== undefined) {
      if (append) {
        const temp = document.createElement('div');
        temp.innerHTML = json.data.html;
        while (temp.firstChild) {
          grid.appendChild(temp.firstChild);
        }
      } else {
        grid.innerHTML = json.data.html;
      }
      currentPage = Number(json.data.page || nextPage);
      maxPages = Number(json.data.maxPages || 1);
      syncLikedUI();
    }
    syncLoadMoreUI();
  }

  if (chips && grid) {
    chips.addEventListener('click', (e) => {
      const btn = e.target.closest('.chip');
      if (!btn) return;
      activeCat = btn.dataset.cat || 'all';
      chips.querySelectorAll('.chip').forEach((c) => c.classList.toggle('on', c === btn));
      runFilter(false);
    });
  }

  if (colorFilters && grid) {
    colorFilters.addEventListener('click', (e) => {
      const dot = e.target.closest('.color-dot');
      if (!dot) return;
      const picked = dot.dataset.color || '';
      activeColor = activeColor.toLowerCase() === picked.toLowerCase() ? '' : picked;
      syncColorUI();
      runFilter(false);
    });
  }

  if (colorClear && grid) {
    colorClear.addEventListener('click', () => {
      activeColor = '';
      syncColorUI();
      runFilter(false);
    });
  }

  if (loadMoreBtn && grid) {
    loadMoreBtn.addEventListener('click', () => {
      if (isLoading || currentPage >= maxPages) return;
      runFilter(true);
    });
  }

  if (searchInput && grid) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        runFilter(false);
        if (searchInput.value.trim()) {
          document.getElementById('browse')?.scrollIntoView({ behavior: 'smooth' });
        }
      }, 220);
    });
  }

  // Apply URL query parameters on homepage (?color=... or ?saved=1)
  if (grid && window.location.search) {
    const params = new URLSearchParams(window.location.search);
    const paramColor = params.get('color');
    const paramSaved = params.get('saved');
    let shouldFilter = false;

    if (paramSaved === '1' && chips) {
      activeCat = '__saved';
      const savedBtn = document.getElementById('savedChip');
      if (savedBtn) {
        chips.querySelectorAll('.chip').forEach((c) => c.classList.toggle('on', c === savedBtn));
      }
      shouldFilter = true;
    }

    if (paramColor) {
      activeColor = paramColor.trim();
      syncColorUI();
      shouldFilter = true;
    }

    if (shouldFilter) {
      runFilter(false);
    }
  }

  // Persistent Newsletter form
  const newsForm = document.getElementById('newsForm');
  if (newsForm) {
    newsForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = newsForm.querySelector('input[type="email"]');
      const submitBtn = newsForm.querySelector('button[type="submit"]');
      const email = input ? input.value.trim() : '';
      if (!email) return;

      if (submitBtn) submitBtn.disabled = true;
      const json = await postAjax({
        action: 'mimrot_subscribe',
        email
      });
      if (submitBtn) submitBtn.disabled = false;

      if (json && json.success) {
        toast(json.data?.message || 'Subscribed! Watch your inbox.');
        newsForm.reset();
      } else {
        toast(json?.data?.message || 'Could not subscribe right now. Please try again.');
      }
    });
  }

  // Single Wallpaper Stage (Full / Desktop / Phone / Lock screen / Fullscreen Preview + 3D tilt)
  const stage = document.getElementById('stage');
  const dev = document.getElementById('dev');
  const tools = document.querySelector('.tools');
  const lightbox = document.getElementById('lightbox');
  const lightboxImg = document.getElementById('lightboxImg');
  const lightboxDl = document.getElementById('lightboxDl');
  const lightboxMeta = document.getElementById('lightboxMeta');
  const lightboxClose = document.getElementById('lightboxClose');

  function openLightbox() {
    if (!lightbox) return;
    lightbox.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    if (!lightbox || lightbox.hidden) return;
    lightbox.hidden = true;
    document.body.style.overflow = '';
  }

  if (lightbox) {
    lightboxClose?.addEventListener('click', closeLightbox);
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) closeLightbox();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeLightbox();
    });
  }

  if (stage && dev) {
    stage.addEventListener('pointermove', (e) => {
      const r = stage.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5;
      const y = (e.clientY - r.top) / r.height - 0.5;
      dev.style.setProperty('--ry', `${x * 18}deg`);
      dev.style.setProperty('--rx', `${-y * 14}deg`);
    });
    stage.addEventListener('pointerleave', () => {
      dev.style.setProperty('--ry', '0deg');
      dev.style.setProperty('--rx', '0deg');
    });
  }

  if (tools && dev) {
    const ckBtn = document.getElementById('ck');
    const modeBtns = Array.from(tools.querySelectorAll('[data-d="full"], [data-d="desk"], [data-d="phone"]'));
    tools.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      if (btn.dataset.action === 'fullscreen') {
        openLightbox();
        return;
      }
      const d = btn.dataset.d;
      if (!d) return;
      if (d === 'clock') {
        if (dev.classList.contains('full')) {
          dev.classList.remove('full', 'desk', 'off');
          dev.classList.add('phone');
          modeBtns.forEach((b) => b.classList.toggle('on', b.dataset.d === 'phone'));
        } else {
          dev.classList.toggle('off');
        }
        btn.classList.toggle('on', !dev.classList.contains('off'));
        return;
      }
      modeBtns.forEach((b) => b.classList.toggle('on', b === btn));
      const isOff = dev.classList.contains('off');
      dev.className = `dev ${d}${isOff ? ' off' : ''}`;
      if (ckBtn) {
        ckBtn.classList.toggle('on', d !== 'full' && !isOff);
      }
    });
  }

  // Gallery image switcher, file metadata & single full-resolution download link
  const dlBtn = document.getElementById('dl');
  const fileMetaEl = document.getElementById('fileMeta');
  const devArt = dev ? dev.querySelector('.art') : null;
  const devImg = document.getElementById('devImg');

  function applyDownloadTarget(linkEl, fullUrl) {
    if (!linkEl || linkEl.tagName !== 'A' || !fullUrl) return;
    linkEl.href = fullUrl;
    try {
      const pathname = new URL(fullUrl, window.location.origin).pathname;
      const filename = pathname.split('/').pop();
      if (filename) linkEl.setAttribute('download', filename);
    } catch {}
  }

  function selectGalleryItem(trigger) {
    if (!trigger || !stage || !devArt) return;
    const idx = trigger.dataset.galleryIdx;
    const full = trigger.dataset.full || '';
    const meta = trigger.dataset.meta || '';
    const bgVal = full ? `url("${full}")` : '';

    if (bgVal) {
      stage.style.setProperty('--bg-art', bgVal);
      devArt.style.backgroundImage = bgVal;
    }
    if (devImg && full) {
      devImg.src = full;
    }
    if (lightboxImg && full) {
      lightboxImg.src = full;
    }
    applyDownloadTarget(dlBtn, full);
    applyDownloadTarget(lightboxDl, full);

    if (fileMetaEl && meta) {
      fileMetaEl.textContent = meta;
    }
    if (lightboxMeta && meta) {
      lightboxMeta.textContent = meta;
    }

    document.querySelectorAll('[data-gallery-idx]').forEach((el) => {
      el.classList.toggle('is-active', el.dataset.galleryIdx === idx);
    });
  }

  document.addEventListener('click', (e) => {
    const galTrigger = e.target.closest('[data-gallery-idx]');
    if (!galTrigger) return;
    selectGalleryItem(galTrigger);
    if (galTrigger.classList.contains('gallery-card')) {
      stage?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  // Track real downloads when clicking the download button or lightbox download button
  function trackDownload(postId) {
    if (!postId) return;
    postAjax({
      action: 'mimrot_track_download',
      post_id: String(postId)
    }).then((json) => {
      if (json && json.success && json.data && typeof json.data.downloads === 'number') {
        document.querySelectorAll(`[data-dl-count="${postId}"]`).forEach((el) => {
          el.textContent = String(json.data.downloads);
        });
      }
    });
  }

  [dlBtn, lightboxDl].forEach((el) => {
    if (!el || el.tagName !== 'A') return;
    el.addEventListener('click', () => {
      const postId = Number(el.dataset.postId || 0);
      trackDownload(postId);
    });
  });

  // Palette tap-to-copy + similar color discovery link update
  const pal = document.getElementById('pal');
  const colorSearchLink = document.getElementById('colorSearchLink');
  const colorSearchDot = document.getElementById('colorSearchDot');
  const colorSearchText = document.getElementById('colorSearchText');

  if (pal) {
    pal.addEventListener('click', (e) => {
      const sw = e.target.closest('.sw');
      if (!sw) return;
      const color = sw.dataset.c || '';
      navigator.clipboard?.writeText(color).catch(() => {});
      toast(`Copied ${color}`);

      if (colorSearchLink && color && typeof mimrotData !== 'undefined') {
        const target = new URL(mimrotData.homeUrl || '/', window.location.origin);
        target.searchParams.set('color', color);
        target.hash = 'browse';
        colorSearchLink.href = target.toString();
        if (colorSearchDot) colorSearchDot.style.background = color;
        if (colorSearchText) colorSearchText.textContent = `Find wallpapers with ${color}`;
      }
    });
  }

  // Single Save & Copy Link
  const singleLike = document.getElementById('lk');
  if (singleLike) {
    singleLike.addEventListener('click', () => {
      toggleLike(Number(singleLike.dataset.likeSingle), true);
    });
  }

  const shareBtn = document.getElementById('sh');
  if (shareBtn) {
    shareBtn.addEventListener('click', () => {
      navigator.clipboard?.writeText(window.location.href).catch(() => {});
      toast('Link copied');
    });
  }

  // Keyboard navigation on single post
  document.addEventListener('keydown', (e) => {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
    if (lightbox && !lightbox.hidden) return;
    if (e.key === 'ArrowRight') {
      document.querySelector('#nxWrap a')?.click();
    } else if (e.key === 'ArrowLeft') {
      document.querySelector('#pvWrap a')?.click();
    }
  });

  syncLikedUI();
  syncColorUI();
  syncLoadMoreUI();
})();
