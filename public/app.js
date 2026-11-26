// Rutas relativas a index.html: funcionan tanto con public/ como raíz web (producción)
// como en http://localhost/easyAlbaran/public/ (XAMPP).
const API = 'api/';

const $ = (id) => document.getElementById(id);

const loginView = $('loginView');
const appView = $('appView');
const loginForm = $('loginForm');
const loginMessage = $('loginMessage');
const appMessage = $('appMessage');
const linesBody = $('linesBody');
const albaransList = $('albaransList');

const state = {
  editingId: null,
  editingNumber: null,
  emailEnabled: false,
  emailReplyTo: null,
  company: {},
  albarans: [],
  clients: [],
  products: [],
};

// ---------- Utilidades ----------

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

const num = (value) => Number(value || 0);
const round2 = (value) => Math.round(value * 100) / 100;
const fmt = (value, decimals = 2) => num(value).toLocaleString('es-ES', {
  minimumFractionDigits: decimals,
  maximumFractionDigits: decimals,
});
const fmtBultos = (value) => fmt(value, Number.isInteger(num(value)) ? 0 : 2);
const fmtDate = (iso) => (iso ? iso.split('-').reverse().join('/') : '');
const fmtDateTime = (value) => {
  const [date, time = ''] = String(value ?? '').split(' ');
  return time ? `${fmtDate(date)} a las ${time.slice(0, 5)}` : fmtDate(date);
};
const todayIso = () => {
  const now = new Date();
  return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
};
const sameText = (a, b) => String(a ?? '').trim().toLowerCase() === String(b ?? '').trim().toLowerCase();

const showMessage = (el, text, type = 'ok') => {
  el.className = `text-sm mt-3 ${type === 'ok' ? 'text-green-700' : 'text-red-700'}`;
  el.textContent = text;
};

// ---------- Avisos (toasts) ----------

const TOAST_STYLES = {
  error: { box: 'bg-red-50 border-red-300 text-red-800', icon: '⛔', title: 'Revisa estos datos' },
  warning: { box: 'bg-amber-50 border-amber-300 text-amber-900', icon: '⚠️', title: 'Atención' },
  success: { box: 'bg-green-50 border-green-300 text-green-800', icon: '✅', title: '' },
  info: { box: 'bg-slate-50 border-slate-300 text-slate-800', icon: 'ℹ️', title: '' },
};

/**
 * Muestra un aviso flotante. Errores y advertencias se quedan hasta cerrarlos;
 * éxito e información desaparecen solos. Un aviso con la misma `key` sustituye al anterior.
 */
const notify = (type, message, { title, items = [], key, timeout } = {}) => {
  const style = TOAST_STYLES[type] ?? TOAST_STYLES.info;
  const container = $('toastContainer');

  if (key) dismissToast(key);

  const toast = document.createElement('div');
  toast.className = `toast border rounded-lg shadow-lg p-3 text-sm flex gap-2 transition-opacity duration-300 ${style.box}`;
  toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
  if (key) toast.dataset.key = key;

  const heading = title ?? style.title;
  toast.innerHTML = `
    <span aria-hidden="true">${style.icon}</span>
    <div class="flex-1 min-w-0">
      ${heading ? `<div class="font-semibold">${esc(heading)}</div>` : ''}
      ${message ? `<div>${esc(message)}</div>` : ''}
      ${items.length ? `<ul class="list-disc ml-4 mt-1 space-y-0.5">${items.map((item) => `<li>${esc(item)}</li>`).join('')}</ul>` : ''}
    </div>
    <button type="button" class="toast-close leading-none text-lg opacity-60 hover:opacity-100" aria-label="Cerrar">×</button>
  `;

  const close = () => {
    toast.classList.add('opacity-0');
    setTimeout(() => toast.remove(), 300);
  };
  toast.querySelector('.toast-close').addEventListener('click', close);
  container.appendChild(toast);

  const delay = timeout ?? (type === 'success' || type === 'info' ? 4000 : 0);
  if (delay) setTimeout(close, delay);
};

