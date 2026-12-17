/* CodeVault Store — Interactive Front-End Script */
(function () {
  // 1. Theme toggle (Light-first default, Obsidian dark optional, persisted in localStorage)
  const root = document.documentElement;
  const savedTheme = localStorage.getItem('cv_theme');
  if (savedTheme === 'light' || savedTheme === 'dark') {
    root.setAttribute('data-theme', savedTheme);
  }
  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      localStorage.setItem('cv_theme', next);
      btn.setAttribute('aria-label', next === 'dark' ? 'Chuyển sang chế độ sáng' : 'Chuyển sang chế độ tối');
    });
  });

  // 2. Mobile menu toggle
  const navToggle = document.querySelector('[data-nav-toggle]');
  const navLinks = document.querySelector('[data-nav-links]');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
  }

  // 2b. Password visibility toggle
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.querySelector(btn.getAttribute('data-toggle-password') || '');
      if (target && target.tagName === 'INPUT') {
        target.type = target.type === 'password' ? 'text' : 'password';
      }
    });
  });

  // 3. Toast helper
  let toastTimer = null;
  function showToast(msg) {
    let el = document.getElementById('cv-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'cv-toast';
      el.className = 'toast';
      document.body.appendChild(el);
    }
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 2600);
  }

  // 4. Copy to clipboard buttons
  document.querySelectorAll('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const text = btn.getAttribute('data-copy') || '';
      try {
        await navigator.clipboard.writeText(text);
        showToast('Đã sao chép: ' + (text.length > 36 ? text.slice(0, 36) + '…' : text));
      } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
        showToast('Đã sao chép vào bộ nhớ tạm');
      }
    });
  });

  // 5. FAQ Accordion
  document.querySelectorAll('.faq-q').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.faq-item');
      if (item) item.classList.toggle('open');
    });
  });

  // 6. Native <dialog> Gallery Lightbox (light-dismiss on backdrop click + Escape)
  const lightbox = document.getElementById('cv-lightbox');
  const lightboxImg = document.getElementById('cv-lightbox-img');
  if (lightbox && lightboxImg) {
    document.querySelectorAll('[data-lightbox]').forEach((el) => {
      el.addEventListener('click', () => {
        lightboxImg.src = el.getAttribute('data-lightbox') || '';
        if (typeof lightbox.showModal === 'function') {
          lightbox.showModal();
        } else {
          lightbox.setAttribute('open', '');
        }
      });
    });
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox || e.target === lightboxImg) {
        if (typeof lightbox.close === 'function') {
          lightbox.close();
        } else {
          lightbox.removeAttribute('open');
        }
      }
    });
  }

  // 7. Floating support widget
  const supportBtn = document.querySelector('[data-support-toggle]');
  const supportMenu = document.querySelector('[data-support-menu]');
  if (supportBtn && supportMenu) {
    supportBtn.addEventListener('click', () => supportMenu.classList.toggle('open'));
  }

  // 8. Live Coupon Preview in Cart
  const couponBtn = document.querySelector('[data-coupon-apply]');
  if (couponBtn) {
    const input = document.getElementById('coupon_code');
    const feedback = document.querySelector('[data-coupon-feedback]');
    const discountRow = document.querySelector('[data-coupon-discount-row]');
    const discountEl = document.querySelector('[data-coupon-discount]');
    const totalEl = document.querySelector('[data-cart-total]');
    const csrfInput = couponBtn.closest('form')?.querySelector('input[name="_csrf"]');
    const fmtVnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.round(Number(n) || 0)) + '₫';

    couponBtn.addEventListener('click', async () => {
      const code = (input?.value || '').trim();
      const body = new URLSearchParams();
      body.set('coupon_code', code);
      if (csrfInput) body.set('_csrf', csrfInput.value);

      couponBtn.disabled = true;
      try {
        const res = await fetch('/api/cart/coupon-preview', {
          method: 'POST',
          headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
          body: body.toString(),
        });
        const data = await res.json();
        if (feedback) {
          feedback.textContent = data.message || '';
          feedback.className = 'coupon-feedback ' + (data.valid ? 'ok' : 'err');
        }
        if (discountRow && discountEl && totalEl) {
          if (data.valid && data.discount > 0) {
            discountRow.style.display = 'flex';
            discountEl.textContent = '-' + fmtVnd(data.discount);
          } else {
            discountRow.style.display = 'none';
          }
          if (typeof data.total === 'number') {
            totalEl.textContent = fmtVnd(data.total);
          }
        }
      } catch {
        if (feedback) {
          feedback.textContent = 'Không thể kiểm tra mã lúc này.';
          feedback.className = 'coupon-feedback err';
        }
      } finally {
        couponBtn.disabled = false;
      }
    });
  }

  // 9. Auto-poll VietQR order status every 5 seconds while PENDING_PAYMENT
  const pollEl = document.querySelector('[data-order-poll]');
  if (pollEl) {
    const orderCode = pollEl.getAttribute('data-order-poll');
    const timer = setInterval(async () => {
      try {
        const res = await fetch('/api/orders/' + encodeURIComponent(orderCode) + '/status', {
          headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data.status && data.status !== 'PENDING_PAYMENT') {
          clearInterval(timer);
          showToast(data.status === 'PAID' ? 'Thanh toán thành công! Đang mở khóa mã nguồn...' : 'Trạng thái đơn hàng đã cập nhật.');
          setTimeout(() => window.location.reload(), 900);
        }
      } catch {
        // Ignore transient polling errors
      }
    }, 5000);
  }

  // 10. Order expiration countdown
  const countdownEl = document.querySelector('[data-countdown]');
  if (countdownEl) {
    const expiresAt = Date.parse(countdownEl.getAttribute('data-countdown') + 'Z');
    if (!Number.isNaN(expiresAt)) {
      const tick = () => {
        const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
        const m = String(Math.floor(diff / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        countdownEl.textContent = m + ':' + s;
        if (diff <= 0) {
          clearInterval(iv);
          setTimeout(() => window.location.reload(), 1500);
        }
      };
      tick();
      const iv = setInterval(tick, 1000);
    }
  }

  // 11. Admin Rich Article Editor (Toolbar + Inline Image Upload + Live Preview)
  document.querySelectorAll('[data-article-editor]').forEach((shell) => {
    const textarea = shell.querySelector('textarea');
    const preview = shell.querySelector('[data-md-preview]');
    const form = shell.closest('form');
    const csrf = form?.querySelector('input[name="_csrf"]')?.value || '';
    if (!textarea || !preview) return;

    const insertAtCursor = (snippet) => {
      const start = textarea.selectionStart ?? textarea.value.length;
      const end = textarea.selectionEnd ?? textarea.value.length;
      textarea.value = textarea.value.slice(0, start) + snippet + textarea.value.slice(end);
      textarea.focus();
      textarea.setSelectionRange(start + snippet.length, start + snippet.length);
    };

    shell.querySelectorAll('[data-md-insert]').forEach((btn) => {
      btn.addEventListener('click', () => insertAtCursor(btn.getAttribute('data-md-insert') || ''));
    });

    shell.querySelectorAll('[data-md-wrap]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mark = btn.getAttribute('data-md-wrap') || '**';
        const start = textarea.selectionStart ?? 0;
        const end = textarea.selectionEnd ?? 0;
        const sel = textarea.value.slice(start, end) || 'văn bản';
        const wrapped = mark + sel + mark;
        textarea.value = textarea.value.slice(0, start) + wrapped + textarea.value.slice(end);
        textarea.focus();
        textarea.setSelectionRange(start + mark.length, start + mark.length + sel.length);
      });
    });

    const ytBtn = shell.querySelector('[data-md-youtube]');
    if (ytBtn) {
      ytBtn.addEventListener('click', () => {
        const url = window.prompt('Dán link video YouTube demo (vd: https://www.youtube.com/watch?v=...):');
        if (url && url.trim()) {
          insertAtCursor('\n[youtube](' + url.trim() + ')\n');
        }
      });
    }

    const uploadBtn = shell.querySelector('[data-md-upload-trigger]');
    const uploadInput = shell.querySelector('[data-md-upload-input]');
    if (uploadBtn && uploadInput) {
      uploadBtn.addEventListener('click', () => uploadInput.click());
      uploadInput.addEventListener('change', async () => {
        const file = uploadInput.files?.[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('image', file);
        fd.append('_csrf', csrf);
        uploadBtn.disabled = true;
        uploadBtn.textContent = 'Đang tải...';
        try {
          const res = await fetch('/admin/uploads/image', {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: fd,
          });
          const data = await res.json();
          if (res.ok && data.url) {
            const alt = file.name.replace(/\.[^.]+$/, '');
            insertAtCursor('\n![' + alt + '](' + data.url + ')\n');
            showToast('Đã chèn ảnh vào bài viết!');
          } else {
            showToast(data.error || 'Upload ảnh thất bại.');
          }
        } catch {
          showToast('Lỗi kết nối khi upload ảnh.');
        } finally {
          uploadBtn.disabled = false;
          uploadBtn.textContent = '+ Chèn ảnh';
          uploadInput.value = '';
        }
      });
    }

    const tabBtns = shell.querySelectorAll('[data-md-tab]');
    tabBtns.forEach((btn) => {
      btn.addEventListener('click', async () => {
        const mode = btn.getAttribute('data-md-tab');
        tabBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        if (mode === 'preview') {
          textarea.style.display = 'none';
          preview.classList.add('is-open');
          preview.innerHTML = '<div class="muted small">Đang tạo bản xem trước...</div>';
          try {
            const body = new URLSearchParams();
            body.set('content', textarea.value);
            body.set('_csrf', csrf);
            const res = await fetch('/admin/articles/preview', {
              method: 'POST',
              headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
              body: body.toString(),
            });
            const data = await res.json();
            preview.innerHTML = data.html || '<p class="muted small">Chưa có nội dung.</p>';
          } catch {
            preview.innerHTML = '<p class="text-danger small">Không thể tải bản xem trước.</p>';
          }
        } else {
          preview.classList.remove('is-open');
          textarea.style.display = 'block';
        }
      });
    });
  });
})();
