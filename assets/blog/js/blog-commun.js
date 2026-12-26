'use strict';
/* Fonctions communes au FrontOffice (blog.js) et au BackOffice (blog-admin.js, agriculture-admin.js) :
   appels à l'API avec le jeton CSRF, messages, formulaire d'article et envoi des médias. */
window.TerraqBlog = (() => {
  const $ = id => document.getElementById(id);
  let csrf='';
  const element = (tag,text) => {const x=document.createElement(tag);if(text!==undefined)x.textContent=String(text);return x};
  const message = (s,bad=false) => {const x=$('blog-message');x.textContent=s;x.hidden=!s;x.classList.toggle('error',bad)};
  // La base garde « /media/fichier » : les fichiers sont dans assets/blog/media/
  const mediaUrl = url => String(url).replace(/^\/media\//,'../../../assets/blog/media/');
  async function request(url,method='GET',payload=null) {
    const options={method,credentials:'same-origin',headers:{}};
    if(payload!==null){
      options.headers['X-CSRF-Token']=csrf;
      if(payload instanceof FormData)options.body=payload;
      else {options.headers['Content-Type']='application/json';options.body=JSON.stringify(payload)}
    }
    const response=await fetch(url,options);
    const token=response.headers.get('X-CSRF-Token');if(token)csrf=token;
    let data;try{data=await response.json()}catch{throw Error('Serveur indisponible, vérifiez PHP et MySQL.')}
    if(!response.ok)throw Error(data.error||'Erreur de service');
    return data;
  }
  function fillTypes(select,types,empty=false) {
    const previous=select.value;select.replaceChildren();
    if(empty)select.add(new Option('Tous les types',''));
    for(const t of types)select.add(new Option(t.nom,String(t.id)));
    if(Array.from(select.options).some(o=>o.value===previous))select.value=previous;
  }
  function media(parent,a){
    if(a.image_url){const img=element('img');img.src=mediaUrl(a.image_url);img.alt='Image de l’article';img.loading='lazy';parent.append(img)}
    if(a.video_url){const v=element('video');v.src=mediaUrl(a.video_url);v.controls=true;v.preload='metadata';parent.append(v)}
  }
  function action(parent,label,handler){
    const b=element('button',label);b.type='button';b.className='outline';b.onclick=handler;parent.append(b);
  }
  // Ajout, modification ou suppression : url = route de l'espace, refresh = rechargement des listes
  function mutation(url,refresh){
    return async (entity,operation,values,confirmText='')=>{
      if(confirmText&&!confirm(confirmText))return false;
      try{
        await request(url,'POST',{entity,action:operation,...values});
        message('Modification enregistrée.');await refresh();return true;
      }catch(e){message(e.message,true);return false}
    };
  }
  async function upload(file,kind){
    if(!file)return '';
    const image=kind==='image';
    if(!((image?['image/jpeg','image/png','image/webp']:['video/mp4','video/webm']).includes(file.type)))throw Error('Format '+kind+' non autorisé.');
    if(file.size>(image?5:25)*1024*1024)throw Error((image?'Image : 5 Mo':'Vidéo : 25 Mo')+' maximum.');
    const fd=new FormData();fd.append('media',file);
    const data=await request('index.php/api/blog/upload','POST',fd);
    if(data.kind!==kind)throw Error('Mauvais type de fichier reçu.');
    return data.url;
  }
  // Formulaire d'article (le même dans les deux espaces) ; mutate = fonction donnée par mutation()
  function articleForm(mutate){
    const form=$('blog-article-form');
    function editArticle(a){
      form.elements.id.value=a.id;
      for(const name of ['titre','contenu','type_id','image_url','video_url'])form.elements[name].value=a[name]||'';
      form.elements.publie.checked=Boolean(Number(a.publie));
      showMediaPreview();form.scrollIntoView({behavior:'smooth'});
    }
    function showMediaPreview(){
      const preview=$('blog-media-preview');preview.replaceChildren();
      const a={image_url:form.elements.image_url.value,video_url:form.elements.video_url.value};
      const box=element('div');box.className='blog-preview';media(box,a);preview.append(box);
      if(a.image_url)action(preview,'Retirer l’image',()=>{form.elements.image_url.value='';showMediaPreview()});
      if(a.video_url)action(preview,'Retirer la vidéo',()=>{form.elements.video_url.value='';showMediaPreview()});
    }
    // Une ligne de liste avec les boutons Modifier et Supprimer
    function rowFor(a,container){
      const row=element('div');row.className='blog-admin-row';
      row.append(element('span',a.titre+' — '+a.auteur+' ('+a.type_nom+') · '+(Number(a.publie)?'Publié':'Brouillon')));
      const buttons=element('div');buttons.className='actions';
      action(buttons,'Modifier',()=>editArticle(a));
      action(buttons,'Supprimer',()=>mutate('article','delete',{id:a.id},'Supprimer définitivement cet article ?'));
      row.append(buttons);container.append(row);
    }
    form.onreset=()=>{setTimeout(()=>{form.elements.id.value='';form.elements.image_url.value='';form.elements.video_url.value='';showMediaPreview()},0)};
    form.onsubmit=async event=>{
      event.preventDefault();
      if(!form.reportValidity())return;
      const submit=$('blog-save');submit.disabled=true;
      try{
        const img=$('blog-image-file').files[0],vid=$('blog-video-file').files[0];
        const imageUrl=img?await upload(img,'image'):form.elements.image_url.value;
        const videoUrl=vid?await upload(vid,'video'):form.elements.video_url.value;
        const data={
          id:form.elements.id.value||undefined,
          titre:form.elements.titre.value.trim(),
          type_id:Number(form.elements.type_id.value),
          contenu:form.elements.contenu.value.trim(),
          publie:form.elements.publie.checked,
          image_url:imageUrl,video_url:videoUrl
        };
        const success=await mutate('article',data.id?'update':'create',data);
        if(success)form.reset();
      }catch(e){message(e.message,true)}
      finally{submit.disabled=false}
    };
    return {form,rowFor};
  }
  return {$,element,message,mediaUrl,request,fillTypes,action,mutation,articleForm};
})();
