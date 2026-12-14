document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
    console.error('No se pudo cargar Chart.js');
        return;
    }

    // Configuración general
    Chart.defaults.font.family = 'Inter, sans-serif';
    Chart.defaults.color = '#718096';

    // 1. GRÁFICO DE ALERTAS
    const elementoAlertas = document.getElementById('graficoAlertas');

    if (elementoAlertas) {
        new Chart(elementoAlertas, {
            type: 'bar',

            data: {
                labels: datosDashboard.alertas.labels,

                datasets: [{
                    label: 'Alertas registradas',
                    data: datosDashboard.alertas.values,
                    backgroundColor: '#0f766e',
                    borderRadius: 7,
                    maxBarThickness: 35
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            color: '#edf1f5'
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }


    // 2. GRÁFICO DE ESTADOS DE EQUIPOS
    const elementoEstados = document.getElementById('graficoEstados');

    if (elementoEstados) {
        new Chart(elementoEstados, {
            type: 'doughnut',

            data: {
                labels: datosDashboard.estados.labels,

                datasets: [{
                    data: datosDashboard.estados.values,

                    backgroundColor: [
                        '#16a34a',
                        '#ea8a16',
                        '#dc2626',
                        '#2563eb'
                    ],

                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 7
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 18
                        }
                    }
                },

                cutout: '65%'
            }
        });
    }


    // 3. GRÁFICO DE MANTENIMIENTOS
    const elementoMantenimientos =
        document.getElementById('graficoMantenimientos');

    if (elementoMantenimientos) {
        new Chart(elementoMantenimientos, {
            type: 'doughnut',

            data: {
                labels: datosDashboard.mantenimientos.labels,

                datasets: [{
                    data: datosDashboard.mantenimientos.values,

                    backgroundColor: [
                        '#0f766e',
                        '#ea8a16',
                        '#2563eb'
                    ],

                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 7
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 18
                        }
                    }
                },

                cutout: '65%'
            }
        });
    }

});