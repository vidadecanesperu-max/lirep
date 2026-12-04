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
const inventory=[{id:"00000000-0000-4000-8000-000000000001",name:"Digitart S.A.C.",trade_name:"DGT Peru",prefix:"12DC9FF2",active:true,members_count:1,domains:[{hostname:"dgtperu.com",active:true},{hostname:"second.example.test",active:true}]}];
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
let materialCalls=0,popups=0;const opened=[];
const window={
 lirepFleetMaterials(){materialCalls++},
 open(url,name){opened.push({url,name});popups++;return {closed:false,postMessage(){}}},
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
const row=els.list.children[0];
assert.match(row.children[2].children[1].textContent,/dgtperu\.com.*LIREP 1.7.18/);
assert.match(row.children[2].children[2].textContent,/second\.example\.test.*no autorizado/);
const buttons=row.children[5].children.filter(x=>x.tagName==="button");
const consent=buttons.filter(x=>x.textContent==="Remote Manager");
const remote=buttons.filter(x=>x.textContent==="Soporte remoto");
assert.equal(consent.length,2);
assert.equal(remote.length,2);
consent[1].click();
assert.match(els.remoteConsentTitle.textContent,/second\.example\.test/);
assert.match(els.remoteConsentStatus.textContent,/Sin vincular/);
els.actionBackdrop.click();
remote[0].click();els.actionBackdrop.click();remote[1].click();
assert.notEqual(opened[0].name,opened[1].name);
assert.match(opened[1].url,/^https:\/\/second\.example\.test\//);
console.log("QA292 PASS | domain isolation");
