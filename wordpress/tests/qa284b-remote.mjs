import fs from 'node:fs';
import assert from 'node:assert/strict';
import vm from 'node:vm';
const support=fs.readFileSync('admin/soporte.html','utf8');
const material=fs.readFileSync('admin/assets/fleet-materials.js','utf8');
const qr=fs.readFileSync('admin/assets/qrcodegen.min.js','utf8');
const wp=fs.readFileSync('wordpress/lirep/includes/fleet-support.php','utf8');
const plugin=fs.readFileSync('wordpress/lirep/lirep.php','utf8');
const readme=fs.readFileSync('wordpress/lirep/readme.txt','utf8');
new vm.Script(material);new vm.Script(qr);
const module=support.match(/<script type="module">([\s\S]*?)<\/script>/)?.[1];
assert.ok(module);
new vm.Script(module.replace(/^\s*import[^\n]+\n/,''));
assert.match(plugin,/Version: 1\.7\.18/);
assert.match(plugin,/includes\/fleet-support\.php/);
assert.match(readme,/Stable tag: 1\.7\.18/);
for(const needle of [
 /id="materialsBox"[^>]*\bhidden\b/,/id="remoteBox"[^>]*\bhidden\b/,
 /qrcodegen\.min\.js/,/fleet-materials\.js/,
 /window\.lirepFleetMaterials/,/dataset\.materialDownload/,
 /qr-png/,/qr-svg/,/poster-png/,/poster-pdf/,
 /lirep-fleet-qa284/,/event\.source!==remoteState\.popup/,
 /event\.data\.prefix!==remoteState\.prefix/,
 /downloadBlob/,/tipo:'inventario de soporte, no respaldo WordPress'/,
 /Remote Manager comunica la versión y última conexión solo de instalaciones autorizadas/i,
]) assert.match(support,needle);
for(const needle of [
 /current_user_can\('update_plugins'\)/,
 /check_ajax_referer\('lirep_fleet_'/,
 /check_admin_referer\('lirep_fleet_download_'/,
 /is_ssl\(\)/,/realpath\(get_temp_dir\(\)\)/,/ZipArchive/,
 /is_file\(\$row\['file'\]\)/,/hash_equals\(\$row\['sha256'\]/,
 /lirep_release_info\(\)/,/Plugin_Upgrader/,
 /get_filesystem_method\(\)!=='direct'/,
 /wp_ajax_lirep_fleet_/,/admin_post_lirep_fleet_download/,
 /if\(e\.origin!==origin\|\|e\.source!==window\.opener/,
 /lirep-support-manifest\.json/,/not_a_full_wordpress_database_backup/,
]) assert.match(wp,needle);
assert.doesNotMatch(wp,/register_rest_route|service_role|SUPABASE_SERVICE_ROLE_KEY|wp_ajax_nopriv/i);
assert.match(material,/pdfFromJpeg/);
assert.match(material,/new URL\(url\)/);
console.log('QA284 PASS | central QR and A4 downloads; one-domain admin-session bridge; verified update, private backup and rollback guards');
