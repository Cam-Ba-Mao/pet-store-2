(function () {
	function addCommas(nStr) {
        nStr += '';
        const x = nStr.split('.');
        let x1 = x[0]; // Đổi từ const sang let ở đây
        const x2 = x.length > 1 ? '.' + x[1] : '';
        const rgx = /(\d+)(\d{3})/;
        while (rgx.test(x1)) {
            x1 = x1.replace(rgx, '$1' + ',' + '$2');
        }
        return x1 + x2;
    }
	
	function chartInit(canvas) {
		const ctx = document.getElementById(canvas);
		if (!ctx) {
			return;
		}
	
		const chartEl = document.getElementById('visitor-chart');
		if (chartEl) {
			const dates = JSON.parse(chartEl.dataset.dates);
			const guests = JSON.parse(chartEl.dataset.guests);
			const visits = JSON.parse(chartEl.dataset.visits);

			const lineChart = new Chart(ctx, {
				type: 'line',
				data: {
					labels: dates,
					datasets: [
						{
							label: 'Khách',
							data: guests,
							borderColor: 'rgba(0, 156, 226, 1)',
							backgroundColor: 'rgba(0, 156, 226, 0.3)',
							fill: true,
							lineTension: 0.4,
							borderWidth: 2,
						}, 
						{
							label: 'Lược truy cập',
							data: visits,
							borderColor: 'rgba(255,111,3,1)',
							backgroundColor: 'rgba(255,111,3,0.3)',
							fill: true,
							lineTension: 0.4,
							borderWidth: 2,
						}
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						title: {
							display: true,
							text: 'Số lượng thống kê người truy cập'
						},
						tooltip: {
							callbacks: {
								label: function(tooltipItem) {
									const label = tooltipItem.dataset.label || '';
									const value = addCommas(tooltipItem.raw);
									return label + ': ' + value;
								}
							},
						}
					},
					interaction: {
						mode: 'index',
						intersect: false
					},
					scales: {
						x: {
							title: {
								display: true,
								text: 'Ngày'
							},
						},
						y: {
							stacked: true,
							title: {
								display: true,
								text: 'Lượt truy cập',
							},
							ticks: {
								callback: function(value) {
									return addCommas(value);
								}
							}
						}
					}
				}
			});

			window.addEventListener('beforeprint', () => {
				lineChart.resize(600, 600);
			});
			window.addEventListener('afterprint', () => {
				lineChart.resize();
			});
		}
	}
	
	document.addEventListener('DOMContentLoaded',function(e) {
		chartInit('areaChartHits');
	});
})();

