const searchLabel = document.getElementById('searchLabel');
if (searchLabel) {
  const q = new URLSearchParams(window.location.search).get('search');
  if (q) searchLabel.textContent = 'Results for: ' + q;
}

const reviewRef = document.getElementById('reviewRef');
if (reviewRef && window.location.hash.startsWith('#section-')) {
  const section = decodeURIComponent(window.location.hash.slice(9));
  reviewRef.innerHTML = section;
}

async function api(method, url, data) {
  const opts = {
    method,
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    credentials: 'include'
  };
  if (data) opts.body = JSON.stringify(data);
  const res = await fetch(url, opts);
  let json;
  try { json = await res.json(); } catch { json = { error: 'Server error' }; }
  return { ok: res.ok, status: res.status, data: json };
}

function formData(form) {
  const fd = new FormData(form);
  const obj = {};
  fd.forEach((v, k) => { obj[k] = v; });
  return obj;
}

function showAlert(el, type, msg) {
  el.className = `alert alert-${type} fade show`;
  el.textContent = msg;
  el.classList.remove('d-none');
}

function hideAlert(el) { el.classList.add('d-none'); }

function btnLoading(btn, loading) {
  if (loading) {
    btn.dataset.orig = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Please wait…';
    btn.disabled = true;
  } else {
    btn.innerHTML = btn.dataset.orig || btn.innerHTML;
    btn.disabled = false;
  }
}

const loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('loginBtn');
    const alert = document.getElementById('formAlert');
    btnLoading(btn, true);
    hideAlert(alert);
    const { ok, data } = await api('POST', '/login', formData(loginForm));
    btnLoading(btn, false);
    if (ok) {
      window.location.href = data.redirect || '/';
    } else {
      showAlert(alert, 'danger', data.error || 'Login failed.');
    }
  });
}

const registerForm = document.getElementById('registerForm');
if (registerForm) {
  registerForm.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('registerBtn');
    const alert = document.getElementById('formAlert');
    btnLoading(btn, true);
    hideAlert(alert);
    const payload = formData(registerForm);
    const { ok, data } = await api('POST', '/register', payload);
    btnLoading(btn, false);
    if (ok) {
      window.location.href = data.redirect || '/login';
    } else {
      showAlert(alert, 'danger', data.error || 'Registration failed.');
    }
  });
}

const logoutBtn = document.getElementById('logoutBtn');
if (logoutBtn) {
  logoutBtn.addEventListener('click', async e => {
    e.preventDefault();
    const { data } = await api('POST', '/logout', {});
    window.location.href = data?.redirect || '/login';
  });
}

const forgotForm = document.getElementById('forgotForm');
if (forgotForm) {
  forgotForm.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('forgotBtn');
    const alert = document.getElementById('formAlert');
    btnLoading(btn, true);
    hideAlert(alert);
    const { ok, data } = await api('POST', '/auth/forgot-password', formData(forgotForm));
    btnLoading(btn, false);
    if (ok) {
      window.location.href = data.redirect || '/auth/verify-otp';
    } else {
      showAlert(alert, 'danger', data.error || 'Request failed.');
    }
  });
}

const otpForm = document.getElementById('otpForm');
if (otpForm) {
  otpForm.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('otpBtn');
    const alert = document.getElementById('formAlert');
    btnLoading(btn, true);
    hideAlert(alert);
    const { ok, data } = await api('POST', '/auth/verify-otp', formData(otpForm));
    btnLoading(btn, false);
    if (ok) {
      window.location.href = data.redirect || `/auth/reset-password?token=${data.token}`;
    } else {
      showAlert(alert, 'danger', data.error || 'Invalid code.');
    }
  });
}

const resetForm = document.getElementById('resetForm');
if (resetForm) {
  resetForm.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('resetBtn');
    const alert = document.getElementById('formAlert');
    btnLoading(btn, true);
    hideAlert(alert);
    const { ok, data } = await api('POST', '/auth/reset-password', formData(resetForm));
    btnLoading(btn, false);
    if (ok) {
      showAlert(alert, 'success', data.message || 'Password updated!');
      setTimeout(() => window.location.href = '/login', 1500);
    } else {
      showAlert(alert, 'danger', data.error || 'Reset failed.');
    }
  });
}

