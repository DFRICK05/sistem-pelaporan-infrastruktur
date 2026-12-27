/**
 * SIPRASKU Adaptive Device Effects
 * - PC / Laptop (pointer: fine & >=1025px): Spotlight Card, Magnetic Button,
 *   Tilt Card, Scroll Reveal, Parallax Hero, Dropdown, Custom Cursor, Back-to-Top
 * - Mobile / Tablet (<=1024px): Bottom Sheet Menu, Pull-to-Refresh, Sticky Header,
 *   Scroll Snap Carousel, Parallax ringan
 * Admin Console (role-theme-admin) dilewati untuk efek gimmick agar tetap cepat & fokus.
 */
document.addEventListener('DOMContentLoaded', () => {
  const isAdmin = document.body.classList.contains('role-theme-admin');
  if (isAdmin) return;

  const isDesktopPointer = window.matchMedia('(pointer: fine) and (min-width: 1025px)').matches;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const isTouchLike = window.matchMedia('(max-width: 1024px)').matches;

  // 1. Sticky Header shadow on scroll
  const header = document.querySelector('.site-header');
  if (header) {
    const onScrollHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 14);
    window.addEventListener('scroll', onScrollHeader, { passive: true });
    onScrollHeader();
  }

  // 2. Back-to-Top floating button (non-splash pages)
  if (!document.body.classList.contains('splash-body')) {
    const btt = document.createElement('button');
    btt.type = 'button';
    btt.className = 'fx-back-top';
    btt.setAttribute('aria-label', 'Kembali ke atas');
    btt.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>';
    document.body.appendChild(btt);

    btt.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    window.addEventListener('scroll', () => btt.classList.toggle('show', window.scrollY > 380), { passive: true });
  }

  // 3. Public Nav Dropdown (PC click toggle)
  document.querySelectorAll('.nav-dropdown-toggle').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      btn.closest('.nav-dropdown')?.classList.toggle('open');
    });
  });
  document.addEventListener('click', () => {
    document.querySelectorAll('.nav-dropdown.open').forEach((dd) => dd.classList.remove('open'));
  });

  // 4. Bottom Sheet backdrop close (Mobile / Tablet)
  const publicNav = document.getElementById('public-nav');
  const sheetBackdrop = document.getElementById('sheet-backdrop');
  if (publicNav && sheetBackdrop) {
    const closeSheet = () => {
      publicNav.classList.remove('open');
      sheetBackdrop.classList.remove('open');
    };
    document.querySelectorAll('[data-toggle="public-nav"]').forEach((btn) => {
      btn.addEventListener('click', () => {
        // Sync backdrop with open state toggled by app.js
        requestAnimationFrame(() => {
          sheetBackdrop.classList.toggle('open', publicNav.classList.contains('open'));
        });
      });
    });
    sheetBackdrop.addEventListener('click', closeSheet);
    publicNav.querySelectorAll('a').forEach((a) => a.addEventListener('click', closeSheet));
  }

  // 5. Pull-to-Refresh (Mobile / Tablet only, non-splash)
  if (isTouchLike && !document.body.classList.contains('splash-body')) {
    const ptr = document.createElement('div');
    ptr.className = 'ptr-indicator';
    ptr.textContent = '↓ Tarik untuk memuat ulang';
    document.body.appendChild(ptr);

    let startY = 0;
    let pulling = false;
    let delta = 0;

    window.addEventListener('touchstart', (e) => {
      if (window.scrollY === 0 && e.touches.length === 1 && !e.target.closest('.leaflet-container')) {
        startY = e.touches[0].clientY;
        pulling = true;
        delta = 0;
      }
    }, { passive: true });

    window.addEventListener('touchmove', (e) => {
      if (!pulling) return;
      delta = e.touches[0].clientY - startY;
      if (delta > 16 && window.scrollY === 0) {
        const clamped = Math.min(delta * 0.45, 76);
        ptr.classList.add('visible');
        ptr.style.transform = `translate(-50%, ${clamped - 40}px)`;
        ptr.textContent = delta >= 115 ? '↻ Lepas untuk memuat ulang' : '↓ Tarik untuk memuat ulang';
      }
    }, { passive: true });

    window.addEventListener('touchend', () => {
      if (!pulling) return;
      pulling = false;
      if (delta >= 115 && window.scrollY === 0) {
        ptr.textContent = 'Memuat ulang...';
        window.location.reload();
      } else {
        ptr.classList.remove('visible');
        ptr.style.transform = 'translate(-50%, -90px)';
      }
      delta = 0;
    }, { passive: true });
  }

  // 6. Lightweight Hero Parallax (Both Desktop & Mobile, respects reduced motion)
  const heroMapCard = document.querySelector('.hero-map-card');
  const heroCopy = document.querySelector('.hero-copy');
  if (heroMapCard && !reducedMotion) {
    let ticking = false;
    window.addEventListener('scroll', () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => {
        const y = Math.min(window.scrollY, 500);
        const factor = isDesktopPointer ? 0.12 : 0.05;
        heroMapCard.style.transform = `translateY(${y * factor}px)`;
        if (heroCopy && isDesktopPointer) {
          heroCopy.style.transform = `translateY(${y * 0.06}px)`;
        }
        ticking = false;
      });
    }, { passive: true });
  }

  // 7. PC / LAPTOP ONLY EFFECTS (selalu aktif pada pointer mouse agar fitur pilihan user terlihat langsung)
  if (!isDesktopPointer) return;

  // 7a. Spotlight Card (Splash Menu Utama)
  document.querySelectorAll('.splash-spotlight-card').forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const r = card.getBoundingClientRect();
      card.style.setProperty('--spot-x', `${e.clientX - r.left}px`);
      card.style.setProperty('--spot-y', `${e.clientY - r.top}px`);
      card.style.setProperty('--spot-opacity', '1');
    });
    card.addEventListener('mouseleave', () => {
      card.style.setProperty('--spot-opacity', '0');
    });
  });

  // 7b. Magnetic Buttons
  document.querySelectorAll('.fx-magnetic').forEach((btn) => {
    btn.addEventListener('mousemove', (e) => {
      const r = btn.getBoundingClientRect();
      const dx = (e.clientX - (r.left + r.width / 2)) * 0.18;
      const dy = (e.clientY - (r.top + r.height / 2)) * 0.22;
      btn.style.transform = `translate(${dx.toFixed(1)}px, ${dy.toFixed(1)}px)`;
    });
    btn.addEventListener('mouseleave', () => {
      btn.style.transform = '';
    });
  });

  // 7c. Tilt Card (Report cards)
  document.querySelectorAll('.fx-tilt').forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const r = card.getBoundingClientRect();
      const px = (e.clientX - r.left) / r.width - 0.5;
      const py = (e.clientY - r.top) / r.height - 0.5;
      const rx = (-py * 6).toFixed(2);
      const ry = (px * 6).toFixed(2);
      card.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-3px)`;
    });
    card.addEventListener('mouseleave', () => {
      card.style.transform = '';
    });
  });

  // 7d. Scroll Reveal via IntersectionObserver
  const reveals = document.querySelectorAll('.fx-reveal');
  if (reveals.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('is-visible'));
  }

  // 7e. Minimal Custom Civic Cursor
  const dot = document.createElement('div');
  const ring = document.createElement('div');
  dot.className = 'fx-cursor-dot';
  ring.className = 'fx-cursor-ring';
  document.body.appendChild(dot);
  document.body.appendChild(ring);
  document.body.classList.add('has-custom-cursor');

  let mx = -100, my = -100, rx = -100, ry = -100;
  let visible = false;

  document.addEventListener('mousemove', (e) => {
    mx = e.clientX;
    my = e.clientY;
    dot.style.left = `${mx}px`;
    dot.style.top = `${my}px`;
    if (!visible) {
      visible = true;
      dot.style.opacity = '1';
      ring.style.opacity = '1';
    }
    const overInteractive = !!e.target.closest('a, button, input, select, textarea, .report-card, .wf-step');
    ring.classList.toggle('is-hover', overInteractive);
  });

  document.addEventListener('mouseleave', () => {
    visible = false;
    dot.style.opacity = '0';
    ring.style.opacity = '0';
  });

  const animateRing = () => {
    rx += (mx - rx) * 0.2;
    ry += (my - ry) * 0.2;
    ring.style.left = `${rx}px`;
    ring.style.top = `${ry}px`;
    requestAnimationFrame(animateRing);
  };
  animateRing();
});
