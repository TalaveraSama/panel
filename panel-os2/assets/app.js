/* ============================================================
   PANEL-OS 2 — SPA (vanilla JS, sin dependencias)
   ============================================================ */

'use strict';

let CSRF = '';
let ME = null;
let pollTimer = null;
let state = { page: 1, limit: 15, q: '' };

/* ---------------- helpers ---------------- */

const $ = s => document.querySelector(s);

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, m => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
  }[m]));
}

async function api(action, data = null, params = '') {
  const opts = {
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': CSRF }
  };
  if (data) {
    opts.method = 'POST';
    opts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
    const body = new URLSearchParams(data);
    body.append('csrf', CSRF);
    opts.body = body.toString();
  }
  const r = await fetch(`api.php?a=${action}${params}`, opts);
  const j = await r.json().catch(() => ({ error: 'Respuesta inválida' }));
  if (r.status === 401 && action !== 'login' && action !== 'me') {
    showLogin();
    throw new Error('sesión');
  }
  return j;
}

function toast(msg, ok = true) {
  const t = $('#toast');
  t.textContent = msg;
  t.className = 'toast ' + (ok ? 'ok' : 'err');
  clearTimeout(t._h);
  t._h = setTimeout(() => t.classList.add('hidden'), 3500);
}

function stopPolling() {
  if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
}

/* ---------------- modal genérico ---------------- */

function openModal(title, bodyHtml, onOk) {
  $('#modalTitle').textContent = title;
  $('#modalBody').innerHTML = bodyHtml;
  $('#modal').classList.remove('hidden');
  $('#modalOk').onclick = onOk;
  const first = $('#modalBody input');
  if (first) setTimeout(() => first.focus(), 50);
}

function closeModal() { $('#modal').classList.add('hidden'); }
window.closeModal = closeModal;

/* ---------------- login / arranque ---------------- */

function showLogin() {
  stopPolling();
  $('#view-app').classList.add('hidden');
  $('#view-login').classList.remove('hidden');
}

function showApp() {
  $('#view-login').classList.add('hidden');
  $('#view-app').classList.remove('hidden');

  $('#whoName').textContent = ME.username;
  $('#whoRole').textContent = ME.role;
  $('#whoCredits').textContent = ME.credits;

  document.querySelectorAll('.admin-only').forEach(el => {
    el.style.display = ME.role === 'admin' ? '' : 'none';
  });

  nav('dashboard');
}

async function boot() {
  const r = await api('me');
  if (r.ok) {
    ME = r.me;
    CSRF = r.csrf;
    showApp();
  } else {
    showLogin();
  }
}

$('#loginForm').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = $('#loginBtn');
  btn.disabled = true;

  const r = await api('login', {
    username: $('#loginUser').value.trim(),
    password: $('#loginPass').value
  });

  btn.disabled = false;

  if (r.ok) {
    CSRF = r.csrf;
    const me = await api('me');
    ME = me.me; CSRF = me.csrf;
    $('#loginError').classList.add('hidden');
    showApp();
  } else {
    const el = $('#loginError');
    el.textContent = r.error || 'Error de login';
    el.classList.remove('hidden');
  }
});

$('#logoutBtn').addEventListener('click', async e => {
  e.preventDefault();
  await api('logout', {});
  ME = null; CSRF = '';
  showLogin();
});

/* ---------------- navegación ---------------- */

document.querySelectorAll('#nav a').forEach(a => {
  a.addEventListener('click', () => nav(a.dataset.page));
});

function nav(page) {
  stopPolling();
  document.querySelectorAll('#nav a').forEach(a =>
    a.classList.toggle('active', a.dataset.page === page));

  const pages = {
    dashboard: pageDashboard,
    accounts: pageAccounts,
    online: pageOnline,
    readers: pageReaders,
    log: pageLog,
    operators: pageOperators
  };
  (pages[page] || pageDashboard)();
}

function updateOscamBadge(alive, version) {
  const b = $('#oscamBadge');
  b.innerHTML = `OSCam: <b class="${alive ? 'ok' : 'down'}">${alive ? 'ONLINE' : 'OFFLINE'}</b>` +
    (alive && version ? `<div style="font-size:.7rem">${esc(version)}</div>` : '');
}

/* ================= DASHBOARD ================= */

