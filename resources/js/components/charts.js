import { Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement,
    LinearScale, CategoryScale, Tooltip, Legend, Filler } from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement,
    LinearScale, CategoryScale, Tooltip, Legend, Filler);

const PALETTE = ['#4f46e5', '#0891b2', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#64748b'];

/**
 * <canvas data-chart='{"type":"line","labels":[...],"datasets":[{"label":"Leads","data":[...]}]}'>
 */
export function initCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        let cfg;
        try { cfg = JSON.parse(canvas.dataset.chart); } catch { return; }
        const type = cfg.type || 'line';
        const datasets = (cfg.datasets || []).map((ds, i) => ({
            borderWidth: 2,
            tension: 0.3,
            fill: type === 'line',
            pointRadius: 2,
            ...ds,
            borderColor: ds.borderColor || (type === 'doughnut' ? '#fff' : PALETTE[i % PALETTE.length]),
            backgroundColor: ds.backgroundColor || (type === 'doughnut'
                ? PALETTE.slice(0, (ds.data || []).length)
                : (type === 'line' ? PALETTE[i % PALETTE.length] + '22' : PALETTE[i % PALETTE.length])),
        }));
        new Chart(canvas, {
            type,
            data: { labels: cfg.labels || [], datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: type === 'doughnut' || datasets.length > 1, position: 'bottom' } },
                scales: type === 'doughnut' ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    });
}
