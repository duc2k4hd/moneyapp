import {
    ArcElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
);

const PALETTE = ['#2563EB', '#0EA5E9', '#0D9488', '#F59E0B', '#64748B', '#8B5CF6', '#EC4899', '#16A34A'];

function formatVnd(value) {
    return new Intl.NumberFormat('vi-VN').format(Math.round(value)) + ' ₫';
}

export function renderMoneyAppCharts() {
    document.querySelectorAll('canvas[data-moneyapp-chart]').forEach((canvas) => {
        const existing = Chart.getChart(canvas);
        if (existing) {
            existing.destroy();
        }

        const kind = canvas.dataset.moneyappChart;
        let payload = null;
        try {
            payload = JSON.parse(canvas.dataset.chartPayload || '{}');
        } catch {
            return;
        }

        if (kind === 'expense-donut' && Array.isArray(payload.labels) && payload.labels.length > 0) {
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: payload.labels,
                    datasets: [{
                        data: payload.values,
                        backgroundColor: payload.labels.map((_, i) => PALETTE[i % PALETTE.length]),
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 12 } } },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.label}: ${formatVnd(ctx.parsed)}`,
                            },
                        },
                    },
                },
            });
        }

        if (kind === 'forecast-line' && Array.isArray(payload.labels) && payload.labels.length > 0) {
            const values = payload.values || [];
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: payload.labels,
                    datasets: [
                        {
                            label: 'Số dư dự kiến',
                            data: values,
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.08)',
                            borderWidth: 2.5,
                            borderDash: [6, 4],
                            fill: true,
                            tension: 0.25,
                            pointRadius: values.map((v) => (v < 0 ? 5 : 2)),
                            pointBackgroundColor: values.map((v) => (v < 0 ? '#DC2626' : '#2563EB')),
                            segment: {
                                borderColor: (ctx) => (ctx.p1.parsed.y < 0 ? '#DC2626' : '#2563EB'),
                            },
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `Số dư: ${formatVnd(ctx.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: (v) => formatVnd(v),
                                font: { size: 11 },
                            },
                            grid: {
                                color: (ctx) => (ctx.tick.value === 0 ? '#DC2626' : '#E2E8F0'),
                            },
                        },
                        x: {
                            ticks: { maxTicksLimit: 8, font: { size: 11 } },
                            grid: { display: false },
                        },
                    },
                },
            });
        }

        if (kind === 'net-worth-line' && Array.isArray(payload.labels) && payload.labels.length > 0) {
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: payload.labels,
                    datasets: [{
                        label: 'Tài sản ròng',
                        data: payload.values,
                        borderColor: '#16A34A',
                        backgroundColor: 'rgba(22, 163, 74, 0.08)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.25,
                        pointRadius: 3,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `Tài sản ròng: ${formatVnd(ctx.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            ticks: { callback: (v) => formatVnd(v), font: { size: 11 } },
                            grid: { color: '#E2E8F0' },
                        },
                        x: {
                            ticks: { maxTicksLimit: 8, font: { size: 11 } },
                            grid: { display: false },
                        },
                    },
                },
            });
        }
    });
}
