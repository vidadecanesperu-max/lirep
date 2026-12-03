<?php
// QA284B differential real-filesystem test. Runs without WordPress or customer data.
error_reporting(E_ALL);
$base=sys_get_temp_dir().'/lirep-qa284b-'.bin2hex(random_bytes(5));
@mkdir($base.'/wp-admin/includes',0770,true);
@mkdir($base.'/wp-content/plugins/lirep',0770,true);
@mkdir($base.'/wp-content/plugins/lirep/includes',0770,true);
copy(__DIR__.'/../lirep/includes/fleet-support.php',$base.'/wp-content/plugins/lirep/includes/fleet-support.php');
file_put_contents($base.'/wp-admin/includes/file.php','<?php');
file_put_contents($base.'/wp-admin/includes/plugin.php','<?php');
file_put_contents($base.'/wp-admin/includes/class-wp-upgrader.php','<?php');
file_put_contents($base.'/wp-content/plugins/lirep/lirep.php',"<?php\n/*\nVersion: 1.7.17\n*/\n");
define('ABSPATH',$base.'/');
define('WP_PLUGIN_DIR',$base.'/wp-content/plugins');
define('LIREP_VERSION','1.7.17');
define('HOUR_IN_SECONDS',3600);
class WP_Error { private $m;public function __construct($code,$message){$this->m=$message;}public function get_error_message(){return $this->m;} }
class SentJson extends Exception { public $ok; public $payload;public $status;public function __construct($ok,$payload,$status){$this->ok=$ok;$this->payload=$payload;$this->status=$status;} }
function wp_send_json_error($v,$status=400){throw new SentJson(false,$v,$status);}
function wp_send_json_success($v){throw new SentJson(true,$v,200);}
function is_wp_error($v){return $v instanceof WP_Error;}
function is_ssl(){return $GLOBALS['authorized'];}
function current_user_can($s){return $GLOBALS['authorized'] && $s==='update_plugins';}
function check_ajax_referer(){return $GLOBALS['authorized'];}
function get_current_user_id(){return 101;}
function get_option($k,$d=null){return $GLOBALS['options'][$k]??$d;}
function update_option($k,$v,$a=false){$GLOBALS['options'][$k]=$v;return true;}
function add_option($k,$v,$deprecated='',$autoload=false){if(array_key_exists($k,$GLOBALS['options']))return false;$GLOBALS['options'][$k]=$v;return true;}
function delete_option($k){unset($GLOBALS['options'][$k]);return true;}
function get_transient($k){return $GLOBALS['transients'][$k]??false;}
function set_transient($k,$v,$ttl){$GLOBALS['transients'][$k]=$v;return true;}
function wp_json_encode($v){return json_encode($v);}
function wp_nonce_url($url,$action){return $url.'&_wpnonce=QA284B';}
function admin_url($path){return 'https://qa.example.com/wp-admin/'.$path;}
function home_url(){return 'https://qa.example.com/';}
function wp_parse_url($s,$c=-1){return parse_url($s,$c);}
function wp_mkdir_p($s){return is_dir($s)||mkdir($s,0700,true);}
function get_temp_dir(){return sys_get_temp_dir();}
function lirep_valid_prefix($s){$s=strtoupper(trim((string)$s));return preg_match('/^[A-Z0-9]{8}$/',$s)?$s:'';}
function add_action(){}
function get_filesystem_method(){return 'direct';}
function plugin_basename($path){return 'lirep/lirep.php';}
function get_site_transient($name){return $GLOBALS['site_update']??new stdClass();}
function set_site_transient($name,$data){$GLOBALS['site_update']=$data;return true;}
function lirep_release_info(){return ['version'=>'1.7.18','url'=>'https://github.com/vidadecanesperu-max/lirep/releases/download/lirep-wp-v1.7.18/lirep.zip'];}
class Automatic_Upgrader_Skin {}
class Plugin_Upgrader {
  public function __construct($skin){}
  public function upgrade($plugin) {
    $row=$GLOBALS['site_update']->response[$plugin]??null;
    if (!$row || ($row->new_version??'')!=='1.7.18')return false;
    file_put_contents(WP_PLUGIN_DIR.'/lirep/lirep.php',"<?php\n/*\nVersion: 1.7.18\n*/\n");
    return true;
  }
}

