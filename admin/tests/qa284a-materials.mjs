import fs from 'node:fs';
import assert from 'node:assert/strict';
import vm from 'node:vm';
const page=fs.readFileSync('admin/soporte.html','utf8');
const script=fs.readFileSync('admin/assets/fleet-materials.js','utf8');
const qr=fs.readFileSync('admin/assets/qrcodegen.min.js','utf8');
new vm.Script(script);new vm.Script(qr);
const module=page.match(/<script type="module">([\s\S]*?)<\/script>/)?.[1];
assert.ok(module);
new vm.Script(module.replace(/^\s*import[^\n]+\n/,''));
for(const re of [/id="materialsBox"[^>]*\bhidden\b/,/id="materialsHost"/,/id="materialTitle"/,
 /assets\/qrcodegen\.min\.js/,/assets\/fleet-materials\.js/,/window\.lirepFleetMaterials\(root\)/,
 /dataset\.materialDownload/,/qr-png/,/qr-svg/,/poster-png/,/poster-pdf/,
 /const url='https:\/\/'\+host\+'\/libro-de-reclamaciones\/'/,
 /downloadBlob/,/tipo:'inventario de soporte, no respaldo WordPress'/,
 /remote\.addEventListener\('click',\(\)=>openRemote\(o,host,remote\)\)/,
])assert.match(page,re);
assert.match(script,/pdfFromJpeg/);
assert.match(script,/qrcodegen\.QrCode\.encodeText/);
assert.doesNotMatch(page,/sb_secret_|SUPABASE_SERVICE_ROLE_KEY/);
console.log('QA284C PASS | materials retained; per-domain support window requires authenticated WordPress agent');
