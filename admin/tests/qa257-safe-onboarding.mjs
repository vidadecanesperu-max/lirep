// QA257: safe user-initiated redemption, without production calls.
import fs from "node:fs";
import assert from "node:assert/strict";
import vm from "node:vm";
const html=fs.readFileSync(new URL("../index.html",import.meta.url),"utf8");
const script=html.match(/<script type="module">([\s\S]*?)<\/script>/)?.[1]?.trimStart().replace(/^import[^\n]+\n/,"");
assert.ok(script);
new vm.Script(script);
assert.match(html,/id="firstAccessConfirm" hidden/);
assert.match(html,/id="firstAccessButton"/);
assert.match(html,/id="firstAccessNotice"/);
assert.match(script,/initialHash\.get\('lirep_login_token'\)/);
assert.match(script,/history\.replaceState\(null,'',location\.pathname\+location\.search\)/);
assert.match(script,/\$\('firstAccessButton'\)\.addEventListener\('click',async\(\)=>/);
assert.match(script,/firstAccessType=initialHash\.get\('lirep_login_type'\)/);
assert.match(script,/db\.auth\.verifyOtp\(\{token_hash:token,type:otpType\}\)/);
assert.match(script,/\^\[A-Za-z0-9_-\]\{20,256\}\$/);
assert.match(script,/\['magiclink','signup','invite'\]/);
assert.match(script,/firstAccessHash='';/);
assert.match(script,/await initialize\(\)/);
assert.match(script,/lirep_admin_my_organizations/);
console.log("QA257 ADMIN PASS | access confirmation requires click, tenancy intact");


// QA277 differential: an authenticated visitor must never see the OTP-email
// form briefly while the persisted Supabase session is still being restored.
assert.match(html,/id="authChecking"[^>]*>[^<]*<p>Verificando acceso seguro/);
assert.match(html,/id="login" hidden/);
assert.match(script,/const \{data:\{session\},error:sessionError\}=await db\.auth\.getSession\(\)/);
assert.match(script,/if\(!session\)\{\s*\$\('dashboard'\)\.hidden=true;navToggle\.hidden=true;\s*\$\('login'\)\.hidden=false;\$\('authChecking'\)\.hidden=true;/);
assert.match(script,/if\(userError\|\|!user\?\.id\)throw new Error/);
assert.match(script,/\$\('login'\)\.hidden=true;\$\('dashboard'\)\.hidden=false;navToggle\.hidden=false;\s*\$\('authChecking'\)\.hidden=true;/);
assert.match(script,/catch\(error\)\{\s*\$\('authChecking'\)\.hidden=true;\s*if\(\$\('dashboard'\)\.hidden\)/);
assert.match(script,/event==='SIGNED_OUT'[\s\S]*?\$\('authChecking'\)\.hidden=true;/);
console.log("QA277 ADMIN PASS | no unauthenticated email form flash; authenticated session first");