const dismissToast = (key) => {
  document.querySelectorAll(`#toastContainer .toast[data-key="${key}"]`).forEach((toast) => toast.remove());
};

const INVALID_CLASSES = ['border-red-500', 'ring-1', 'ring-red-500', 'bg-red-50'];

const markInvalid = (el) => {
  el.classList.add(...INVALID_CLASSES);
  el.addEventListener('input', () => el.classList.remove(...INVALID_CLASSES), { once: true });
};

const clearInvalid = () => {
  document.querySelectorAll('.ring-red-500').forEach((el) => el.classList.remove(...INVALID_CLASSES));
};

const apiFetch = async (path, options = {}) => {
  const response = await fetch(API + path, {
    credentials: 'same-origin',
    ...options,
    headers: options.body ? { 'Content-Type': 'application/json' } : undefined,
  });

  let data;
  try {
    data = await response.json();
  } catch (_) {
    throw new Error(`Respuesta inesperada del servidor (${response.status})`);
  }

  if (response.status === 401 && path !== 'authenticate.php') {
    showLogin();
  }
  if (!response.ok || !data.success) {
    throw new Error(data.message || 'Error de servidor');
  }

  return data;
};

const apiPost = (path, body) => apiFetch(path, { method: 'POST', body: JSON.stringify(body) });

// ---------- Sesión y navegación ----------

const showLogin = () => {
  appView.classList.add('hidden');
  loginView.classList.remove('hidden');
};

const showApp = async () => {
  loginView.classList.add('hidden');
  appView.classList.remove('hidden');
  await Promise.all([loadClients(), loadProducts(), loadAlbarans()]);
};

const switchTab = (tab) => {
  dismissToast('albaran-validation');
  dismissToast('albaran-warnings');
  document.querySelectorAll('.tab-panel').forEach((panel) => {
    panel.classList.toggle('hidden', panel.id !== `tab-${tab}`);
  });
  document.querySelectorAll('.tab-btn').forEach((btn) => {
    const active = btn.dataset.tab === tab;
    btn.classList.toggle('bg-green-600', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('bg-slate-100', !active);
  });
};

document.querySelectorAll('.tab-btn').forEach((btn) => {
  btn.addEventListener('click', () => switchTab(btn.dataset.tab));
});

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  try {
    await apiPost('authenticate.php', {
      username: $('username').value,
      password: $('password').value,
    });
    loginMessage.textContent = '';
    $('password').value = '';
    await showApp();
  } catch (error) {
    showMessage(loginMessage, error.message, 'error');
  }
});

$('logoutBtn').addEventListener('click', async () => {
  await fetch(API + 'logout.php', { method: 'POST', credentials: 'same-origin' });
  location.reload();
});

// ---------- Líneas del albarán ----------

const findProduct = (name) => state.products.find((p) => sameText(p.name, name));

const updateLineCalc = (tr) => {
  const tara = num(tr.querySelector('.tara').value);
  const peso = num(tr.querySelector('.peso').value);
  const tarifa = num(tr.querySelector('.tarifa').value);
  const totalPeso = Math.max(0, round2(peso - tara));

  tr.querySelector('.total_peso').value = totalPeso.toFixed(2);
  tr.querySelector('.line-importe').textContent = `${fmt(totalPeso * tarifa)} €`;
};

// Se aplica solo cuando cambia el producto reconocido, para no pisar lo que el usuario ya ha tocado.
const applyProduct = (tr) => {
  const product = findProduct(tr.querySelector('.article_name').value);
  const productId = product ? String(product.id) : '';
  if (tr.dataset.productId === productId) return;

  tr.dataset.productId = productId;
  if (product && product.tarifa !== null) {
    tr.querySelector('.tarifa').value = product.tarifa;
  }
};

