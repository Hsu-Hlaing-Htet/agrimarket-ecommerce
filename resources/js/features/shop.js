document.querySelectorAll('[data-shop-page]').forEach(page=>{const open=page.querySelector('[data-shop-open]'),drawer=page.querySelector('#shop-filters'),scrim=page.querySelector('.shop-page__scrim');if(!open)return;let previous;const close=()=>{drawer.classList.remove('is-open');scrim.hidden=true;open.setAttribute('aria-expanded','false');document.body.style.overflow=previous??'';open.focus()};open.addEventListener('click',()=>{previous=document.body.style.overflow;drawer.classList.add('is-open');scrim.hidden=false;open.setAttribute('aria-expanded','true');document.body.style.overflow='hidden';drawer.querySelector('button').focus()});page.querySelectorAll('[data-shop-close]').forEach(button=>button.addEventListener('click',close));document.addEventListener('keydown',event=>{if(event.key==='Escape'&&drawer.classList.contains('is-open'))close()})});

document.addEventListener('change', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('[data-shop-sort] [data-dropdown-value]')) return;
    input.closest('form')?.requestSubmit();
});
