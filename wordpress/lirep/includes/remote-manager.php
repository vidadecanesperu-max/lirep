<?php
/**
 * QA286 Remote Manager: explicit per-site WordPress administrator consent.
 * The WordPress site only stores its own revocable credential.
 * Not a generic WordPress admin or file management endpoint.
 */
if (!defined('ABSPATH')) exit;
define('LIREP_REMOTE_MANAGER_ENDPOINT','https://hiidqmrgrioidvemixfe.supabase.co/functions/v1/lirep-remote-manager');
function lirep_remote_hostname() {
    return strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
}
function lirep_remote_request($payload) {
    $response=wp_remote_post(LIREP_REMOTE_MANAGER_ENDPOINT,array(
      'timeout'=>15,'redirection'=>0,'sslverify'=>true,
      'headers'=>array('content-type'=>'application/json','cache-control'=>'no-store'),
      'body'=>wp_json_encode($payload)));
    if (is_wp_error($response)) return $response;
    $status=wp_remote_retrieve_response_code($response);
    $body=json_decode(wp_remote_retrieve_body($response),true);
    if ($status!==200 || !is_array($body) || empty($body['ok'])) {
        return new WP_Error('lirep_remote_failed','Servidor remoto no autorizo la operacion (HTTP '.(int)$status.').');
    }
    return $body;
}
function lirep_remote_heartbeat() {
    $token=(string)get_option('lirep_remote_manager_token','');
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return;
    $result=lirep_remote_request(array('action'=>'heartbeat','hostname'=>lirep_remote_hostname(),
      'token'=>$token,'version'=>LIREP_VERSION));
    if (!is_wp_error($result)) update_option('lirep_remote_manager_last_seen',time(),false);
    // Disconnected or revoked server-side accounts cannot perform remote commands.
}
add_action('lirep_remote_manager_heartbeat','lirep_remote_heartbeat');
add_action('init',function(){
    if (!get_option('lirep_remote_manager_token',''))return;
    if (!wp_next_scheduled('lirep_remote_manager_heartbeat'))
        wp_schedule_event(time()+60,'hourly','lirep_remote_manager_heartbeat');
});
function lirep_remote_manager_admin_post() {
    if (!current_user_can('manage_options') || !is_ssl() ||
        !check_admin_referer('lirep_remote_manager_consent'))
        wp_die('No autorizado','',array('response'=>403));
    $operation=isset($_POST['operation'])?sanitize_key(wp_unslash($_POST['operation'])):'';
    $host=lirep_remote_hostname();
    $prefix=(string)lirep_valid_prefix(get_option('lirep_public_prefix',''));
    if (!$prefix)wp_die('LIREP no esta vinculado a una empresa.');
    if ($operation==='pair') {
        $code=isset($_POST['pair_code'])?strtolower(trim(sanitize_text_field(wp_unslash($_POST['pair_code'])))):'';
        if (!preg_match('/^[a-f0-9]{64}$/D',$code))wp_die('Codigo de vinculacion invalido.');
        if ('1'!==(string)($_POST['consent']??''))wp_die('El administrador no autorizo el soporte remoto.');
        $result=lirep_remote_request(array('action'=>'pair','hostname'=>$host,'prefix'=>$prefix,'code'=>$code));
        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()),'LIREP',array('response'=>400));
        }
        if (!hash_equals($prefix,(string)($result['prefix']??'')) ||
            !hash_equals($host,(string)($result['hostname']??''))) {
            // Do not save credentials when ownership binding differs.
            wp_die('Dominio o empresa incompatibles; solicita un nuevo codigo.');
        }
        update_option('lirep_remote_manager_token',$result['token'],false);
        lirep_remote_heartbeat();
    } elseif ($operation==='revoke') {
        $token=(string)get_option('lirep_remote_manager_token','');
        if ($token) {
            $res=lirep_remote_request(array('action'=>'revoke','hostname'=>$host,'token'=>$token));
            if (is_wp_error($res))wp_die('Revocacion central no confirmada. Solicita revocar en SuperAdmin.');
        }
        delete_option('lirep_remote_manager_token');
        delete_option('lirep_remote_manager_last_seen');
        wp_clear_scheduled_hook('lirep_remote_manager_heartbeat');
    } else wp_die('Operacion no reconocida.');
    $return_to_setup = $operation === 'pair' && isset($_POST['return_to_setup']) && '1' === $_POST['return_to_setup'];
    wp_safe_redirect(admin_url($return_to_setup ? 'options-general.php?page=lirep&remote_saved=1' : 'options-general.php?page=lirep-remote-manager&saved=1'));exit;
}
add_action('admin_post_lirep_remote_manager_consent','lirep_remote_manager_admin_post');
add_action('admin_menu',function(){
    add_options_page('LIREP Remote Manager','LIREP Remote Manager','manage_options',
     'lirep-remote-manager','lirep_remote_manager_page');
},110);
function lirep_remote_manager_page(){
    if (!current_user_can('manage_options'))wp_die('Sin permisos.');
    $active=(bool)get_option('lirep_remote_manager_token','');
    $host=lirep_remote_hostname();
    ?>
    <div class="wrap"><h1>LIREP · Autorización de soporte remoto</h1>
      <p><strong>Sitio:</strong> <code><?php echo esc_html($host); ?></code></p>
      <p><strong>Empresa LIREP:</strong> <code><?php echo esc_html(lirep_valid_prefix(get_option('lirep_public_prefix',''))); ?></code></p>
      <p>La autorización es voluntaria y revocable. Permite consultar el estado del plugin desde 360 Integral Solutions sin compartir contraseñas de WordPress. No concede acceso al resto del sitio, ni a los expedientes o contraseñas.</p>
      <p><strong>Estado local:</strong> <?php echo $active?'Soporte autorizado':'Sin autorizacion'; ?></p>
      <?php if ($active): ?>
        <p>Última comprobación: <?php
        $last=(int)get_option('lirep_remote_manager_last_seen',0);
        echo $last?esc_html(gmdate('Y-m-d H:i:s',$last).' UTC'):'Todavia no confirmada'; ?></p>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <?php wp_nonce_field('lirep_remote_manager_consent'); ?>
        <input type="hidden" name="action" value="lirep_remote_manager_consent">
        <input type="hidden" name="operation" value="revoke">
        <?php submit_button('Revocar autorización','delete'); ?></form>
      <?php else: ?>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <?php wp_nonce_field('lirep_remote_manager_consent'); ?>
        <input type="hidden" name="action" value="lirep_remote_manager_consent">
        <input type="hidden" name="operation" value="pair">
        <p><label>Código temporal de vinculación del SuperAdmin (caduca en 15 minutos)<br>
        <input type="text" name="pair_code" maxlength="64" minlength="64" pattern="[a-fA-F0-9]{64}"
          style="width:560px;max-width:100%" autocomplete="off" required></label></p>
        <p><label><input type="checkbox" name="consent" value="1" required>
          Autorizo la vinculación de esta instalación LIREP al soporte técnico de 360 Integral Solutions. Puedo revocarla desde aquí.</label></p>
        <?php submit_button('Autorizar soporte remoto'); ?></form>
      <?php endif; ?>
      <p><small>Este canal no instala actualizaciones ni ejecuta operaciones remotas de escritura. El soporte no puede acceder a WordPress sin un permiso separado y explícito para esa función.</small></p>
    </div>
    <?php
}