document.querySelectorAll('.add-to-cart').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const { ok, data } = await api('POST', '/cart/add', { product_id: id, quantity: 1 });
    if (ok) {
      const badge = document.querySelector('.navbar .badge');
      if (badge) {
        badge.textContent = data.cartCount;
        badge.classList.remove('d-none');
      } else {
        const cartLink = document.querySelector('a[href="/cart"]');
        if (cartLink) {
          const sp = document.createElement('span');
          sp.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary';
          sp.style.fontSize = '.6rem';
          sp.textContent = data.cartCount;
          cartLink.classList.add('position-relative');
          cartLink.appendChild(sp);
        }
      }
      btn.innerHTML = '<i class="bi bi-check-lg"></i>';
      btn.classList.replace('btn-primary', 'btn-success');
      setTimeout(() => {
        btn.innerHTML = '<i class="bi bi-cart-plus"></i>';
        btn.classList.replace('btn-success', 'btn-primary');
      }, 1500);
    }
  });
});

const addToCartQtyBtn = document.querySelector('.add-to-cart-qty');
if (addToCartQtyBtn) {
  addToCartQtyBtn.addEventListener('click', async () => {
    const id = addToCartQtyBtn.dataset.id;
    const qty = parseInt(document.getElementById('qty')?.value) || 1;
    const { ok, data } = await api('POST', '/cart/add', { product_id: id, quantity: qty });
    if (ok) {
      addToCartQtyBtn.innerHTML = '<i class="bi bi-check-lg me-2"></i>Added!';
      addToCartQtyBtn.classList.replace('btn-primary', 'btn-success');
      setTimeout(() => {
        addToCartQtyBtn.innerHTML = '<i class="bi bi-cart-plus me-2"></i>Add to Cart';
        addToCartQtyBtn.classList.replace('btn-success', 'btn-primary');
      }, 2000);
    }
  });
}

const qtyMinus = document.getElementById('qtyMinus');
const qtyPlus  = document.getElementById('qtyPlus');
const qtyInput = document.getElementById('qty');
if (qtyMinus && qtyPlus && qtyInput) {
  qtyMinus.addEventListener('click', () => { const v = parseInt(qtyInput.value); if (v > 1) qtyInput.value = v - 1; });
  qtyPlus.addEventListener('click', () => { const v = parseInt(qtyInput.value); const max = parseInt(qtyInput.max) || 99; if (v < max) qtyInput.value = v + 1; });
}

document.querySelectorAll('.cart-qty-plus').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const input = document.querySelector(`.cart-qty-input[data-id="${id}"]`);
    const newQty = parseInt(input.value) + 1;
    input.value = newQty;
    await api('POST', '/cart/update', { product_id: id, quantity: newQty });
    setTimeout(() => location.reload(), 300);
  });
});

document.querySelectorAll('.cart-qty-minus').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const input = document.querySelector(`.cart-qty-input[data-id="${id}"]`);
    const newQty = Math.max(1, parseInt(input.value) - 1);
    input.value = newQty;
    await api('POST', '/cart/update', { product_id: id, quantity: newQty });
    setTimeout(() => location.reload(), 300);
  });
});

document.querySelectorAll('.cart-remove').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    await api('POST', '/cart/remove', { product_id: id });
    document.getElementById(`cart-item-${id}`)?.remove();
    location.reload();
  });
});

const clearCartBtn = document.getElementById('clearCartBtn');
if (clearCartBtn) {
  clearCartBtn.addEventListener('click', async () => {
    await api('POST', '/cart/clear', {});
    location.reload();
  });
}

const applyCouponBtn = document.getElementById('applyCouponBtn');
if (applyCouponBtn) {
  applyCouponBtn.addEventListener('click', async () => {
    const code = document.getElementById('couponInput')?.value.trim();
    if (!code) return;
    const alert = document.getElementById('couponAlert');
    const { ok, data } = await api('POST', '/api/coupon/apply', { coupon_code: code });
    if (ok) {
      showAlert(alert, 'success', data.message || 'Coupon applied!');
      setTimeout(() => location.reload(), 1200);
    } else {
      showAlert(alert, 'danger', data.error || 'Invalid coupon.');
    }
  });
}

const checkoutForm = document.getElementById('checkoutForm');
if (checkoutForm) {
  checkoutForm.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('placeOrderBtn');
    const alert = document.getElementById('formAlert');
    btnLoading(btn, true);
    hideAlert(alert);
    const { ok, data } = await api('POST', '/checkout', formData(checkoutForm));
    btnLoading(btn, false);
    if (ok) {
      window.location.href = data.redirect || '/orders';
    } else {
      showAlert(alert, 'danger', data.error || 'Could not place order.');
    }
  });
}

const cancelBtn = document.getElementById('cancelOrderBtn');
if (cancelBtn) {
  cancelBtn.addEventListener('click', async () => {
    if (!confirm('Cancel this order?')) return;
    const id = cancelBtn.dataset.id;
    const alert = document.getElementById('orderActionAlert');
    const { ok, data } = await api('POST', `/orders/${id}/cancel`, {});
    if (ok) {
      showAlert(alert, 'success', data.message || 'Cancelled.');
      setTimeout(() => location.reload(), 1200);
    } else {
      showAlert(alert, 'danger', data.error || 'Could not cancel.');
    }
  });
}

