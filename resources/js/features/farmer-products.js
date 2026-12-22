import { refreshAdminDataTable } from '../admin/data-table-ajax.js';
import { restoreAuthentication } from './async-auth.js';
import { t } from './i18n.js';
import { safeFailureMessage } from './inline-validation.js';

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-product-status-form]')) return;
    event.preventDefault();
    if (form.dataset.processing === 'true') return;

    const button = form.querySelector('button[type="submit"]');
    form.dataset.processing = 'true';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (restoreAuthentication(response)) return;
        if (response.redirected) {
            location.assign(response.url);
            return;
        }
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(safeFailureMessage(response, result, 'Product status could not be updated.'));
        window.AgriMarketToasts?.show({ variant: 'success', message: t(result.message || 'Product status updated.') });
        if (!await refreshAdminDataTable(form.closest('[data-data-table]'))) {
            window.AgriMarketToasts?.show({ variant: 'error', message: t('Status saved, but the table could not refresh.') });
        }
    } catch (error) {
        window.AgriMarketToasts?.show({ variant: 'error', message: error.message });
    } finally {
        delete form.dataset.processing;
        button.disabled = false;
        button.removeAttribute('aria-busy');
    }
});

document.addEventListener('click', event => {
    if (!(event.target instanceof Element) || event.target.closest('a,button,form,input,label') || event.defaultPrevented) return;
    event.target.closest('[data-product-row]')?.querySelector('[data-product-link]')?.click();
});
document.addEventListener('keydown', event => {
    if ((event.key === 'Enter' || event.key === ' ') && event.target instanceof Element && event.target.matches('[data-product-row]')) {
        event.preventDefault(); event.target.querySelector('[data-product-link]')?.click();
    }
});
for (const form of document.querySelectorAll('[data-product-form]')) {
    form.addEventListener('submit', event => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';
        form.querySelector('[type="submit"]')?.setAttribute('aria-busy', 'true');
    });
    const zone=form.querySelector('[data-product-dropzone]');
    const input=form.querySelector('input[type=file]');
    const preview=form.querySelector('[data-product-previews]');
    const main=form.querySelector('[data-product-main]');
    const error=form.querySelector('[data-product-upload-error]');
    function addFiles(incoming) {
        const additions=[...incoming];
        const message=files.length+additions.length>3 ? 'Choose at most 3 images.' : additions.some(file=>!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>2*1024*1024) ? 'Use JPG, PNG or WebP images up to 2 MB each.' : '';
        error.textContent=message;error.hidden=!message;
        if (!message) files.push(...additions);
        sync();
    }
    zone.addEventListener('click',event=>{if(event.target!==input)input.click()});
    let files=[];
    function sync() {
        const transfer=new DataTransfer(); files.forEach(file=>transfer.items.add(file)); input.files=transfer.files;
        preview.replaceChildren();
        files.forEach((file,index)=>{
            const figure=document.createElement('figure');
            const image=document.createElement('img'); image.src=URL.createObjectURL(file); image.alt='Selected product image '+(index+1); image.onload=()=>URL.revokeObjectURL(image.src);
            const select=document.createElement('button'); select.type='button'; select.textContent=t(index===Number(main.value)?'Main image':'Set as main'); select.setAttribute('aria-pressed',String(index===Number(main.value))); select.onclick=()=>{main.value=String(index);sync()};
            const remove=document.createElement('button'); remove.type='button'; remove.textContent=t('Remove'); remove.onclick=()=>{const chosen=Number(main.value);files.splice(index,1);main.value=String(index===chosen?0:index<chosen?chosen-1:chosen);error.hidden=true;sync()};
            figure.className='product-upload-preview'; select.className='product-upload-main'; remove.className='product-upload-remove'; remove.setAttribute('aria-label', t('Remove :name', { name: file.name })); remove.textContent='×'; figure.append(image,select,remove);preview.append(figure);
        });
    }
    input.addEventListener('change',()=>{addFiles(input.files)});
    zone.addEventListener('dragover',event=>{event.preventDefault();zone.classList.add('is-dragging')});
    zone.addEventListener('dragleave',()=>zone.classList.remove('is-dragging'));
    zone.addEventListener('drop',event=>{event.preventDefault();zone.classList.remove('is-dragging');addFiles(event.dataTransfer.files)});
    zone.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();input.click()}});
}

document.addEventListener('click', event => {
    if (!(event.target instanceof Element)) return;
    const thumbnail = event.target.closest('[data-product-thumbnail]');
    if (!thumbnail) return;
    const gallery = thumbnail.closest('[data-product-gallery]');
    gallery.querySelector('[data-product-main-image]').src = thumbnail.dataset.imageUrl;
    document.querySelector('[data-product-preview-image]').src = thumbnail.dataset.imageUrl;
    gallery.querySelectorAll('[data-product-thumbnail]').forEach(button => button.setAttribute('aria-pressed', String(button === thumbnail)));
});
