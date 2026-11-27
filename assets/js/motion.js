/**
 * SportBook — UI/UX Motion Controller (Vanilla JS)
 * Sticky Glass Header, Spotlight Cards, Staggered Scroll Reveal,
 * Number Ticker, Sliding Tab Indicator & Smooth Toast/Modal
 */
document.addEventListener('DOMContentLoaded', () => {
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Sticky Glass Header
  const siteHeader = document.querySelector('.site-header');
  if (siteHeader) {
    let ticking = false;
    const syncHeader = () => {
      siteHeader.classList.toggle('is-scrolled', window.scrollY > 18);
      ticking = false;
    };
    window.addEventListener('scroll', () => {
      if (!ticking) {
        window.requestAnimationFrame(syncHeader);
        ticking = true;
      }
    }, { passive: true });
    syncHeader();
  }

  // 2. Spotlight Card & Border Glow (--mouse-x, --mouse-y)
  if (!prefersReduced) {
    const spotlightTargets = document.querySelectorAll('.court-card, .process-card, .stat-card, .card');
    spotlightTargets.forEach((el) => {
      el.addEventListener('pointermove', (e) => {
        const rect = el.getBoundingClientRect();
        el.style.setProperty('--mouse-x', `${e.clientX - rect.left}px`);
        el.style.setProperty('--mouse-y', `${e.clientY - rect.top}px`);
      }, { passive: true });
    });
  }

  // 3. Scroll Reveal Staggered (IntersectionObserver)
  const revealSelectors = [
    '.hero-content',
    '.hero-search-bar',
    '.section-header',
    '.court-card',
    '.process-card',
    '.stat-card',
    '.table-wrap',
    '.filter-card'
  ];
  const revealNodes = Array.from(document.querySelectorAll(revealSelectors.join(',')));

  if (revealNodes.length > 0) {
    if (prefersReduced || !('IntersectionObserver' in window)) {
      revealNodes.forEach((el) => el.classList.add('is-visible'));
    } else {
      // Gán độ trễ nối tiếp theo từng nhóm cha để thẻ trượt lên theo nhịp mượt mà
      const parentCounters = new WeakMap();
      revealNodes.forEach((el) => {
        const parent = el.parentElement || document.body;
        const idx = parentCounters.get(parent) || 0;
        parentCounters.set(parent, idx + 1);
        const delayMs = Math.min(idx * 70, 350);
        el.style.setProperty('--sb-delay', `${delayMs}ms`);
        el.classList.add('sb-reveal');
      });

      const revealElement = (el) => {
        el.classList.add('is-visible');
      };

      const checkVisibleFallback = () => {
        const vh = window.innerHeight || document.documentElement.clientHeight || 800;
        revealNodes.forEach((el) => {
          if (el.classList.contains('is-visible')) return;
          const rect = el.getBoundingClientRect();
          if (rect.top <= vh + 80) {
            revealElement(el);
          }
        });
      };

      const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            revealElement(entry.target);
            observer.unobserve(entry.target);
          }
        });
      }, {
        threshold: 0.02,
        rootMargin: '80px 0px 80px 0px'
      });

      revealNodes.forEach((el) => revealObserver.observe(el));
      window.addEventListener('scroll', checkVisibleFallback, { passive: true });
      checkVisibleFallback();

      // Bảo đảm không thẻ nào bị kẹt ở opacity: 0
      setTimeout(() => {
        revealNodes.forEach((el) => revealElement(el));
      }, 900);
    }
  }

  // 4. Number Ticker (Hiệu ứng đếm số mượt mà cho thống kê)
  const tickerNodes = Array.from(document.querySelectorAll('.stat-value, [data-ticker]'));
  if (tickerNodes.length > 0 && !prefersReduced && 'IntersectionObserver' in window) {
    const animateTicker = (el) => {
      if (el.dataset.tickerDone === '1') return;
      const raw = (el.textContent || '').trim();
      // Khớp số nguyên hoặc số có dấu chấm/phẩy phân cách hàng nghìn (ví dụ: 120+, 15.000.000 đ)
      const match = raw.match(/^([^0-9-]*)(-?[\d.,]+)(.*)$/);
      if (!match) return;

      const prefix = match[1] || '';
      const numStr = match[2];
      const suffix = match[3] || '';
      const hasDots = numStr.includes('.');
      const cleanVal = parseInt(numStr.replace(/[.,]/g, ''), 10);
      if (Number.isNaN(cleanVal) || cleanVal <= 0) return;

      el.dataset.tickerDone = '1';
      const duration = 900;
      const startTime = performance.now();
      const fmt = new Intl.NumberFormat('vi-VN');

      const step = (now) => {
        const progress = Math.min((now - startTime) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(cleanVal * eased);
        const formatted = hasDots ? fmt.format(current) : String(current);
        el.textContent = `${prefix}${formatted}${suffix}`;
        if (progress < 1) {
          window.requestAnimationFrame(step);
        } else {
          el.textContent = raw;
        }
      };
      window.requestAnimationFrame(step);
    };

    const tickerObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          animateTicker(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.2 });

    tickerNodes.forEach((el) => tickerObserver.observe(el));
  }

  // 5. Sliding Tab Indicator (.detail-tabs)
  document.querySelectorAll('.detail-tabs').forEach((tabBar) => {
    const buttons = Array.from(tabBar.querySelectorAll('.tab-btn'));
    if (buttons.length === 0) return;

    tabBar.classList.add('has-sliding-indicator');
    const indicator = document.createElement('span');
    indicator.className = 'sb-tab-indicator';
    indicator.setAttribute('aria-hidden', 'true');
    tabBar.appendChild(indicator);

    const moveIndicator = (targetBtn) => {
      const btn = targetBtn || tabBar.querySelector('.tab-btn.is-active') || buttons[0];
      if (!btn) return;
      indicator.style.width = `${btn.offsetWidth}px`;
      indicator.style.transform = `translateX(${btn.offsetLeft}px)`;
      indicator.style.opacity = '1';
    };

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        window.requestAnimationFrame(() => moveIndicator(btn));
      });
    });

    window.addEventListener('resize', () => moveIndicator());
    window.requestAnimationFrame(() => moveIndicator());
  });

  // 6. Smooth Toast Dismiss
  document.querySelectorAll('.toast-alert .alert-close').forEach((closeBtn) => {
    closeBtn.addEventListener('click', (e) => {
      const toast = closeBtn.closest('.toast-alert');
      if (!toast || prefersReduced) return;
      e.preventDefault();
      e.stopPropagation();
      toast.classList.add('is-leaving');
      setTimeout(() => toast.remove(), 240);
    }, true);
  });
});
