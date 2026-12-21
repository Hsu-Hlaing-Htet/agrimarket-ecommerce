const source = document.getElementById('agrimarket-js-translations');
let messages = {};
try { messages = JSON.parse(source?.textContent || '{}'); } catch { messages = {}; }

export const t = (key, replacements = {}) => {
    let value = messages[key] || key;
    for (const [name, replacement] of Object.entries(replacements)) {
        value = value.replaceAll(`:${name}`, String(replacement));
    }
    return value;
};
