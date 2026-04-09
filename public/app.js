const loginView = document.getElementById('loginView');
const appView = document.getElementById('appView');
const loginForm = document.getElementById('loginForm');
const loginMessage = document.getElementById('loginMessage');
const appMessage = document.getElementById('appMessage');
const linesBody = document.getElementById('linesBody');
const addLineBtn = document.getElementById('addLineBtn');
const saveBtn = document.getElementById('saveBtn');
const sendBtn = document.getElementById('sendBtn');
const albaransList = document.getElementById('albaransList');

let currentAlbaranId = null;

const format = (value) => Number(value || 0).toFixed(2);

const apiFetch = async (url, options = {}) => {
  const response = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    ...options,
  });

  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.message || 'Error de servidor');
  }

  return data;
};

const updateLineCalc = (tr) => {
  const bultos = Number(tr.querySelector('.bultos').value || 0);
  const tara   = Number(tr.querySelector('.tara').value   || 0);
  const peso   = Number(tr.querySelector('.peso').value   || 0);
  const tarifa = Number(tr.querySelector('.tarifa').value || 0);

  const totalPeso = Math.max(0, peso - tara);
  const importe   = totalPeso * tarifa;

  tr.querySelector('.total_peso').value      = totalPeso.toFixed(2);
  tr.querySelector('.line-importe').textContent = format(importe) + ' €';
};

const createLineRow = () => {
  const tr = document.createElement('tr');
  tr.className = 'border-b';
  tr.innerHTML = `
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input bultos border rounded px-2 py-1 w-20" value="0"></td>
    <td class="p-1"><input class="line-input article_name border rounded px-2 py-1 w-full" placeholder="Artículo"></td>
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input tara border rounded px-2 py-1 w-24" value="0"></td>
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input peso border rounded px-2 py-1 w-24" value="0"></td>
    <td class="p-1"><input type="number" min="0" step="0.01" class="line-input tarifa border rounded px-2 py-1 w-24" placeholder="Opcional"></td>
    <td class="p-1"><input type="number" readonly class="line-input total_peso bg-slate-50 border rounded px-2 py-1 w-28" value="0"></td>
    <td class="p-1 text-right line-importe font-medium whitespace-nowrap">0.00 €</td>
    <td class="p-1"><button class="remove-line text-red-600">Eliminar</button></td>
  `;

  tr.querySelector('.remove-line').addEventListener('click', () => {
    tr.remove();
    calculateTotals();
  });

  tr.querySelectorAll('.line-input:not([readonly])').forEach((input) => {
    input.addEventListener('input', () => {
      updateLineCalc(tr);
      calculateTotals();
    });
  });

  linesBody.appendChild(tr);
};

const collectLines = () => {
  const rows = [...linesBody.querySelectorAll('tr')];
  return rows.map((row) => ({
    bultos: row.querySelector('.bultos').value,
    article_name: row.querySelector('.article_name').value,
    tara: row.querySelector('.tara').value,
    peso: row.querySelector('.peso').value,
    tarifa: row.querySelector('.tarifa').value,
    total_peso: row.querySelector('.total_peso').value,
  }));
};

const calculateTotals = () => {
  const lines = collectLines();
  const totals = lines.reduce((acc, line) => {
    acc.bultos  += Number(line.bultos     || 0);
    acc.peso    += Number(line.total_peso || 0);
    acc.importe += Number(line.total_peso || 0) * Number(line.tarifa || 0);
    return acc;
  }, { bultos: 0, peso: 0, importe: 0 });

  document.getElementById('totalBultos').textContent  = format(totals.bultos);
  document.getElementById('totalPeso').textContent    = format(totals.peso);
  document.getElementById('totalImporte').textContent = format(totals.importe);
};

const collectHeader = () => ({
  client_name: document.getElementById('client_name').value,
  client_tax_id: document.getElementById('client_tax_id').value,
  client_address: document.getElementById('client_address').value,
  client_email: document.getElementById('client_email').value,
  date: document.getElementById('date').value,
  lot_number: document.getElementById('lot_number').value,
});

const loadAlbarans = async () => {
  try {
    const response = await apiFetch('../api/getAlbarans.php', { method: 'GET', headers: undefined });
    albaransList.innerHTML = response.data.map((item) => `
      <tr class="border-b">
        <td class="p-2">${item.albaran_number}</td>
        <td class="p-2">${item.date}</td>
        <td class="p-2">${item.client_name}</td>
        <td class="p-2">${item.lot_number ?? '-'}</td>
        <td class="p-2">
          <a class="text-blue-700" target="_blank" href="../api/previewAlbaran.php?id=${item.id}">Previsualizar</a>
        </td>
      </tr>
    `).join('');
  } catch (_) {
    albaransList.innerHTML = '<tr><td class="p-2" colspan="5">No se pudieron cargar los albaranes.</td></tr>';
  }
};

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  try {
    await apiFetch('../api/authenticate.php', {
      method: 'POST',
      body: JSON.stringify({
        username: document.getElementById('username').value,
        password: document.getElementById('password').value,
      }),
    });

    loginMessage.textContent = '';
    loginView.classList.add('hidden');
    appView.classList.remove('hidden');
    await loadAlbarans();
  } catch (error) {
    loginMessage.textContent = error.message;
    loginMessage.className = 'text-sm mt-3 text-red-600';
  }
});

addLineBtn.addEventListener('click', createLineRow);

saveBtn.addEventListener('click', async () => {
  try {
    const payload = {
      header: collectHeader(),
      lines: collectLines(),
    };

    const response = await apiFetch('../api/postAlbaran.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    });

    currentAlbaranId = response.data.id;
    appMessage.textContent = `${response.message}. Se abrirá la previsualización.`;
    appMessage.className = 'mt-3 text-sm text-green-700';
    window.open(`../api/previewAlbaran.php?id=${currentAlbaranId}`, '_blank');
    await loadAlbarans();
  } catch (error) {
    appMessage.textContent = error.message;
    appMessage.className = 'mt-3 text-sm text-red-700';
  }
});

sendBtn.addEventListener('click', async () => {
  try {
    if (!currentAlbaranId) {
      throw new Error('Primero guarda un albarán para poder enviarlo.');
    }

    const to = prompt('Introduce email destino para enviar el albarán PDF/html:');
    if (!to) {
      return;
    }

    const response = await apiFetch('../api/sendAlbarna.php', {
      method: 'POST',
      body: JSON.stringify({ id: currentAlbaranId, to }),
    });

    appMessage.textContent = response.message;
    appMessage.className = 'mt-3 text-sm text-green-700';
  } catch (error) {
    appMessage.textContent = error.message;
    appMessage.className = 'mt-3 text-sm text-red-700';
  }
});

document.getElementById('logoutBtn').addEventListener('click', async () => {
  await fetch('../api/logout.php', { method: 'POST', credentials: 'same-origin' });
  location.reload();
});

createLineRow();
document.getElementById('date').valueAsDate = new Date();
calculateTotals();
