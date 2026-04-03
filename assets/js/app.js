(() => {
  const safeInit = (label, fn) => {
    try {
      fn();
    } catch (error) {
      console.warn(`Init failed: ${label}`, error);
    }
  };

  const showToast = (message, type = 'success') => {
    const root = document.getElementById('toast-root');
    if (!root) return;
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    root.appendChild(toast);
    window.setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(12px)';
      window.setTimeout(() => toast.remove(), 260);
    }, 2300);
  };

  const updateCartCount = (count) => {
    const badge = document.querySelector('[data-cart-count]');
    if (!badge || typeof count !== 'number') return;
    badge.textContent = String(Math.max(0, count));
  };

  const initThemeToggle = () => {
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!toggle) return;
    const root = document.documentElement;
    const stored = localStorage.getItem('icecream-theme');
    if (stored === 'dark' || stored === 'light') root.setAttribute('data-theme', stored);
    toggle.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      localStorage.setItem('icecream-theme', next);
      showToast(`Theme changed to ${next}.`, 'success');
    });
  };

  const initReveal = () => {
    const revealEls = document.querySelectorAll('[data-reveal]');
    if (!revealEls.length) return;
    revealEls.forEach((el) => el.classList.add('in-view'));
  };

  const initCountUps = () => {
    document.querySelectorAll('[data-countup]').forEach((el) => {
      const target = Number(el.getAttribute('data-countup'));
      if (!Number.isFinite(target) || target < 1 || target > 50000) return;
      const duration = 550;
      const start = performance.now();
      const step = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        el.textContent = String(Math.round(target * progress));
        if (progress < 1) {
          window.requestAnimationFrame(step);
        }
      };
      window.requestAnimationFrame(step);
    });
  };

  const initScrollState = () => {
    const root = document.body;
    let ticking = false;
    let lastState = null;

    const apply = () => {
      const nextState = window.scrollY > 18;
      if (nextState !== lastState) {
        root.classList.toggle('is-scrolled', nextState);
        lastState = nextState;
      }
      ticking = false;
    };

    window.addEventListener('scroll', () => {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(apply);
    }, { passive: true });

    apply();
  };

  const initCarousel = () => {
    const carousel = document.querySelector('[data-carousel]');
    if (!carousel) return;
    const slides = [...carousel.querySelectorAll('[data-carousel-slide]')];
    const dotsWrap = carousel.querySelector('[data-carousel-dots]');
    if (!slides.length || !dotsWrap) return;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let current = 0;
    let timer = 0;
    const goTo = (index) => {
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, idx) => slide.classList.toggle('active', idx === current));
      dots.forEach((dot, idx) => dot.classList.toggle('active', idx === current));
    };

    const clearRotation = () => {
      if (timer) {
        window.clearTimeout(timer);
        timer = 0;
      }
    };

    const queueRotation = () => {
      clearRotation();
      if (slides.length <= 1 || reducedMotion || document.hidden) return;
      timer = window.setTimeout(() => {
        goTo(current + 1);
        queueRotation();
      }, 6500);
    };

    const dots = slides.map((_, idx) => {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'hero-dot';
      dot.addEventListener('click', () => {
        goTo(idx);
        queueRotation();
      });
      dotsWrap.appendChild(dot);
      return dot;
    });

    goTo(0);
    queueRotation();

    carousel.addEventListener('mouseenter', clearRotation);
    carousel.addEventListener('mouseleave', queueRotation);
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        clearRotation();
      } else {
        queueRotation();
      }
    });
  };

  const initLiveSearch = () => {
    const input = document.querySelector('[data-live-search-input]');
    const cards = [...document.querySelectorAll('[data-product-card]')];
    if (!input || !cards.length) return;

    let frame = 0;
    const applySearch = () => {
      const query = input.value.trim().toLowerCase();
      cards.forEach((card) => {
        const text = card.getAttribute('data-search-text') || '';
        card.style.display = text.includes(query) ? '' : 'none';
      });
    };

    input.addEventListener('input', () => {
      window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(applySearch);
    });
  };

  const initConfirmButtons = () => {
    document.querySelectorAll('[data-confirm]').forEach((el) => {
      el.addEventListener('click', (event) => {
        const message = el.getAttribute('data-confirm') || 'Are you sure?';
        if (!window.confirm(message)) event.preventDefault();
      });
    });
  };

  const initQtyValidation = () => {
    document.querySelectorAll('[data-qty-input]').forEach((input) => {
      input.addEventListener('change', () => {
        const value = Number(input.value);
        if (!Number.isFinite(value) || value < 1) input.value = '1';
      });
    });
  };

  const initQuickView = () => {
    const modal = document.getElementById('quick-view-modal');
    if (!modal) return;
    const image = modal.querySelector('[data-modal-image]');
    const name = modal.querySelector('[data-modal-name]');
    const price = modal.querySelector('[data-modal-price]');
    const desc = modal.querySelector('[data-modal-description]');
    const meta = modal.querySelector('[data-modal-meta]');

    const close = () => { modal.hidden = true; document.body.style.overflow = ''; };
    modal.querySelectorAll('[data-close-modal]').forEach((el) => el.addEventListener('click', close));

    document.querySelectorAll('[data-quick-view]').forEach((btn) => {
      btn.addEventListener('click', () => {
        image.src = btn.getAttribute('data-image') || '';
        name.textContent = btn.getAttribute('data-name') || 'Product';
        price.textContent = btn.getAttribute('data-price') || '';
        desc.textContent = btn.getAttribute('data-description') || '';
        const category = btn.getAttribute('data-category') || '';
        const seller = btn.getAttribute('data-seller') || '';
        const stock = btn.getAttribute('data-stock') || '0';
        meta.textContent = `Category: ${category} | Seller: ${seller} | Stock: ${stock}`;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
      });
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !modal.hidden) close();
    });
  };

  const postFormAsJson = async (form) => {
    const body = new FormData(form);
    body.append('ajax', '1');
    const response = await fetch(form.action, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const raw = (await response.text()).trim();
    let data;
    try {
      data = JSON.parse(raw);
    } catch (_) {
      if (!raw) {
        throw new Error('Server returned an empty response.');
      }
      throw new Error('Server returned invalid response.');
    }
    if (!response.ok || !data.ok) throw new Error(data.message || 'Request failed.');
    return data;
  };

  const fallbackSubmit = (form) => {
    HTMLFormElement.prototype.submit.call(form);
  };

  const initAjaxActions = () => {
    document.querySelectorAll('form[data-ajax-cart]').forEach((form) => {
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
          const data = await postFormAsJson(form);
          updateCartCount(Number(data.cart_count || 0));
          showToast(data.message || 'Added to cart.', 'success');
          if (form.hasAttribute('data-reload-on-success')) {
            window.location.reload();
          }
        } catch (error) {
          const message = (error && error.message) ? error.message : 'Could not add to cart.';
          if (message.includes('Please login as user first')) {
            window.location.href = '/icecream/login.php';
            return;
          }
          if (message.includes('invalid response') || message.includes('empty response')) {
            fallbackSubmit(form);
            return;
          }
          showToast(message, 'error');
        }
      });
    });

    document.querySelectorAll('form[data-ajax-favorite]').forEach((form) => {
      const button = form.querySelector('button');
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
          const data = await postFormAsJson(form);
          if (button) {
            button.textContent = data.saved ? 'Saved' : 'Save';
            button.classList.toggle('is-active', Boolean(data.saved));
          }
          if (!data.saved && form.hasAttribute('data-remove-card-on-unsave')) {
            const card = form.closest('[data-favorite-card]');
            if (card) {
              card.remove();
            }
          }
          showToast(data.message || 'Favorite updated.', 'success');
        } catch (error) {
          const message = (error && error.message) ? error.message : 'Could not update favorite.';
          if (message.includes('Please login as user first')) {
            window.location.href = '/icecream/login.php';
            return;
          }
          if (message.includes('invalid response') || message.includes('empty response')) {
            fallbackSubmit(form);
            return;
          }
          showToast(message, 'error');
        }
      });
    });
  };

  const initServerSuccessToast = () => {
    const el = document.getElementById('server-success-flash');
    if (!el) return;
    const msg = el.getAttribute('data-message');
    if (msg) showToast(msg, 'success');
  };

  document.addEventListener('DOMContentLoaded', () => {
    safeInit('theme', initThemeToggle);
    safeInit('scroll-state', initScrollState);
    safeInit('reveal', initReveal);
    safeInit('countups', initCountUps);
    safeInit('carousel', initCarousel);
    safeInit('live-search', initLiveSearch);
    safeInit('confirm-buttons', initConfirmButtons);
    safeInit('qty-validation', initQtyValidation);
    safeInit('quick-view', initQuickView);
    safeInit('ajax-actions', initAjaxActions);
    safeInit('server-toast', initServerSuccessToast);
  });
})();
