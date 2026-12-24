import { t } from '../features/i18n.js';

const svgNS = 'http://www.w3.org/2000/svg';
const svg = (tag, attrs = {}) => {
    const element = document.createElementNS(svgNS, tag);
    Object.entries(attrs).forEach(([key, value]) => element.setAttribute(key, String(value)));
    return element;
};
const values = (element, key) => { try { return JSON.parse(element.dataset[key] || '[]'); } catch { return []; } };
const points = (series, width, height, top = 12, bottom = 28) => {
    const max = Math.max(1, ...series.map(Number));
    return series.map((value, index) => [32 + index * (width - 44) / Math.max(series.length - 1, 1), top + (max - Number(value)) * (height - top - bottom) / max]);
};
const path = (coords) => coords.map(([x, y], index) => `${index ? 'L' : 'M'}${x.toFixed(1)},${y.toFixed(1)}`).join(' ');
const renderSparkline = (element) => {
    const series = values(element, 'sparkline');
    if (!series.length) return;
    const max = Math.max(1, ...series.map(Number));
    const coords = series.map((value, index) => [index * 100 / Math.max(series.length - 1, 1), 26 - Number(value) * 23 / max]);
    element.replaceChildren(svg('path', { d: path(coords), fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linejoin': 'round' }));
};
const renderLine = (container) => {
    const series = values(container, 'series').map(Number), previous = values(container, 'previous').map(Number), labels = values(container, 'labels');
    if (!series.length || (!series.some(Boolean) && !previous.some(Boolean))) { container.textContent = t('No data in this period.'); container.classList.add('admin-dashboard-empty'); return; }
    container.classList.remove('admin-dashboard-empty');
    const width = Math.max(240, Math.round(container.clientWidth || 600));
    const height = 220, left = 58, right = 16, top = 16, bottom = 32;
    const plotWidth = width - left - right, plotHeight = height - top - bottom;
    const scale = Math.max(1, ...series, ...previous);
    const formatAxis = (value) => new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 }).format(value);
    const formatValue = (value) => `${Number(value || 0).toLocaleString()}${container.dataset.unit === 'MMK' ? ' MMK' : container.dataset.unit ? ` ${container.dataset.unit}` : ''}`;
    const coords = (data) => data.map((value, index) => [left + index * plotWidth / Math.max(data.length - 1, 1), top + (scale - value) * plotHeight / scale]);
    const graph = svg('svg', { viewBox: `0 0 ${width} ${height}`, 'aria-hidden': 'true' });
    for (let i = 0; i < 4; i++) {
        const y = top + i * plotHeight / 3;
        graph.append(svg('line', { x1: left, y1: y, x2: width - right, y2: y, class: 'chart-grid' }));
        const tick = svg('text', { x: left - 9, y: y + 4, 'text-anchor': 'end' });
        tick.textContent = formatAxis(scale * (3 - i) / 3);
        graph.append(tick);
    }
    const current = coords(series);
    graph.append(svg('path', { d: `${path(current)} L${current.at(-1)[0].toFixed(1)},${top + plotHeight} L${left},${top + plotHeight} Z`, class: 'chart-area' }));
    if (previous.length) graph.append(svg('path', { d: path(coords(previous)), class: 'chart-previous' }));
    graph.append(svg('path', { d: path(current), class: 'chart-current' }));
    const step = Math.max(1, Math.ceil(labels.length / Math.max(2, Math.floor(plotWidth / 90))));
    labels.forEach((label, index) => { if (!current[index] || (index % step && index !== labels.length - 1)) return; const text = svg('text', { x: current[index][0], y: height - 7, 'text-anchor': index === 0 ? 'start' : index === labels.length - 1 ? 'end' : 'middle' }); text.textContent = label; graph.append(text); });
    current.forEach(([x, y], index) => { const dot = svg('circle', { cx: x, cy: y, r: 3.5, class: 'chart-point' }); const title = svg('title'); title.textContent = `${labels[index]}: ${formatValue(series[index])}${previous.length ? `; previous: ${formatValue(previous[index])}` : ''}`; dot.append(title); graph.append(dot); });
    container.replaceChildren(graph);
};
export const initializeAdminDashboard = (root = document) => {
    if (root.matches?.('[data-sparkline]')) renderSparkline(root);
    if (root.matches?.('[data-dashboard-line]')) renderLine(root);
    root.querySelectorAll('[data-sparkline]').forEach(renderSparkline);
    root.querySelectorAll('[data-dashboard-line]').forEach(renderLine);
};
initializeAdminDashboard();
let chartResizeTimer;
window.addEventListener('resize', () => {
    window.clearTimeout(chartResizeTimer);
    chartResizeTimer = window.setTimeout(() => document.querySelectorAll('[data-dashboard-line]').forEach(renderLine), 100);
});
let agentsRefresh = false;
window.setInterval(async () => {
    const current = document.querySelector('[data-dashboard-agents]');
    if (!current || document.hidden || agentsRefresh) return;
    agentsRefresh = true;
    try {
        const response = await fetch(current.dataset.dashboardAgentsUrl, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store',
        });
        if (!response.ok || response.redirected || !response.headers.get('content-type')?.includes('application/json')) return;
        const data = await response.json();
        if (typeof data.agents_html !== 'string') return;
        const nextDocument = new DOMParser().parseFromString(`<div>${data.agents_html}</div>`, 'text/html');
        const next = nextDocument.body.firstElementChild;
        if (next && current.isConnected && next.innerHTML !== current.innerHTML) {
            current.replaceChildren(...Array.from(next.childNodes));
        }
        const active = document.querySelector('[data-dashboard-active-deliveries] strong');
        const nextActive = Number(data.active_deliveries);
        if (active && Number.isInteger(nextActive) && nextActive >= 0) active.textContent = nextActive.toLocaleString();
    } catch { /* Keep the last visible state until the next refresh. */ }
    finally { agentsRefresh = false; }
}, 15000);
