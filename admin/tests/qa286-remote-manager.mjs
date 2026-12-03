import fs from "node:fs";
import assert from "node:assert/strict";
import vm from "node:vm";
const sql=fs.readFileSync("supabase/migrations/20261203_qa286_remote_consent.sql","utf8");
const qa288=fs.readFileSync("supabase/migrations/20261203_qa288_remote_owner_pair_pgcrypto_fix.sql","utf8");
assert.match(qa288,/extensions\\.gen_random_bytes\\(32\\)/);
assert.match(qa288,/security definer set search_path=''/);
assert.match(qa288,/auth\\.uid\\(\\) is null or not public\\.lirep_admin_is_owner\\(\\)/);
assert.doesNotMatch(qa288,/(?<!\\.)\\bgen_random_bytes\\(32\\)/);

const edge=fs.readFileSync("supabase/functions/lirep-remote-manager/index.ts","utf8");
const wp=fs.readFileSync("wordpress/lirep/includes/remote-manager.php","utf8");
const plugin=fs.readFileSync("wordpress/lirep/lirep.php","utf8");
const html=fs.readFileSync("admin/soporte.html","utf8");
const script=html.match(/<script type="module">([\s\S]*?)<\/script>/)?.[1];
assert.ok(script);
new vm.Script(script.replace(/^\s*import[^\n]+\n/,""));
assert.match(plugin,/Version: 1\.7\.18-RC1/);
assert.match(plugin,/includes\/remote-manager\.php/);
for(const pattern of [
 /alter table public\.lirep_remote_pairing enable row level security/,
 /alter table public\.lirep_remote_agents enable row level security/,
 /revoke all on public\.lirep_remote_pairing/,
 /code_hash text not null unique/,
 /token_hash text not null unique/,
 /expires_at timestamptz not null default \(now\(\)\+interval '15 minutes'\)/,
 /and used_at is null and expires_at>now\(\) for update/,
 /v_prefix is distinct from p_prefix/,
 /auth\.uid\(\) is null or not public\.lirep_admin_is_owner\(\)/,
 /lirep_remote_owner_revoke/,
 /enabled=false,revoked_at=now/,
 /p_code text,p_hostname text,p_prefix text,p_token_hash text/,
 /grant execute on function public\.lirep_remote_claim\(text,text,text,text\)/,
])assert.match(sql,pattern);
for(const pattern of [
 /Deno\.serve/,/crypto\.getRandomValues\(new Uint8Array\(32\)\)/,
 /crypto\.subtle\.digest\("SHA-256"/,/p_prefix:body\.prefix/,
 /p_token_hash:await hash\(token\)/,
 /lirep_remote_heartbeat/,/SERVICE_UNCONFIGURED/,
 /"no-store"/,/Deno\.serve/,
]) {
 assert.match(edge,pattern);
}
assert.doesNotMatch(edge,/Access-Control-Allow-Origin|console\.log\(token\)/);
for(const pattern of [
 /current_user_can\('manage_options'\)/,
 /check_admin_referer\('lirep_remote_manager_consent'\)/,
 /wp_remote_post\(LIREP_REMOTE_MANAGER_ENDPOINT/,
 /'sslverify'=>true/,
 /'lirep_remote_manager_token'/,
 /update_option\('lirep_remote_manager_token',\$result\['token'\],false\)/,
 /wp_next_scheduled/,
 /wp_clear_scheduled_hook/,
 /action'=>'revoke'/,
 /action'=>'pair'/,
 /hash_equals\(\$prefix/,
 /name="consent"/,
 /LIREP Remote Manager/,
]) {assert.match(wp,pattern);}
assert.doesNotMatch(wp,/SUPABASE_SERVICE_ROLE_KEY|register_rest_route|wp_ajax_nopriv|update_plugins|Plugin_Upgrader/);
for(const pattern of [
 /remoteConsentPanel/,/remoteConsentTitle/,
 /lirep_remote_owner_inventory/,/lirep_remote_owner_pair/,
 /lirep_remote_owner_revoke/,/code.*15 minutos/i,
 /Abrir autorización en WordPress/,
])assert.match(html,pattern);
console.log("QA286 PASS | owner-issued one-time pairing, per-domain consent, revocation, JWT-role-only internal RPC, no exposed client privileges");
