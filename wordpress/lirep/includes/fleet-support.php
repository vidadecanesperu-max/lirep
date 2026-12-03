<?php
/**
 * LIREP QA284 · per-site remote support bridge (WordPress admin session required).
 * No global token, privileged database key, password, public update route or cross-tenant write.
 */
if (!defined('ABSPATH')) exit;

function lirep_fleet_lock() {
    $key='lirep_fleet_operation_lock';
    $started=(int)get_option($key,0);
    if ($started>0 && $started<time()-600) delete_option($key);
    if (!add_option($key,time(),'no',false))
        wp_send_json_error(array('message'=>'Otra operación LIREP está en curso en este dominio.'),409);
    // This also unlocks after a WordPress JSON/redirect exit or a PHP fatal.
    register_shutdown_function(function() use ($key){delete_option($key);});
}
function lirep_fleet_check() {
    if (!is_ssl() || !current_user_can('update_plugins') ||
        !check_ajax_referer('lirep_fleet_' . get_current_user_id(), 'nonce', false)) {
        wp_send_json_error(array('message'=>'Acceso WordPress no autorizado.'),403);
    }
    if (!lirep_valid_prefix(get_option('lirep_public_prefix','')))
        wp_send_json_error(array('message'=>'Empresa no vinculada.'),409);
}
function lirep_fleet_private_dir() {
    $root=realpath(ABSPATH); $temp=realpath(get_temp_dir());
    if (!$root || !$temp || 0 === strpos(strtolower(rtrim($temp,'/\\').'/'),strtolower(rtrim($root,'/\\').'/')))
        return new WP_Error('lirep_no_private_dir','Sin carpeta de respaldo fuera del sitio público.');
    $dir=rtrim($temp,'/\\').'/lirep-fleet-'.substr(hash('sha256',ABSPATH),0,14);
    if (!wp_mkdir_p($dir) || !is_writable($dir)) return new WP_Error('lirep_dir','No se puede crear almacenamiento privado.');
    @chmod($dir,0700);
    if (!is_readable($dir)) return new WP_Error('lirep_dir','Respaldo privado no accesible.');
    foreach (glob($dir.'/lirep-*.zip') ?: array() as $old) {
        if (is_file($old) && !is_link($old) && filemtime($old) < time()-86400) @unlink($old);
    }
    return $dir;
}
function lirep_fleet_snapshot() {
    $row=get_transient('lirep_fleet_backup_'.get_current_user_id());
    $base=lirep_fleet_private_dir();
    return !is_wp_error($base) && is_array($row) && !empty($row['file'])
      && is_file($row['file']) && dirname(realpath($row['file']))===realpath($base) ? $row : null;
}
function lirep_fleet_snapshot_create() {
    if (!class_exists('ZipArchive')) return new WP_Error('lirep_no_zip','ZipArchive no está disponible.');
    $dir=lirep_fleet_private_dir();if (is_wp_error($dir)) return $dir;
    $root=realpath(dirname(__DIR__));
    if (!$root || !is_file($root.'/lirep.php')) return new WP_Error('lirep_no_root','El plugin original no está disponible.');
    $file=$dir.'/lirep-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.zip';
    $zip=new ZipArchive();
    if (true!==$zip->open($file,ZipArchive::CREATE|ZipArchive::EXCL)) return new WP_Error('lirep_zip','No se pudo crear respaldo ZIP.');
    $total=0; $count=0;
    try {
        $iter=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
        foreach ($iter as $entry) {
            if (!$entry->isFile() || $entry->isLink()) continue;
            $path=$entry->getRealPath();
            if (!$path || strpos($path,$root.DIRECTORY_SEPARATOR)!==0) throw new RuntimeException('Ruta fuera del plugin.');
            $total+=$entry->getSize();
            if ($total>20*1024*1024) throw new RuntimeException('El plugin supera 20 MB.');
            if (!$zip->addFile($path,'lirep/'.substr($path,strlen($root)+1))) throw new RuntimeException('No se pudo respaldar un archivo.');
            $count++;
        }
        if (!$count) throw new RuntimeException('No hay archivos para respaldar.');
        $options=array();
        foreach (array('lirep_public_prefix','lirep_company_name','lirep_company_admin_email','lirep_auto_security_updates') as $key)
            $options[$key]=get_option($key,null);
        $zip->addFromString('lirep-support-manifest.json',wp_json_encode(array(
          'scope'=>'lirep-plugin-and-selected-options','not_a_full_wordpress_database_backup'=>true,
          'version'=>LIREP_VERSION,'prefix'=>lirep_valid_prefix($options['lirep_public_prefix']),
          'hostname'=>wp_parse_url(home_url('/'),PHP_URL_HOST),'options'=>$options,'created_at'=>gmdate('c')
        )));
        if (!$zip->close()) throw new RuntimeException('ZIP no finalizado.');
        @chmod($file,0600);
    } catch (Throwable $e) {
        $zip->close();@unlink($file);
        return new WP_Error('lirep_backup_failed',$e->getMessage());
    }
    $row=array('file'=>$file,'name'=>basename($file),'sha256'=>hash_file('sha256',$file),
      'version'=>LIREP_VERSION,'prefix'=>lirep_valid_prefix(get_option('lirep_public_prefix','')));
    set_transient('lirep_fleet_backup_'.get_current_user_id(),$row,HOUR_IN_SECONDS);
    return $row;
}
function lirep_fleet_download_url() {
    return wp_nonce_url(admin_url('admin-post.php?action=lirep_fleet_download'),'lirep_fleet_download_'.get_current_user_id());
}
function lirep_fleet_status() {
    lirep_fleet_check();$backup=lirep_fleet_snapshot();$release=lirep_release_info();
    wp_send_json_success(array('version'=>LIREP_VERSION,'prefix'=>lirep_valid_prefix(get_option('lirep_public_prefix','')),
      'hostname'=>wp_parse_url(home_url('/'),PHP_URL_HOST),'release'=>$release?$release['version']:null,
      'update_available'=>$release && version_compare($release['version'],LIREP_VERSION,'>'),
      'backup'=>$backup?array('version'=>$backup['version'],'sha256'=>$backup['sha256'],'download_url'=>lirep_fleet_download_url()):null));
}
function lirep_fleet_backup() {
    lirep_fleet_check();lirep_fleet_lock();$row=lirep_fleet_snapshot_create();
    if (is_wp_error($row)) wp_send_json_error(array('message'=>$row->get_error_message()),409);
    wp_send_json_success(array('version'=>$row['version'],'sha256'=>$row['sha256'],'download_url'=>lirep_fleet_download_url()));
}
function lirep_fleet_download() {
    if (!is_ssl() || !current_user_can('update_plugins') ||
        !check_admin_referer('lirep_fleet_download_'.get_current_user_id()))
        wp_die('Descarga no autorizada.','',array('response'=>403));
    $row=lirep_fleet_snapshot();
    if (!$row) wp_die('Respaldo no disponible.','',array('response'=>404));
    nocache_headers();header('Content-Type: application/zip');header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="'.$row['name'].'"');
    header('Content-Length: '.filesize($row['file']));readfile($row['file']);exit;
}
function lirep_fleet_upgrade() {
    lirep_fleet_check();lirep_fleet_lock();$backup=lirep_fleet_snapshot();
    if (!$backup || $backup['version']!==LIREP_VERSION || $backup['prefix']!==lirep_valid_prefix(get_option('lirep_public_prefix','')) ||
        !hash_equals($backup['sha256'],hash_file('sha256',$backup['file'])))
        wp_send_json_error(array('message'=>'Primero crea un respaldo privado de esta empresa.'),409);
    $release=lirep_release_info();
    $version=isset($_POST['version'])?sanitize_text_field(wp_unslash($_POST['version'])):'';
    if (!$release || !preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D',$version) ||
        $version!==$release['version'] || !version_compare($version,LIREP_VERSION,'>'))
        wp_send_json_error(array('message'=>'Versión no autorizada o paquete oficial no disponible.'),409);
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/plugin.php';
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if (get_filesystem_method()!=='direct')
        wp_send_json_error(array('message'=>'El hosting requiere credenciales de archivos. Actualización bloqueada.'),409);
    $plugin=plugin_basename(dirname(__DIR__).'/lirep.php');
    $transient=get_site_transient('update_plugins');if (!is_object($transient)) $transient=new stdClass();
    if (!isset($transient->response) || !is_array($transient->response)) $transient->response=array();
    $transient->response[$plugin]=(object)array('slug'=>'lirep','plugin'=>$plugin,'new_version'=>$version,
      'package'=>$release['url'],'url'=>'https://github.com/vidadecanesperu-max/lirep');
    set_site_transient('update_plugins',$transient);
    $upgrader=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
    $result=$upgrader->upgrade($plugin);
    $path=WP_PLUGIN_DIR.'/lirep/lirep.php';
    $installed=is_file($path)?get_plugin_data($path,false,false):array();
    $actual=isset($installed['Version'])?$installed['Version']:'';
    if (true!==$result || $actual!==$version)
        wp_send_json_error(array('message'=>'Actualización incompleta. Mantén el respaldo privado para revertir.','actual'=>$actual),500);
    wp_send_json_success(array('version'=>$actual,'backup_sha256'=>$backup['sha256']));
}
function lirep_fleet_rollback() {
    lirep_fleet_check();lirep_fleet_lock();$row=lirep_fleet_snapshot();
    if (!$row || $row['prefix']!==lirep_valid_prefix(get_option('lirep_public_prefix','')))
        wp_send_json_error(array('message'=>'Respaldo no disponible para esta empresa.'),409);
    if (!hash_equals($row['sha256'],hash_file('sha256',$row['file'])))
        wp_send_json_error(array('message'=>'El respaldo no coincide con su SHA-256.'),409);
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/plugin.php';
    if (get_filesystem_method()!=='direct')
        wp_send_json_error(array('message'=>'Sin permisos de escritura para revertir.'),409);
    $zip=new ZipArchive();if (true!==$zip->open($row['file']))
        wp_send_json_error(array('message'=>'No se pudo abrir el respaldo.'),409);
    $files=array();
    for ($i=0;$i<$zip->numFiles;$i++) {
        $name=$zip->getNameIndex($i);
        if ($name==='lirep-support-manifest.json') continue;
        if (!preg_match('~^lirep/(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]+$~D',$name) || strpos($name,'..')!==false) {
            $zip->close();wp_send_json_error(array('message'=>'Respaldo con ruta inválida.'),409);
        }
        $files[]=$name;
    }
    if (!$files || $zip->locateName('lirep/lirep.php')===false) {
        $zip->close();wp_send_json_error(array('message'=>'Respaldo incompleto.'),409);
    }
    $dir=lirep_fleet_private_dir();if (is_wp_error($dir)) {
        $zip->close();wp_send_json_error(array('message'=>'No hay almacenamiento privado de reversión.'),409);
    }
    // Block cross-site restores. ZIP manifest is not trusted without SHA-256 and tenant binding.
    $manifestIndex=$zip->locateName('lirep-support-manifest.json');
    $manifest=$manifestIndex===false?null:json_decode($zip->getFromIndex($manifestIndex),true);
    if (!is_array($manifest) ||
        ($manifest['prefix']??'')!==lirep_valid_prefix(get_option('lirep_public_prefix','')) ||
        strtolower((string)($manifest['hostname']??''))!==strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST))) {
        $zip->close();wp_send_json_error(array('message'=>'Respaldo de dominio/empresa incompatible.'),409);
    }
    $stage=$dir.'/restore-'.bin2hex(random_bytes(5));
    if (!wp_mkdir_p($stage) || !$zip->extractTo($stage,$files)) {
        $zip->close();wp_send_json_error(array('message'=>'No se pudo extraer copia privada.'),500);
    }
    $zip->close();$ok=true;
    foreach ($files as $name) {
        $source=$stage.'/'.$name;$dest=WP_PLUGIN_DIR.'/'.$name;
        if (!is_file($source) || (!is_dir(dirname($dest))&&!wp_mkdir_p(dirname($dest))) || !@copy($source,$dest)) {$ok=false;break;}
    }
    foreach ($files as $name) @unlink($stage.'/'.$name);
    if (!$ok) wp_send_json_error(array('message'=>'Restauración parcial: revisión manual necesaria.'),500);
    $installed=get_plugin_data(WP_PLUGIN_DIR.'/lirep/lirep.php',false,false);
    if (($installed['Version']??'')!==$row['version'])
        wp_send_json_error(array('message'=>'Versión restaurada no coincide. Revisar archivos.'),500);
    // Only the four known LIREP options are restored after file verification.
    foreach (array('lirep_public_prefix','lirep_company_name','lirep_company_admin_email','lirep_auto_security_updates') as $name)
        if (array_key_exists($name,$manifest['options']??array()))
            update_option($name,$manifest['options'][$name],false);
    wp_send_json_success(array('version'=>$row['version'],'restored'=>true));
}
foreach (array('status','backup','upgrade','rollback') as $op)
    add_action('wp_ajax_lirep_fleet_'.$op,'lirep_fleet_'.$op);
