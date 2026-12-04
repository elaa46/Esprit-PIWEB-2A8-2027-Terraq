const svg=(bg,emoji)=>"data:image/svg+xml;utf8,"+encodeURIComponent(`<svg xmlns='http://www.w3.org/2000/svg' width='400' height='260'><rect width='400' height='260' fill='${bg}'/><text x='200' y='140' font-size='38' fill='%23245c3a' font-family='sans-serif' text-anchor='middle'>${emoji}</text></svg>`);
const KEY="terraq_location";
const iso=d=>d.toISOString().slice(0,10);
const add=n=>{const d=new Date();d.setDate(d.getDate()+n);return iso(d)};
const seed={
  produits:[
    {id:1,nom:"Tracteur John Deere 5075E",photo:svg("#dcebd5","Tracteur")},
    {id:2,nom:"Drone DJI Agras T40",photo:svg("#d6e6ee","Drone")},
    {id:3,nom:"Tracteur Massey Ferguson",photo:svg("#f0e4cf","Tracteur")}],
  locations:[
    {id:1,produit_id:1,quantite:2,date_debut:add(-5),date_fin:add(10)},
    {id:2,produit_id:2,quantite:1,date_debut:add(3),date_fin:add(14)},
    {id:3,produit_id:3,quantite:1,date_debut:add(-30),date_fin:add(-20)}]
};
let db=JSON.parse(localStorage.getItem(KEY)||"null")||seed;
const save=()=>localStorage.setItem(KEY,JSON.stringify(db));
const $=id=>document.getElementById(id);
const statut=l=>{const t=iso(new Date());return t<l.date_debut?"à venir":t>l.date_fin?"terminée":"en cours"};
const fr=d=>d.split("-").reverse().join("/");
const jours=l=>Math.round((new Date(l.date_fin)-new Date(l.date_debut))/864e5)+1;

function render(){
  const f=$("filtre").value;
  const locs=db.locations.filter(l=>!f||statut(l)===f);
  $("liste").innerHTML=locs.length?locs.map(l=>{
    const p=db.produits.find(x=>x.id===l.produit_id),s=statut(l);
    const cls=s==="à venir"?"avenir":s==="terminée"?"fin":"";
    return `<div class="item"><img src="${p.photo}" alt=""><div class="body">
      <h3>${p.nom}</h3>
      <p>Quantité : <b>${l.quantite}</b></p>
      <p>Du ${fr(l.date_debut)} au ${fr(l.date_fin)} (${jours(l)} j)</p>
      <span class="tag ${cls}">${s}</span><br>
      <button class="del" onclick="delLoc(${l.id})">Supprimer</button></div></div>`}).join(""):'<p class="empty">Aucune location.</p>';
  const act=db.locations.filter(l=>statut(l)==="en cours");
  $("stProduits").textContent=db.produits.length;
  $("stEnCours").textContent=act.length;
  $("stQte").textContent=act.reduce((a,l)=>a+l.quantite,0);
  $("stAvenir").textContent=db.locations.filter(l=>statut(l)==="à venir").length;
  $("locProduit").innerHTML=db.produits.map(p=>`<option value="${p.id}">${p.nom}</option>`).join("");
}
function delLoc(id){db.locations=db.locations.filter(l=>l.id!==id);save();render()}

$("filtre").onchange=render;
$("formLoc").onsubmit=e=>{
  e.preventDefault();
  if($("locFin").value<$("locDebut").value)return alert("La date de fin doit être après le début.");
  db.locations.push({id:Date.now(),produit_id:+$("locProduit").value,quantite:+$("locQte").value,date_debut:$("locDebut").value,date_fin:$("locFin").value});
  save();render();e.target.reset();$("locQte").value=1;
};
let photo="";
$("prodPhoto").onchange=e=>{
  const r=new FileReader();
  r.onload=()=>{photo=r.result;$("prodPreview").src=photo;$("prodPreview").hidden=false};
  if(e.target.files[0])r.readAsDataURL(e.target.files[0]);
};
$("formProd").onsubmit=e=>{
  e.preventDefault();
  if(!photo)return alert("Ajoute une photo.");
  db.produits.push({id:Date.now(),nom:$("prodNom").value.trim(),photo});
  save();render();e.target.reset();photo="";$("prodPreview").hidden=true;
};
render();
