if(window.parent!==window){
  if(document.body.hasAttribute('data-recipe-saved'))window.parent.postMessage('snc-recipe-saved',window.location.origin);
  document.querySelector('[data-recipe-modal-cancel]')?.addEventListener('click',()=>{
    if(!document.getElementById('snc-recipe-form')?.dataset.saving)window.parent.postMessage('snc-recipe-cancel',window.location.origin);
  });
}