add_action('admin_post_lirep_fleet_download','lirep_fleet_download');
add_action('admin_menu',function(){
    add_options_page('LIREP Soporte','LIREP Soporte','update_plugins','lirep-fleet','lirep_fleet_page');
},100);
function lirep_fleet_page() {
    if (!is_ssl() || !current_user_can('update_plugins')) wp_die('Sin permiso de administrar plugins.','',array('response'=>403));
    $nonce=wp_create_nonce('lirep_fleet_'.get_current_user_id());
    $prefix=lirep_valid_prefix(get_option('lirep_public_prefix',''));
    $origin='https://lirep.360insol.com';
    ?>
    <div class="wrap"><h1>LIREP · Soporte remoto</h1>
    <p>Empresa: <code><?php echo esc_html($prefix); ?></code>. Esta sesión de WordPress autoriza las operaciones únicamente aquí.</p>
    <p id="lirepFleetState" role="status">Comprobando versión…</p>
    <p><button id="lirepFleetBackup" class="button">Respaldar plugin</button>
    <button id="lirepFleetUpgrade" class="button button-primary">Respaldar y actualizar</button>
    <button id="lirepFleetRollback" class="button">Revertir copia</button>
    <a id="lirepFleetDownload" hidden>Descargar respaldo ZIP</a></p>
    <p>Respaldo: archivos y opciones de LIREP. No es una copia de toda la base de datos de WordPress.</p></div>
    <script>
    (() => {
      'use strict';
      const origin=<?php echo wp_json_encode($origin); ?>,nonce=<?php echo wp_json_encode($nonce); ?>,
        prefix=<?php echo wp_json_encode($prefix); ?>,
        host=<?php echo wp_json_encode(wp_parse_url(home_url('/'),PHP_URL_HOST)); ?>,
        ajaxUrl=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
      const state=document.getElementById('lirepFleetState'),dl=document.getElementById('lirepFleetDownload');
      const send=(type,extra={})=>{if(window.opener)window.opener.postMessage({channel:'lirep-fleet-qa284',type,prefix,hostname:host,...extra},origin)};
      async function post(action,version){
        const body=new URLSearchParams({action:'lirep_fleet_'+action,nonce});
        if(version)body.set('version',version);
        const response=await fetch(ajaxUrl,{method:'POST',credentials:'same-origin',cache:'no-store',body});
        const data=await response.json();
        if(!response.ok||!data.success)throw Error(data.data?.message||'No se pudo ejecutar la operación');
        return data.data;
      }
      async function run(action,version){
        if(action==='upgrade'&&!window.confirm('Actualizar únicamente este WordPress a LIREP '+version+'?'))return false;
        if(action==='rollback'&&!window.confirm('Revertir LIREP a la copia anterior en este dominio?'))return false;
        state.textContent='Ejecutando '+action+'…';
        try{
          const data=await post(action,version);
          if(data.download_url){dl.href=data.download_url;dl.hidden=false;dl.textContent='Descargar respaldo ZIP'}
          state.textContent=action+' completado · '+(data.version||'');send('result',{action,ok:true,data});
          return true;
        }catch(e){state.textContent=e.message;send('result',{action,ok:false,error:e.message});return false}
      }
      async function upgrade(version){
        const info=await post('status');
        if(!info.backup && !(await run('backup')))return;
        await run('upgrade',version);
      }
      document.getElementById('lirepFleetBackup').onclick=()=>run('backup');
      document.getElementById('lirepFleetRollback').onclick=()=>run('rollback');
      document.getElementById('lirepFleetUpgrade').onclick=async()=>{
        try{const info=await post('status');if(!info.update_available){state.textContent='No hay actualización verificada';return;}await upgrade(info.release)}
        catch(e){state.textContent=e.message}
      };
      window.addEventListener('message',e=>{
        if(e.origin!==origin||e.source!==window.opener||e.data?.channel!=='lirep-fleet-qa284')return;
        const action=e.data.action;
        if(!['status','backup','upgrade','rollback'].includes(action))return;
        if(action==='status')post('status').then(data=>send('status',{data})).catch(err=>send('error',{error:err.message}));
        else if(action==='upgrade')upgrade(e.data.version).catch(err=>send('result',{action,ok:false,error:err.message}));
        else run(action);
      });
      send('ready');
      post('status').then(data=>{state.textContent='Conectado · LIREP '+data.version;send('status',{data})}).catch(e=>{state.textContent=e.message;send('error',{error:e.message})});
    })();
    </script>
    <?php
}
