'use strict';
const el = id => document.getElementById(id);
const V = window.TerraqValidation;
let registering=false;
let csrf='';
let signedIn=false;
function notice(message='',error=false) {
  el('notice').hidden=!message;
  el('notice').classList.toggle('error',error);
  el('notice').textContent=message;
}
function page() {
  if(location.hash==='#diagramme')history.replaceState(null,'','#tableau');
  const account=location.hash.startsWith('#compte');
  el('compte').hidden=!account;
  el('workspace').hidden=account;
  document.querySelectorAll('nav a[href^="#"]').forEach(link=>{
    if (link.hash===(account?'#compte':location.hash||'#tableau')) link.setAttribute('aria-current','page');
    else link.removeAttribute('aria-current');
  });
  const errors={'#compte-erreur':'La connexion externe a échoué. Réessayez.', '#compte-desactive':'Ce compte est désactivé.', '#compte-indisponible':'Ce fournisseur doit être configuré sur le serveur.'};
  if (errors[location.hash]) notice(errors[location.hash],true);
}
window.addEventListener('hashchange',page);
page();
/* Appel JSON : jeton CSRF envoyé dans X-CSRF-Token et renouvelé à chaque réponse. method : POST (défaut), PUT, DELETE. */
async function api(path,data,method='POST',retry=true) {
  const options=data===undefined?{}:{method,headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(data)};
  const response=await fetch(path,options);
  csrf=response.headers.get('X-CSRF-Token')||csrf;
  let result={};
  try { result=await response.json(); } catch { /* corps vide */ }
  if (!response.ok) {
    if (response.status===403 && result.code==='csrf' && retry && data!==undefined) {
      await api('index.php/api/account');                 // récupère un jeton valide puis rejoue une fois
      return api(path,data,method,false);
    }
    if (response.status===401 && signedIn && path!=='index.php/api/login') {
      signedIn=false;
      refresh().then(()=>notice('Votre session a expiré. Reconnectez-vous.',true)).catch(()=>{});
    }
    const error=Error(result.error || 'Le serveur a rencontré une erreur.');
    error.fields=result.fields||{};error.status=response.status;error.code=result.code;
    throw error;
  }
  return result;
}
function formMode(value) {
  registering=value;
  const form=el('credentials');
  el('register-name').hidden=!value;
  el('register-confirm').hidden=!value;
  el('password-hint').hidden=!value;
  form.elements.name.required=value;
  form.elements.password_confirm.required=value;
  form.elements.password.minLength=value?10:0;
  form.elements.password.maxLength=72;
  form.elements.password.autocomplete=value?'new-password':'current-password';
  el('form-title').textContent=value?'Inscription':'Connexion';
  el('submit-account').textContent=value?'Créer mon compte':'Se connecter';
  el('switch').textContent=value?'J’ai déjà un compte':'Créer un compte';
  V.reset(form);
}
el('switch').onclick=()=>{formMode(!registering);notice();};
function forgotMode(show=false) {
  el('forgot-panel').hidden=!show;
  el('credentials').hidden=show;
  el('switch').hidden=show;
  el('forgot-open').hidden=show;
  el('reset-panel').hidden=true;
}
el('forgot-open').onclick=()=>{forgotMode(true);notice();};
el('forgot-cancel').onclick=()=>{forgotMode(false);notice();};
const recoveryParams = () => location.hash.match(/^#compte\?reset=([a-f0-9]{64})$/)?.[1] || '';
function showResetIfLinked() {
  const token=recoveryParams();
  if (!token) return;
  forgotMode(false);
  el('credentials').hidden=true;
  el('switch').hidden=true;
  el('forgot-open').hidden=true;
  el('reset-panel').hidden=false;
  el('compte').hidden=false;
  el('workspace').hidden=true;
}
window.addEventListener('hashchange',showResetIfLinked);
showResetIfLinked();

function bindForm(id,action) {
  el(id).onsubmit=async event=>{
    event.preventDefault();
    const form=event.currentTarget;
    if(!V.check(form)) return;
    const button=event.submitter;
    if(button) button.disabled=true;
    try { await action(form); }
    catch(error) { V.server(form,error.fields); notice(error.message,true); }
    finally { if(button) button.disabled=false; }
  };
}
/* Règles de validation client (identiques à celles du serveur) */
V.bind(el('credentials'),{
  name:v=>registering?V.rules.name(v):'',
  email:v=>V.rules.email(v),
  password:(v,form)=>registering?V.rules.password(v,form.elements.email.value):(v?'':'Le mot de passe est obligatoire.'),
  password_confirm:(v,form)=>registering&&v!==form.elements.password.value?'La confirmation ne correspond pas au mot de passe.':''
});
V.meter(el('credentials').elements.password,()=>registering);
V.bind(el('profile-form'),{name:v=>V.rules.name(v),telephone:v=>V.rules.phone(v),region:v=>V.rules.region(v)});
V.bind(el('password-form'),{
  current_password:v=>v?'':'Saisissez votre mot de passe actuel.',
  new_password:(v,form)=>V.rules.password(v,el('profile-details').dataset.email||'')||(v===form.elements.current_password.value?'Le nouveau mot de passe doit être différent de l’ancien.':''),
  confirm_password:(v,form)=>v!==form.elements.new_password.value?'La confirmation ne correspond pas.':''
});
V.meter(el('password-form').elements.new_password);
bindForm('forgot-form',async form=>{
  const result=await api('index.php/api/forgot-password',{email:form.elements.email.value.trim()});
  form.reset();forgotMode(false);notice(result.message);
});
bindForm('reset-form',async form=>{
  const token=recoveryParams();
  if(!token) throw Error('Lien de récupération manquant ou invalide.');
  const password=form.elements.password.value;
  if(V.rules.password(password)) throw Error(V.rules.password(password));
  if(form.elements.password_confirm.value!==password) throw Error('La confirmation ne correspond pas.');
  const result=await api('index.php/api/reset-password',{token,password,password_confirm:form.elements.password_confirm.value});
  form.reset();history.replaceState(null,'','#compte');forgotMode(false);page();notice(result.message);
});
bindForm('credentials',async form=>{
  const data=Object.fromEntries(new FormData(form));
  if(registering) {
    await api('index.php/api/register',data);
    formMode(false);
    form.elements.password.value='';form.elements.password_confirm.value='';
    notice('Compte créé. Connectez-vous avec votre adresse e-mail.');
    form.elements.password.focus();
  } else {
    await api('index.php/api/login',{email:data.email,password:data.password});
    form.reset();
    await refresh();
    notice('Vous êtes connecté.');
  }
});
bindForm('profile-form',async form=>{
  await api('index.php/api/profile',Object.fromEntries(new FormData(form)));
  await refresh();
  notice('Profil enregistré.');
});
bindForm('password-form',async form=>{
  await api('index.php/api/password',Object.fromEntries(new FormData(form)));
  form.reset();V.reset(form);
  await refresh();
  notice('Mot de passe modifié. Vos autres sessions ont été fermées.');
});
el('logout').onclick=async()=>{
  try { await api('index.php/api/logout',{});signedIn=false;await refresh();notice('Vous êtes déconnecté.'); }
  catch(error) { notice(error.message,true); }
};
async function refresh() {
  const state=await api('index.php/api/account');
  const user=state.user;
  signedIn=Boolean(user);
  el('admin-nav').hidden=!(user?.permissions?.includes('users.manage') && !user.must_change_password);
  el('guest').hidden=Boolean(user);
  el('profile').hidden=!user;
  el('account-label').textContent=user?'Mon espace':'Connexion';
  if(state.expired&&!user) notice('Votre session a expiré après une période d’inactivité. Reconnectez-vous.',true);
  for(const provider of ['google','microsoft']) {
    const button=el(provider);
    button.setAttribute('aria-disabled',String(!state[provider]));
    button.onclick=state[provider]?null:event=>{event.preventDefault();notice('Ce fournisseur doit être configuré sur le serveur.',true);};
  }
  el('provider-note').textContent=state.google&&state.microsoft?'Utilisez votre compte Gmail ou Outlook.':'Les fournisseurs grisés nécessitent une configuration OAuth sur le serveur.';
  if(user) {
    const roleLabels={agriculteur:'Agriculteur',conseiller:'Conseiller agricole',administrateur:'Administrateur'};
    const fields={name:user.name,...state.profile};
    for(const [key,value] of Object.entries(fields)) el('profile-form').elements[key].value=value;
    el('profile-details').replaceChildren();
    el('profile-details').dataset.email=user.email;
    for(const [label,value] of Object.entries({'Nom':user.name,'Adresse e-mail':user.email,'Rôle':roleLabels[user.role]||user.role,'Téléphone':fields.telephone,'Région':fields.region,'Langue préférée':fields.langue,'Dernière connexion':user.last_login?user.last_login+' (UTC)':''})) {
      const term=document.createElement('dt');
      const detail=document.createElement('dd');
      term.textContent=label;
      detail.textContent=value||'Non renseigné';
      el('profile-details').append(term,detail);
    }
    el('password-box').hidden=true; // intégration : le mot de passe se change dans le module Utilisateurs
    if(user.must_change_password) {
      el('password-box').open=true;
      notice('Votre mot de passe est temporaire : changez-le pour accéder au reste de l’application.',true);
    }
  }
  document.dispatchEvent(new CustomEvent('terraq:account',{detail:user}));
}
formMode(false);
showResetIfLinked();
refresh().catch(error=>notice(error.message,true));
