'use strict';
(() => {
  const $ = id => document.getElementById(id);
  const state = {types:[],articles:[],mine:[],all:[],user:null,admin:false,csrf:'',timer:null};
  const element = (tag,text) => {const x=document.createElement(tag);if(text!==undefined)x.textContent=String(text);return x};
  const message = (s,bad=false) => {const x=$('blog-message');x.textContent=s;x.hidden=!s;x.classList.toggle('error',bad)};
  async function request(url,method='GET',payload=null) {
    const options={method,credentials:'same-origin',headers:{}};
    if(payload!==null){
      options.headers['X-CSRF-Token']=state.csrf;
      if(payload instanceof FormData)options.body=payload;
      else {options.headers['Content-Type']='application/json';options.body=JSON.stringify(payload)}
    }
    const response=await fetch(url,options);
    const token=response.headers.get('X-CSRF-Token');if(token)state.csrf=token;
    let data;try{data=await response.json()}catch{throw Error('Serveur indisponible, vérifiez PHP et MySQL.')}
    if(!response.ok)throw Error(data.error||'Erreur de service');
    return data;
  }
  function fillTypes(select,empty=false) {
    const previous=select.value;select.replaceChildren();
    if(empty)select.add(new Option('Tous les types',''));
    for(const t of state.types)select.add(new Option(t.nom,String(t.id)));
    if(Array.from(select.options).some(o=>o.value===previous))select.value=previous;
  }
  function media(parent,a){
    if(a.image_url){const img=element('img');img.src=String(a.image_url).replace(/^\/(?=media\/)/,'');img.alt='Image de l’article';img.loading='lazy';parent.append(img)}
    if(a.video_url){const v=element('video');v.src=String(a.video_url).replace(/^\/(?=media\/)/,'');v.controls=true;v.preload='metadata';parent.append(v)}
  }
  function displayPosts() {
    const list=$('blog-posts');list.replaceChildren();
    $('article-count').textContent=state.articles.length+' article'+(state.articles.length>1?'s':'');
    if(!state.articles.length){const empty=element('div');empty.className='blog-empty';empty.append(element('h3','Aucun article trouvé'),element('p','Essayez une autre recherche ou une autre catégorie.'));list.append(empty);return;}
    for(const article of state.articles)list.append(window.TerraqBlogCards.create(article,state.user,request,message));
  }
  function renderCategories(){
    const wrap=$('blog-side-types');wrap.replaceChildren();
    for(const type of state.types){
      const button=element('button');button.type='button';button.className='category-button';
      button.append(element('span',type.nom),element('b',type.nombre_articles));
      button.onclick=()=>{$('blog-filter').value=String(type.id);reloadPublic().catch(e=>message(e.message,true));document.getElementById('articles').scrollIntoView({behavior:'smooth'})};
      wrap.append(button);
    }
  }
  function action(parent,label,handler){
    const b=element('button',label);b.type='button';b.className='outline';b.onclick=handler;parent.append(b);
  }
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
  function rowFor(a,container){
    const row=element('div');row.className='blog-admin-row';
    row.append(element('span',a.titre+' — '+a.auteur+' ('+a.type_nom+') · '+(Number(a.publie)?'Publié':'Brouillon')));
    const buttons=element('div');buttons.className='actions';
    action(buttons,'Modifier',()=>editArticle(a));
    action(buttons,'Supprimer',()=>mutate('article','delete',{id:a.id},'Supprimer définitivement cet article ?'));
    row.append(buttons);container.append(row);
  }
  function renderMine(){
    const list=$('blog-my-articles');list.replaceChildren();
    if(!state.mine.length)list.append(element('p','Vous n’avez pas encore publié d’article.'));
    else state.mine.forEach(a=>rowFor(a,list));
  }
  function renderAdmin(){
    const types=$('blog-admin-types');types.replaceChildren();
    for(const t of state.types){
      const row=element('div');row.className='blog-admin-row';row.append(element('span',t.nom+' — '+t.description));
      const btn=element('div');btn.className='actions';
      action(btn,'Modifier',()=>{const f=$('blog-type-form');f.elements.id.value=t.id;f.elements.nom.value=t.nom;f.elements.description.value=t.description;f.scrollIntoView({behavior:'smooth'})});
      action(btn,'Supprimer',()=>mutate('type','delete',{id:t.id},'Supprimer le type '+t.nom+' ?'));
      row.append(btn);types.append(row);
    }
    const list=$('blog-admin-articles');list.replaceChildren();
    for(const a of state.all)rowFor(a,list);
  }
  async function reloadPublic(){
    const params=new URLSearchParams();
    if($('blog-filter').value)params.set('type_id',$('blog-filter').value);
    if($('blog-search').value.trim())params.set('q',$('blog-search').value.trim());
    const info=await request('api/blog?'+params.toString());
    state.types=info.types;state.articles=info.articles;
    fillTypes($('blog-filter'),true);fillTypes(form.elements.type_id);
    displayPosts();renderCategories();
  }
  async function reloadPrivate(){
    if(!state.user)return;
    const mine=await request('api/blog/mine');state.mine=mine.articles;renderMine();
    const likes=await request('api/blog/likes');window.TerraqBlogCards.setLikes(likes.liked_ids);displayPosts();
    if(state.admin){
      const all=await request('api/admin/blog');state.all=all.articles;renderAdmin();
    }
  }
  async function refresh(){
    await reloadPublic();await reloadPrivate();
  }
  async function mutate(entity,operation,values,confirmText=''){
    if(confirmText&&!confirm(confirmText))return false;
    try{
      await request('api/blog/manage','POST',{entity,action:operation,...values});
      message('Modification enregistrée.');await refresh();return true;
    }catch(e){message(e.message,true);return false}
  }
  async function upload(file,kind){
    if(!file)return '';
    const image=kind==='image';
    if(!((image?['image/jpeg','image/png','image/webp']:['video/mp4','video/webm']).includes(file.type)))throw Error('Format '+kind+' non autorisé.');
    if(file.size>(image?5:25)*1024*1024)throw Error((image?'Image : 5 Mo':'Vidéo : 25 Mo')+' maximum.');
    const fd=new FormData();fd.append('media',file);
    const data=await request('api/blog/upload','POST',fd);
    if(data.kind!==kind)throw Error('Mauvais type de fichier reçu.');
    return data.url;
  }
  $('blog-filter').onchange=()=>reloadPublic().catch(e=>message(e.message,true));
  $('blog-search').oninput=()=>{clearTimeout(state.timer);state.timer=setTimeout(()=>reloadPublic().catch(e=>message(e.message,true)),300)};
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
  $('blog-type-form').onsubmit=async event=>{
    event.preventDefault();const f=event.currentTarget;
    if(!f.reportValidity())return;
    const success=await mutate('type',f.elements.id.value?'update':'create',{id:f.elements.id.value||undefined,nom:f.elements.nom.value.trim(),description:f.elements.description.value.trim()});
    if(success)f.reset();
  };
  async function init(){
    try{
      // GET /api/account provides the CSRF token as a response header.
      const account=await request('api/account');state.user=account.user;
      state.admin=account.user?.role==='administrateur';
      $('blog-guest').hidden=Boolean(account.user);
      $('sidebar-write').href=account.user?'#blog-editor':'index.html#compte';
      $('blog-editor').hidden=!(account.user&&['agriculteur','administrateur'].includes(account.user.role));
      $('blog-admin').hidden=!state.admin;
      await refresh();
    }catch(e){message(e.message,true)}
  }
  init();
})();