const refundBtn = document.getElementById('refundBtn');
if (refundBtn) {
  refundBtn.addEventListener('click', async () => {
    if (!confirm('Request a refund for this order?')) return;
    const id = refundBtn.dataset.id;
    const alert = document.getElementById('orderActionAlert');
    const { ok, data } = await api('POST', `/orders/${id}/refund`, {});
    if (ok) {
      showAlert(alert, 'success', data.message || 'Refund requested.');
      setTimeout(() => location.reload(), 1200);
    } else {
      showAlert(alert, 'danger', data.error || 'Could not request refund.');
    }
  });
}

const contactForm = document.getElementById('contactForm');
if (contactForm) {
  contactForm.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('formAlert');
    const payload = formData(contactForm);
    if (payload.message && /<script/i.test(payload.message)) {
      showAlert(alert, 'danger', 'Your message contains disallowed content. Please revise it.');
      return;
    }
    const { ok, data } = await api('POST', '/contact', payload);
    if (ok) {
      showAlert(alert, 'success', "Message sent! We'll get back to you soon.");
      contactForm.reset();
    } else {
      showAlert(alert, 'danger', data.error || 'Failed to send message.');
    }
  });
}

const reviewForm = document.getElementById('reviewForm');
if (reviewForm) {
  reviewForm.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('reviewAlert');
    const pid = reviewForm.dataset.product;
    const payload = { ...formData(reviewForm), product_id: pid };
    const { ok, data } = await api('POST', '/reviews', payload);
    if (ok) {
      showAlert(alert, 'success', 'Review posted!');
      reviewForm.reset();
      setTimeout(() => location.reload(), 1500);
    } else {
      showAlert(alert, 'danger', data.error || 'Failed to post review.');
    }
  });
}

document.querySelectorAll('.report-image').forEach(btn => {
  btn.addEventListener('click', async () => {
    const url = btn.dataset.url;
    await api('POST', '/api/report-image', { url });
    btn.innerHTML = '<i class="bi bi-check-lg"></i>';
    btn.disabled = true;
  });
});

const profileForm = document.getElementById('profileForm');
if (profileForm) {
  profileForm.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('profileAlert');
    const { ok, data } = await api('POST', '/profile/update', formData(profileForm));
    if (ok) {
      showAlert(alert, 'success', data.message || 'Profile updated.');
    } else {
      showAlert(alert, 'danger', data.error || 'Update failed.');
    }
  });
}

const avatarInput = document.getElementById('avatarInput');
if (avatarInput) {
  avatarInput.addEventListener('change', async () => {
    const file = avatarInput.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('avatar', file);
    const res = await fetch('/profile/avatar', { method: 'POST', body: fd, credentials: 'include' });
    const data = await res.json();
    if (res.ok) {
      location.reload();
    } else {
      const alert = document.getElementById('profileAlert');
      if (alert) showAlert(alert, 'danger', data.error || 'Upload failed.');
    }
  });
}

const emailForm = document.getElementById('emailForm');
if (emailForm) {
  emailForm.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('emailAlert');
    const { ok, data } = await api('POST', '/profile/email', formData(emailForm));
    if (ok) {
      showAlert(alert, 'success', data.message || 'Email updated.');
    } else {
      showAlert(alert, 'danger', data.error || 'Update failed.');
    }
  });
}

const passwordForm = document.getElementById('passwordForm');
if (passwordForm) {
  passwordForm.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('passwordAlert');
    const { ok, data } = await api('POST', '/profile/password', formData(passwordForm));
    if (ok) {
      showAlert(alert, 'success', data.message || 'Password changed.');
      passwordForm.reset();
    } else {
      showAlert(alert, 'danger', data.error || 'Failed to change password.');
    }
  });
}

const statusForm = document.getElementById('statusForm');
if (statusForm) {
  statusForm.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('orderAlert');
    const id = statusForm.dataset.id;
    const { ok, data } = await api('POST', `/admin/orders/${id}/status`, formData(statusForm));
    if (ok) {
      showAlert(alert, 'success', data.message || 'Status updated.');
      if (data.reload) setTimeout(() => location.reload(), 1000);
    } else {
      showAlert(alert, 'danger', data.error || 'Update failed.');
    }
  });
}

document.querySelectorAll('.ticket-respond-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const response = document.querySelector(`.ticket-response[data-id="${id}"]`)?.value;
    const status = document.querySelector(`.ticket-status[data-id="${id}"]`)?.value;
    const { ok, data } = await api('POST', `/admin/tickets/${id}/respond`, { response, status });
    if (ok) {
      location.reload();
    }
  });
});