function get_plugin_data($path){$c=file_get_contents($path);preg_match('/Version:\s*([^\r\n]+)/',$c,$m);return ['Version'=>trim($m[1]??'')];}
function wp_unslash($s){return stripslashes($s);}
function sanitize_text_field($v){return trim((string)$v);}
function wp_die($s){throw new Exception($s);}
$GLOBALS['authorized']=true;
$GLOBALS['options']=[
 'lirep_public_prefix'=>'QA284B01','lirep_company_name'=>'Empresa QA',
 'lirep_company_admin_email'=>'qa@example.com','lirep_auto_security_updates'=>'0'
];
$GLOBALS['transients']=[];
require $base.'/wp-content/plugins/lirep/includes/fleet-support.php';
function qa($ok,$description){if(!$ok)throw new Exception('FAIL: '.$description);echo "PASS | $description\n";}
function response($fn){try{$fn();throw new Exception('No WP JSON response');}catch(SentJson $e){return $e;}finally{delete_option('lirep_fleet_operation_lock');}}
try {
  $GLOBALS['authorized']=false;
  $r=response('lirep_fleet_backup');qa(!$r->ok && $r->status===403,'Unauthenticated backup denied');
  $GLOBALS['authorized']=true;
  $GLOBALS['options']['lirep_fleet_operation_lock']=time();
  $busy=response('lirep_fleet_backup');qa(!$busy->ok && $busy->status===409,'Concurrent site mutation blocked');
  $r=response('lirep_fleet_backup');
  qa($r->ok && !empty($r->payload['sha256']),'Private backup created with SHA-256');
  $saved=lirep_fleet_snapshot();
  qa($saved && is_file($saved['file']),'Backup ZIP stored in private directory');
  qa(strpos(realpath($saved['file']),realpath(ABSPATH))!==0,'Backup outside WordPress document root');
  $zip=new ZipArchive();qa($zip->open($saved['file'])===true,'Backup ZIP opens');
  $manifest=json_decode($zip->getFromName('lirep-support-manifest.json'),true);
  qa(($manifest['hostname']??'')==='qa.example.com' && ($manifest['prefix']??'')==='QA284B01','Backup binds hostname and tenant');
  qa($zip->locateName('lirep/lirep.php')!==false,'Backup includes plugin entry');
  $zip->close();
  $_POST['version']='1.7.19';
  $r=response('lirep_fleet_upgrade');qa(!$r->ok && $r->status===409,'Unapproved future release blocked');
  $_POST['version']='1.7.18';
  $r=response('lirep_fleet_upgrade');qa($r->ok && $r->payload['version']==='1.7.18','Authorized upgrade executes against exact WordPress plugin');
  file_put_contents(WP_PLUGIN_DIR.'/lirep/lirep.php',"<?php\n/* Version: 9.9.9 */");
  $GLOBALS['options']['lirep_company_name']='Tampered QA';
  $r=response('lirep_fleet_rollback');
  qa($r->ok && ($r->payload['version']??'')==='1.7.17','Rollback restored plugin version');
  qa(get_option('lirep_company_name')==='Empresa QA','Rollback restored selected options');
  $GLOBALS['options']['lirep_public_prefix']='WRONG999';
  $r=response('lirep_fleet_rollback');qa(!$r->ok && $r->status===409,'Cross-tenant rollback denied');
  $GLOBALS['options']['lirep_public_prefix']='QA284B01';
  file_put_contents($saved['file'],"TAMPER");
  $r=response('lirep_fleet_rollback');qa(!$r->ok && $r->status===409,'Tampered ZIP denied by SHA');
  echo "QA284B FILESYSTEM PASS | 10 checks, no customer writes\n";
} finally {
  $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
  foreach($it as $entry){$entry->isDir()?@rmdir($entry->getPathname()):@unlink($entry->getPathname());}
  @rmdir($base);
}