const createLineRow = (line = null) => {
  const tr = document.createElement('tr');
  tr.className = 'border-b align-top';
  tr.innerHTML = `
    <td class="p-1"><input type="number" min="0" step="1" class="line-input bultos border rounded px-2 py-1 w-20" value="0"></td>
    <td class="p-1"><input list="productsDatalist" autocomplete="off" class="line-input article_name border rounded px-2 py-1 w-full min-w-[10rem]" placeholder="Artículo"></td>
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input peso border rounded px-2 py-1 w-24" value="0"></td>
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input tara border rounded px-2 py-1 w-24" value="0"></td>
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input tarifa border rounded px-2 py-1 w-24" placeholder="Opcional"></td>
    <td class="p-1"><input type="number" readonly tabindex="-1" class="total_peso bg-slate-50 border rounded px-2 py-1 w-28" value="0"></td>
    <td class="p-1 text-right line-importe font-medium whitespace-nowrap">0,00 €</td>
    <td class="p-1"><button type="button" class="remove-line text-red-600">Eliminar</button></td>
  `;

  if (line) {
    tr.querySelector('.bultos').value = num(line.bultos);
    tr.querySelector('.article_name').value = line.article_name;
    tr.querySelector('.peso').value = num(line.peso).toFixed(2);
    tr.querySelector('.tara').value = num(line.tara).toFixed(2);
    tr.querySelector('.tarifa').value = line.tarifa ?? '';

    // Evita que al editar se sobrescriba la tarifa guardada con la del maestro.
    const product = findProduct(line.article_name);
    tr.dataset.productId = product ? String(product.id) : '';
  }

  tr.querySelector('.remove-line').addEventListener('click', () => {
    tr.remove();
    calculateTotals();
  });

  tr.querySelector('.article_name').addEventListener('input', () => applyProduct(tr));

  // Registrado después de los anteriores para recalcular con el producto ya aplicado.
  tr.querySelectorAll('.line-input').forEach((input) => {
    input.addEventListener('input', () => {
      updateLineCalc(tr);
      calculateTotals();
    });
  });

  linesBody.appendChild(tr);
  updateLineCalc(tr);
  return tr;
};

const collectLines = () => [...linesBody.querySelectorAll('tr')].map((row) => ({
  bultos: row.querySelector('.bultos').value,
  article_name: row.querySelector('.article_name').value,
  tara: row.querySelector('.tara').value,
  peso: row.querySelector('.peso').value,
  tarifa: row.querySelector('.tarifa').value,
  total_peso: row.querySelector('.total_peso').value,
}));

const calculateTotals = () => {
  const totals = collectLines().reduce((acc, line) => {
    acc.bultos += num(line.bultos);
    acc.peso += num(line.total_peso);
    acc.importe += num(line.total_peso) * num(line.tarifa);
    return acc;
  }, { bultos: 0, peso: 0, importe: 0 });

  $('totalBultos').textContent = fmtBultos(totals.bultos);
  $('totalPeso').textContent = fmt(totals.peso);
  $('totalImporte').textContent = fmt(totals.importe);
};

$('addLineBtn').addEventListener('click', () => {
  createLineRow().querySelector('.bultos').focus();
});

// ---------- Cabecera / cliente del albarán ----------

const HEADER_FIELDS = ['client_name', 'client_tax_id', 'client_address', 'client_email', 'date', 'lot_number'];

const collectHeader = () => ({
  client_id: $('client_id').value || null,
  ...Object.fromEntries(HEADER_FIELDS.map((field) => [field, $(field).value])),
});

const updateClientButton = () => {
  $('saveClientFromFormBtn').textContent = $('client_id').value
    ? 'Actualizar ficha del cliente'
    : 'Guardar como cliente nuevo';
};

$('client_name').addEventListener('input', () => {
  const client = state.clients.find((c) => sameText(c.name, $('client_name').value));
  const clientId = client ? String(client.id) : '';
  if ($('client_id').value === clientId) return;

  $('client_id').value = clientId;
  if (client) {
    $('client_name').value = client.name;
    $('client_tax_id').value = client.tax_id ?? '';
    $('client_address').value = client.address ?? '';
    $('client_email').value = client.email ?? '';
  }
  updateClientButton();
});

