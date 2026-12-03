// QA286 LIREP Remote Manager. Server-to-server only; NO CORS, NO privileged key in client/WordPress.
const u=Deno.env.get("SUPABASE_URL");
const service=Deno.env.get("SUPABASE_SERVICE_ROLE_KEY");
const reply=(data:unknown,status=200)=>new Response(JSON.stringify(data),{
 status,headers:{"content-type":"application/json; charset=utf-8","cache-control":"no-store",
 "x-content-type-options":"nosniff","referrer-policy":"no-referrer"}
});
const hex=(bytes:Uint8Array)=>[...bytes].map(b=>b.toString(16).padStart(2,"0")).join("");
async function hash(v:string){return hex(new Uint8Array(await crypto.subtle.digest("SHA-256",new TextEncoder().encode(v))));}
function hostname(s:unknown):string|null{
 if(typeof s!=="string"||s.length>253)return null;
 const h=s.toLowerCase().trim();
 if(!/^[a-z0-9.-]+$/.test(h)||!h.includes(".")||h.startsWith(".")||h.endsWith(".")||h.includes(".."))return null;
 return h;
}
async function rpc(name:string,args:Record<string,unknown>){
 if(!u||!service)throw Error("SERVICE_UNCONFIGURED");
 const response=await fetch(u+"/rest/v1/rpc/"+name,{
 method:"POST",headers:{"authorization":"Bearer "+service,"apikey":service,"content-type":"application/json"},
 body:JSON.stringify(args)});
 const body=await response.json().catch(()=>null);
 if(!response.ok)throw Error((body&&typeof body.message==="string"&&body.message)||"BACKEND_REJECTED");
 return body;
}
Deno.serve(async req=>{
 if(req.method!=="POST")return reply({error:"METHOD_NOT_ALLOWED"},405);
 if(Number(req.headers.get("content-length")||0)>4096)return reply({error:"PAYLOAD_TOO_LARGE"},413);
 if(!req.headers.get("content-type")?.toLowerCase().startsWith("application/json"))return reply({error:"JSON_REQUIRED"},415);
 try{
  const raw=await req.text();
  if(raw.length>4096)return reply({error:"PAYLOAD_TOO_LARGE"},413);
  const body=JSON.parse(raw) as Record<string,unknown>;
  const host=hostname(body.hostname);
  if(!host)return reply({error:"INVALID_HOST"},400);
  if(body.action==="pair"){
   if(typeof body.code!=="string"||!/^[a-f0-9]{64}$/.test(body.code) || typeof body.prefix!=="string" || !/^[A-Z0-9]{8}$/.test(body.prefix))return reply({error:"INVALID_CODE_OR_PREFIX"},400);
   // 256-bit one-time code delivered by SuperAdmin directly to authorized WP administrator.
   const token=hex(crypto.getRandomValues(new Uint8Array(32)));
   const linked=await rpc("lirep_remote_claim",{
    p_code:body.code,p_hostname:host,p_prefix:body.prefix,p_token_hash:await hash(token)});
   return reply({ok:true,token,hostname:host,prefix:linked.prefix});
  }
  if(typeof body.token!=="string"||!/^[a-f0-9]{64}$/.test(body.token))return reply({error:"UNAUTHORIZED"},401);
  const tokenHash=await hash(body.token);
  if(body.action==="heartbeat"){
   if(typeof body.version!=="string"||body.version.length>40)return reply({error:"INVALID_VERSION"},400);
   const r=await rpc("lirep_remote_heartbeat",{p_hostname:host,p_token_hash:tokenHash,p_version:body.version});
   return reply({ok:true,hostname:r.hostname,version:r.version});
  }
  if(body.action==="revoke"){
   const r=await rpc("lirep_remote_client_revoke",{p_hostname:host,p_token_hash:tokenHash});
   return reply({ok:r===true});
  }
  return reply({error:"UNKNOWN_ACTION"},400);
 }catch(e){
  const message=e instanceof Error?e.message:"ERROR";
  const status=message.includes("REVOKED")||message.includes("SERVICE_ONLY")?403:
   message.includes("INVALID")||message.includes("DOMAIN_NOT_ACTIVE")?400:503;
  // Do not reflect SQL data or credentials into errors.
  return reply({error: status===503?"REMOTE_SERVICE_UNAVAILABLE":status===403?"ACCESS_REVOKED":"PAIRING_REJECTED"},status);
 }
});