async function pageDashboard() {
  $('#page').innerHTML = `
    <h2 class="page-title">📊 Dashboard</h2>
    <div class="cards">
      <div class="card blue"><div class="num" id="dTotal">-</div><div class="lbl">Cuentas</div></div>
      <div class="card green"><div class="num" id="dActive">-</div><div class="lbl">Activas</div></div>
      <div class="card red"><div class="num" id="dExpired">-</div><div class="lbl">Expiradas</div></div>
      <div class="card blue"><div class="num" id="dOnline">-</div><div class="lbl">Online ahora</div></div>
      <div class="card yellow"><div class="num" id="dCredits">-</div><div class="lbl">Créditos</div></div>
    </div>
    <div id="dAlert"></div>
    ${ME.role === 'admin' ? `
    <div class="toolbar">
      <button class="btn primary" id="btnPublish">🔄 Publicar cuentas → OSCam</button>
      <button class="btn" id="btnImport">⬇ Importar oscam.user</button>
    </div>` : ''}
  `;

  if (ME.role === 'admin') {
    $('#btnPublish').onclick = async () => {
      const r = await api('publish', {});
      toast(r.msg || r.error, !!r.ok);
    };
    $('#btnImport').onclick = async () => {
      const r = await api('import', {});
      toast(r.msg || r.error, !!r.ok);
      refresh();
    };
  }

  async function refresh() {
    const d = await api('dashboard');
    if (!d.ok) return;
    $('#dTotal').textContent = d.total;
    $('#dActive').textContent = d.active;
    $('#dExpired').textContent = d.expired;
    $('#dOnline').textContent = d.online;
    $('#dCredits').textContent = d.credits;
    $('#whoCredits').textContent = d.credits;
    updateOscamBadge(d.oscam_alive, d.oscam_version);
    $('#dAlert').innerHTML = d.oscam_alive ? '' :
      `<div class="alert">⚠️ Sin conexión con la API de OSCam — revisa config.local.php y el httpallowed del servidor OSCam.</div>`;
  }

  refresh();
  pollTimer = setInterval(refresh, 15000);
}

/* ================= CUENTAS ================= */

async function pageAccounts() {
  $('#page').innerHTML = `
    <h2 class="page-title">👤 Cuentas OSCam</h2>
    <div class="toolbar">
      <input id="q" placeholder="🔎 Buscar usuario..." value="${esc(state.q)}">
      <select id="limit">
        ${[15, 30, 50, 100].map(n => `<option ${n === state.limit ? 'selected' : ''}>${n}</option>`).join('')}
      </select>
      <button class="btn green" id="btnNew">+ Nueva cuenta</button>
    </div>
    <table class="grid">
      <thead><tr>
        <th>ID</th><th>Usuario</th><th>Expira</th><th>Max</th>
        ${ME.role === 'admin' ? '<th>Owner</th>' : ''}
        <th>Estado</th><th>Online</th><th style="width:220px">Acciones</th>
      </tr></thead>
      <tbody id="rows"></tbody>
    </table>
    <div class="pager" id="pager"></div>
  `;

  $('#q').addEventListener('input', () => { state.q = $('#q').value; state.page = 1; load(); });
  $('#limit').addEventListener('change', () => { state.limit = +$('#limit').value; state.page = 1; load(); });
  $('#btnNew').onclick = createAccount;

  async function load() {
    const [res, st] = await Promise.all([
      api('accounts', null, `&page=${state.page}&limit=${state.limit}&q=${encodeURIComponent(state.q)}`),
      api('oscam_status')
    ]);

    if (!res.ok) return;
    updateOscamBadge(st.alive, st.version);

    const onlineMap = {};
    (st.clients || []).forEach(c => onlineMap[c.name] = c);

    const tb = $('#rows');
    if (!res.rows.length) {
      tb.innerHTML = `<tr><td colspan="9"><div class="empty">Sin cuentas</div></td></tr>`;
    } else {
      tb.innerHTML = res.rows.map(r => {
        const on = onlineMap[r.username];
        const expired = r.expire_at && new Date(r.expire_at) < new Date();
        return `<tr>
          <td>${r.id}</td>
          <td><b>${esc(r.username)}</b></td>
          <td>${esc(r.expire_at || '-')} ${expired ? '<span class="badge warn">EXP</span>' : ''}</td>
          <td>${r.max_connections}</td>
          ${ME.role === 'admin' ? `<td>${esc(r.owner || '-')}</td>` : ''}
          <td>${+r.enabled ? '<span class="badge on">Activa</span>' : '<span class="badge off">Bloqueada</span>'}</td>
          <td>${on
            ? `<span class="badge on">🟢</span> <small>${esc(on.ip)} · ${esc(on.channel)}</small>`
            : '<span class="badge off">—</span>'}</td>
          <td>
            <button class="btn sm yellow" onclick="renewAccount(${r.id})" title="Renovar">📅</button>
            <button class="btn sm" onclick="editAccount(${r.id},'${encodeURIComponent(r.username)}',${r.max_connections})" title="Editar">✏</button>
            <button class="btn sm ${+r.enabled ? 'red' : 'green'}" onclick="toggleAccount(${r.id})" title="${+r.enabled ? 'Bloquear' : 'Activar'}">⛔</button>
            ${on ? `<button class="btn sm" onclick="killAccount('${encodeURIComponent(r.username)}')" title="Desconectar">🔌</button>` : ''}
            <button class="btn sm red" onclick="deleteAccount(${r.id},'${encodeURIComponent(r.username)}')" title="Eliminar">🗑</button>
          </td>
        </tr>`;
      }).join('');
    }

    const pages = Math.max(1, Math.ceil(res.total / state.limit));
    $('#pager').innerHTML = Array.from({ length: pages }, (_, i) =>
      `<button class="${i + 1 === state.page ? 'cur' : ''}" onclick="goPage(${i + 1})">${i + 1}</button>`
    ).join('');
  }

  window.goPage = p => { state.page = p; load(); };
  window._reloadAccounts = load;

  load();
  pollTimer = setInterval(load, 12000);
}