$('saveClientFromFormBtn').addEventListener('click', async () => {
  try {
    const response = await apiPost('saveClient.php', {
      id: $('client_id').value || null,
      name: $('client_name').value,
      tax_id: $('client_tax_id').value,
      address: $('client_address').value,
      email: $('client_email').value,
    });
    $('client_id').value = response.data.id;
    updateClientButton();
    await loadClients();
    notify('success', 'Ficha de cliente guardada');
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
});

// ---------- Formulario: nuevo / editar / copiar ----------

const resetForm = () => {
  state.editingId = null;
  state.editingNumber = null;
  HEADER_FIELDS.forEach((field) => { $(field).value = ''; });
  $('client_id').value = '';
  $('date').value = todayIso();
  linesBody.innerHTML = '';
  createLineRow();
  calculateTotals();
  updateClientButton();
  $('formTitle').textContent = 'Nuevo albarán';
  $('saveBtn').textContent = 'Guardar albarán';
  $('cancelEditBtn').classList.add('hidden');
  $('albaranForm').classList.remove('ring-2', 'ring-amber-400');
  clearInvalid();
  dismissToast('albaran-validation');
  dismissToast('albaran-warnings');
};

const fillForm = ({ header, lines }) => {
  HEADER_FIELDS.forEach((field) => { $(field).value = header[field] ?? ''; });
  $('client_id').value = header.client_id ?? '';
  linesBody.innerHTML = '';
  lines.forEach((line) => createLineRow(line));
  if (!lines.length) createLineRow();
  calculateTotals();
  updateClientButton();
};

const editAlbaran = async (id) => {
  try {
    const { data } = await apiFetch(`getAlbaranDetail.php?id=${id}`);
    resetForm();
    fillForm(data);
    state.editingId = data.header.id;
    state.editingNumber = data.header.albaran_number;
    $('formTitle').textContent = `Editando ${data.header.albaran_number}`;
    $('saveBtn').textContent = 'Guardar cambios';
    $('cancelEditBtn').classList.remove('hidden');
    $('albaranForm').classList.add('ring-2', 'ring-amber-400');
    $('albaranForm').scrollIntoView({ behavior: 'smooth' });
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
};

const copyAlbaran = async (id) => {
  try {
    const { data } = await apiFetch(`getAlbaranDetail.php?id=${id}`);
    resetForm();
    fillForm(data);
    $('date').value = todayIso();
    $('formTitle').textContent = `Nuevo albarán (copia de ${data.header.albaran_number})`;
    notify('info', 'Datos copiados. Revisa pesos y fecha y pulsa Guardar.', { timeout: 6000 });
    $('albaranForm').scrollIntoView({ behavior: 'smooth' });
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
};

$('newAlbaranBtn').addEventListener('click', () => {
  resetForm();
  appMessage.textContent = '';
});
$('cancelEditBtn').addEventListener('click', () => {
  resetForm();
  appMessage.textContent = '';
});

// Mismas reglas obligatorias que normalizeAlbaranInput() en el servidor, más advertencias que no bloquean.
const validateAlbaranForm = () => {
  const errors = [];
  const warnings = [];
  const date = $('date').value;

  if (!$('client_name').value.trim()) {
    errors.push({ message: 'Falta el nombre del cliente', el: $('client_name') });
  }
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) {
    errors.push({ message: 'Falta la fecha o no es válida', el: $('date') });
  }

  const email = $('client_email').value.trim();
  if (email && !$('client_email').checkValidity()) {
    warnings.push({ message: 'El email del cliente no parece válido', el: $('client_email') });
  }

  const rows = [...linesBody.querySelectorAll('tr')];
  if (!rows.length) {
    errors.push({ message: 'Añade al menos una línea', el: $('addLineBtn') });
  }

  rows.forEach((row, index) => {
    const n = index + 1;
    const article = row.querySelector('.article_name');
    const peso = num(row.querySelector('.peso').value);
    const tara = num(row.querySelector('.tara').value);

    if (!article.value.trim()) {
      errors.push({ message: `Línea ${n}: falta el artículo`, el: article });
    }
    if (peso <= 0) {
      warnings.push({ message: `Línea ${n}: el peso bruto es 0`, el: row.querySelector('.peso') });
    } else if (tara > peso) {
      warnings.push({ message: `Línea ${n}: la tara (${fmt(tara)} kg) es mayor que el peso bruto (${fmt(peso)} kg)`, el: row.querySelector('.tara') });
    }
  });

  return { errors, warnings };
};

/** Muestra el resultado de la validación. Devuelve true si se puede continuar. */
const checkAlbaranForm = () => {
  clearInvalid();
  dismissToast('albaran-validation');
  dismissToast('albaran-warnings');

  const { errors, warnings } = validateAlbaranForm();

  if (errors.length) {
    errors.forEach(({ el }) => markInvalid(el));
    errors[0].el.focus();
    notify('error', '', { key: 'albaran-validation', items: errors.map((e) => e.message) });
    return false;
  }

  if (warnings.length) {
    warnings.forEach(({ el }) => markInvalid(el));
    notify('warning', '', { key: 'albaran-warnings', items: warnings.map((w) => w.message) });
  }

  return true;
};

// Vista previa sin guardar: se envía el formulario por POST a una pestaña nueva
// (un form con target=_blank no lo bloquea el navegador como popup).
// La validación es síncrona para no perder el permiso del clic al abrir la pestaña.
$('previewBtn').addEventListener('click', () => {
  if (!checkAlbaranForm()) return;

  const form = document.createElement('form');
  form.method = 'POST';
  form.action = API + 'previewAlbaran.php';
  form.target = '_blank';

  const input = document.createElement('input');
  input.type = 'hidden';
  input.name = 'payload';
  input.value = JSON.stringify({
    header: collectHeader(),
    lines: collectLines(),
    albaran_number: state.editingNumber,
  });

  form.appendChild(input);
  document.body.appendChild(form);
  form.submit();
  form.remove();
});

$('saveBtn').addEventListener('click', async () => {
  appMessage.textContent = '';
  if (!checkAlbaranForm()) return;

  const saveBtn = $('saveBtn');
  saveBtn.disabled = true;
  try {
    const payload = { header: collectHeader(), lines: collectLines() };
    const response = state.editingId
      ? await apiPost('updateAlbaran.php', { id: state.editingId, ...payload })
      : await apiPost('postAlbaran.php', payload);

    const { id } = response.data;
    resetForm();
    appMessage.className = 'text-sm mt-3 text-green-700';
    appMessage.innerHTML = `${esc(response.message)}. ${albaranActionLinks({
      id, number: response.data.albaran_number, date: payload.header.date, email: payload.header.client_email,
    })}`;
    bindActionButtons(appMessage);
    await loadAlbarans();
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  } finally {
    saveBtn.disabled = false;
  }
});

// ---------- Listado de albaranes ----------

const albaranActionLinks = ({ id, number, date, email }) => `
  <a class="text-blue-700 underline" target="_blank" href="${API}previewAlbaran.php?id=${id}">Imprimir</a> ·
  <a class="text-blue-700 underline" target="_blank" href="${API}pdfAlbaran.php?id=${id}&download=1">PDF</a> ·
  <button type="button" class="action-email text-blue-700 underline disabled:text-slate-400 disabled:no-underline"
    data-id="${id}" data-number="${esc(number)}" data-date="${esc(date)}" data-email="${esc(email)}" ${state.emailEnabled ? '' : 'disabled title="El email aún no está configurado"'}>Email</button>
`;

const renderAlbarans = () => {
  const query = $('albaranSearch').value.trim().toLowerCase();
  const showCancelled = $('showCancelled').checked;

  const rows = state.albarans.filter((item) => (
    (showCancelled || item.status !== 'anulado')
    && (!query || [item.albaran_number, item.client_name, item.lot_number]
      .some((value) => String(value ?? '').toLowerCase().includes(query)))
  ));

  if (!rows.length) {
    albaransList.innerHTML = '<tr><td class="p-2 text-slate-500" colspan="7">No hay albaranes.</td></tr>';
    return;
  }

  albaransList.innerHTML = rows.map((item) => {
    const cancelled = item.status === 'anulado';
    return `
      <tr class="border-b ${cancelled ? 'text-slate-400' : ''}">
        <td class="p-2 whitespace-nowrap ${cancelled ? 'line-through' : ''}">
          ${esc(item.albaran_number)}
          ${cancelled ? '<span class="ml-1 text-xs text-red-600 no-underline">ANULADO</span>' : ''}
          ${item.emailed_at ? `<span class="ml-1 cursor-help" title="Enviado por email el ${esc(fmtDateTime(item.emailed_at))}">✉️</span>` : ''}
        </td>
        <td class="p-2 whitespace-nowrap">${esc(fmtDate(item.date))}</td>
        <td class="p-2">${esc(item.client_name)}</td>
        <td class="p-2">${esc(item.lot_number ?? '-')}</td>
        <td class="p-2 text-right whitespace-nowrap">${fmt(item.total_peso)} kg</td>
        <td class="p-2 text-right whitespace-nowrap">${fmt(item.total_importe)} €</td>
        <td class="p-2 whitespace-nowrap">
          ${albaranActionLinks({ id: item.id, number: item.albaran_number, date: item.date, email: item.client_email })} ·
          ${cancelled ? '' : `<button type="button" class="action-edit text-blue-700 underline" data-id="${item.id}">Editar</button> ·`}
          <button type="button" class="action-copy text-blue-700 underline" data-id="${item.id}">Copiar</button> ·
          ${cancelled
            ? `<button type="button" class="action-status text-green-700 underline" data-id="${item.id}" data-status="activo">Reactivar</button>`
            : `<button type="button" class="action-status text-red-600 underline" data-id="${item.id}" data-status="anulado" data-number="${esc(item.albaran_number)}">Anular</button>`}
        </td>
      </tr>
    `;
  }).join('');

  bindActionButtons(albaransList);
};

// ---------- Ventana de envío por email ----------

const emailDialog = $('emailDialog');
const emailForm = $('emailForm');

// Debe coincidir con el cuerpo que monta sendAlbaran.php.
const renderEmailPreview = () => {
  const { number, date } = emailForm.dataset;
  const extra = emailForm.elements.message.value.trim();
  $('emailPreview').textContent = [
    'Hola,',
    `Adjuntamos el albarán ${number} con fecha ${fmtDate(date)}.`,
    ...(extra ? [extra] : []),
    `Un saludo,\n${state.company.name ?? ''}\n${state.company.phone ?? ''}`,
  ].join('\n\n');
};

const openEmailDialog = ({ id, number, date, email }) => {
  emailForm.reset();
  $('emailError').classList.add('hidden');
  Object.assign(emailForm.dataset, { id, number, date });
  emailForm.elements.to.value = email || '';
  $('emailDialogTitle').textContent = `Enviar albarán ${number}`;
  $('emailReplyNote').textContent = state.emailReplyTo
    ? `Si el cliente responde, la respuesta llegará a ${state.emailReplyTo}.`
    : '';
  renderEmailPreview();
  emailDialog.showModal();
  (email ? emailForm.elements.message : emailForm.elements.to).focus();
};

emailForm.elements.message.addEventListener('input', renderEmailPreview);
$('emailCancelBtn').addEventListener('click', () => emailDialog.close());

emailForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  const sendBtn = $('emailSendBtn');
  $('emailError').classList.add('hidden');
  sendBtn.disabled = true;
  sendBtn.textContent = 'Enviando…';
  try {
    const response = await apiPost('sendAlbaran.php', {
      id: Number(emailForm.dataset.id),
      to: emailForm.elements.to.value.trim(),
      message: emailForm.elements.message.value,
    });
    emailDialog.close();
    notify('success', response.message);
    await loadAlbarans();
  } catch (error) {
    // El <dialog> queda por encima de los toasts, así que el error se muestra dentro de la ventana.
    $('emailError').textContent = error.message;
    $('emailError').classList.remove('hidden');
  } finally {
    sendBtn.disabled = false;
    sendBtn.textContent = 'Enviar';
  }
});

