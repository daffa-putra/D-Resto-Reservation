/* D'RESTO dashboard charts (adapted from Spark Admin dashboard.js).
   All data comes from window.DrestoDashboard (server-computed, real bookings).
   Gold-first palette on black. Guarded queries like the original. */
document.addEventListener('DOMContentLoaded', function () {
    var data = window.DrestoDashboard || { labels: [], bookings: [], revenue: [], statusMix: {} };

    function pctChange(values) {
        if (!values.length) return null;
        var mid = Math.max(1, Math.floor(values.length / 2));
        var first = values.slice(0, mid).reduce(function (s, v) { return s + v; }, 0);
        var second = values.slice(mid).reduce(function (s, v) { return s + v; }, 0);
        if (first === 0) return second > 0 ? 100 : 0;
        return Math.round(((second - first) / first) * 100);
    }

    function trendBadge(el, pct, suffix) {
        if (!el) return;
        var up = pct >= 0;
        el.classList.add(up ? 'trend-up' : 'trend-down');
        el.innerHTML = '<i class="bi ' + (up ? 'bi-arrow-up-right' : 'bi-arrow-down-left') + '"></i><span>' +
            (up ? '+' : '') + pct + '% ' + (suffix || 'vs earlier in period') + '</span>';
    }
    trendBadge(document.querySelector('#bookings-trend'), pctChange(data.bookings) || 0);
    trendBadge(document.querySelector('#revenue-trend'), pctChange(data.revenue) || 0);

    var fontFam = "'Plus Jakarta Sans', sans-serif";

    var revenueChartEl = document.querySelector('#revenue-chart');
    if (revenueChartEl && window.ApexCharts) {
        new ApexCharts(revenueChartEl, {
            series: [
                { name: 'Bookings', data: data.bookings },
                { name: 'Revenue (RM)', data: data.revenue }
            ],
            chart: { type: 'bar', height: 220, stacked: false, toolbar: { show: false }, zoom: { enabled: false }, fontFamily: fontFam },
            colors: ['#D4AF37', '#6f6f6a'],
            plotOptions: { bar: { horizontal: false, columnWidth: '48%', borderRadius: 0 } },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            legend: { show: false },
            grid: { borderColor: '#2a2a2a', strokeDashArray: 4, yaxis: { lines: { show: true } }, xaxis: { lines: { show: false } }, padding: { top: 0, right: 0, bottom: 0, left: 0 } },
            xaxis: { categories: data.labels, labels: { style: { colors: '#B8B8B8', fontSize: '11px', fontWeight: 500 } }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { labels: { show: false } },
            fill: { opacity: 1 },
            tooltip: {
                theme: 'dark',
                y: { formatter: function (val, opts) { return opts.seriesIndex === 0 ? val + ' bookings' : 'RM ' + val; } }
            }
        }).render();
    }

    var viewsChartEl = document.querySelector('#views-chart');
    if (viewsChartEl && window.ApexCharts) {
        var mix = data.statusMix || {};
        new ApexCharts(viewsChartEl, {
            series: [mix.pending || 0, mix.confirmed || 0, mix.completed || 0, mix.cancelled || 0],
            chart: { type: 'donut', height: 250, fontFamily: fontFam },
            labels: ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
            colors: ['#D4AF37', '#7dd3fc', '#34d399', '#b0574f'],
            legend: { show: false },
            dataLabels: { enabled: false },
            stroke: { colors: ['#141414'], width: 3 },
            plotOptions: {
                pie: {
                    donut: {
                        size: '72%',
                        background: 'transparent',
                        labels: {
                            show: true,
                            name: { show: true, fontSize: '12px', fontWeight: 500, color: '#B8B8B8', offsetY: -8 },
                            value: { show: true, fontSize: '26px', fontWeight: 800, color: '#F5F5F5', offsetY: 8, formatter: function (val) { return val; } },
                            total: {
                                show: true, label: 'Bookings in period', fontSize: '11px', fontWeight: 500, color: '#B8B8B8',
                                formatter: function (w) { return w.globals.seriesTotals.reduce(function (s, v) { return s + v; }, 0); }
                            }
                        }
                    }
                }
            },
            tooltip: { theme: 'dark' }
        }).render();
    }

    function sparkline(elId, values, color) {
        var el = document.querySelector(elId);
        if (!el || !window.ApexCharts) return;
        new ApexCharts(el, {
            series: [{ data: values }],
            chart: { type: 'area', height: 45, sparkline: { enabled: true }, fontFamily: fontFam },
            stroke: { curve: 'smooth', width: 2 },
            fill: { opacity: 0.15, type: 'solid' },
            colors: [color],
            tooltip: { fixed: { enabled: false }, x: { show: false }, marker: { show: false } }
        }).render();
    }
    sparkline('#bookings-sparkline', data.bookings, '#D4AF37');
    sparkline('#revenue-sparkline', data.revenue, '#34d399');

    var trigger = document.querySelector('#date-picker-trigger');
    var label = document.querySelector('#selected-date-range');
    if (trigger && window.flatpickr) {
        flatpickr(trigger, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            defaultDate: [data.from, data.to],
            onClose: function (selectedDates, dateStr, instance) {
                if (selectedDates.length === 2) {
                    var fmt = function (d) { return instance.formatDate(d, 'Y-m-d'); };
                    var url = new URL(window.location.href);
                    url.searchParams.set('from', fmt(selectedDates[0]));
                    url.searchParams.set('to', fmt(selectedDates[1]));
                    window.location.href = url.toString();
                }
            }
        });
    }
    if (label) { /* label text is rendered server-side so refresh preserves it */ }
});
