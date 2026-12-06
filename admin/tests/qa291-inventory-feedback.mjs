import fs from "node:fs";
import vm from "node:vm";
import assert from "node:assert/strict";
const html=fs.readFileSync("admin/soporte.html","utf8");
const script=html.match(/<script type="module">([\s\S]*?)<\/script>/)?.[1];
assert.ok(script,"Support module exists");
new vm.Script(script.replace(/^\s*import[^\n]+\n/,""));
const ids=[...html.matchAll(/\bid="([^"]+)"/g)].map(x=>x[1]);
const classes=()=>({data:new Set(),add(x){this.data.add(x)},remove(x){this.data.delete(x)},contains(x){return this.data.has(x)}});
class Element {
 constructor(tag="div"){this.tagName=tag;this.children=[];this.events={};this.dataset={};this.style={};this.classList=classes();this.hidden=false;this.value="";this.textContent="";this.id="";this.disabled=false;}
 append(...items){this.children.push(...items);for(const item of items)if(item instanceof Element)item.parent=this}
 replaceChildren(...items){this.children=[];this.append(...items)}
 addEventListener(type,handler){(this.events[type]??=[]).push(handler)}
 click(){for(const fn of this.events.click??[])fn({preventDefault(){},submitter:this})}
 focus(){}
 select(){}
 scrollIntoView(){}
 setAttribute(){}
}
const els=Object.fromEntries(ids.map(id=>[id,new Element()]));
for(const match of html.matchAll(/<[^>]*\bid="([^"]+)"[^>]*>/g))els[match[1]].hidden=/\bhidden\b/.test(match[0]);
els.filter.value="all";
els.app.hidden=true;
els.actionBackdrop.hidden=true;
const document={
 body:new Element("body"),
 getElementById(id){return els[id]},
 createElement(tag){return new Element(tag)},
 contains(){return true},
 addEventListener(){},
};
const inventory=[{id:"00000000-0000-4000-8000-000000000001",name:"Digitart S.A.C.",trade_name:"DGT Peru",prefix:"12DC9FF2",active:true,members_count:1,domains:[{hostname:"dgtperu.com",active:true}]}];
let failInventory=false;
const agents=[{organization_id:inventory[0].id,hostname:"dgtperu.com",enabled:true,version:"1.7.18",last_seen_at:"2026-12-04T00:15:28Z"}];
const db={
 auth:{async getSession(){return {data:{session:{access_token:"TEST"}},error:null}},async getUser(){return {data:{user:{id:"u",email:"owner@example.test"}},error:null}}},
 async rpc(name,args){
  if(name==="lirep_admin_is_owner")return {data:true,error:null};
  if(name==="lirep_owner_support_inventory")return {data:inventory,error:null};
  if(name==="lirep_remote_owner_inventory")return failInventory?{data:null,error:{message:"Fallo diferencial de conexión"}}:{data:agents,error:null};
  if(name==="lirep_admin_owner_memberships")return {data:[],error:null};
  if(name==="lirep_remote_owner_pair")return {data:{code:"a".repeat(64),hostname:"dgtperu.com"},error:null};
  throw Error("Unexpected test RPC "+name);
 }};
let materialCalls=0,popups=0;
const window={
 lirepFleetMaterials(){materialCalls++},
 open(){popups++;return {closed:false,postMessage(){}}},
 addEventListener(){},
 confirm(){return true},
 alert(){},
};
const context={document,window,navigator:{clipboard:{async writeText(){}}},URL,Blob,Date,console,setTimeout,createClient(){return db},qrcodegen:{},alert(){},prompt(){return null}};
vm.runInNewContext(script.replace(/^\s*import[^\n]+\n/,""),context);
await new Promise(resolve=>setTimeout(resolve,30));
assert.equal(els.app.hidden,false,"Authenticated support renders");
assert.match(els.refreshStatus.textContent,/Actualización 1 completada/,"Initial feedback");
assert.match(els.remoteInventorySummary.textContent,/1 autorizado/,"Agent summary");
assert.match(els.remoteInventorySummary.textContent,/1 con comunicación/,"Heartbeat summary");
assert.match(els.list.children[0].children[2].children[1].textContent,/LIREP 1.7.18/,"Tenant version in table");
els.refresh.click();
await new Promise(resolve=>setTimeout(resolve,30));
assert.match(els.refreshStatus.textContent,/Actualización 2 completada/,"Visible click completion");
assert.equal(els.refresh.disabled,false,"Refresh enabled again");
failInventory=true;
els.refresh.click();
await new Promise(resolve=>setTimeout(resolve,30));
assert.match(els.refreshStatus.textContent,/Fallo diferencial de conexión/,"Refresh failure explained");
assert.match(els.refreshStatus.textContent,/conserva la información anterior/,"Prior inventory retained");
assert.equal(els.refresh.disabled,false,"Refresh released after error");
assert.match(els.remoteInventorySummary.textContent,/1 autorizado/,"Previously approved status retained");
const find=(root,txt)=>{if(root.tagName==="button"&&root.textContent===txt)return root;for(const c of root.children){const f=find(c,txt);if(f)return f}return null};
for(const [caption,panel] of [
 ["Usuarios","membersPanel"],["Remote Manager","remoteConsentPanel"],
 ["Materiales","materialsBox"],["Soporte remoto","remoteBox"],
]){
 const button=find(els.list,caption);
 assert.ok(button,"Button exists: "+caption);
 button.click();
 assert.equal(els[panel].hidden,false,caption+" opens immediately");
 assert.equal(els.actionBackdrop.hidden,false,caption+" shows overlay");
 assert.equal(els[panel].classList.contains("action-panel")||html.includes('id="'+panel+'" role="dialog"'),true,"Modal present");
 els.actionBackdrop.click();
 assert.equal(els[panel].hidden,true,caption+" closes");
}
assert.equal(materialCalls,1,"Local certified material generator ran");
assert.equal(popups,1,"WordPress popup was requested");
assert.equal((html.match(/lirep-wp-v1\.7\.20/g)||[]).length,2,"Both official release links");
assert.match(html,/Versión oficial 1\.7\.20/,"Official version label");
assert.doesNotMatch(html,/lirep-wp-v1\.7\.(18|19)/,"No stale official release links");
assert.doesNotMatch(html,/Versión oficial 1\.7\.16/);
console.log("QA291 PASS | Visible inventory refresh count, per-domain heartbeat and failure retains prior data; existing controls still work");
