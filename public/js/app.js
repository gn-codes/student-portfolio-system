const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
if (window.Chart) {
    Chart.defaults.color = dark ? '#adb5bd' : '#495057';
    Chart.defaults.borderColor = dark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.1)';
}

document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => {
    window.preferences.toggleSidebar();
});

document.querySelectorAll('input[name=theme]').forEach((radio) => {
    radio.checked = radio.value === window.preferences.theme();
    radio.addEventListener('change', () => window.preferences.setTheme(radio.value));
});

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const data = JSON.parse(canvas.dataset.chart);
    const round = data.type === 'doughnut';
    new Chart(canvas, {
        type: data.type,
        data: { labels: data.labels, datasets: [{ label: data.label, data: data.values,
            backgroundColor: round ? ['#198754', '#6c757d', '#ffc107'] : '#0d6efd' }] },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: round ? 'x' : 'y',
            scales: round ? {} : { x: { beginAtZero: true, max: data.max, ticks: { precision: 0 } } },
            plugins: { legend: { display: round } },
        },
    });
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

document.querySelectorAll('input[type=range]').forEach((range) => {
    const output = document.getElementById(range.id + '_value');
    range.addEventListener('input', () => { output.textContent = range.value; });
});
