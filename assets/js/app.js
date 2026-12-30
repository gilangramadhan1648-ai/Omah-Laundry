(function () {
  'use strict';

  var baseMeta = document.querySelector('meta[name="app-base-path"]');
  var BASE_PATH = baseMeta ? baseMeta.getAttribute('content') || '' : '';

  function appUrl(path) {
    var clean = path.charAt(0) === '/' ? path : '/' + path;
    return BASE_PATH + clean;
  }

  function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      maximumFractionDigits: 0,
    }).format(amount);
  }

  function addDaysToIsoDate(isoDate, days) {
    var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(isoDate || '');
    var base = match
      ? new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])))
      : new Date();
    base.setUTCDate(base.getUTCDate() + days);
    return base.toISOString().slice(0, 10);
  }

  function normalizeOrderCode(raw) {
    return String(raw || '').trim().toUpperCase();
  }

  function isValidOrderCodeFormat(raw) {
    return /^OMH-\d{6}-\d{3,}$/.test(normalizeOrderCode(raw));
  }

  // ---------------------------------------------------------------------------
  // Public Header Mobile Menu & Smooth Scroll
  // ---------------------------------------------------------------------------
  var pubMenuToggle = document.getElementById('public-mobile-menu-toggle');
  var pubMobileMenu = document.getElementById('public-mobile-menu');
  if (pubMenuToggle && pubMobileMenu) {
    var menuIcon = pubMenuToggle.querySelector('[data-icon="menu"]');
    var closeIcon = pubMenuToggle.querySelector('[data-icon="close"]');

    var setPublicMenuOpen = function (open) {
      pubMobileMenu.classList.toggle('hidden', !open);
      pubMenuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      pubMenuToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
      if (menuIcon && closeIcon) {
        menuIcon.classList.toggle('hidden', open);
        closeIcon.classList.toggle('hidden', !open);
      }
    };

    pubMenuToggle.addEventListener('click', function () {
      var isHidden = pubMobileMenu.classList.contains('hidden');
      setPublicMenuOpen(isHidden);
    });

    pubMobileMenu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        setPublicMenuOpen(false);
      });
    });
  }

  document.querySelectorAll('[data-scroll-target]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      var targetId = el.getAttribute('data-scroll-target');
      var targetEl = targetId ? document.getElementById(targetId) : null;
      if (targetEl) {
        e.preventDefault();
        targetEl.scrollIntoView({ behavior: 'smooth' });
      }
    });
  });

  // ---------------------------------------------------------------------------
  // Staff Shell Mobile Drawer
  // ---------------------------------------------------------------------------
  var staffDrawer = document.getElementById('staff-mobile-drawer');
  var staffOpenBtn = document.getElementById('staff-drawer-open');
  var staffCloseBtn = document.getElementById('staff-drawer-close');
  var staffBackdrop = document.getElementById('staff-drawer-backdrop');

  if (staffDrawer) {
    var openStaffDrawer = function () {
      staffDrawer.classList.remove('hidden');
    };
    var closeStaffDrawer = function () {
      staffDrawer.classList.add('hidden');
    };
    if (staffOpenBtn) staffOpenBtn.addEventListener('click', openStaffDrawer);
    if (staffCloseBtn) staffCloseBtn.addEventListener('click', closeStaffDrawer);
    if (staffBackdrop) staffBackdrop.addEventListener('click', closeStaffDrawer);
  }

  // ---------------------------------------------------------------------------
  // Dismissible Alerts
  // ---------------------------------------------------------------------------
  document.querySelectorAll('[data-dismissible-alert]').forEach(function (alertEl) {
    var btn = alertEl.querySelector('[data-dismiss-btn]');
    if (btn) {
      btn.addEventListener('click', function () {
        alertEl.remove();
      });
    }
  });

  // ---------------------------------------------------------------------------
  // Copy Order Code Buttons
  // ---------------------------------------------------------------------------
  document.querySelectorAll('[data-copy-code]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var code = btn.getAttribute('data-copy-code');
      if (!code || !navigator.clipboard) return;
      navigator.clipboard.writeText(code).then(function () {
        var copyIcon = btn.querySelector('[data-copy-icon="copy"]');
        var copiedIcon = btn.querySelector('[data-copy-icon="copied"]');
        if (copyIcon && copiedIcon) {
          copyIcon.classList.add('hidden');
          copiedIcon.classList.remove('hidden');
          window.setTimeout(function () {
            copyIcon.classList.remove('hidden');
            copiedIcon.classList.add('hidden');
          }, 1800);
        }
      }).catch(function () {});
    });
  });

  // ---------------------------------------------------------------------------
  // HomePage Tracking Form & Sample Button
  // ---------------------------------------------------------------------------
  var homeForm = document.getElementById('home-track-form');
  var homeInput = document.getElementById('home-order-code');
  var homeError = document.getElementById('home-track-error');
  var homeSubmit = document.getElementById('home-track-submit');
  var sampleBtn = document.getElementById('home-sample-code-btn');
  var focusTrackBtn = document.getElementById('home-focus-track-btn');

  var showHomeError = function (msg) {
    if (!homeError) return;
    if (msg) {
      homeError.textContent = msg;
      homeError.classList.remove('hidden');
    } else {
      homeError.textContent = '';
      homeError.classList.add('hidden');
    }
  };

  if (homeInput) {
    homeInput.addEventListener('input', function () {
      if (homeError && !homeError.classList.contains('hidden')) {
        showHomeError('');
      }
    });
  }

  if (sampleBtn && homeInput) {
    sampleBtn.addEventListener('click', function () {
      homeInput.value = sampleBtn.getAttribute('data-sample-code') || 'OMH-202612-101';
      showHomeError('');
      homeInput.focus();
    });
  }

  if (focusTrackBtn && homeInput) {
    focusTrackBtn.addEventListener('click', function () {
      homeInput.focus();
      var section = document.getElementById('cek-status');
      if (section) section.scrollIntoView({ behavior: 'smooth' });
    });
  }

  var trackResultBox = document.getElementById('home-track-result');
  var STAGE_ORDER = ['diterima', 'dicuci', 'dikeringkan', 'disetrika', 'dikemas', 'siap', 'selesai'];
  var STAGE_LABELS = {
    diterima: 'Pakaian Diterima',
    dicuci: 'Dicuci',
    dikeringkan: 'Dikeringkan',
    disetrika: 'Disetrika',
    dikemas: 'Dikemas',
    siap: 'Siap Diambil',
    selesai: 'Selesai',
  };

  function formatShortDate(isoDate) {
    if (!isoDate || !/^\d{4}-\d{2}-\d{2}/.test(isoDate)) return isoDate || '-';
    var parts = isoDate.slice(0, 10).split('-');
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var mIdx = Math.max(0, Math.min(11, parseInt(parts[1], 10) - 1));
    return parseInt(parts[2], 10) + ' ' + months[mIdx] + ' ' + parts[0];
  }

  function renderInlineTrackResult(data) {
    if (!trackResultBox) {
      window.location.href = appUrl('/track/' + encodeURIComponent(data.orderCode));
      return;
    }
    var codeEl = trackResultBox.querySelector('[data-res-code]');
    var metaEl = trackResultBox.querySelector('[data-res-meta]');
    var stageEl = trackResultBox.querySelector('[data-res-stage]');
    var barEl = trackResultBox.querySelector('[data-res-bar]');
    var stepEl = trackResultBox.querySelector('[data-res-step-label]');
    var issueEl = trackResultBox.querySelector('[data-res-issue]');
    var estEl = trackResultBox.querySelector('[data-res-est]');
    var linkEl = trackResultBox.querySelector('[data-res-link]');

    var idx = STAGE_ORDER.indexOf(data.statusStage);
    if (idx < 0) idx = 0;

    if (codeEl) codeEl.textContent = data.orderCode || '';
    if (metaEl) metaEl.textContent = (data.customerInitials || '') + ' · ' + (data.service || '') + ' ' + (data.quantity || '') + ' ' + (data.unit || '');
    if (stageEl) stageEl.textContent = STAGE_LABELS[data.statusStage] || data.statusStage;
    if (stepEl) stepEl.textContent = 'Tahap ' + (idx + 1) + ' dari ' + STAGE_ORDER.length;
    if (estEl) estEl.textContent = formatShortDate(data.estimatedDate);
    if (linkEl) linkEl.href = appUrl('/track/' + encodeURIComponent(data.orderCode));

    if (barEl) {
      barEl.innerHTML = '';
      STAGE_ORDER.forEach(function (st, i) {
        var seg = document.createElement('span');
        seg.className = 'ol-track-segment' + (i < idx || data.statusStage === 'selesai' ? ' is-done' : (i === idx ? ' is-current' : ''));
        barEl.appendChild(seg);
      });
    }

    if (issueEl) {
      if (data.issueNote && data.statusStage !== 'selesai') {
        issueEl.textContent = 'Kendala: ' + data.issueNote;
        issueEl.classList.remove('hidden');
      } else {
        issueEl.textContent = '';
        issueEl.classList.add('hidden');
      }
    }

    trackResultBox.classList.remove('hidden');
  }

  if (homeForm && homeInput) {
    homeForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var normalized = normalizeOrderCode(homeInput.value);
      if (!normalized) {
        showHomeError('Masukkan kode pesananmu dulu ya.');
        if (trackResultBox) trackResultBox.classList.add('hidden');
        return;
      }
      if (!isValidOrderCodeFormat(normalized)) {
        showHomeError('Format kode belum pas. Contoh yang benar: OMH-202612-101.');
        if (trackResultBox) trackResultBox.classList.add('hidden');
        return;
      }

      showHomeError('');
      if (homeSubmit) {
        homeSubmit.disabled = true;
        var labelSpan = homeSubmit.querySelector('[data-label]');
        if (labelSpan) labelSpan.textContent = 'Mencari...';
      }

      fetch(appUrl('/api/track.php?code=' + encodeURIComponent(normalized)))
        .then(function (res) {
          return res.json().catch(function () { return {}; }).then(function (body) {
            if (!res.ok) {
              throw new Error(
                (body && body.error) ||
                  ('Kode ' + normalized + ' belum ketemu. Cek kembali tulisan di nota.')
              );
            }
            return body;
          });
        })
        .then(function (data) {
          renderInlineTrackResult(data);
        })
        .catch(function (err) {
          if (trackResultBox) trackResultBox.classList.add('hidden');
          showHomeError(err && err.message ? err.message : 'Status pesanan belum bisa dicek sekarang. Coba sebentar lagi.');
        })
        .finally(function () {
          if (homeSubmit) {
            homeSubmit.disabled = false;
            var labelSpan = homeSubmit.querySelector('[data-label]');
            if (labelSpan) labelSpan.textContent = 'Cek Sekarang';
          }
        });
    });
  }

  // ---------------------------------------------------------------------------
  // CustomerTrackPage Retry Form
  // ---------------------------------------------------------------------------
  var trackRetryForm = document.getElementById('track-retry-form');
  var trackRetryInput = document.getElementById('track-retry-code');
  if (trackRetryForm && trackRetryInput) {
    trackRetryForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var norm = normalizeOrderCode(trackRetryInput.value);
      if (!norm) return;
      window.location.href = appUrl('/track/' + encodeURIComponent(norm));
    });
  }

  // ---------------------------------------------------------------------------
  // LoginPage Password Visibility Toggle
  // ---------------------------------------------------------------------------
  var toggleLoginPw = document.getElementById('toggle-login-password');
  var loginPwInput = document.getElementById('login-password');
  if (toggleLoginPw && loginPwInput) {
    var eyeShow = toggleLoginPw.querySelector('[data-eye="show"]');
    var eyeHide = toggleLoginPw.querySelector('[data-eye="hide"]');
    toggleLoginPw.addEventListener('click', function () {
      var isPassword = loginPwInput.type === 'password';
      loginPwInput.type = isPassword ? 'text' : 'password';
      toggleLoginPw.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Lihat password');
      if (eyeShow && eyeHide) {
        eyeShow.classList.toggle('hidden', isPassword);
        eyeHide.classList.toggle('hidden', !isPassword);
      }
    });
  }

  // ---------------------------------------------------------------------------
  // Generic Modal Helpers
  // ---------------------------------------------------------------------------
  var openModal = function (id) {
    var modal = document.getElementById(id);
    if (modal) modal.classList.remove('hidden');
  };

  var closeModal = function (id) {
    var modal = document.getElementById(id);
    if (modal) modal.classList.add('hidden');
  };

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(btn.getAttribute('data-close-modal'));
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      ['customer-modal', 'employee-modal', 'update-status-modal'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el && !el.classList.contains('hidden')) {
          el.classList.add('hidden');
        }
      });
    }
  });

  // ---------------------------------------------------------------------------
  // CustomersPage Modal & Search Clear
  // ---------------------------------------------------------------------------
  var btnAddCustomer = document.getElementById('btn-add-customer');
  var customerModal = document.getElementById('customer-modal');
  if (btnAddCustomer && customerModal) {
    btnAddCustomer.addEventListener('click', function () {
      document.getElementById('customer-modal-title').textContent = 'Tambah Pelanggan Baru';
      document.getElementById('cust-id-input').value = '0';
      document.getElementById('cust-name').value = '';
      document.getElementById('cust-phone').value = '';
      document.getElementById('cust-address').value = '';
      var errEl = document.getElementById('cust-form-error');
      if (errEl) errEl.classList.add('hidden');
      openModal('customer-modal');
    });
  }

  document.querySelectorAll('[data-edit-customer]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('customer-modal-title').textContent = 'Edit Data Pelanggan';
      document.getElementById('cust-id-input').value = btn.getAttribute('data-id') || '0';
      document.getElementById('cust-name').value = btn.getAttribute('data-name') || '';
      document.getElementById('cust-phone').value = btn.getAttribute('data-phone') || '';
      document.getElementById('cust-address').value = btn.getAttribute('data-address') || '';
      var errEl = document.getElementById('cust-form-error');
      if (errEl) errEl.classList.add('hidden');
      openModal('customer-modal');
    });
  });

  var customerSearchInput = document.getElementById('customer-search');
  if (customerSearchInput && customerSearchInput.form) {
    var hadSearchValue = customerSearchInput.value.trim() !== '';
    customerSearchInput.addEventListener('input', function () {
      if (hadSearchValue && customerSearchInput.value === '') {
        customerSearchInput.form.submit();
      }
    });
  }

  // ---------------------------------------------------------------------------
  // EmployeesPage Modal
  // ---------------------------------------------------------------------------
  var btnAddEmployee = document.getElementById('btn-add-employee');
  var employeeModal = document.getElementById('employee-modal');
  if (btnAddEmployee && employeeModal) {
    btnAddEmployee.addEventListener('click', function () {
      document.getElementById('emp-modal-title').textContent = 'Tambah Akun Karyawan';
      document.getElementById('emp-id-input').value = '0';
      document.getElementById('emp-name').value = '';
      document.getElementById('emp-username').value = '';
      document.getElementById('emp-email').value = '';
      document.getElementById('emp-role').value = 'karyawan';
      document.getElementById('emp-password').value = '';
      document.getElementById('emp-password-label').textContent = 'Password Akun';
      document.getElementById('emp-active').checked = true;
      var errEl = document.getElementById('emp-form-error');
      if (errEl) errEl.classList.add('hidden');
      openModal('employee-modal');
    });
  }

  document.querySelectorAll('[data-edit-employee]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('emp-modal-title').textContent = 'Edit Akun Karyawan';
      document.getElementById('emp-id-input').value = btn.getAttribute('data-id') || '0';
      document.getElementById('emp-name').value = btn.getAttribute('data-name') || '';
      document.getElementById('emp-username').value = btn.getAttribute('data-username') || '';
      document.getElementById('emp-email').value = btn.getAttribute('data-email') || '';
      document.getElementById('emp-role').value = btn.getAttribute('data-role') || 'karyawan';
      document.getElementById('emp-password').value = '';
      document.getElementById('emp-password-label').textContent = 'Password Baru (kosongkan jika tidak diubah)';
      document.getElementById('emp-active').checked = btn.getAttribute('data-active') === '1';
      var errEl = document.getElementById('emp-form-error');
      if (errEl) errEl.classList.add('hidden');
      openModal('employee-modal');
    });
  });

  // ---------------------------------------------------------------------------
  // OrdersListPage Live Search & Status Filter
  // ---------------------------------------------------------------------------
  var ordersSearch = document.getElementById('orders-search');
  var ordersStatusFilter = document.getElementById('orders-status-filter');
  var ordersListWrapper = document.getElementById('orders-list-wrapper');
  var ordersEmptyState = document.getElementById('orders-empty-state');

  if (ordersSearch && ordersStatusFilter) {
    var applyOrdersFilter = function () {
      var q = (ordersSearch.value || '').trim().toLowerCase();
      var status = ordersStatusFilter.value || 'all';
      var items = document.querySelectorAll('[data-order-item]');
      var visibleCount = 0;

      items.forEach(function (item) {
        var code = item.getAttribute('data-code') || '';
        var cust = item.getAttribute('data-customer') || '';
        var svc = item.getAttribute('data-service') || '';
        var stage = item.getAttribute('data-stage') || '';
        var hasIssue = item.getAttribute('data-has-issue') === '1';

        var matchesSearch = !q || code.indexOf(q) !== -1 || cust.indexOf(q) !== -1 || svc.indexOf(q) !== -1;
        var matchesStatus = true;
        if (status === 'issue') {
          matchesStatus = hasIssue;
        } else if (status !== 'all') {
          matchesStatus = stage === status;
        }

        var show = matchesSearch && matchesStatus;
        item.classList.toggle('hidden', !show);
        if (show) visibleCount++;
      });

      if (ordersListWrapper) ordersListWrapper.classList.toggle('hidden', visibleCount === 0);
      if (ordersEmptyState) ordersEmptyState.classList.toggle('hidden', visibleCount > 0);
    };

    ordersSearch.addEventListener('input', applyOrdersFilter);
    ordersStatusFilter.addEventListener('change', applyOrdersFilter);
    var ordersFilterForm = document.getElementById('orders-filter-form');
    if (ordersFilterForm) {
      ordersFilterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        applyOrdersFilter();
      });
    }
  }

  // ---------------------------------------------------------------------------
  // CreateOrderPage Interactive Customer Mode, Service Cards & Total Cost
  // ---------------------------------------------------------------------------
  var createOrderForm = document.getElementById('create-order-form');
  if (createOrderForm) {
    var custModeInput = document.getElementById('order-customer-mode');
    var existingPanel = document.getElementById('cust-existing-panel');
    var newPanel = document.getElementById('cust-new-panel');
    var custModeBtns = createOrderForm.querySelectorAll('[data-cust-mode-btn]');

    custModeBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var mode = btn.getAttribute('data-cust-mode-btn') || 'existing';
        if (custModeInput) custModeInput.value = mode;
        if (existingPanel) existingPanel.classList.toggle('hidden', mode !== 'existing');
        if (newPanel) newPanel.classList.toggle('hidden', mode !== 'new');

        custModeBtns.forEach(function (b) {
          var active = b.getAttribute('data-cust-mode-btn') === mode;
          b.classList.toggle('bg-[#472F26]', active);
          b.classList.toggle('text-[#FFFDF7]', active);
          b.classList.toggle('text-[#472F26]', !active);
        });
      });
    });

    var serviceInput = document.getElementById('order-service-input');
    var serviceBtns = createOrderForm.querySelectorAll('[data-service-btn]');
    var qtyInput = document.getElementById('order-qty');
    var qtyLabel = document.getElementById('order-qty-label');
    var receivedInput = document.getElementById('order-received');
    var estimatedInput = document.getElementById('order-estimated');
    var subtotalDisplay = document.getElementById('order-estimated-subtotal');
    var shippingSummaryDisplay = document.getElementById('order-estimated-shipping');
    var shippingBoxDisplay = document.getElementById('order-shipping-fee');
    var totalDisplay = document.getElementById('order-estimated-total');

    var pickupInput = document.getElementById('order-pickup-input');
    var pickupBtns = createOrderForm.querySelectorAll('[data-pickup-btn]');
    var deliveryPanel = document.getElementById('order-delivery-panel');
    var distanceInput = document.getElementById('order-distance');
    var payMethodInput = document.getElementById('order-payment-method-input');
    var payMethodBtns = createOrderForm.querySelectorAll('[data-pay-method-btn]');
    var payStatusInput = document.getElementById('order-payment-status-input');
    var payStatusBtns = createOrderForm.querySelectorAll('[data-pay-status-btn]');

    var calculateShippingFee = function (method, rawDist) {
      if (method !== 'diantar') return 0;
      var dist = Number.parseFloat(String(rawDist || '0').replace(',', '.'));
      if (!Number.isFinite(dist) || dist <= 5) return 0;
      var extraKm = Math.round((dist - 5) * 1000000) / 1000000;
      return extraKm > 0 ? Math.ceil(extraKm) * 2000 : 0;
    };

    var getSelectedServiceMeta = function () {
      var activeKey = serviceInput ? serviceInput.value : 'Reguler';
      var activeBtn = createOrderForm.querySelector('[data-service-btn="' + activeKey + '"]');
      if (!activeBtn) {
        return { unit: 'kg', price: 12000, days: 2 };
      }
      return {
        unit: activeBtn.getAttribute('data-unit') || 'kg',
        price: Number(activeBtn.getAttribute('data-price') || 12000),
        days: Number(activeBtn.getAttribute('data-days') || 2),
      };
    };

    var updateEstimatedTotal = function () {
      if (!qtyInput || !totalDisplay) return;
      var meta = getSelectedServiceMeta();
      var qty = Number.parseFloat(qtyInput.value);
      var subtotal = Number.isFinite(qty) && qty > 0 ? Math.round(meta.price * qty) : 0;
      var pickupMethod = pickupInput ? pickupInput.value : 'ambil_sendiri';
      var shipping = calculateShippingFee(pickupMethod, distanceInput ? distanceInput.value : 0);
      var grandTotal = subtotal + shipping;

      if (subtotalDisplay) subtotalDisplay.textContent = formatRupiah(subtotal);
      if (shippingSummaryDisplay) shippingSummaryDisplay.textContent = formatRupiah(shipping);
      if (shippingBoxDisplay) shippingBoxDisplay.textContent = formatRupiah(shipping);
      totalDisplay.textContent = formatRupiah(grandTotal);
    };

    pickupBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-pickup-btn') || 'ambil_sendiri';
        if (pickupInput) pickupInput.value = val;
        if (deliveryPanel) deliveryPanel.classList.toggle('hidden', val !== 'diantar');
        pickupBtns.forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-pickup-btn') === val);
        });
        updateEstimatedTotal();
      });
    });

    payMethodBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-pay-method-btn') || 'tunai';
        if (payMethodInput) payMethodInput.value = val;
        payMethodBtns.forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-pay-method-btn') === val);
        });
      });
    });

    payStatusBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-pay-status-btn') || 'belum_dibayar';
        if (payStatusInput) payStatusInput.value = val;
        payStatusBtns.forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-pay-status-btn') === val);
        });
      });
    });

    if (distanceInput) {
      distanceInput.addEventListener('input', updateEstimatedTotal);
    }

    serviceBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var key = btn.getAttribute('data-service-btn') || 'Reguler';
        if (serviceInput) serviceInput.value = key;

        serviceBtns.forEach(function (b) {
          var isSelected = b.getAttribute('data-service-btn') === key;
          b.classList.toggle('border-[#472F26]', isSelected);
          b.classList.toggle('bg-[#FEF0B6]', isSelected);
          b.classList.toggle('border-[#E7DDC7]', !isSelected);
          b.classList.toggle('bg-[#FFFDF7]', !isSelected);
          b.classList.toggle('hover:bg-[#FAF5E4]', !isSelected);
        });

        var meta = getSelectedServiceMeta();
        if (qtyLabel) {
          qtyLabel.textContent = meta.unit === 'kg' ? 'Berat (kg)' : 'Jumlah (pcs)';
        }
        if (qtyInput) {
          qtyInput.step = meta.unit === 'kg' ? '0.5' : '1';
        }
        if (receivedInput && estimatedInput && receivedInput.value) {
          estimatedInput.value = addDaysToIsoDate(receivedInput.value, meta.days);
        }
        updateEstimatedTotal();
      });
    });

    if (receivedInput && estimatedInput) {
      receivedInput.addEventListener('change', function () {
        if (receivedInput.value) {
          var meta = getSelectedServiceMeta();
          estimatedInput.value = addDaysToIsoDate(receivedInput.value, meta.days);
        }
      });
    }

    if (qtyInput) {
      qtyInput.addEventListener('input', updateEstimatedTotal);
    }
  }

  // ---------------------------------------------------------------------------
  // OrderDetailPage Admin Pickup & Payment Controls
  // ---------------------------------------------------------------------------
  var adminPaymentForm = document.getElementById('admin-payment-form');
  if (adminPaymentForm) {
    var detailSubtotal = Number(adminPaymentForm.getAttribute('data-subtotal') || 0);
    var detailPickupInput = document.getElementById('detail-pickup-input');
    var detailPickupBtns = adminPaymentForm.querySelectorAll('[data-detail-pickup-btn]');
    var detailDeliveryPanel = document.getElementById('detail-delivery-panel');
    var detailDistanceInput = document.getElementById('detail-distance-input');
    var detailShippingBox = document.getElementById('detail-shipping-fee');
    var detailGrandTotal = document.getElementById('detail-grand-total');
    var detailPayMethodInput = document.getElementById('detail-pay-method-input');
    var detailPayMethodBtns = adminPaymentForm.querySelectorAll('[data-detail-pay-method-btn]');

    var calcDetailShipping = function (method, rawDist) {
      if (method !== 'diantar') return 0;
      var dist = Number.parseFloat(String(rawDist || '0').replace(',', '.'));
      if (!Number.isFinite(dist) || dist <= 5) return 0;
      var extraKm = Math.round((dist - 5) * 1000000) / 1000000;
      return extraKm > 0 ? Math.ceil(extraKm) * 2000 : 0;
    };

    var syncDetailPaymentTotals = function () {
      var method = detailPickupInput ? detailPickupInput.value : 'ambil_sendiri';
      var ship = calcDetailShipping(method, detailDistanceInput ? detailDistanceInput.value : 0);
      if (detailShippingBox) detailShippingBox.textContent = formatRupiah(ship);
      if (detailGrandTotal) detailGrandTotal.textContent = formatRupiah(detailSubtotal + ship);
    };

    detailPickupBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-detail-pickup-btn') || 'ambil_sendiri';
        if (detailPickupInput) detailPickupInput.value = val;
        if (detailDeliveryPanel) detailDeliveryPanel.classList.toggle('hidden', val !== 'diantar');
        detailPickupBtns.forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-detail-pickup-btn') === val);
        });
        syncDetailPaymentTotals();
      });
    });

    detailPayMethodBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-detail-pay-method-btn') || 'tunai';
        if (detailPayMethodInput) detailPayMethodInput.value = val;
        detailPayMethodBtns.forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-detail-pay-method-btn') === val);
        });
      });
    });

    if (detailDistanceInput) {
      detailDistanceInput.addEventListener('input', syncDetailPaymentTotals);
    }
  }

  // ---------------------------------------------------------------------------
  // OrderDetailPage Update Status Modal & Presets
  // ---------------------------------------------------------------------------
  var btnOpenUpdateStatus = document.getElementById('btn-open-update-status');
  if (btnOpenUpdateStatus) {
    btnOpenUpdateStatus.addEventListener('click', function () {
      openModal('update-status-modal');
    });
  }

  var issueNoteInput = document.getElementById('modal-issue-note');
  var btnClearIssueNote = document.getElementById('btn-clear-issue-note');
  if (issueNoteInput && btnClearIssueNote) {
    var syncClearIssueBtn = function () {
      btnClearIssueNote.classList.toggle('hidden', issueNoteInput.value === '');
    };
    issueNoteInput.addEventListener('input', syncClearIssueBtn);
    btnClearIssueNote.addEventListener('click', function () {
      issueNoteInput.value = '';
      syncClearIssueBtn();
    });
    document.querySelectorAll('[data-issue-preset]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        issueNoteInput.value = btn.getAttribute('data-issue-preset') || '';
        syncClearIssueBtn();
      });
    });
  }

  // ---------------------------------------------------------------------------
  // ReportsPage Auto-submit Date Filters
  // ---------------------------------------------------------------------------
  var reportsForm = document.getElementById('reports-filter-form');
  var reportStart = document.getElementById('report-start');
  var reportEnd = document.getElementById('report-end');
  if (reportsForm && reportStart && reportEnd) {
    reportStart.addEventListener('change', function () {
      reportsForm.submit();
    });
    reportEnd.addEventListener('change', function () {
      reportsForm.submit();
    });
  }

  // ---------------------------------------------------------------------------
  // EmployeeDashboardPage Tabs & Live Search
  // ---------------------------------------------------------------------------
  var empTabBtns = document.querySelectorAll('[data-emp-tab]');
  var empSearchInput = document.getElementById('emp-order-search');
  var empOrdersGrid = document.getElementById('emp-orders-grid');
  var empOrdersEmpty = document.getElementById('emp-orders-empty');
  var empIronCountEl = document.getElementById('emp-iron-count');

  if (empTabBtns.length > 0 && empSearchInput) {
    var currentEmpTab = empSearchInput.getAttribute('data-active-tab') || 'ironing';

    var applyEmployeeFilters = function () {
      var q = (empSearchInput.value || '').trim().toLowerCase();
      var cards = document.querySelectorAll('[data-emp-order-card]');
      var visibleCount = 0;
      var ironMatchingCount = 0;

      cards.forEach(function (card) {
        var code = card.getAttribute('data-code') || '';
        var cust = card.getAttribute('data-customer') || '';
        var svc = card.getAttribute('data-service') || '';
        var isIronStage = card.getAttribute('data-iron-stage') === '1';

        var matchesSearch = !q || code.indexOf(q) !== -1 || cust.indexOf(q) !== -1 || svc.indexOf(q) !== -1;
        if (matchesSearch && isIronStage) {
          ironMatchingCount++;
        }

        var show = matchesSearch && (currentEmpTab === 'all' || isIronStage);
        card.classList.toggle('hidden', !show);
        if (show) visibleCount++;
      });

      if (empIronCountEl) empIronCountEl.textContent = String(ironMatchingCount);
      if (empOrdersGrid) empOrdersGrid.classList.toggle('hidden', visibleCount === 0);
      if (empOrdersEmpty) empOrdersEmpty.classList.toggle('hidden', visibleCount > 0);
    };

    empTabBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        currentEmpTab = btn.getAttribute('data-emp-tab') || 'ironing';
        empTabBtns.forEach(function (b) {
          var active = b.getAttribute('data-emp-tab') === currentEmpTab;
          b.classList.toggle('bg-[#1F2D4D]', active);
          b.classList.toggle('text-[#FFFFFF]', active);
          b.classList.toggle('text-[#46609A]', !active);
        });
        applyEmployeeFilters();
      });
    });

    empSearchInput.addEventListener('input', applyEmployeeFilters);
  }

  // ---------------------------------------------------------------------------
  // EmployeeOrderDetailPage Radio Card Highlighting
  // ---------------------------------------------------------------------------
  var ironRadiosContainer = document.getElementById('emp-iron-stage-radios');
  if (ironRadiosContainer) {
    var radioCards = ironRadiosContainer.querySelectorAll('[data-iron-radio-card]');
    radioCards.forEach(function (label) {
      var radio = label.querySelector('input[type="radio"]');
      if (radio) {
        radio.addEventListener('change', function () {
          radioCards.forEach(function (l) {
            var input = l.querySelector('input[type="radio"]');
            var checked = Boolean(input && input.checked);
            l.classList.toggle('border-[#472F26]', checked);
            l.classList.toggle('bg-[#FEF0B6]', checked);
            l.classList.toggle('border-[#E7DDC7]', !checked);
            l.classList.toggle('bg-[#FFFDF7]', !checked);
            l.classList.toggle('hover:bg-[#FAF5E4]', !checked);
          });
        });
      }
    });
  }
})();
