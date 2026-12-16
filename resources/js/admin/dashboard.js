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
    if (!series.length || (!series.some(Boolean) && !previous.some(Boolean))) { container.textContent = 'No data in this period.'; container.classList.add('admin-dashboard-empty'); return; }
    const width = 600, height = 200, scale = Math.max(1, ...series, ...previous);
    const coords = (data) => data.map((value, index) => [32 + index * 556 / Math.max(data.length - 1, 1), 12 + (scale - value) * 155 / scale]);
    const graph = svg('svg', { viewBox: `0 0 ${width} ${height}`, preserveAspectRatio: 'none', 'aria-hidden': 'true' });
    for (let i = 0; i < 4; i++) graph.append(svg('line', { x1: 32, y1: 12 + i * 52, x2: 588, y2: 12 + i * 52, class: 'chart-grid' }));
    const current = coords(series);
    graph.append(svg('path', { d: `${path(current)} L${current.at(-1)[0].toFixed(1)},167 L32,167 Z`, class: 'chart-area' }));
    if (previous.length) graph.append(svg('path', { d: path(coords(previous)), class: 'chart-previous' }));
    graph.append(svg('path', { d: path(current), class: 'chart-current' }));
    const step = Math.max(1, Math.ceil(labels.length / 5));
    labels.forEach((label, index) => { if (index % step && index !== labels.length - 1) return; const text = svg('text', { x: current[index][0], y: 190, 'text-anchor': 'middle' }); text.textContent = label; graph.append(text); });
    current.forEach(([x, y], index) => { const dot = svg('circle', { cx: x, cy: y, r: 4, class: 'chart-point' }); const title = svg('title'); title.textContent = `${labels[index]}: ${series[index].toLocaleString()} ${container.dataset.unit || ''}${previous.length ? `; previous: ${(previous[index] || 0).toLocaleString()}` : ''}`; dot.append(title); graph.append(dot); });
    container.replaceChildren(graph);
};
export const initializeAdminDashboard = (root = document) => {
    root.querySelectorAll('[data-sparkline]').forEach(renderSparkline);
    root.querySelectorAll('[data-dashboard-line]').forEach(renderLine);
};
initializeAdminDashboard();
let agentsRefresh = false;
window.setInterval(async () => {
    const current = document.querySelector('[data-dashboard-agents]');
    if (!current || document.hidden || agentsRefresh) return;
    agentsRefresh = true;
    try {
        const response = await fetch(window.location.href, { headers: { Accept: 'text/html' } });
        if (!response.ok) return;
        const nextDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = nextDocument.querySelector('[data-dashboard-agents]');
        if (next && current.isConnected) current.replaceWith(next);
        const active = document.querySelector('[data-dashboard-active-deliveries] strong');
        const nextActive = nextDocument.querySelector('[data-dashboard-active-deliveries] strong');
        if (active && nextActive) active.textContent = nextActive.textContent;
    } catch { /* Keep the last visible state until the next refresh. */ }
    finally { agentsRefresh = false; }
}, 15000);
