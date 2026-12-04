<?php
// Isolated WP-CLI integration, no customer records or service credentials.
if (!defined('WP_CLI') || !WP_CLI || !defined('ABSPATH') ||
    wp_parse_url(home_url('/'), PHP_URL_HOST) !== 'qa293.example.test' ||
    DB_NAME !== 'lirep_qa293') {
    throw new RuntimeException('QA293 isolated instance required');
}
function qa293_assert($ok,$message) {
    if (!$ok) throw new RuntimeException($message);
    WP_CLI::log('PASS | '.$message);
}
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
qa293_assert(LIREP_VERSION==='1.7.17','Initial version');
qa293_assert(current_user_can('update_plugins'),'Local administrator');
qa293_assert(get_filesystem_method()==='direct','Direct filesystem');
$backup=lirep_fleet_snapshot_create();
qa293_assert(!is_wp_error($backup),'Real private ZIP created');
qa293_assert(hash_equals($backup['sha256'],hash_file('sha256',$backup['file'])),'Backup integrity');
$release=lirep_release_info(true);
qa293_assert(is_array($release)&&$release['version']==='1.7.18','Official target 1.7.18');
$plugin='lirep/lirep.php';
$updates=get_site_transient('update_plugins');
if (!is_object($updates)) $updates=new stdClass();
if (!isset($updates->response)||!is_array($updates->response)) $updates->response=[];
$updates->response[$plugin]=(object)['slug'=>'lirep','plugin'=>$plugin,'new_version'=>$release['version'],'package'=>$release['url'],'url'=>'https://github.com/vidadecanesperu-max/lirep'];
set_site_transient('update_plugins',$updates);
$upgrader=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
$result=$upgrader->upgrade($plugin);
qa293_assert($result===true,'Native WordPress Plugin_Upgrader');
qa293_assert(get_plugin_data(WP_PLUGIN_DIR.'/'.$plugin,false,false)['Version']==='1.7.18','Updated file version');
// Invoke the real rollback handler with authenticated local nonce and HTTPS context.
// Its wp_send_json_success terminates the process; workflow verifies restored files independently.
$_SERVER['HTTPS']='on';
$_REQUEST['nonce']=wp_create_nonce('lirep_fleet_'.get_current_user_id());
$_POST['nonce']=$_REQUEST['nonce'];
lirep_fleet_rollback();