const setAlbaranStatus = async (id, status, number) => {
  if (status === 'anulado' && !confirm(`¿Anular el albarán ${number}? Seguirá en el listado marcado como ANULADO.`)) {
    return;
  }
  try {
    const response = await apiPost('setAlbaranStatus.php', { id, status });
    if (status === 'anulado' && state.editingId === Number(id)) resetForm();
    notify('success', response.message);
    await loadAlbarans();
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
};

const bindActionButtons = (container) => {
  container.querySelectorAll('.action-email').forEach((btn) => {
    btn.addEventListener('click', () => openEmailDialog(btn.dataset));
  });
  container.querySelectorAll('.action-edit').forEach((btn) => {
    btn.addEventListener('click', () => editAlbaran(Number(btn.dataset.id)));
  });
  container.querySelectorAll('.action-copy').forEach((btn) => {
    btn.addEventListener('click', () => copyAlbaran(Number(btn.dataset.id)));
  });
  container.querySelectorAll('.action-status').forEach((btn) => {
    btn.addEventListener('click', () => setAlbaranStatus(Number(btn.dataset.id), btn.dataset.status, btn.dataset.number));
  });
};

const loadAlbarans = async () => {
  try {
    const response = await apiFetch('getAlbarans.php');
    state.albarans = response.data;
    renderAlbarans();
  } catch (error) {
    albaransList.innerHTML = `<tr><td class="p-2 text-red-700" colspan="7">No se pudieron cargar los albaranes: ${esc(error.message)}</td></tr>`;
  }
};

$('albaranSearch').addEventListener('input', renderAlbarans);
$('showCancelled').addEventListener('change', renderAlbarans);

// ---------- Clientes ----------

const clientForm = $('clientForm');

const renderClients = () => {
  const query = $('clientSearch').value.trim().toLowerCase();
  const rows = state.clients.filter((c) => !query
    || [c.name, c.tax_id, c.email].some((value) => String(value ?? '').toLowerCase().includes(query)));

  $('clientsList').innerHTML = rows.length ? rows.map((c) => `
    <tr class="border-b">
      <td class="p-2 font-medium">${esc(c.name)}</td>
      <td class="p-2">${esc(c.tax_id)}</td>
      <td class="p-2">${esc(c.email)}</td>
      <td class="p-2">${esc(c.phone)}</td>
      <td class="p-2">${esc(c.address)}</td>
      <td class="p-2 whitespace-nowrap">
        <button type="button" class="client-edit text-blue-700 underline" data-id="${c.id}">Editar</button> ·
        <button type="button" class="client-delete text-red-600 underline" data-id="${c.id}">Eliminar</button>
      </td>
    </tr>
  `).join('') : '<tr><td class="p-2 text-slate-500" colspan="6">No hay clientes.</td></tr>';

  $('clientsList').querySelectorAll('.client-edit').forEach((btn) => {
    btn.addEventListener('click', () => {
      const client = state.clients.find((c) => c.id === Number(btn.dataset.id));
      ['id', 'name', 'tax_id', 'email', 'phone', 'address'].forEach((field) => {
        clientForm.elements[field].value = client[field] ?? '';
      });
      $('clientFormTitle').textContent = `Editando cliente: ${client.name}`;
      clientForm.scrollIntoView({ behavior: 'smooth' });
    });
  });

  $('clientsList').querySelectorAll('.client-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const client = state.clients.find((c) => c.id === Number(btn.dataset.id));
      if (!confirm(`¿Eliminar el cliente "${client.name}"? Los albaranes ya hechos no se modifican.`)) return;
      try {
        await apiPost('deleteClient.php', { id: client.id });
        await loadClients();
        notify('success', 'Cliente eliminado');
      } catch (error) {
        notify('error', error.message, { title: 'No se ha podido completar' });
      }
    });
  });
};

