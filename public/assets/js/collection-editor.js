document.querySelectorAll('[data-collection-fields]').forEach(list=>{
 const add=document.querySelector('[data-add-collection-field]'),template=document.querySelector('[data-collection-field-template]');
 if(!add||!template)return;
 const refresh=()=>{add.disabled=list.querySelectorAll('[data-collection-field]').length>=20};
 add.addEventListener('click',()=>{if(list.querySelectorAll('[data-collection-field]').length>=20)return;list.append(template.content.cloneNode(true));refresh();list.lastElementChild?.querySelector('input')?.focus()});
 list.addEventListener('click',event=>{const button=event.target.closest('[data-remove-collection-field]');if(!button)return;button.closest('[data-collection-field]')?.remove();refresh()});
 refresh();
});