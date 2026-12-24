import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const canvases = document.querySelectorAll('canvas[data-chart]');

    canvases.forEach((canvas) => {
        const type = canvas.dataset.chart;
        let labels = [];
        let values = [];
        let colors = [];

        try {
            labels = JSON.parse(canvas.dataset.labels || '[]');
            values = JSON.parse(canvas.dataset.values || '[]');
            colors = JSON.parse(canvas.dataset.colors || '[]');
        } catch (error) {
            console.error('Gagal parsing data chart:', error);
            return;
        }

        const defaultColors = [
            '#2f5e4e',
            '#c2410c',
            '#475569',
            '#78716c',
            '#a8a29e',
        ];
        const bgColors = colors.length ? colors : defaultColors;

        if (type === 'bar') {
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Jumlah Tiket',
                            data: values,
                            backgroundColor: bgColors,
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false,
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0,
                            },
                        },
                    },
                },
            });
        } else if (type === 'doughnut') {
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [
                        {
                            data: values,
                            backgroundColor: bgColors,
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                    },
                },
            });
        }
    });

    initTrenChart();
});

function initTrenChart() {
    const canvas = document.getElementById('chartTrenTiket');
    if (!canvas || !canvas.dataset.url) {
        return;
    }

    const baseUrl = canvas.dataset.url;
    const rangeSelect = document.getElementById('selectTrenDays');
    let trenChart = null;

    const loadData = async (days) => {
        try {
            const response = await fetch(`${baseUrl}?days=${encodeURIComponent(days)}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();

            if (trenChart) {
                trenChart.data.labels = payload.labels;
                trenChart.data.datasets[0].data = payload.masuk;
                trenChart.data.datasets[1].data = payload.selesai;
                trenChart.update();
                return;
            }

            trenChart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: payload.labels,
                    datasets: [
                        {
                            label: 'Tiket Masuk',
                            data: payload.masuk,
                            borderColor: '#c2410c',
                            backgroundColor: 'rgba(194, 65, 12, 0.1)',
                            tension: 0.3,
                            fill: true,
                            pointRadius: 3,
                        },
                        {
                            label: 'Tiket Selesai',
                            data: payload.selesai,
                            borderColor: '#2f5e4e',
                            backgroundColor: 'rgba(47, 94, 78, 0.12)',
                            tension: 0.3,
                            fill: true,
                            pointRadius: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0,
                            },
                        },
                    },
                },
            });
        } catch (error) {
            console.error('Gagal memuat data tren tiket:', error);
        }
    };

    const initialDays = rangeSelect?.value || 14;
    loadData(initialDays);

    rangeSelect?.addEventListener('change', () => {
        loadData(rangeSelect.value || 14);
    });
}