const loadClients = async () => {
  try {
    const response = await apiFetch('getClients.php');
    state.clients = response.data.map((c) => ({ ...c, id: Number(c.id) }));
    $('clientsDatalist').innerHTML = state.clients
      .map((c) => `<option value="${esc(c.name)}">${esc(c.tax_id ?? '')}</option>`).join('');
    renderClients();
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
};

clientForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  try {
    await apiPost('saveClient.php', Object.fromEntries(new FormData(clientForm)));
    clientForm.reset();
    await loadClients();
    notify('success', 'Cliente guardado');
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
});

clientForm.addEventListener('reset', () => {
  clientForm.elements.id.value = '';
  $('clientFormTitle').textContent = 'Nuevo cliente';
});

$('clientSearch').addEventListener('input', renderClients);

// ---------- Productos ----------

const productForm = $('productForm');

const renderProducts = () => {
  $('productsList').innerHTML = state.products.length ? state.products.map((p) => `
    <tr class="border-b">
      <td class="p-2 font-medium">${esc(p.name)}</td>
      <td class="p-2 text-right">${p.tarifa !== null ? fmt(p.tarifa) : '-'}</td>
      <td class="p-2 text-slate-600 whitespace-pre-line">${esc(p.description)}</td>
      <td class="p-2 whitespace-nowrap">
        <button type="button" class="product-edit text-blue-700 underline" data-id="${p.id}">Editar</button> ·
        <button type="button" class="product-delete text-red-600 underline" data-id="${p.id}">Eliminar</button>
      </td>
    </tr>
  `).join('') : '<tr><td class="p-2 text-slate-500" colspan="4">No hay productos.</td></tr>';

  $('productsList').querySelectorAll('.product-edit').forEach((btn) => {
    btn.addEventListener('click', () => {
      const product = state.products.find((p) => p.id === Number(btn.dataset.id));
      ['id', 'name', 'tarifa', 'description'].forEach((field) => {
        productForm.elements[field].value = product[field] ?? '';
      });
      $('productFormTitle').textContent = `Editando producto: ${product.name}`;
      productForm.scrollIntoView({ behavior: 'smooth' });
    });
  });

  $('productsList').querySelectorAll('.product-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const product = state.products.find((p) => p.id === Number(btn.dataset.id));
      if (!confirm(`¿Eliminar el producto "${product.name}"?`)) return;
      try {
        await apiPost('deleteProduct.php', { id: product.id });
        await loadProducts();
        notify('success', 'Producto eliminado');
      } catch (error) {
        notify('error', error.message, { title: 'No se ha podido completar' });
      }
    });
  });
};