function createAccount() {
  openModal('Nueva cuenta OSCam', `
    <label>Usuario</label><input id="mUser" maxlength="64" placeholder="cliente01">
    <label>Password</label><input id="mPass" maxlength="64" placeholder="clave123">
    <label>Días</label><input id="mDays" type="number" value="30" min="1">
    <label>Conexiones máximas</label><input id="mMax" type="number" value="1" min="1">
  `, async () => {
    const r = await api('account_create', {
      username: $('#mUser').value.trim(),
      password: $('#mPass').value.trim(),
      days: $('#mDays').value,
      max_connections: $('#mMax').value
    });
    if (r.ok) { closeModal(); toast('Cuenta creada — ' + (r.publish || '')); window._reloadAccounts(); }
    else toast(r.error, false);
  });
}

window.editAccount = (id, userEnc, maxc) => {
  openModal('Editar cuenta', `
    <label>Usuario</label><input id="mUser" maxlength="64" value="${esc(decodeURIComponent(userEnc))}">
    <label>Nuevo password (vacío = no cambiar)</label><input id="mPass" maxlength="64">
    <label>Renovar días (0 = no cambiar)</label><input id="mDays" type="number" value="0" min="0">
    <label>Conexiones máximas</label><input id="mMax" type="number" value="${maxc}" min="1">
  `, async () => {
    const r = await api('account_update', {
      id, username: $('#mUser').value.trim(),
      password: $('#mPass').value.trim(),
      days: $('#mDays').value,
      max_connections: $('#mMax').value
    });
    if (r.ok) { closeModal(); toast('Cuenta actualizada — ' + (r.publish || '')); window._reloadAccounts(); }
    else toast(r.error, false);
  });
};

window.renewAccount = id => {
  openModal('Renovar cuenta', `
    <label>Días a añadir</label><input id="mDays" type="number" value="30" min="1">
    ${ME.role !== 'admin' ? '<p style="font-size:.8rem;color:var(--muted);margin-top:.5rem">Coste: 1 crédito</p>' : ''}
  `, async () => {
    const r = await api('account_renew', { id, days: $('#mDays').value });
    if (r.ok) { closeModal(); toast('Renovada — ' + (r.publish || '')); window._reloadAccounts(); }
    else toast(r.error, false);
  });
};

window.toggleAccount = async id => {
  const r = await api('account_toggle', { id });
  if (r.ok) { toast('Estado cambiado — ' + (r.publish || '')); window._reloadAccounts(); }
  else toast(r.error, false);
};

window.deleteAccount = async (id, userEnc) => {
  if (!confirm(`¿Eliminar la cuenta "${decodeURIComponent(userEnc)}"?`)) return;
  const r = await api('account_delete', { id });
  if (r.ok) { toast('Cuenta eliminada — ' + (r.publish || '')); window._reloadAccounts(); }
  else toast(r.error, false);
};

