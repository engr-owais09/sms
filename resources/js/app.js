import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

function initEduCoreCharts() {
    requestAnimationFrame(() => {
        const isDark = document.documentElement.dataset.theme === 'dark';
        const textColor = isDark ? '#cbd5e1' : '#475569';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(148, 163, 184, 0.2)';

        document.querySelectorAll('canvas[data-chart-type][data-chart-config]').forEach((canvas) => {
            const type = canvas.getAttribute('data-chart-type');
            const rawConfig = canvas.getAttribute('data-chart-config');
            if (!type || !rawConfig) {
                return;
            }

            const existing = Chart.getChart(canvas);
            if (existing) {
                existing.destroy();
            }

            let parsed;
            try {
                parsed = JSON.parse(rawConfig);
            } catch {
                return;
            }

            const isCartesian = type === 'bar' || type === 'line';

            new Chart(canvas, {
                type,
                data: parsed.data || { labels: [], datasets: [] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    layout: { padding: type === 'doughnut' ? 8 : 0 },
                    plugins: {
                        legend: {
                            position: type === 'doughnut' ? 'bottom' : 'top',
                            labels: {
                                color: textColor,
                                boxWidth: 12,
                                padding: 14,
                                font: { size: 11, weight: '600' },
                            },
                        },
                        tooltip: {
                            backgroundColor: isDark ? '#0f172a' : '#1e293b',
                            titleColor: '#f8fafc',
                            bodyColor: '#e2e8f0',
                            padding: 10,
                            cornerRadius: 8,
                        },
                    },
                    ...(isCartesian
                        ? {
                              scales: {
                                  x: {
                                      ticks: { color: textColor, font: { size: 11 } },
                                      grid: { display: false },
                                  },
                                  y: {
                                      beginAtZero: true,
                                      ticks: { color: textColor, font: { size: 11 } },
                                      grid: { color: gridColor },
                                  },
                              },
                          }
                        : { cutout: '64%' }),
                },
            });
        });
    });
}

window.initEduCoreCharts = initEduCoreCharts;
document.addEventListener('DOMContentLoaded', initEduCoreCharts);
document.addEventListener('livewire:navigated', initEduCoreCharts);
