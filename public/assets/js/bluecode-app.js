/**
 * Blue Code BA — Core Frontend Engine (PWA, Splash, Sound Alerts, Cart, Analytics)
 */
(function () {
  'use strict';

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
  let swRegistration = null;
  let deferredInstallPrompt = null;

  // 1. Register Service Worker for PWA & Background Notifications
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
      try {
        swRegistration = await navigator.serviceWorker.register('/sw.js');
      } catch (e) {
        console.warn('SW registration skipped:', e);
      }
    });
  }

  // PWA Install Prompt
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    const btn = document.getElementById('btn-install-pwa');
    if (btn) btn.classList.remove('hidden');
  });

  window.installBlueCodePWA = async function () {
    if (!deferredInstallPrompt) {
      window.bcAlert('Instalación PWA', 'Podés instalar Blue Code BA desde el menú de tu navegador ("Agregar a pantalla de inicio").', 'info');
      return;
    }
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
  };

  // 2. 3-Second Brand Splash Screen
  window.addEventListener('DOMContentLoaded', () => {
    const splash = document.getElementById('bc-splash');
    if (splash) {
      const duration = parseInt(splash.dataset.duration || '3000', 10);
      setTimeout(() => {
        splash.classList.add('splash-hidden');
      }, duration);
    }

    // Track Page View
    trackEvent('page_view', window.location.pathname, 'page', document.title);
    renderCartBadge();
    startNotificationPoller();
  });

  // 3. BlueCodeBA Signature Sound (Crystalline 3-note Web Audio Chime)
  window.playBlueCodeChime = function () {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const notes = [523.25, 659.25, 783.99, 1046.50]; // C5 - E5 - G5 - C6
      const now = ctx.currentTime;
      notes.forEach((freq, idx) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, now + idx * 0.09);
        gain.gain.setValueAtTime(0.001, now + idx * 0.09);
        gain.gain.exponentialRampToValueAtTime(0.16, now + idx * 0.09 + 0.03);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.09 + 0.45);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now + idx * 0.09);
        osc.stop(now + idx * 0.09 + 0.48);
      });
    } catch (e) {}
  };

  // 4. Attractive Non-Browser Alert (SweetAlert2) + Sound + Optional OS Notification
  window.bcAlert = function (title, text, icon = 'info', playSound = true) {
    if (playSound) window.playBlueCodeChime();
    if (window.Swal) {
      return Swal.fire({
        title,
        text,
        icon,
        customClass: { popup: 'bc-swal' },
        confirmButtonColor: '#0099CC',
        confirmButtonText: 'Entendido'
      });
    }
  };

  window.requestNotificationPermission = async function () {
    if (!('Notification' in window)) return;
    const perm = await Notification.requestPermission();
    if (perm === 'granted') {
      window.bcAlert('Notificaciones Activadas', 'Recibirás alertas sonoras y visuales de Blue Code BA incluso en segundo plano.', 'success');
    }
  };

  function triggerSystemNotification(title, body, url = '/') {
    window.playBlueCodeChime();
    if ('Notification' in window && Notification.permission === 'granted') {
      if (swRegistration && swRegistration.active) {
        swRegistration.active.postMessage({
          type: 'SHOW_NOTIFICATION',
          payload: { title, body, url }
        });
      } else {
        new Notification(title, { body, icon: '/assets/img/icon-192.png' });
      }
    }
    if (window.Swal && document.visibilityState === 'visible') {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'info',
        title,
        text: body,
        showConfirmButton: false,
        timer: 6000,
        customClass: { popup: 'bc-swal' }
      });
    }
  }

  // Background Poller for Admin & Client Notifications
  let modalOpen = false;
  function startNotificationPoller() {
    const role = document.body.dataset.notifRole || 'client';
    const ticketRef = localStorage.getItem('bcba_last_ticket') || '';

    async function checkNow() {
      try {
        const currentTicket = localStorage.getItem('bcba_last_ticket') || ticketRef;
        const res = await fetch(`/api/notifications/poll?role=${encodeURIComponent(role)}&ref=${encodeURIComponent(currentTicket)}`);
        if (!res.ok) return;
        const data = await res.json();
        if (!data.notifications || data.notifications.length === 0) return;
        if (modalOpen) return;
        modalOpen = true;

        window.playBlueCodeChime();
        const ids = data.notifications.map((n) => n.id);
        const listHtml = data.notifications.map((n) =>
          `<div class="text-left p-2.5 rounded-lg bg-slate-900/80 border border-cyan-500/30 mb-2"><div class="font-semibold text-cyan-300 text-sm">${n.title}</div><div class="text-xs text-slate-300 mt-0.5">${n.body}</div></div>`
        ).join('');

        if ('Notification' in window && Notification.permission === 'granted' && swRegistration && swRegistration.active) {
          swRegistration.active.postMessage({
            type: 'SHOW_NOTIFICATION',
            payload: {
              title: data.notifications[0].title,
              body: data.notifications[0].body,
              url: role === 'admin' ? '/admin#tab-requests' : '/#desarrollos'
            }
          });
        }

        if (window.Swal) {
          Swal.fire({
            icon: 'info',
            title: role === 'admin' ? `Tienes ${data.notifications.length} aviso(s) nuevo(s)` : '¡Nueva respuesta de Blue Code BA!',
            html: `<div class="max-h-60 overflow-y-auto">${listHtml}</div>`,
            customClass: { popup: 'bc-swal' },
            allowOutsideClick: false,
            allowEscapeKey: false,
            confirmButtonColor: '#0099CC',
            confirmButtonText: role === 'admin' ? 'Aceptar y Ver' : 'Aceptar'
          }).then(async () => {
            await fetch('/api/notifications/ack', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ role, ids })
            });
            modalOpen = false;
            if (role === 'admin') {
              if (data.notifications.some((n) => n.category === 'order')) {
                location.hash = 'tab-orders';
                location.reload();
              } else if (data.notifications.some((n) => n.category === 'custom_request')) {
                location.hash = 'tab-requests';
                location.reload();
              }
            }
          });
        } else {
          modalOpen = false;
        }
      } catch (e) {
        modalOpen = false;
      }
    }

    checkNow();
    setInterval(checkNow, 8000);
  }

  window.inquireProductWhatsApp = async function (productName, loggedUserName = '') {
    let userName = (loggedUserName || '').trim();
    if (!userName && window.Swal) {
      const res = await Swal.fire({
        title: `Consultar por ${productName}`,
        input: 'text',
        inputLabel: 'Ingresá tu nombre para iniciar la consulta por WhatsApp',
        inputPlaceholder: 'Tu nombre',
        customClass: { popup: 'bc-swal' },
        showCancelButton: true,
        confirmButtonColor: '#0099CC',
        confirmButtonText: 'Ir a WhatsApp',
        cancelButtonText: 'Cancelar',
        inputValidator: (v) => (!v || !v.trim()) ? 'Ingresá tu nombre para continuar.' : null
      });
      if (!res.isConfirmed) return;
      userName = res.value.trim();
    }
    if (!userName) userName = 'Cliente';

    fetch('/api/product/inquire', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_name: productName, user_name: userName })
    }).catch(() => {});

    const text = `Hola, soy ${userName}, necesito información sobre el producto: ${productName}`;
    window.open(`https://wa.me/5491132009377?text=${encodeURIComponent(text)}`, '_blank', 'noopener');
  };

  window.openClientMessagesModal = async function () {
    const ticket = localStorage.getItem('bcba_last_ticket') || '';
    const res = await fetch(`/api/client/messages?ticket=${encodeURIComponent(ticket)}`);
    const data = await res.json();
    const reqs = data.requests || [];
    let html = '';
    if (reqs.length === 0) {
      html = '<p class="text-xs text-slate-400">Aún no hay solicitudes asociadas a tu sesión o navegador.</p>';
    } else {
      html = reqs.map((r) => {
        const msgs = (r.messages || []).map((m) =>
          `<div class="p-2 rounded-lg text-xs mt-1.5 ${m.sender_type === 'admin' ? 'bg-cyan-950/60 border border-cyan-500/30 text-cyan-100' : 'bg-slate-800 text-slate-200'}"><strong>${m.sender_name}:</strong> ${m.message}</div>`
        ).join('') || '<div class="text-[11px] text-slate-400 mt-1">En análisis — sin respuestas aún.</div>';
        return `<div class="text-left p-3 rounded-xl bg-slate-900/80 border border-slate-700 mb-3"><div class="flex justify-between text-xs"><strong class="text-cyan-300 font-mono">${r.ticket_code}</strong><span class="uppercase text-[10px] px-2 py-0.5 rounded bg-slate-800 text-amber-300">${r.status}</span></div><div class="text-xs text-slate-300 mt-1">${r.project_type}</div>${msgs}</div>`;
      }).join('');
    }
    if (window.Swal) {
      Swal.fire({
        title: 'Seguimiento de Mis Solicitudes',
        html: `<div class="max-h-72 overflow-y-auto">${html}</div>`,
        customClass: { popup: 'bc-swal' },
        confirmButtonColor: '#0099CC',
        confirmButtonText: 'Cerrar'
      });
    }
  };

  // 5. Analytics Click & View Tracker
  function trackEvent(eventType, pagePath, elementId, elementLabel) {
    const payload = JSON.stringify({
      event_type: eventType,
      page_path: pagePath,
      element_id: elementId,
      element_label: elementLabel
    });
    if (navigator.sendBeacon) {
      navigator.sendBeacon('/api/analytics/track', new Blob([payload], { type: 'application/json' }));
    } else {
      fetch('/api/analytics/track', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload }).catch(() => {});
    }
  }

  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-track]');
    if (el) {
      trackEvent('click', window.location.pathname, el.dataset.track, el.innerText.trim().slice(0, 80));
    }
  });

  // 6. Shopping Cart (LocalStorage + Checkout API)
  function getCart() {
    try { return JSON.parse(localStorage.getItem('bcba_cart') || '[]'); } catch { return []; }
  }
  function saveCart(cart) {
    localStorage.setItem('bcba_cart', JSON.stringify(cart));
    renderCartBadge();
    renderCartDrawer();
  }

  window.addToCart = function (product) {
    const cart = getCart();
    const existing = cart.find((i) => i.id === product.id);
    if (existing) existing.qty += 1;
    else cart.push({ ...product, qty: 1 });
    saveCart(cart);
    trackEvent('add_to_cart', window.location.pathname, 'product_' + product.id, product.name);
    window.bcAlert('Agregado al Carrito', `${product.name} se sumó a tu pedido.`, 'success');
  };

  window.removeFromCart = function (id) {
    saveCart(getCart().filter((i) => i.id !== id));
  };

  window.toggleCartDrawer = function () {
    const drawer = document.getElementById('cart-drawer');
    if (drawer) {
      drawer.classList.toggle('translate-x-full');
      renderCartDrawer();
    }
  };

  function renderCartBadge() {
    const badge = document.getElementById('cart-count');
    if (!badge) return;
    const total = getCart().reduce((s, i) => s + i.qty, 0);
    badge.textContent = total;
    badge.classList.toggle('hidden', total === 0);
  }

  function renderCartDrawer() {
    const container = document.getElementById('cart-items');
    const totalEl = document.getElementById('cart-total');
    if (!container || !totalEl) return;
    const cart = getCart();
    if (cart.length === 0) {
      container.innerHTML = '<p class="text-slate-400 text-sm text-center py-8">Tu carrito está vacío.</p>';
      totalEl.textContent = '$0 ARS';
      return;
    }
    let sum = 0;
    container.innerHTML = cart.map((item) => {
      const sub = item.price_ars * item.qty;
      sum += sub;
      return `
        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-900/70 border border-slate-700/60">
          <div>
            <div class="text-sm font-semibold text-white">${item.name}</div>
            <div class="text-xs text-cyan-400">$${Number(item.price_ars).toLocaleString('es-AR')} ARS × ${item.qty}</div>
          </div>
          <button onclick="removeFromCart(${item.id})" class="text-rose-400 hover:text-rose-300 text-xs font-semibold">Quitar</button>
        </div>`;
    }).join('');
    totalEl.textContent = `$${sum.toLocaleString('es-AR')} ARS`;
  }

  window.submitCheckout = async function (e) {
    e.preventDefault();
    const cart = getCart();
    if (cart.length === 0) {
      window.bcAlert('Carrito vacío', 'Agregá al menos un producto antes de continuar.', 'warning');
      return;
    }
    const form = e.target;
    const payload = {
      _csrf: csrfToken,
      customer_name: form.customer_name.value,
      customer_email: form.customer_email.value,
      customer_phone: form.customer_phone.value,
      payment_gateway: form.payment_gateway.value,
      items: cart.map((i) => ({ id: i.id, qty: i.qty }))
    };
    const res = await fetch('/api/checkout', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.ok) {
      localStorage.removeItem('bcba_cart');
      renderCartBadge();
      renderCartDrawer();
      window.toggleCartDrawer();
      window.bcAlert(
        'Pedido Generado: ' + data.order_code,
        data.payment_instructions,
        'success'
      );
    } else {
      window.bcAlert('Error en Checkout', data.error || 'Revisá los datos ingresados.', 'error');
    }
  };

  // 7. 15-Day Demo Modal & Download
  window.openDemoModal = function (product) {
    if (!window.Swal) return;
    Swal.fire({
      title: `Demo 15 Días — ${product.name}`,
      html: `
        <p class="text-xs text-slate-300 mb-3">Licencia Trial válida por <strong>15 días</strong> (${product.demo_type.toUpperCase()}).</p>
        <input id="demo-name" class="swal2-input" placeholder="Tu Nombre y Apellido" style="width:85%;font-size:14px;">
        <input id="demo-email" type="email" class="swal2-input" placeholder="Tu Email" style="width:85%;font-size:14px;">
        <input id="demo-company" class="swal2-input" placeholder="Empresa / Institución (opcional)" style="width:85%;font-size:14px;">
      `,
      customClass: { popup: 'bc-swal' },
      showCancelButton: true,
      confirmButtonText: product.demo_type === 'web' ? 'Acceder a Demo Web' : 'Generar Licencia y Descargar',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#0099CC',
      preConfirm: () => {
        const name = document.getElementById('demo-name').value.trim();
        const email = document.getElementById('demo-email').value.trim();
        const company = document.getElementById('demo-company').value.trim();
        if (!name || !email) {
          Swal.showValidationMessage('Ingresá tu nombre y email válido.');
          return false;
        }
        return { name, email, company };
      }
    }).then(async (result) => {
      if (!result.isConfirmed) return;
      const res = await fetch('/api/demo/request', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          _csrf: csrfToken,
          product_id: product.id,
          name: result.value.name,
          email: result.value.email,
          company: result.value.company
        })
      });
      const data = await res.json();
      if (data.ok) {
        window.playBlueCodeChime();
        Swal.fire({
          icon: 'success',
          title: '¡Licencia Trial 15 Días Activada!',
          html: `<p class="text-sm text-slate-300">Token: <code class="text-cyan-300">${data.token}</code><br>Válida hasta: <strong>${data.expires_at}</strong></p>`,
          customClass: { popup: 'bc-swal' },
          confirmButtonColor: '#0099CC',
          confirmButtonText: data.demo_type === 'web' ? 'Abrir Demo Web' : 'Descargar Ahora'
        }).then(() => {
          window.location.href = data.download_url;
        });
      } else {
        window.bcAlert('Aviso', data.error || 'No se pudo generar la demo.', 'error');
      }
    });
  };
})();
