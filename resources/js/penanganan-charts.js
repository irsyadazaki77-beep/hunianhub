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
});
