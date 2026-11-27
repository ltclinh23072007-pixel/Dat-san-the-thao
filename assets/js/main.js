/**
 * SportBook — JavaScript tương tác chính
 * - Chọn khung giờ & tự động tính tổng giờ / tổng tiền
 * - Ẩn / hiện mật khẩu
 * - Dropdown tài khoản & menu di động
 * - Thanh chấp nhận Cookie (localStorage)
 * - Khung Chat Hỗ trợ kết nối api/chat-support.php
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Navigation Toggle
  const mobileToggle = document.getElementById('mobileNavToggle');
  const siteNav = document.getElementById('siteNav');
  if (mobileToggle && siteNav) {
    mobileToggle.addEventListener('click', () => {
      siteNav.classList.toggle('is-open');
    });
  }

  // 2. User Dropdown
  const userDropdown = document.getElementById('userDropdown');
  if (userDropdown) {
    const trigger = userDropdown.querySelector('.user-trigger');
    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = userDropdown.classList.toggle('is-open');
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
      if (!userDropdown.contains(e.target)) {
        userDropdown.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // 3. Password Eye Toggle (login.php, register.php, profile.php)
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.setAttribute('aria-label', isHidden ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
  });

  // 4. Cookie Banner (localStorage — ẩn vĩnh viễn trên mọi trang sau khi đồng ý hoặc đóng)
  const cookieBanner = document.getElementById('cookieBanner');
  const acceptCookieBtn = document.getElementById('acceptCookieBtn');
  const closeCookieBtn = document.getElementById('closeCookieBtn');
  if (cookieBanner) {
    if (!localStorage.getItem('sportbook_cookie_accepted')) {
      cookieBanner.style.display = 'block';
    }
    const dismissCookie = () => {
      localStorage.setItem('sportbook_cookie_accepted', '1');
      cookieBanner.style.display = 'none';
    };
    if (acceptCookieBtn) acceptCookieBtn.addEventListener('click', dismissCookie);
    if (closeCookieBtn) closeCookieBtn.addEventListener('click', dismissCookie);
  }

  // 4a. Auto-dismiss floating toast alerts after 3.5s
  document.querySelectorAll('.toast-alert').forEach((toast) => {
    setTimeout(() => {
      toast.classList.add('is-hiding');
      setTimeout(() => toast.remove(), 380);
    }, 3500);
  });

  // 4b. Centered GPS Modal + Geolocation Handler (tự ẩn ngay sau khi xác nhận hoặc bỏ qua)
  const gpsModal = document.getElementById('gpsModalOverlay');
  const gpsDismissBtn = document.getElementById('gpsDismissBtn');
  const hasCoordsInUrl = new URLSearchParams(window.location.search).has('lat');

  if (gpsModal) {
    if (!localStorage.getItem('sportbook_gps_decided') && !hasCoordsInUrl) {
      gpsModal.style.display = 'flex';
    }
    if (gpsDismissBtn) {
      gpsDismissBtn.addEventListener('click', () => {
        localStorage.setItem('sportbook_gps_decided', '1');
        gpsModal.style.display = 'none';
      });
    }
  }

  document.querySelectorAll('[data-gps-btn]').forEach((gpsBtn) => {
    gpsBtn.addEventListener('click', () => {
      if (!navigator.geolocation) {
        if (gpsModal) gpsModal.style.display = 'none';
        return;
      }
      gpsBtn.disabled = true;

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          localStorage.setItem('sportbook_gps_decided', '1');
          if (gpsModal) gpsModal.style.display = 'none';
          const url = new URL(window.location.href);
          url.searchParams.set('lat', pos.coords.latitude.toFixed(6));
          url.searchParams.set('lng', pos.coords.longitude.toFixed(6));
          if (!url.pathname.endsWith('courts.php')) {
            url.pathname = url.pathname.replace(/[^/]*$/, 'courts.php');
          }
          window.location.href = url.toString();
        },
        () => {
          gpsBtn.disabled = false;
          localStorage.setItem('sportbook_gps_decided', '1');
          if (gpsModal) gpsModal.style.display = 'none';
        },
        { enableHighAccuracy: true, timeout: 8000 }
      );
    });
  });

  // 5. Slot Matrix Interactive Selector (index.php & court-detail.php)
  const slotContainer = document.querySelector('[data-slot-selector]');
  if (slotContainer) {
    const selectedHours = new Map(); // key: "courtId:hour" -> { courtId, courtName, hour, price }
    const countEl = document.getElementById('selectedCount');
    const courtEl = document.getElementById('selectedCourtName');
    const totalEl = document.getElementById('selectedTotal');
    const submitBtn = document.getElementById('submitSlotBookingBtn');
    const hiddenCourtInput = document.getElementById('bookingCourtId');
    const hiddenHoursContainer = document.getElementById('bookingHoursInputs');
    const singleCourtMode = slotContainer.getAttribute('data-single-court') === '1';

    const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(n) + ' đ';

    const updateSummary = () => {
      let total = 0;
      let courtName = 'Chưa chọn';
      let activeCourtId = '';

      if (hiddenHoursContainer) hiddenHoursContainer.innerHTML = '';

      selectedHours.forEach((item) => {
        total += item.price;
        courtName = item.courtName;
        activeCourtId = item.courtId;
        if (hiddenHoursContainer) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'hours[]';
          input.value = item.hour;
          hiddenHoursContainer.appendChild(input);
        }
      });

      if (hiddenCourtInput) hiddenCourtInput.value = activeCourtId;
      if (countEl) countEl.textContent = selectedHours.size + ' giờ';
      if (courtEl) courtEl.textContent = selectedHours.size > 0 ? courtName : 'Chưa chọn';
      if (totalEl) totalEl.textContent = formatVnd(total);
      if (submitBtn) submitBtn.disabled = selectedHours.size === 0;

      document.dispatchEvent(new CustomEvent('sportbook:slots-changed', {
        detail: {
          count: selectedHours.size,
          total,
          hours: Array.from(selectedHours.values()).map((i) => i.hour).sort((a, b) => a - b)
        }
      }));
    };

    slotContainer.querySelectorAll('.slot-cell:not(:disabled)').forEach((btn) => {
      btn.addEventListener('click', () => {
        const courtId = btn.getAttribute('data-court-id');
        const courtName = btn.getAttribute('data-court-name');
        const hour = parseInt(btn.getAttribute('data-hour'), 10);
        const price = parseInt(btn.getAttribute('data-price'), 10);
        const key = `${courtId}:${hour}`;

        // Trên trang chủ, khi chọn sang sân khác thì reset lựa chọn sân cũ để đặt gọn 1 sân
        if (!singleCourtMode && selectedHours.size > 0) {
          const first = selectedHours.values().next().value;
          if (first && first.courtId !== courtId) {
            selectedHours.clear();
            slotContainer.querySelectorAll('.slot-cell.is-selected').forEach((el) => {
              el.classList.remove('is-selected');
            });
          }
        }

        if (selectedHours.has(key)) {
          selectedHours.delete(key);
          btn.classList.remove('is-selected');
        } else {
          selectedHours.set(key, { courtId, courtName, hour, price });
          btn.classList.add('is-selected');
        }

        updateSummary();
      });
    });

    updateSummary();
  }

  // 6. Live Chat Support Widget
  const chatWidget = document.getElementById('chatWidget');
  const chatToggleBtn = document.getElementById('chatToggleBtn');
  const chatCloseBtn = document.getElementById('chatCloseBtn');
  const chatForm = document.getElementById('chatForm');
  const chatInput = document.getElementById('chatInput');
  const chatMessages = document.getElementById('chatMessages');

  if (chatWidget && chatToggleBtn && chatCloseBtn && chatForm && chatInput && chatMessages) {
    const apiUrl = chatWidget.getAttribute('data-api');

    const toggleChat = (force) => {
      const open = typeof force === 'boolean' ? force : !chatWidget.classList.contains('is-open');
      chatWidget.classList.toggle('is-open', open);
      if (open) chatInput.focus();
    };

    chatToggleBtn.addEventListener('click', () => toggleChat());
    chatCloseBtn.addEventListener('click', () => toggleChat(false));

    const appendMsg = (text, who) => {
      const wrap = document.createElement('div');
      wrap.className = `chat-msg chat-msg-${who}`;
      const bubble = document.createElement('div');
      bubble.className = 'chat-bubble';
      if (who === 'bot') {
        bubble.innerHTML = text;
      } else {
        bubble.textContent = text;
      }
      wrap.appendChild(bubble);
      chatMessages.appendChild(wrap);
      chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    const sendQuestion = async (message) => {
      const q = message.trim();
      if (!q) return;
      appendMsg(q, 'user');
      chatInput.value = '';

      try {
        const res = await fetch(apiUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: q }),
        });
        const data = await res.json();
        appendMsg(data.reply || 'Xin lỗi, hiện chưa thể tra cứu thông tin.', 'bot');
      } catch (err) {
        appendMsg('Không thể kết nối máy chủ hỗ trợ. Vui lòng thử lại sau.', 'bot');
      }
    };

    chatForm.addEventListener('submit', (e) => {
      e.preventDefault();
      sendQuestion(chatInput.value);
    });

    chatWidget.querySelectorAll('.chat-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        sendQuestion(chip.getAttribute('data-q') || chip.textContent);
      });
    });
  }
});

// ============================================================
// V2 UPGRADE: TABS, GALLERY, 3D PANORAMA VIEWER & SAVED ITEMS
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  // 7. Detail Page Tabs (supports URL hash #pricing, #location, #space-3d, #reviews)
  const tabBtns = document.querySelectorAll('[data-tab-target]');
  const tabPanes = document.querySelectorAll('[data-tab-pane]');
  if (tabBtns.length && tabPanes.length) {
    const activateTab = (targetId) => {
      tabBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-tab-target') === targetId));
      tabPanes.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-tab-pane') === targetId));
      if (targetId === 'location' && window.sportbookMap) {
        setTimeout(() => window.sportbookMap.invalidateSize(), 120);
      }
    };

    tabBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab-target');
        activateTab(target);
        if (history.replaceState) {
          history.replaceState(null, '', '#' + target);
        }
      });
    });

    const hash = window.location.hash.replace('#', '');
    if (hash && document.querySelector(`[data-tab-pane="${hash}"]`)) {
      activateTab(hash);
    }
  }

  // 8. Court Photo Gallery Switcher
  const mainPhoto = document.getElementById('courtMainPhoto');
  document.querySelectorAll('[data-gallery-thumb]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!mainPhoto) return;
      mainPhoto.src = btn.getAttribute('data-gallery-thumb');
      document.querySelectorAll('[data-gallery-thumb]').forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
    });
  });

  // 9. Interactive 3D / 360° Panorama Viewer
  const panoStage = document.getElementById('panoramaStage');
  const panoCanvas = document.getElementById('panoramaCanvas');
  if (panoStage && panoCanvas) {
    let posX = 50;
    let posY = 50;
    let zoom = 1.15;
    let dragging = false;
    let startX = 0;
    let startY = 0;

    const applyTransform = () => {
      posX = Math.max(0, Math.min(100, posX));
      posY = Math.max(15, Math.min(85, posY));
      panoCanvas.style.backgroundPosition = `${posX}% ${posY}%`;
      panoCanvas.style.transform = `scale(${zoom})`;
    };
    applyTransform();

    panoStage.addEventListener('mousedown', (e) => {
      dragging = true;
      startX = e.clientX;
      startY = e.clientY;
    });
    window.addEventListener('mouseup', () => { dragging = false; });
    window.addEventListener('mousemove', (e) => {
      if (!dragging) return;
      const dx = e.clientX - startX;
      const dy = e.clientY - startY;
      startX = e.clientX;
      startY = e.clientY;
      posX -= dx * 0.14;
      posY -= dy * 0.12;
      applyTransform();
    });

    const zoomInBtn = document.getElementById('panoZoomIn');
    const zoomOutBtn = document.getElementById('panoZoomOut');
    const resetBtn = document.getElementById('panoReset');
    const fullBtn = document.getElementById('panoFullscreen');

    if (zoomInBtn) zoomInBtn.addEventListener('click', () => { zoom = Math.min(1.85, zoom + 0.15); applyTransform(); });
    if (zoomOutBtn) zoomOutBtn.addEventListener('click', () => { zoom = Math.max(1.0, zoom - 0.15); applyTransform(); });
    if (resetBtn) resetBtn.addEventListener('click', () => { posX = 50; posY = 50; zoom = 1.15; applyTransform(); });
    if (fullBtn) {
      fullBtn.addEventListener('click', () => {
        if (!document.fullscreenElement) {
          panoStage.requestFullscreen?.();
        } else {
          document.exitFullscreen?.();
        }
      });
    }

    document.querySelectorAll('[data-vp-img]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const imgUrl = btn.getAttribute('data-vp-img');
        const label = btn.getAttribute('data-vp-label');
        panoCanvas.style.backgroundImage = `url('${imgUrl}')`;
        const hudLabel = document.getElementById('panoViewpointLabel');
        if (hudLabel && label) hudLabel.textContent = label;
        document.querySelectorAll('[data-vp-img]').forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        posX = 50;
        posY = 50;
        zoom = 1.15;
        applyTransform();
      });
    });
  }

  // 10. Save / Bookmark Toggle (Courts & Tournaments)
  document.querySelectorAll('[data-save-type]').forEach((btn) => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();
      const itemType = btn.getAttribute('data-save-type');
      const itemId = btn.getAttribute('data-save-id');
      const apiUrl = btn.getAttribute('data-save-api');

      try {
        const res = await fetch(apiUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ item_type: itemType, item_id: parseInt(itemId, 10) }),
        });
        const data = await res.json();
        if (res.status === 401) {
          window.location.href = data.login_url || 'login.php';
          return;
        }
        if (data.ok) {
          btn.classList.toggle('is-saved', !!data.saved);
          btn.setAttribute('title', data.saved ? 'Bỏ lưu' : 'Lưu mục này');
        }
      } catch (err) {
        console.error(err);
      }
    });
  });
});

// ============================================================
// REGISTER PASSWORD STRENGTH & CONFIRM MATCH VALIDATION
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  const regForm = document.getElementById('registerForm');
  const regPw = document.getElementById('regPassword');
  const regConfirm = document.getElementById('regConfirm');
  const pwBox = document.getElementById('pwStrengthBox');
  const pwBar1 = document.getElementById('pwBar1');
  const pwBar2 = document.getElementById('pwBar2');
  const pwBar3 = document.getElementById('pwBar3');
  const pwHint = document.getElementById('pwHintText');
  const confirmFb = document.getElementById('pwConfirmFeedback');

  if (regForm && regPw && regConfirm) {
    const evalPassword = (val) => {
    const hasLen = val.length >= 8;
    const hasUpper = /[A-Z]/.test(val);
    const hasLower = /[a-z]/.test(val);
    const hasNum = /[0-9]/.test(val);
    const hasSpec = /[^A-Za-z0-9]/.test(val);
    const score = (hasLen ? 1 : 0) + (hasUpper ? 1 : 0) + (hasLower ? 1 : 0) + (hasNum ? 1 : 0) + (hasSpec ? 1 : 0);
    const isValid = hasLen && hasUpper && hasLower && hasNum;
    return { score, isValid };
  };

  const renderStrength = () => {
    const val = regPw.value;
    if (!val) {
      if (pwBox) pwBox.style.display = 'none';
      regPw.classList.remove('is-invalid');
      return false;
    }
    if (pwBox) pwBox.style.display = 'block';
    const { score, isValid } = evalPassword(val);

    [pwBar1, pwBar2, pwBar3].forEach((b) => {
      if (b) b.className = 'pw-bar';
    });

    if (score <= 2 || val.length < 6) {
      if (pwBar1) pwBar1.classList.add('is-weak');
      if (pwHint) {
        pwHint.className = 'pw-hint is-weak';
        pwHint.textContent = 'Độ mạnh: Yếu — Nên có ít nhất 8 ký tự, gồm chữ hoa, chữ thường và chữ số.';
      }
      regPw.classList.add('is-invalid');
    } else if (!isValid || score === 3) {
      if (pwBar1) pwBar1.classList.add('is-medium');
      if (pwBar2) pwBar2.classList.add('is-medium');
      if (pwHint) {
        pwHint.className = 'pw-hint is-medium';
        pwHint.textContent = isValid
          ? 'Độ mạnh: Trung bình — Có thể thêm ký tự đặc biệt để an toàn hơn.'
          : 'Mật khẩu chưa đủ mạnh: cần tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.';
      }
      regPw.classList.toggle('is-invalid', !isValid);
    } else {
      if (pwBar1) pwBar1.classList.add('is-strong');
      if (pwBar2) pwBar2.classList.add('is-strong');
      if (pwBar3) pwBar3.classList.add('is-strong');
      if (pwHint) {
        pwHint.className = 'pw-hint is-strong';
        pwHint.textContent = 'Độ mạnh: Mạnh — Mật khẩu đạt yêu cầu bảo mật.';
      }
      regPw.classList.remove('is-invalid');
    }
    return isValid;
  };

  const renderConfirm = (forceCheck = false) => {
    const pw = regPw.value;
    const cf = regConfirm.value;
    if (!cf && !forceCheck) {
      if (confirmFb) {
        confirmFb.className = 'field-feedback';
        confirmFb.textContent = '';
      }
      regConfirm.classList.remove('is-invalid');
      return false;
    }
    if (cf !== pw || cf === '') {
      if (confirmFb) {
        confirmFb.className = 'field-feedback is-error';
        confirmFb.textContent = 'Mật khẩu nhập lại chưa đúng, vui lòng kiểm tra lại.';
      }
      regConfirm.classList.add('is-invalid');
      return false;
    }
    if (confirmFb) {
      confirmFb.className = 'field-feedback is-ok';
      confirmFb.textContent = 'Mật khẩu xác nhận khớp.';
    }
    regConfirm.classList.remove('is-invalid');
    return true;
  };

  regPw.addEventListener('input', () => {
    renderStrength();
    if (regConfirm.value) renderConfirm(true);
  });
  regPw.addEventListener('blur', renderStrength);
  regConfirm.addEventListener('input', () => renderConfirm(false));
  regConfirm.addEventListener('blur', () => renderConfirm(true));

  regForm.addEventListener('submit', (e) => {
    const okStrength = renderStrength();
    const okConfirm = renderConfirm(true);
    if (!okStrength) {
      e.preventDefault();
      if (pwBox) pwBox.style.display = 'block';
      if (pwHint) {
        pwHint.className = 'pw-hint is-weak';
        pwHint.textContent = 'Mật khẩu chưa đủ mạnh: cần ít nhất 8 ký tự, gồm chữ hoa, chữ thường và chữ số.';
      }
      regPw.classList.add('is-invalid');
      regPw.focus();
      return;
    }
    if (!okConfirm) {
      e.preventDefault();
      regConfirm.focus();
    }
  });
  }

  // 10. Copy-to-clipboard buttons (court-detail.php & payment.php)
  document.querySelectorAll('[data-copy-target]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const sel = btn.getAttribute('data-copy-target');
      const target = sel ? document.querySelector(sel) : null;
      if (!target) return;
      const text = (target.value !== undefined && target.tagName === 'INPUT')
        ? target.value.trim()
        : (target.textContent || '').trim();
      if (!text) return;
      try {
        await navigator.clipboard.writeText(text);
        const orig = btn.textContent;
        btn.textContent = 'Đã chép';
        setTimeout(() => { btn.textContent = orig; }, 1600);
      } catch (err) {
        // Fallback selection
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
      }
    });
  });

  // 11. Live QR Preview & Countdown on court-detail.php
  const payMethodEl = document.getElementById('payMethod');
  const qrPreviewBox = document.getElementById('liveQrPreviewBox');
  if (payMethodEl && qrPreviewBox) {
    const qrTitleEl = document.getElementById('liveQrTitle');
    const qrImgEl = document.getElementById('liveQrImg');
    const qrInfoEl = document.getElementById('liveQrAccountInfo');
    const qrAmountEl = document.getElementById('liveQrAmount');
    const qrTimerEl = document.getElementById('liveQrTimer');
    const qrBodyEl = document.getElementById('liveQrBody');
    const qrExpiredEl = document.getElementById('liveQrExpiredMsg');
    const qrRefreshBtn = document.getElementById('liveQrRefreshBtn');
    const qrTransferEl = document.getElementById('liveTransferContent');

    const userName = qrPreviewBox.getAttribute('data-user-name') || 'Khach hang';
    const courtName = qrPreviewBox.getAttribute('data-court-name') || '';
    const playDate = qrPreviewBox.getAttribute('data-play-date') || '';
    const bankQr = qrPreviewBox.getAttribute('data-bank-qr') || '';
    const momoQr = qrPreviewBox.getAttribute('data-momo-qr') || '';
    const bankInfo = qrPreviewBox.getAttribute('data-bank-info') || '';
    const momoInfo = qrPreviewBox.getAttribute('data-momo-info') || '';

    let latestSlotDetail = { count: 0, total: 0, hours: [] };
    let remainingSec = 600;
    let timerHandle = null;

    const pad2 = (n) => String(n).padStart(2, '0');
    const fmtTimer = (sec) => `${pad2(Math.floor(sec / 60))}:${pad2(sec % 60)}`;
    const fmtMoney = (n) => new Intl.NumberFormat('vi-VN').format(n) + ' đ';

    const buildLiveTransfer = () => {
      const hours = latestSlotDetail.hours || [];
      let slotText = 'Chua chon gio';
      if (hours.length > 0) {
        const minH = hours[0];
        const maxH = hours[hours.length - 1] + 1;
        slotText = `${pad2(minH)}:00-${pad2(maxH)}:00 (${hours.length}h)`;
      }
      return `${userName} - ${courtName} - ${slotText} - ${playDate}`;
    };

    const stopTimer = () => {
      if (timerHandle) {
        clearInterval(timerHandle);
        timerHandle = null;
      }
    };

    const startTimer = () => {
      stopTimer();
      remainingSec = 600;
      if (qrBodyEl) qrBodyEl.style.display = 'block';
      if (qrExpiredEl) qrExpiredEl.style.display = 'none';
      if (qrTimerEl) qrTimerEl.textContent = fmtTimer(remainingSec);

      timerHandle = setInterval(() => {
        remainingSec -= 1;
        if (remainingSec <= 0) {
          stopTimer();
          if (qrTimerEl) qrTimerEl.textContent = '00:00';
          if (qrBodyEl) qrBodyEl.style.display = 'none';
          if (qrExpiredEl) qrExpiredEl.style.display = 'block';
        } else if (qrTimerEl) {
          qrTimerEl.textContent = fmtTimer(remainingSec);
        }
      }, 1000);
    };

    const syncQrPreview = (restartCountdown) => {
      const val = payMethodEl.value;
      if (val !== 'chuyen_khoan' && val !== 'vi_dien_tu') {
        qrPreviewBox.style.display = 'none';
        stopTimer();
        return;
      }
      qrPreviewBox.style.display = 'block';
      if (val === 'vi_dien_tu') {
        if (qrTitleEl) qrTitleEl.textContent = 'Mã QR Ví MoMo';
        if (qrImgEl) qrImgEl.src = momoQr;
        if (qrInfoEl) qrInfoEl.textContent = momoInfo;
      } else {
        if (qrTitleEl) qrTitleEl.textContent = 'Mã QR Chuyển khoản';
        if (qrImgEl) qrImgEl.src = bankQr;
        if (qrInfoEl) qrInfoEl.textContent = bankInfo;
      }
      if (qrAmountEl) qrAmountEl.textContent = fmtMoney(latestSlotDetail.total || 0);
      if (qrTransferEl) qrTransferEl.textContent = buildLiveTransfer();
      if (restartCountdown || !timerHandle) {
        startTimer();
      }
    };

    payMethodEl.addEventListener('change', () => syncQrPreview(true));
    if (qrRefreshBtn) {
      qrRefreshBtn.addEventListener('click', () => startTimer());
    }
    document.addEventListener('sportbook:slots-changed', (e) => {
      if (e.detail) latestSlotDetail = e.detail;
      syncQrPreview(false);
    });
  }

  // 12. Payment Page Countdown Timer ([data-qr-countdown])
  const pageCountdown = document.querySelector('[data-qr-countdown]');
  if (pageCountdown) {
    const totalSec = parseInt(pageCountdown.getAttribute('data-qr-countdown') || '600', 10);
    const timerText = pageCountdown.querySelector('[data-qr-timer-text]');
    const expiredBox = pageCountdown.querySelector('[data-qr-expired]');
    const activeBox = pageCountdown.querySelector('[data-qr-active]');
    const refreshBtn = pageCountdown.querySelector('[data-qr-refresh]');
    let secLeft = totalSec;
    let pageTimer = null;

    const pad2 = (n) => String(n).padStart(2, '0');
    const renderPageTimer = () => {
      if (timerText) timerText.textContent = `${pad2(Math.floor(secLeft / 60))}:${pad2(secLeft % 60)}`;
    };

    const startPageTimer = () => {
      if (pageTimer) clearInterval(pageTimer);
      secLeft = totalSec;
      if (activeBox) activeBox.style.display = '';
      if (expiredBox) expiredBox.style.display = 'none';
      renderPageTimer();
      pageTimer = setInterval(() => {
        secLeft -= 1;
        if (secLeft <= 0) {
          clearInterval(pageTimer);
          pageTimer = null;
          if (timerText) timerText.textContent = '00:00';
          if (activeBox) activeBox.style.display = 'none';
          if (expiredBox) expiredBox.style.display = 'block';
        } else {
          renderPageTimer();
        }
      }, 1000);
    };

    if (refreshBtn) {
      refreshBtn.addEventListener('click', startPageTimer);
    }
    startPageTimer();
  }
});