window.killAccount = async userEnc => {
  const user = decodeURIComponent(userEnc);
  if (!confirm(`¿Desconectar a "${user}"?`)) return;
  const r = await api('kill', { user });
  toast(r.msg || r.error, !!r.ok);
  if (window._reloadAccounts) window._reloadAccounts();
};

/* ================= ONLINE ================= */

async function pageOnline() {
  $('#page').innerHTML = `
    <h2 class="page-title">🟢 Clientes Online <small>(en vivo desde la API OSCam)</small></h2>
    <table class="grid">
      <thead><tr>
        <th>Usuario</th><th>IP</th><th>Protocolo</th><th>Online</th><th>Idle</th><th>Canal</th><th></th>
      </tr></thead>
      <tbody id="rows"></tbody>
    </table>
  `;

  async function load() {
    const st = await api('oscam_status');
    updateOscamBadge(st.alive, st.version);

    const tb = $('#rows');
    if (!st.alive) {
      tb.innerHTML = `<tr><td colspan="7"><div class="empty">Sin conexión con OSCam (${esc(st.error || '')})</div></td></tr>`;
      return;
    }
    if (!st.clients.length) {
      tb.innerHTML = `<tr><td colspan="7"><div class="empty">Sin clientes conectados</div></td></tr>`;
      return;
    }

    tb.innerHTML = st.clients.map(c => `<tr>
      <td><b>${esc(c.name)}</b></td>
      <td>${esc(c.ip)}</td>
      <td><span class="badge info">${esc(c.protocol)}</span></td>
      <td>${esc(c.online)}</td>
      <td>${esc(c.idle)}</td>
      <td>${esc(c.channel)}</td>
      <td><button class="btn sm red" onclick="killAccount('${encodeURIComponent(c.name)}')">🔌 Kill</button></td>
    </tr>`).join('');
  }

  load();
  pollTimer = setInterval(load, 5000);
}

/* ================= READERS (admin) ================= */

async function pageReaders() {
  $('#page').innerHTML = `
    <h2 class="page-title">📡 Readers / Proxies <small>(estado desde la API OSCam)</small></h2>
    <table class="grid">
      <thead><tr>
        <th>Label</th><th>Tipo</th><th>Protocolo</th><th>Estado</th><th>Online</th><th>Idle</th><th></th>
      </tr></thead>
      <tbody id="rows"></tbody>
    </table>
  `;

  async function load() {
    const st = await api('oscam_status');
    updateOscamBadge(st.alive, st.version);

    const tb = $('#rows');
    if (!st.alive) {
      tb.innerHTML = `<tr><td colspan="7"><div class="empty">Sin conexión con OSCam</div></td></tr>`;
      return;
    }
    if (!st.readers.length) {
      tb.innerHTML = `<tr><td colspan="7"><div class="empty">Sin readers definidos</div></td></tr>`;
      return;
    }

    tb.innerHTML = st.readers.map(r => {
      const okState = /CONNECTED|CARDOK|OK/i.test(r.state);
      return `<tr>
        <td><b>${esc(r.name)}</b></td>
        <td><span class="badge info">${esc(r.type)}</span></td>
        <td>${esc(r.protocol)}</td>
        <td><span class="badge ${okState ? 'on' : 'warn'}">${esc(r.state)}</span></td>
        <td>${esc(r.online)}</td>
        <td>${esc(r.idle)}</td>
        <td><button class="btn sm yellow" onclick="restartReader('${encodeURIComponent(r.name)}')">♻ Restart</button></td>
      </tr>`;
    }).join('');
  }

  window.restartReader = async labelEnc => {
    const label = decodeURIComponent(labelEnc);
    if (!confirm(`¿Reiniciar el reader "${label}"?`)) return;
    const r = await api('restart_reader', { label });
    toast(r.ok ? 'Reader reiniciado' : 'Error al reiniciar', !!r.ok);
  };

  load();
  pollTimer = setInterval(load, 8000);
}

/* ================= LOG (admin) ================= */

