'use strict';
/* BackOffice : CRUD des types et de tous les articles (fonctions communes : blog-commun.js). */
(() => {
  const {$,element,message,request,fillTypes,action,mutation,articleForm} = window.TerraqBlog;
  const mutate=mutation('index.php/api/admin/blog',()=>refresh());
  const {form,rowFor}=articleForm(mutate);
  const typeForm=$('blog-type-form');
  function renderTypes(list){
    const types=$('blog-admin-types');types.replaceChildren();
    for(const t of list){
      const row=element('div');row.className='blog-admin-row';row.append(element('span',t.nom+' — '+t.description));
      const btn=element('div');btn.className='actions';
      action(btn,'Modifier',()=>{const f=typeForm;f.elements.id.value=t.id;f.elements.nom.value=t.nom;f.elements.description.value=t.description;f.scrollIntoView({behavior:'smooth'})});
      action(btn,'Supprimer',()=>mutate('type','delete',{id:t.id},'Supprimer le type '+t.nom+' ?'));
      row.append(btn);types.append(row);
    }
  }
  async function refresh(){
    const all=await request('index.php/api/admin/blog'); // la réponse donne aussi le jeton CSRF
    renderTypes(all.types);fillTypes(form.elements.type_id,all.types);
    const list=$('blog-admin-articles');list.replaceChildren();
    for(const a of all.articles)rowFor(a,list);
  }
  // reset() ne vide pas un champ caché : sans cette ligne, l'ajout suivant modifierait l'ancien type
  typeForm.onreset=()=>{typeForm.elements.id.value=''};
  typeForm.onsubmit=async event=>{
    event.preventDefault();const f=event.currentTarget;
    if(!f.reportValidity())return;
    const success=await mutate('type',f.elements.id.value?'update':'create',{id:f.elements.id.value||undefined,nom:f.elements.nom.value.trim(),description:f.elements.description.value.trim()});
    if(success)f.reset();
  };
  refresh().catch(e=>message(e.message,true));
})();
