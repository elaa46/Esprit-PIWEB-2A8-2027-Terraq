
const $                                           = id=>document.getElementById(id);
const pages                                       = ['accueil','assistant','historique'];
function navigate(page){if(!pages.includes(page))page='accueil';document.querySelectorAll('.page').forEach(el=>el.classList.toggle('active',el.id===page));document.querySelectorAll('.nav-link').forEach(el=>el.classList.toggle('active',el.dataset.page===page));$('breadcrumb').textContent=({accueil:"Vue d'ensemble",assistant:'Assistant IA',historique:'Historique'})[page];if(location.hash!==`#${page}`)location.hash=page;window.scrollTo({top:0,behavior:'smooth'});if(page==='historique')renderHistory()}
document.querySelectorAll('[data-page]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();navigate(a.dataset.page)}));['hero-start','banner-start','side-start','history-start'].forEach(id=>$(id).onclick=()=>navigate('assistant'));$('hero-how').onclick=()=>$('fonctionnement').scrollIntoView({behavior:'smooth'});window.addEventListener('hashchange',()=>{let p=location.hash.slice(1);if(pages.includes(p))navigate(p)});
const key                                         = 'terraq-pro-history-v1';let history=[];try{history=JSON.parse(localStorage.getItem(key)||'[]')}catch{}history=Array.isArray(history)?history.filter(x=>x&&typeof x.q==='string'&&typeof x.a==='string'):[];let csrf='';let turns=[];let connected=false;let busy=false;
function saveHistory(){try{localStorage.setItem(key,JSON.stringify(history.slice(-100)))}catch{}}
function context(){return {plot                   : $('plot').value.trim()||'Parcelle',crop:$('crop').value,soil:$('soil').value,water:Number($('water').value)||0,area:Number(($('area')?.value||''))||0,region:($('region')?.value||'').trim()||'Non précisée'}}
function addMessage(value,who){const row          = document.createElement('div');row.className='message '+who;if(who==='bot'){const avatar=document.createElement('span');avatar.className='msg-avatar';avatar.textContent='✳';row.append(avatar)}const bubble=document.createElement('div');bubble.className='bubble';const p=document.createElement('p');p.textContent=value;bubble.append(p);row.append(bubble);$('messages').append(row);$('messages').scrollTop=$('messages').scrollHeight;return row}
const library=[
{re                                               : /eau|irrig|arros|hydri|sécher|goutte|water|سقي|ري|ماء/i,title:'Gestion intelligente de l’eau',body:'Vérifiez l’humidité dans la zone racinaire avant d’irriguer ; arrosez de préférence tôt le matin, adaptez les apports à la météo, au stade de croissance et à la texture du sol. Le goutte-à-goutte et le paillage peuvent limiter les pertes. Évitez de fixer une fréquence universelle : il faut connaître le climat, le débit, la superficie et les besoins de la culture.',ask:'Quel est le stade de croissance et disposez-vous d’un système goutte-à-goutte ?'},
{re                                               : /sol|terre|fertil|compost|nutri|ph\b|soil|تربة|سماد/i,title:'Sol, fertilité et nutrition',body:'Une analyse de sol (pH, salinité, matière organique et éléments nutritifs) est le point de départ. Apportez du compost bien mûr si adapté, réduisez le tassement, maintenez une couverture végétale et favorisez des rotations. Un sol sableux draine vite ; un sol argileux retient davantage l’eau mais peut se compacter. Ne dosez pas d’engrais sans analyse.',ask:'Disposez-vous d’une analyse de sol ou observez-vous un symptôme précis ?'},
{re                                               : /malad|insect|ravage|feuille|tache|parasite|champignon|disease|مرض|حشرة/i,title:'Surveillance des maladies et ravageurs',body:'Inspectez les feuilles (dessus/dessous), tiges et racines ; notez les taches, déformations, insectes, météo et progression. Vérifiez d’abord les causes non infectieuses (stress hydrique, carences, brûlure). Isolez les plantes très atteintes si nécessaire et privilégiez la prévention et la lutte intégrée. Aucun diagnostic fiable ni traitement phytosanitaire ne peut être prescrit sans identification et règles locales.',ask:'Quels symptômes voyez-vous, depuis quand, et sur quelle partie de la plante ?'},
{re                                               : /tomat|طماطم/i,title:'Conseils pour les tomates',body:'Les tomates demandent une humidité régulière, un sol drainant et un bon ensoleillement. Évitez les alternances marquées de sécheresse et d’excès d’eau. Surveillez les feuilles basses, aérez les plants et évitez de mouiller le feuillage quand c’est possible. La nutrition doit s’appuyer sur une analyse.',ask:'Les tomates sont-elles au stade végétatif, floraison ou fructification ?'},
{re                                               : /oliv|زيتون/i,title:'Gestion des oliviers',body:'Les oliviers tolèrent une certaine sécheresse mais les jeunes arbres et les phases sensibles nécessitent une attention particulière. Surveillez l’état hydrique du sol, limitez la concurrence des adventices et maintenez une couverture adaptée. Évitez l’excès d’irrigation et la stagnation. La taille et la fertilisation doivent tenir compte de l’âge et du rendement.',ask:'Quel âge ont vos oliviers et sont-ils irrigués ou conduits en pluvial ?'},
{re                                               : /blé|ble\b|wheat|قمح/i,title:'Gestion du blé',body:'Suivez la levée, le tallage, la montaison et l’épiaison. Une bonne implantation, la rotation culturale, le suivi des adventices et une fertilisation raisonnée fondée sur l’analyse de sol sont essentiels. Les besoins en eau dépendent du climat et du stade.',ask:'Votre blé est-il en levée, tallage, montaison ou épiaison ?'},
{re                                               : /maïs|mais|corn|ذرة/i,title:'Gestion du maïs',body:'Le maïs peut être sensible au déficit hydrique, particulièrement autour de la floraison. Contrôlez régulièrement l’humidité du sol, évitez les stress sévères et surveillez l’état nutritionnel. Le calendrier d’irrigation dépend de la météo, du sol et de la profondeur racinaire.',ask:'À quel stade se trouve votre maïs ?'},
{re                                               : /durab|écolog|environ|prati|biodiver|paill|rotation|sustain|استدام/i,title:'Agriculture durable',body:'Combinez couverture du sol, rotations, diversification, réduction du gaspillage d’eau, suivi des intrants et protection des organismes utiles. Mesurez les résultats sur plusieurs saisons plutôt que d’appliquer une solution identique à toutes les parcelles.',ask:'Souhaitez-vous prioriser l’économie d’eau, la santé du sol ou la biodiversité ?'},
{re                                               : /climat|chaleur|gel|météo|weather|حرارة|طقس/i,title:'Adaptation climatique',body:'Consultez les prévisions météorologiques locales avant toute intervention. En cas de chaleur, réduisez les pertes par évaporation et surveillez les jeunes plants. En cas de pluie annoncée, réévaluez l’irrigation. Pour le gel ou le vent, adaptez la protection à la culture et au matériel disponible. Cette version hors ligne ne reçoit pas de météo en direct.',ask:'Quelle est votre région et quel risque climatique vous préoccupe ?'},
{re                                               : /rendement|récolte|production|harvest|حصاد/i,title:'Suivi de la production',body:'Consignez pour chaque parcelle les dates de semis, irrigations, fertilisations, observations et rendements. Comparez les campagnes en tenant compte de la météo et des changements de pratiques. Les chiffres de rendement nécessitent des données réelles.',ask:'Quelle culture et quelle superficie souhaitez-vous suivre ?'}
];
function offlineAnswer(question,c){const match    = library.find(x=>x.re.test(question));let text=match?`${match.title}\n\n${match.body}\n\nPour ${c.plot} (${c.crop}, sol ${c.soil.toLowerCase()}, ${c.area||'surface inconnue'} ha, région : ${c.region}), votre eau déclarée est ${c.water} m³/mois. Cette donnée seule ne suffit pas pour juger l’irrigation.\n\nPour préciser : ${match.ask}`:`Je peux vous aider sur l’irrigation, les sols, les maladies des plantes, les oliviers, les tomates, le blé, le maïs, la fertilité, la biodiversité et les pratiques durables.\n\nPour votre ${c.plot} (${c.crop}), pouvez-vous préciser votre problème, les symptômes et le stade de croissance ?`;return text+'\n\nⓘ Réponse de la bibliothèque locale TERRAQ (sans IA générative). Conseil indicatif, non substitut à un agronome.'}
function setStatus(text){if($('ai-status'))$('ai-status').textContent=text}
async function checkStatus(){
  try{const r=await fetch('index.php/api/status',{signal:AbortSignal.timeout(2500)});csrf=r.headers.get('X-CSRF-Token')||csrf;if(!r.ok)throw Error();const d=await r.json();connected=d.ready===true;
  if(d.loginRequired){setStatus('Bibliothèque locale · connectez-vous pour utiliser l’IA');return}
  setStatus(connected?'● IA configurée · prête à répondre':'◌ Bibliothèque locale · IA non configurée');
  }catch{connected=false;setStatus('◌ Bibliothèque locale · serveur non connecté')}
}
const statusReady=checkStatus();
let plotId=null;
const requestedPlot=new URLSearchParams(location.search).get('plot');
const plotReady=requestedPlot?fetch('index.php/api/plot?id='+encodeURIComponent(requestedPlot))
  .then(async response=>{
    if(!response.ok)throw Error();
    const {plot}=await response.json();
    plotId=plot.id;
    const values={plot:plot.nom,crop:plot.culture||'Non renseignée',soil:plot.sol,region:plot.localisation,area:plot.superficie,water:plot.water};
    for(const [field,value] of Object.entries(values)) {
      const control=$(field);
      if(control.tagName==='SELECT'&&![...control.options].some(option=>option.value===value))control.add(new Option(value,value));
      control.value=value;
      if(control.tagName==='SELECT')control.disabled=true;
      else control.readOnly=true;
    }
    $('save-context').hidden=true;
  }).catch(()=>addMessage('Parcelle indisponible. Revenez à votre espace TERRAQ pour la sélectionner à nouveau.','bot')):Promise.resolve();
async function send(q){
  q=String(q||'').trim();if(!q||busy)return;
  if(q.length>3000){addMessage('Limitez votre question à 3000 caractères.','bot');return}
  busy=true;const controls=[...document.querySelectorAll('#chat-form button, #clear-chat, [data-question]')];controls.forEach(b=>b.disabled=true);
  let wait;
  try{
    await plotReady;
    const c=context();addMessage(q,'user');$('question').value='';wait=addMessage('Analyse de votre question en cours…','bot');
    await statusReady;
    // Retry on each send so configuring/restarting the backend does not require reloading.
    if(!connected)await checkStatus();
    let a,source='local';
    if(connected||plotId){try{
      if(!csrf)await checkStatus();const r=await fetch('index.php/api/chat',{method:'POST',signal:AbortSignal.timeout(30000),headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({message:q,context:c,plotId,history:turns.slice(-12)})});
      if(!r.ok)throw Error();const data=await r.json();if(typeof data.reply!=='string'||!data.reply.trim())throw Error();
      a=data.reply;source=data.source==='local'?'local':'ai';
      setStatus(source==='local'?'Règles locales · recommandation enregistrée':'IA conversationnelle connectée');
    }catch{connected=false;setStatus('◌ Service IA indisponible · réponse locale');a=offlineAnswer(q,c)+'\n\n⚠ Service IA indisponible : réponse locale affichée.'}}
    else a=offlineAnswer(q,c);
    wait.remove();wait=null;addMessage(a,'bot');turns.push({role:'user',content:q},{role:'assistant',content:a});turns=turns.slice(-12);
    if(!plotId){history.push({q,a,date:new Date().toLocaleString('fr-FR'),context:c,source});history=history.slice(-100);saveHistory();}
  }catch{addMessage('Une erreur est survenue. Vous pouvez réessayer.','bot')}
  finally{wait?.remove();busy=false;controls.forEach(b=>b.disabled=false);$('question').focus()}
}
const chatForm                                    = document.getElementById('chat-form');
const questionInput                               = document.getElementById('question');

if (chatForm && questionInput) {
    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const message                             = questionInput.value.trim();

        if (!message) return;



        try {
            await send(message);
        } catch (error) {
            console.error('Chat error:', error);
            alert('Error sending message: ' + error.message);
        }
    });
};
document.querySelectorAll('[data-question]').forEach(b=>b.onclick=()=>{navigate('assistant');
send(b.dataset.question)});
$('clear-chat').onclick=()=>{$('messages').innerHTML='';turns=[];addMessage('Nouvelle conversation prête. Parlez-moi de votre exploitation !','bot')};
$('save-context').onclick=()=>{addMessage(`Contexte mis à jour : ${JSON.stringify(context(),null,2)}\nVous pouvez poser votre question.`, 'bot')};
function renderHistory(){const list=$('history-list');list.innerHTML='';if(!history.length){
    list.innerHTML                                = '<div class="empty-history">Aucune conversation enregistrée sur cet appareil.</div>';return}
    history.slice().reverse().forEach(item=>{const div=document.createElement('article');div.className='history-entry';
const title                                       = document.createElement('strong');title.textContent='✧ '+item.q;
const p                                           = document.createElement('p');p.textContent=item.a.slice(0,260)+'…';
const date                                        = document.createElement('small');date.textContent=item.date+' · '+(item.source==='ai'?'IA':'Bibliothèque locale');div.append(title,p,date);list.append(div)})}

if(pages.includes(location.hash.slice(1)))navigate(location.hash.slice(1));
