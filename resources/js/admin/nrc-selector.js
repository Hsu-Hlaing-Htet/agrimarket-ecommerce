import reference from '../../data/myanmar-nrc-reference.json';
import { setAdminDropdownOptions, setAdminDropdownValue } from './dropdown-select.js';
import { t } from '../features/i18n.js';

const BURMESE_DIGITS = '၀၁၂၃၄၅၆၇၈၉';

const normalizeDigits = (value) => Array.from(value, (character) => {
    const digit = BURMESE_DIGITS.indexOf(character);
    return digit === -1 ? character : String(digit);
}).join('');

const findCode = (options, candidate) =>
    options.find((option) => option.value.toLowerCase() === candidate.toLowerCase())?.value ?? '';

const initializedSelectors = new WeakSet();

export const initializeNrcSelectors = () => {
    document.querySelectorAll('[data-nrc-selector]').forEach((root) => {
        if (initializedSelectors.has(root) || root.dataset.nrcInitialized === 'true') return;

        const region = root.querySelector('[data-nrc-region]');
        const township = root.querySelector('[data-nrc-township]');
        const type = root.querySelector('[data-nrc-type]');
        const number = root.querySelector('[data-nrc-number]');
        const combined = root.querySelector('[data-nrc-value]');

        if (
            !(region instanceof HTMLElement)
            || !(township instanceof HTMLElement)
            || !(type instanceof HTMLElement)
            || !(number instanceof HTMLInputElement)
            || !(combined instanceof HTMLInputElement)
        ) {
            return;
        }

        initializedSelectors.add(root);
        root.dataset.nrcInitialized = 'true';
        let touched = false;
        const numberErrorId = `${number.id}-error`;
        const clearNumberError = () => {
            const errorIds = [...root.querySelectorAll('[data-client-field-error]')]
                .map((error) => { error.remove(); return error.id; });
            number.setAttribute('aria-describedby', (number.getAttribute('aria-describedby') ?? '')
                .split(/\s+/).filter((id) => id && id !== numberErrorId && !errorIds.includes(id)).join(' '));
            if (!root.querySelector('[data-server-field-error]')) number.removeAttribute('aria-invalid');
        };
        const populateTownships = (regionCode, selectedCode = '') => {
            const options = (reference.townships[regionCode] ?? []).map((item) => ({
                value: item.code,
                label: item.code,
            }));
            const selectedValue = findCode(options, selectedCode);

            setAdminDropdownOptions(township, options, selectedValue);
        };

        const updateCombinedValue = () => {
            const regionValue = region.querySelector('[data-dropdown-value]')?.value ?? '';
            const townshipValue = township.querySelector('[data-dropdown-value]')?.value ?? '';
            const typeValue = type.querySelector('[data-dropdown-value]')?.value ?? '';

            combined.value = regionValue && townshipValue && typeValue && number.value.length === 6
                ? `${regionValue}/${townshipValue}(${typeValue})${number.value}`
                : '';
            if (number.validity.valid) clearNumberError();
            if (touched && combined.value && combined.value.toUpperCase() !== initialValue.toUpperCase()) {
                const serverError = root.querySelector('[data-server-field-error]');
                if (serverError) {
                    root.querySelectorAll('[aria-describedby]').forEach((control) => {
                        const ids = (control.getAttribute('aria-describedby') ?? '').split(/\s+/)
                            .filter((id) => id && id !== serverError.id);
                        if (ids.length) control.setAttribute('aria-describedby', ids.join(' '));
                        else control.removeAttribute('aria-describedby');
                    });
                    serverError.remove();
                }
                root.querySelectorAll('[data-dropdown-trigger]').forEach((trigger) => {
                    trigger.removeAttribute('aria-invalid');
                    trigger.removeAttribute('data-server-invalid');
                });
                root.querySelectorAll('[data-dropdown-error]').forEach((error) => { error.hidden = true; });
                number.removeAttribute('aria-invalid');
            }
        };

        const initialValue = normalizeDigits(root.dataset.initialValue ?? '').replace(/\s+/g, '');
        const supportedTypes = [...type.querySelectorAll('[data-dropdown-option]')]
            .map((option) => option.dataset.value)
            .filter(Boolean)
            .join('');
        const initialMatch = initialValue.match(new RegExp(`^(\\d{1,2})/([A-Za-z0-9]+)\\(([${supportedTypes}])\\)(\\d{0,6})$`, 'i'));

        if (initialMatch) {
            const regionCode = String(Number.parseInt(initialMatch[1], 10));
            const regionOptions = [...region.querySelectorAll('[data-dropdown-option]')].map((option) => ({
                value: option.dataset.value ?? '',
                label: option.querySelector('span')?.textContent?.trim() ?? '',
            }));
            setAdminDropdownValue(region, findCode(regionOptions, regionCode));
            const selectedRegion = region.querySelector('[data-dropdown-value]')?.value ?? '';
            populateTownships(selectedRegion, initialMatch[2]);
            const typeOptions = [...type.querySelectorAll('[data-dropdown-option]')].map((option) => ({
                value: option.dataset.value ?? '',
                label: option.querySelector('span')?.textContent?.trim() ?? '',
            }));
            setAdminDropdownValue(type, findCode(typeOptions, initialMatch[3]));
            number.value = initialMatch[4].slice(0, 6);
            updateCombinedValue();
        } else {
            combined.value = root.dataset.initialValue ?? '';
            const defaultRegion = region.querySelector('[data-dropdown-value]')?.value ?? '1';
            populateTownships(defaultRegion);
        }

        region.querySelector('[data-dropdown-value]')?.addEventListener('change', () => {
            touched = true;
            const regionCode = region.querySelector('[data-dropdown-value]')?.value ?? '';
            populateTownships(regionCode);
            updateCombinedValue();
        });

        township.querySelector('[data-dropdown-value]')?.addEventListener('change', () => { touched = true; updateCombinedValue(); });
        type.querySelector('[data-dropdown-value]')?.addEventListener('change', () => { touched = true; updateCombinedValue(); });

        number.addEventListener('input', () => {
            touched = true;
            number.value = normalizeDigits(number.value).replace(/\D/g, '').slice(0, 6);
            updateCombinedValue();
        });
        number.addEventListener('blur', () => {
            if (number.disabled || number.validity.valid || root.querySelector('[data-server-field-error], [data-client-field-error]')) return;
            let error = root.querySelector('[data-client-field-error]');
            if (!error) {
                error = document.createElement('span');
                error.className = 'field-error';
                error.dataset.clientFieldError = '';
                error.id = numberErrorId;
                root.append(error);
            }
            error.textContent = t('Enter a six-digit NRC number.');
            number.setAttribute('aria-invalid', 'true');
            number.setAttribute('aria-describedby', `${number.getAttribute('aria-describedby') ?? ''} ${numberErrorId}`.trim());
        });
    });
};
