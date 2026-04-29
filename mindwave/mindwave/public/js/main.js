// MindWave — main.js

document.addEventListener('DOMContentLoaded', () => {

  // ── Flash message auto-hide ──────────────────────────────────
  const alerts = document.querySelectorAll('.alert');
  alerts.forEach(a => setTimeout(() => a.style.opacity = '0', 4000));

  // ── Mood selector ────────────────────────────────────────────
  const moodBtns = document.querySelectorAll('.mood-btn');
  const moodInput = document.getElementById('estado_animo');
  moodBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      moodBtns.forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
      if (moodInput) moodInput.value = btn.dataset.value;
    });
  });

  // ── Sidebar toggle (mobile) ───────────────────────────────────
  const menuBtn = document.getElementById('menu-toggle');
  const sidebar  = document.querySelector('.sidebar');
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (!sidebar.contains(e.target) && e.target !== menuBtn) {
        sidebar.classList.remove('open');
      }
    });
  }

  // ── Confirm delete ────────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // ── Character counter ─────────────────────────────────────────
  document.querySelectorAll('[data-maxlength]').forEach(el => {
    const max     = parseInt(el.dataset.maxlength);
    const counter = document.createElement('small');
    counter.className = 'text-muted';
    el.parentNode.appendChild(counter);
    const update = () => { counter.textContent = `${el.value.length} / ${max}`; };
    el.addEventListener('input', update);
    update();
  });

});

// ── Mood evolution chart ──────────────────────────────────────
function renderMoodChart(labels, data) {
  const ctx = document.getElementById('moodChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Estado de ánimo',
        data,
        borderColor: '#5b4fcf',
        backgroundColor: 'rgba(91,79,207,.08)',
        borderWidth: 2.5,
        pointBackgroundColor: data.map(v => {
          const c = ['','#e74c3c','#e67e22','#f1c40f','#2ecc71','#27ae60'];
          return c[v] || '#5b4fcf';
        }),
        pointRadius: 5,
        tension: 0.4,
        fill: true
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          min: 1, max: 5,
          ticks: {
            stepSize: 1,
            callback: v => ['','😔','😕','😐','🙂','😊'][v] || v
          },
          grid: { color: '#e8e4de' }
        },
        x: { grid: { display: false } }
      },
      plugins: { legend: { display: false } }
    }
  });
}

// ── Admin charts ──────────────────────────────────────────────
function renderAdminCharts(moodData, resourceData) {
  const moodCtx = document.getElementById('adminMoodChart');
  if (moodCtx) {
    new Chart(moodCtx, {
      type: 'bar',
      data: {
        labels: ['Muy mal', 'Mal', 'Regular', 'Bien', 'Muy bien'],
        datasets: [{
          label: 'Registros',
          data: moodData,
          backgroundColor: ['#e74c3c','#e67e22','#f1c40f','#2ecc71','#27ae60'],
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });
  }

  const resCtx = document.getElementById('adminResourceChart');
  if (resCtx && resourceData) {
    new Chart(resCtx, {
      type: 'doughnut',
      data: {
        labels: resourceData.labels,
        datasets: [{
          data: resourceData.values,
          backgroundColor: ['#5b4fcf','#27ae60','#e74c3c','#f39c12','#3498db','#9b59b6'],
          borderWidth: 0
        }]
      },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
  }
}