const loadProducts = async () => {
  try {
    const response = await apiFetch('getProducts.php');
    state.products = response.data.map((p) => ({ ...p, id: Number(p.id) }));
    $('productsDatalist').innerHTML = state.products
      .map((p) => `<option value="${esc(p.name)}">${esc(p.description ?? '')}</option>`).join('');
    renderProducts();
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
};

productForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  try {
    await apiPost('saveProduct.php', Object.fromEntries(new FormData(productForm)));
    productForm.reset();
    await loadProducts();
    notify('success', 'Producto guardado');
  } catch (error) {
    notify('error', error.message, { title: 'No se ha podido completar' });
  }
});

productForm.addEventListener('reset', () => {
  productForm.elements.id.value = '';
  $('productFormTitle').textContent = 'Nuevo producto';
});

// ---------- Arranque ----------

(async () => {
  $('bootMessage').remove();
  switchTab('albaranes');
  resetForm();

  try {
    const { data } = await apiFetch('session.php');
    state.emailEnabled = data.email_enabled;
    state.emailReplyTo = data.email_reply_to;
    state.company = data.company;
    $('companyName').textContent = data.company.name;
    document.title = `Albaranes · ${data.company.name}`;
    if (data.company.logo_url) {
      document.querySelectorAll('.company-logo').forEach((img) => { img.src = data.company.logo_url; });
    }

    if (data.authenticated) {
      await showApp();
    } else {
      showLogin();
    }
  } catch (error) {
    showLogin();
    showMessage(loginMessage, error.message, 'error');
  }
})();
