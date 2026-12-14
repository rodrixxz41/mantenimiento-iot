document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
        console.error('No se pudo cargar Chart.js');
        return;
    }

    const canvas = document.getElementById('graficoDisponibilidad');

    if (!canvas || typeof datosIndicadores === 'undefined') {
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',

        data: {
            labels: ['Funcionando', 'Detenido'],

            datasets: [{
                data: [
                    datosIndicadores.funcionando,
                    datosIndicadores.detenido
                ],

                backgroundColor: [
                    '#16a34a',
                    '#dc2626'
                ],

                borderWidth: 3,
                borderColor: '#ffffff',
                hoverOffset: 8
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
                        padding: 20
                    }
                },

                tooltip: {
                    callbacks: {
                        label: function (context) {
                            return context.label + ': ' +
                                context.parsed + ' horas';
                        }
                    }
                }
            },

            cutout: '65%'
        }
    });

});