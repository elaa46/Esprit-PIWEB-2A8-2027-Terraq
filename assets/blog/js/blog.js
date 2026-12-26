'use strict';
/* FrontOffice : lecture du blog, recherche, filtre, et articles du membre connecté.
   Les fonctions communes sont dans blog-commun.js ; l'administration est dans blog-admin.js. */
(() => {
  const {$,element,message,request,fillTypes,mutation,articleForm} = window.TerraqBlog;
  const state = {types:[],articles:[],mine:[],user:null,timer:null};
  const mutate=mutation('index.php/api/blog/manage',()=>refresh());
  const {form,rowFor}=articleForm(mutate);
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
  function renderMine(){
    const list=$('blog-my-articles');list.replaceChildren();
    if(!state.mine.length)list.append(element('p','Vous n’avez pas encore publié d’article.'));
    else state.mine.forEach(a=>rowFor(a,list));
  }
  async function reloadPublic(){
    const params=new URLSearchParams();
    if($('blog-filter').value)params.set('type_id',$('blog-filter').value);
    if($('blog-search').value.trim())params.set('q',$('blog-search').value.trim());
    const info=await request('index.php/api/blog?'+params.toString());
    state.types=info.types;state.articles=info.articles;
    fillTypes($('blog-filter'),state.types,true);fillTypes(form.elements.type_id,state.types);
    displayPosts();renderCategories();
  }
  async function reloadPrivate(){
    if(!state.user)return;
    const mine=await request('index.php/api/blog/mine');state.mine=mine.articles;renderMine();
    const likes=await request('index.php/api/blog/likes');window.TerraqBlogCards.setLikes(likes.liked_ids);displayPosts();
  }
  async function refresh(){
    await reloadPublic();await reloadPrivate();
  }
  $('blog-filter').onchange=()=>reloadPublic().catch(e=>message(e.message,true));
  $('blog-search').oninput=()=>{clearTimeout(state.timer);state.timer=setTimeout(()=>reloadPublic().catch(e=>message(e.message,true)),300)};
  async function init(){
    try{
      // GET /api/account provides the CSRF token as a response header.
      const account=await request('index.php/api/account');state.user=account.user;
      $('blog-guest').hidden=Boolean(account.user);
      $('sidebar-write').href=account.user?'#blog-editor':'index.php?page=espace#compte';
      $('blog-editor').hidden=!(account.user&&['agriculteur','administrateur'].includes(account.user.role));
      $('lien-backoffice').hidden=account.user?.role!=='administrateur'; // lien vers le BackOffice
      await refresh();
    }catch(e){message(e.message,true)}
  }
  init();
})();