'use strict';
window.TerraqBlogCards = (() => {
  let likedIds = new Set();
  function setLikes(ids) { likedIds = new Set(ids.map(Number)); }
  const make = (tag, text) => {
    const n = document.createElement(tag);
    if (text !== undefined) n.textContent = String(text);
    return n;
  };
  function btn(text, className) {
    const button = make('button', text);
    button.type = 'button'; button.className = className;
    return button;
  }
  function create(article, user, request, notice) {
    const card = make('article'); card.className = 'blog-post';
    const cover = make('div'); cover.className = 'post-cover';
    if (article.image_url) {
      const img = make('img'); img.src = window.TerraqBlog.mediaUrl(article.image_url); img.alt = 'Illustration de l’article'; img.loading = 'lazy'; cover.append(img);
    } else {
      const decor = make('span','✳'); decor.className='cover-art'; cover.append(decor);
    }
    const category = make('span', article.type_nom); category.className = 'post-category'; cover.append(category);
    const body = make('div'); body.className = 'post-body';
    const byline = make('div'); byline.className = 'post-byline';
    const avatar = make('span', (article.auteur || 'T').charAt(0).toUpperCase()); avatar.className = 'post-avatar';
    const author = make('strong',article.auteur); const date = make('span',String(article.cree_le).slice(0,10));
    byline.append(avatar,author,date);
    const title = make('h2',article.titre); title.className = 'post-title';
    const content = make('p'); content.className = 'post-content';
    const chars = Array.from(article.contenu || '');
    const hasMore = chars.length > 300;
    let expanded = false;
    function updateText() {content.textContent = expanded || !hasMore ? chars.join('') : chars.slice(0,300).join('')+'…'; }
    updateText();
    body.append(byline,title,content);
    if (hasMore) {
      const more = btn('Voir plus →','read-more');
      more.onclick = () => {expanded=!expanded;updateText();more.textContent=expanded?'Voir moins ↑':'Voir plus →'};
      body.append(more);
    }
    if (article.video_url) {
      const videoWrap = make('div'); videoWrap.className = 'post-media-extra';
      const video = make('video'); video.src = window.TerraqBlog.mediaUrl(article.video_url); video.controls = true; video.preload = 'none';
      videoWrap.append(video);body.append(videoWrap);
    }
    const footer = make('div'); footer.className = 'post-footer';
    const like = btn('','social-button'); const likeSymbol = make('span','♡');likeSymbol.className = 'symbol';
    const likeCount = make('span',Number(article.likes_count||0));like.append(likeSymbol,make('span','J’aime'),likeCount);
    function updateLike() {
      const liked = likedIds.has(Number(article.id));
      like.classList.toggle('liked',liked);likeSymbol.textContent=liked?'♥':'♡';
      like.setAttribute('aria-pressed',String(liked));
      like.title = liked ? 'Retirer mon like' : 'Aimer cet article';
    }
    updateLike();
    like.onclick = async () => {
      if (!user) { notice('Connectez-vous pour aimer un article.',true);return; }
      like.disabled=true;
      try {
        const result=await request('index.php/api/blog/social','POST',{action:'like',article_id:Number(article.id)});
        if(result.liked) likedIds.add(Number(article.id));else likedIds.delete(Number(article.id));
        likeCount.textContent=result.likes_count;updateLike();
      } catch(e) {notice(e.message,true)}
      finally {like.disabled=false}
    };
    const commentToggle = btn('','social-button'); const bubble = make('span','▤'); bubble.className='symbol';
    const commentsCount = make('span', Number(article.comments_count || 0));
    commentToggle.append(bubble,make('span','Commentaires'),commentsCount);
    const commentPanel = make('section'); commentPanel.className = 'comment-panel'; commentPanel.hidden=true;
    const commentList = make('div'); commentList.className = 'comment-list';
    const commentForm = make('form'); commentForm.className = 'comment-form';
    const textarea = make('textarea');textarea.maxLength=1000;textarea.minLength=2;textarea.rows=3;textarea.required=true;
    textarea.placeholder='Partagez votre avis avec la communauté…';textarea.setAttribute('aria-label','Votre commentaire');
    const submit = make('button','Publier mon commentaire');submit.type='submit';
    commentForm.append(textarea,submit);
    if (user) commentPanel.append(commentList,commentForm);
    else {commentPanel.append(commentList,make('p','Connectez-vous pour laisser un commentaire.')); }
    async function loadComments() {
      const data = await request('index.php/api/blog/comments?article_id='+encodeURIComponent(article.id));
      commentList.replaceChildren();
      commentsCount.textContent=data.comments.length;
      if(!data.comments.length)commentList.append(make('p','Aucun commentaire pour le moment.'));
      for(const c of data.comments){
        const item=make('div'); item.className='comment-item';
        const heading=make('div'); heading.className='comment-heading';
        const name=make('strong',c.auteur);const date=make('span',String(c.cree_le).slice(0,16));
        heading.append(name,date);
        if(user&&(Number(c.utilisateur_id)===Number(user.id)||user.role==='administrateur')){
          const del=btn('Supprimer','inline-delete');
          del.onclick=async()=>{
            if(!confirm('Supprimer ce commentaire ?'))return;
            try{
              await request('index.php/api/blog/social','POST',{action:'delete_comment',id:Number(c.id)});
              await loadComments();
            }catch(e){notice(e.message,true)}
          };
          heading.append(del);
        }
        item.append(heading,make('p',c.contenu));commentList.append(item);
      }
    }
    commentToggle.onclick=async()=>{
      commentPanel.hidden=!commentPanel.hidden;
      commentToggle.setAttribute('aria-expanded',String(!commentPanel.hidden));
      if(!commentPanel.hidden){ try{await loadComments()}catch(e){notice(e.message,true)} }
    };
    if(user){
      commentForm.onsubmit=async(event)=>{
        event.preventDefault();if(!commentForm.reportValidity())return;
        submit.disabled=true;
        try{
          await request('index.php/api/blog/social','POST',{action:'comment',article_id:Number(article.id),contenu:textarea.value.trim()});
          textarea.value='';await loadComments();notice('Commentaire publié.');
        }catch(e){notice(e.message,true)}finally{submit.disabled=false}
      };
    }
    footer.append(like,commentToggle);
    card.append(cover,body,footer,commentPanel);
    return card;
  }
  return {create,setLikes};
})();