async function pageLog() {
  $('#page').innerHTML = `
    <h2 class="page-title">📜 Log de OSCam <small>(part=status&appendlog=1)</small></h2>
    <div class="toolbar">
      <label style="font-size:.85rem;color:var(--muted)">
        <input type="checkbox" id="autoScroll" checked> auto-scroll
      </label>
    </div>
    <div class="logbox" id="logbox">Cargando…</div>
  `;

  async function load() {
    const r = await api('log');
    const box = $('#logbox');
    if (!box) return;
    if (!r.ok || !r.lines || !r.lines.length) {
      box.textContent = 'Sin datos de log (¿http_status_log=1 en oscam.conf? ¿build con log en API?)';
      return;
    }
    box.textContent = r.lines.join('\n');
    if ($('#autoScroll')?.checked) box.scrollTop = box.scrollHeight;
  }

  load();
  pollTimer = setInterval(load, 6000);
}

/* ================= OPERADORES (admin) ================= */

async function pageOperators() {
  $('#page').innerHTML = `
    <h2 class="page-title">🛠 Operadores <small>(admins y resellers)</small></h2>
    <div class="toolbar">
      <button class="btn green" id="btnNewOp">+ Nuevo operador</button>
    </div>
    <table class="grid">
      <thead><tr>
        <th>ID</th><th>Usuario</th><th>Rol</th><th>Créditos</th><th>Cuentas</th><th style="width:220px">Acciones</th>
      </tr></thead>
      <tbody id="rows"></tbody>
    </table>
  `;

  $('#btnNewOp').onclick = () => {
    openModal('Nuevo operador', `
      <label>Usuario</label><input id="mUser" maxlength="50">
      <label>Password (mín. 6)</label><input id="mPass" maxlength="72">
      <label>Rol</label>
      <select id="mRole"><option value="reseller">Reseller</option><option value="admin">Admin</option></select>
      <label>Créditos</label><input id="mCred" type="number" value="10" min="0">
    `, async () => {
      const r = await api('operator_create', {
        username: $('#mUser').value.trim(),
        password: $('#mPass').value,
        role: $('#mRole').value,
        credits: $('#mCred').value
      });
      if (r.ok) { closeModal(); toast('Operador creado'); load(); }
      else toast(r.error, false);
    });
  };

  async function load() {
    const res = await api('operators');
    if (!res.ok) return;

    $('#rows').innerHTML = res.rows.map(o => `<tr>
      <td>${o.id}</td>
      <td><b>${esc(o.username)}</b></td>
      <td><span class="badge ${o.role === 'admin' ? 'info' : 'warn'}">${esc(o.role)}</span></td>
      <td>${o.credits}</td>
      <td>${o.accounts}</td>
      <td>
        <button class="btn sm yellow" onclick="opCredits(${o.id})" title="Créditos">💰</button>
        <button class="btn sm" onclick="opEdit(${o.id},'${encodeURIComponent(o.username)}',${o.credits})" title="Editar">✏</button>
        <button class="btn sm red" onclick="opDelete(${o.id},'${encodeURIComponent(o.username)}')" title="Eliminar">🗑</button>
      </td>
    </tr>`).join('');
  }

  window.opEdit = (id, userEnc, credits) => {
    openModal('Editar operador', `
      <label>Usuario</label><input id="mUser" value="${esc(decodeURIComponent(userEnc))}" maxlength="50">
      <label>Créditos</label><input id="mCred" type="number" value="${credits}" min="0">
      <label>Nuevo password (vacío = no cambiar)</label><input id="mPass" maxlength="72">
    `, async () => {
      const r = await api('operator_update', {
        id, username: $('#mUser').value.trim(),
        credits: $('#mCred').value,
        password: $('#mPass').value
      });
      if (r.ok) { closeModal(); toast('Operador actualizado'); load(); }
      else toast(r.error, false);
    });
  };

  window.opCredits = id => {
    openModal('Añadir créditos', `
      <label>Créditos (+ añade, − resta)</label><input id="mCred" type="number" value="10">
    `, async () => {
      const r = await api('operator_credits', { id, credits: $('#mCred').value });
      if (r.ok) { closeModal(); toast('Créditos actualizados'); load(); }
      else toast(r.error, false);
    });
  };

  window.opDelete = async (id, userEnc) => {
    if (!confirm(`¿Eliminar al operador "${decodeURIComponent(userEnc)}" y TODAS sus cuentas?`)) return;
    const r = await api('operator_delete', { id });
    if (r.ok) { toast(`Eliminado (${r.deleted_accounts} cuentas)`); load(); }
    else toast(r.error, false);
  };

  load();
}

/* ---------------- init ---------------- */
boot();
