(function () {
  'use strict';

  const liked = new Set(JSON.parse(localStorage.getItem('mimrot_liked') || '[]'));

  function toast(msg) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('on');
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove('on'), 2000);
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
    const id = Number(likeBtn.dataset.like);
    if (liked.has(id)) liked.delete(id);
    else liked.add(id);
    localStorage.setItem('mimrot_liked', JSON.stringify(Array.from(liked)));
    syncLikedUI();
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

  // Live AJAX Category & Search filtering on front page
  const chips = document.getElementById('chips');
  const grid = document.getElementById('grid');
  const searchInput = document.getElementById('q');
  let activeCat = 'all';
  let searchTimer = null;

  async function runFilter() {
    if (!grid || typeof mimrotData === 'undefined') return;
    const body = new URLSearchParams({
      action: 'mimrot_filter',
      nonce: mimrotData.nonce,
      category: activeCat,
      search: searchInput ? searchInput.value.trim() : ''
    });

    const res = await fetch(mimrotData.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    });
    const json = await res.json();
    if (json.success && json.data?.html !== undefined) {
      grid.innerHTML = json.data.html;
      syncLikedUI();
    }
  }

  if (chips && grid) {
    chips.addEventListener('click', (e) => {
      const btn = e.target.closest('.chip');
      if (!btn) return;
      activeCat = btn.dataset.cat || 'all';
      chips.querySelectorAll('.chip').forEach((c) => c.classList.toggle('on', c === btn));
      runFilter();
    });
  }

  if (searchInput && grid) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        runFilter();
        if (searchInput.value.trim()) {
          document.getElementById('browse')?.scrollIntoView({ behavior: 'smooth' });
        }
      }, 220);
    });
  }

  // Newsletter form
  const newsForm = document.getElementById('newsForm');
  if (newsForm) {
    newsForm.addEventListener('submit', (e) => {
      e.preventDefault();
      toast('Subscribed. Check your inbox.');
      newsForm.reset();
    });
  }

  // Single Wallpaper Stage (Phone / Desktop / Lock screen + 3D tilt)
  const stage = document.getElementById('stage');
  const dev = document.getElementById('dev');
  const tools = document.querySelector('.tools');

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
    const modeBtns = Array.from(tools.children).slice(0, 3);
    tools.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      const d = btn.dataset.d;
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

  // Size selector & Gallery image switcher
  const sizes = document.getElementById('sizes');
  const dlBtn = document.getElementById('dl');
  const devArt = dev ? dev.querySelector('.art') : null;
  const devImg = document.getElementById('devImg');

  function selectGalleryItem(trigger) {
    if (!trigger || !stage || !devArt) return;
    const idx = trigger.dataset.galleryIdx;
    const full = trigger.dataset.full || '';
    const large = trigger.dataset.large || full;
    const med = trigger.dataset.med || full;
    const bgVal = full ? `url("${full}")` : '';

    if (bgVal) {
      stage.style.setProperty('--bg-art', bgVal);
      devArt.style.backgroundImage = bgVal;
    }
    if (devImg && full) {
      devImg.src = full;
    }

    if (sizes) {
      const sizeBtns = sizes.querySelectorAll('.sz');
      if (sizeBtns[0]) sizeBtns[0].dataset.url = med;
      if (sizeBtns[1]) sizeBtns[1].dataset.url = large;
      if (sizeBtns[2]) sizeBtns[2].dataset.url = full;

      const activeSize = sizes.querySelector('.sz.on') || sizeBtns[1];
      if (activeSize && dlBtn && dlBtn.tagName === 'A') {
        dlBtn.href = activeSize.dataset.url || full;
      }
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

  if (sizes && dlBtn) {
    sizes.addEventListener('click', (e) => {
      const btn = e.target.closest('.sz');
      if (!btn) return;
      sizes.querySelectorAll('.sz').forEach((b) => b.classList.toggle('on', b === btn));
      const device = btn.dataset.device || 'phone';
      const url = btn.dataset.url;
      const label = btn.children[1]?.textContent || '';
      if (url && dlBtn.tagName === 'A') {
        dlBtn.href = url;
        dlBtn.textContent = `Download ${label}`;
      }
      tools?.querySelector(`[data-d="${device}"]`)?.click();
    });
  }

  // Palette tap-to-copy
  const pal = document.getElementById('pal');
  if (pal) {
    pal.addEventListener('click', (e) => {
      const sw = e.target.closest('.sw');
      if (!sw) return;
      const color = sw.dataset.c;
      navigator.clipboard?.writeText(color).catch(() => {});
      toast(`Copied ${color}`);
    });
  }

  // Single Save & Copy Link
  const singleLike = document.getElementById('lk');
  if (singleLike) {
    singleLike.addEventListener('click', () => {
      const id = Number(singleLike.dataset.likeSingle);
      if (liked.has(id)) liked.delete(id);
      else liked.add(id);
      localStorage.setItem('mimrot_liked', JSON.stringify(Array.from(liked)));
      syncLikedUI();
      toast(liked.has(id) ? 'Saved to favorites' : 'Removed from favorites');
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
    if (e.key === 'ArrowRight') {
      document.querySelector('#nxWrap a')?.click();
    } else if (e.key === 'ArrowLeft') {
      document.querySelector('#pvWrap a')?.click();
    }
  });

  syncLikedUI();
})();
