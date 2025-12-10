async function api(action, opts = {}) {
  const url = 'api.php?action=' + action + (opts.qs || '');
  const cfg = {};

  if (opts.method) cfg.method = opts.method;
  if (opts.body) {
    cfg.body = JSON.stringify(opts.body);
    cfg.headers = { 'Content-Type': 'application/json' };
  }

  const res = await fetch(url, cfg);
  return res.json();
}

async function refresh() {
  const r = await api('list');
  const container = document.getElementById('events');
  container.innerHTML = '';

  r.rows.forEach(row => {
    const div = document.createElement('div');
    div.className = 'event';

    div.innerHTML = `
      <strong>${row.event_type}</strong> → ${row.user_identifier}
      <div>Channel: ${row.preferred_channel} 
        ${row.hmac_token ? '<span class="badge">Trusted</span>' : ''}
      </div>
      <div>
        Delivered: ${row.delivered} | 
        Attempts: ${row.attempts} | 
        Created: ${row.created_at}
      </div>

      <div style="margin-top:6px">
        <button data-send="${row.id}">Send</button>
        <button data-retry="${row.id}">Retry</button>
      </div>
    `;

    container.appendChild(div);
  });
}

document.getElementById('refreshBtn').addEventListener('click', refresh);

document.getElementById('createForm').addEventListener('submit', async (e) => {
  e.preventDefault();

  const fd = new FormData(e.target);
  const body = {
    event_type: fd.get('event_type'),
    user_identifier: fd.get('user_identifier'),
    preferred_channel: fd.get('preferred_channel'),
    payload: JSON.parse(fd.get('payload'))
  };

  const cr = await api('create_event', { method: 'POST', body });

  // send immediately after creation
  await api('send', { qs: '&id=' + cr.id });

  await refresh();
});

// Event delegation for send & retry
document.addEventListener('click', async (ev) => {
  const sendId = ev.target.getAttribute('data-send');
  const retryId = ev.target.getAttribute('data-retry');

  if (sendId) {
    await api('send', { qs: '&id=' + sendId });
    await refresh();
  }

  if (retryId) {
    const res = await api('retry', { qs: '&id=' + retryId });
    if (res && res.ok === false) {
      alert(res.error);
    }
    await refresh();
  }
});

// initial load
refresh();
