<?php
/**
 * Plugin Name: twentyfour.store Store Locator
 * Description: A branded, searchable store locator with Google Maps, store management and directions.
 * Version: 1.4.0
 * Author: Kim Naidu | twentyfour.store
 * Text Domain: twentyfour-store-locator
 */

if (!defined('ABSPATH')) { exit; }

define('V24SL_VERSION', '1.4.0');
define('V24SL_PATH', plugin_dir_path(__FILE__));
define('V24SL_URL', plugin_dir_url(__FILE__));

function v24sl_register_store_type() {
    $labels = array(
        'name' => 'Stores',
        'singular_name' => 'Store',
        'add_new_item' => 'Add New Store',
        'edit_item' => 'Edit Store',
        'new_item' => 'New Store',
        'view_item' => 'View Store',
        'search_items' => 'Search Stores',
        'not_found' => 'No stores found',
        'menu_name' => 'Store Locator',
    );
    register_post_type('v24sl_store', array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 25,
        'menu_icon' => 'dashicons-location-alt',
        'supports' => array('title'),
        'has_archive' => false,
        'show_in_rest' => false,
    ));
}
add_action('init', 'v24sl_register_store_type');

function v24sl_add_store_meta_box() {
    add_meta_box('v24sl_store_details', 'Store details', 'v24sl_store_meta_box_html', 'v24sl_store', 'normal', 'high');
}
add_action('add_meta_boxes', 'v24sl_add_store_meta_box');

function v24sl_store_meta_box_html($post) {
    wp_nonce_field('v24sl_save_store', 'v24sl_store_nonce');
    $fields = array(
        'address' => 'Full address',
        'phone' => 'Phone number',
        'email' => 'Email address',
        'website' => 'Website URL',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
    );
    echo '<p class="description">Add the store contact details and map coordinates. Latitude and longitude place the marker accurately on the map.</p>';
    foreach ($fields as $key => $label) {
        $value = get_post_meta($post->ID, '_v24sl_' . $key, true);
        $type = ($key === 'email') ? 'email' : (($key === 'website') ? 'url' : 'text');
        echo '<p><label for="v24sl_' . esc_attr($key) . '"><strong>' . esc_html($label) . '</strong></label><br>';
        echo '<input style="width:100%;max-width:560px" type="' . esc_attr($type) . '" id="v24sl_' . esc_attr($key) . '" name="v24sl_' . esc_attr($key) . '" value="' . esc_attr($value) . '"></p>';
    }
    $featured = get_post_meta($post->ID, '_v24sl_featured', true);
    echo '<p><label><input type="checkbox" name="v24sl_featured" value="1" ' . checked($featured, '1', false) . '> <strong>Feature this store</strong></label><br><span class="description">Featured stores appear first in the store list and receive a highlighted label.</span></p>';
    echo '<p class="description">Tip: Find coordinates by searching the store in Google Maps, right-clicking the exact location and copying the latitude and longitude.</p>';
}

function v24sl_save_store_meta($post_id) {
    if (!isset($_POST['v24sl_store_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['v24sl_store_nonce'])), 'v24sl_save_store')) { return; }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) { return; }
    if (!current_user_can('edit_post', $post_id)) { return; }

    $fields = array('address', 'phone', 'email', 'website', 'latitude', 'longitude');
    foreach ($fields as $field) {
        $raw = isset($_POST['v24sl_' . $field]) ? wp_unslash($_POST['v24sl_' . $field]) : '';
        if ($field === 'email') {
            $value = sanitize_email($raw);
        } elseif ($field === 'website') {
            $value = esc_url_raw($raw);
        } else {
            $value = sanitize_text_field($raw);
        }
        update_post_meta($post_id, '_v24sl_' . $field, $value);
    }
    update_post_meta($post_id, '_v24sl_featured', isset($_POST['v24sl_featured']) ? '1' : '0');
}
add_action('save_post_v24sl_store', 'v24sl_save_store_meta');

function v24sl_register_settings() {
    register_setting('v24sl_settings_group', 'v24sl_google_maps_key', array(
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
    ));
}
add_action('admin_init', 'v24sl_register_settings');

function v24sl_add_settings_page() {
    add_submenu_page('edit.php?post_type=v24sl_store', 'Store Locator Settings', 'Settings', 'manage_options', 'v24sl-settings', 'v24sl_settings_page');
    add_submenu_page('edit.php?post_type=v24sl_store', 'Import Stores', 'Import Stores', 'manage_options', 'v24sl-import', 'v24sl_import_page');
}
add_action('admin_menu', 'v24sl_add_settings_page');

function v24sl_settings_page() {
    if (!current_user_can('manage_options')) { return; }
    ?>
    <div class="wrap">
      <h1>Store Locator Settings</h1>
      <p>Connect the interactive Google Map by entering your Google Maps JavaScript API key. A Google Maps Demo Key can be used for prototyping.</p>
      <form method="post" action="options.php">
        <?php settings_fields('v24sl_settings_group'); ?>
        <table class="form-table"><tr>
          <th scope="row"><label for="v24sl_google_maps_key">Google Maps API key</label></th>
          <td><input type="password" class="regular-text" id="v24sl_google_maps_key" name="v24sl_google_maps_key" value="<?php echo esc_attr(get_option('v24sl_google_maps_key', '')); ?>" autocomplete="off">
          <p class="description">Use a Maps Demo Key for testing, or a standard key with Maps JavaScript API enabled for production. Restrict a production key to your website domains.</p></td>
        </tr></table>
        <?php submit_button('Save Map Settings'); ?>
      </form>
      <hr>
      <h2>Display the locator</h2>
      <p>Paste this shortcode into any WordPress page, post or Avada Builder Code Block / Text Block:</p>
      <code>[twentyfour_store_locator]</code>
      <p>Stores are managed under <strong>Store Locator → Add New Store</strong>.</p>
    </div>
    <?php
}


function v24sl_import_key($key) {
    return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim((string)$key))), '_');
}
function v24sl_import_record($record) {
    $out=array(); foreach ((array)$record as $k=>$v) { if (is_scalar($v)) $out[v24sl_import_key($k)]=$v; } return $out;
}
function v24sl_import_value($record, $aliases) {
    $r=v24sl_import_record($record); foreach ($aliases as $a) { $k=v24sl_import_key($a); if (isset($r[$k])) return trim((string)$r[$k]); } return '';
}
function v24sl_process_import($path, $ext) {
    $raw=file_get_contents($path); if ($raw===false || trim($raw)==='') return new WP_Error('empty','The uploaded file is empty or unreadable.');
    $rows=array();
    if ($ext==='csv') {
        $lines=preg_split("/\r\n|\n|\r/",trim($raw)); if (count($lines)<2) return new WP_Error('csv','CSV needs a header and at least one data row.');
        $delimiter=','; $best=0; foreach (array(',', ';', "\t", '|') as $d) { $n=count(str_getcsv($lines[0],$d)); if ($n>$best) {$best=$n;$delimiter=$d;} }
        $headers=array_map('v24sl_import_key',str_getcsv(array_shift($lines),$delimiter));
        foreach ($lines as $line) { if (trim($line)==='') continue; $vals=str_getcsv($line,$delimiter); $r=array(); foreach($headers as $i=>$h) if($h!=='') $r[$h]=$vals[$i]??''; $rows[]=$r; }
    } else {
        $data=json_decode($raw,true); if (json_last_error()!==JSON_ERROR_NONE) return new WP_Error('json','Invalid JSON.');
        if (isset($data['features']) && is_array($data['features'])) {
            foreach($data['features'] as $f) { $p=$f['properties']??array(); $coords=$f['geometry']['coordinates']??array(); if (($f['geometry']['type']??'')==='Point' && count($coords)>=2) { $p['longitude']=$coords[0]; $p['latitude']=$coords[1]; } $rows[]=$p; }
        } elseif (isset($data['stores']) && is_array($data['stores'])) $rows=$data['stores'];
        elseif (isset($data['locations']) && is_array($data['locations'])) $rows=$data['locations'];
        elseif (is_array($data) && isset($data[0])) $rows=$data;
        elseif (is_array($data)) $rows=array($data);
        else return new WP_Error('shape','JSON must contain a list, or a stores/locations array.');
    }
    $created=0; $skipped=0;
    foreach($rows as $row) {
        if(!is_array($row)) {$skipped++;continue;}
        $name=v24sl_import_value($row,array('name','store_name','title','location_name','business_name'));
        if($name==='') {$skipped++;continue;}
        $id=wp_insert_post(array('post_type'=>'v24sl_store','post_status'=>'publish','post_title'=>sanitize_text_field($name)),true);
        if(is_wp_error($id)) {$skipped++;continue;}
        $fields=array(
          'address'=>array('address','full_address','formatted_address','street_address','location_address'),
          'phone'=>array('phone','telephone','phone_number','contact_number','mobile'),
          'email'=>array('email','email_address','contact_email'),
          'website'=>array('website','url','web','site_url'),
          'latitude'=>array('latitude','lat','y'), 'longitude'=>array('longitude','lng','lon','long','x')
        );
        foreach($fields as $field=>$aliases) { $v=v24sl_import_value($row,$aliases); if($field==='email') $v=sanitize_email($v); elseif($field==='website') $v=esc_url_raw($v); else $v=sanitize_text_field($v); update_post_meta($id,'_v24sl_'.$field,$v); }
        $featured=v24sl_import_value($row,array('featured','is_featured','highlighted'));
        update_post_meta($id,'_v24sl_featured',in_array(strtolower($featured),array('1','true','yes','y'),true)?'1':'0'); $created++;
    }
    return array('created'=>$created,'skipped'=>$skipped);
}
function v24sl_import_page() {
    if(!current_user_can('manage_options')) return; $notice='';
    if(isset($_POST['v24sl_import_submit'])) {
        check_admin_referer('v24sl_import_stores','v24sl_import_nonce');
        if(empty($_FILES['v24sl_import_file']['tmp_name'])) $notice='<div class="notice notice-error"><p>Please choose a file.</p></div>';
        else {
            $f=$_FILES['v24sl_import_file']; $ext=strtolower(pathinfo(sanitize_file_name($f['name']),PATHINFO_EXTENSION));
            if(!in_array($ext,array('csv','json','geojson'),true) || !is_uploaded_file($f['tmp_name'])) $notice='<div class="notice notice-error"><p>Upload a CSV, JSON or GeoJSON file.</p></div>';
            else { $result=v24sl_process_import($f['tmp_name'],$ext==='geojson'?'json':$ext); if(is_wp_error($result)) $notice='<div class="notice notice-error"><p>'.esc_html($result->get_error_message()).'</p></div>'; else $notice='<div class="notice notice-success"><p>Import complete: '.intval($result['created']).' store(s) imported; '.intval($result['skipped']).' row(s) skipped.</p></div>'; }
        }
    }
    ?>
    <div class="wrap"><h1>Import Stores</h1><?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <p>Import locations exported from a previous store locator. Supported formats: CSV, JSON and GeoJSON.</p>
    <form method="post" enctype="multipart/form-data"><?php wp_nonce_field('v24sl_import_stores','v24sl_import_nonce'); ?>
    <table class="form-table"><tr><th><label for="v24sl_import_file">Store locations file</label></th><td><input type="file" id="v24sl_import_file" name="v24sl_import_file" accept=".csv,.json,.geojson,text/csv,application/json" required><p class="description">CSV must have a header row. A store name is required; address, phone, email, website, latitude, longitude and featured are optional.</p></td></tr></table>
    <?php submit_button('Import Stores','primary','v24sl_import_submit'); ?></form>
    <h2>Example CSV header</h2><code>name,address,phone,email,website,latitude,longitude,featured</code>
    <h2>Example JSON</h2><pre style="background:#fff;padding:12px;border:1px solid #ccd0d4;max-width:700px;overflow:auto;">[{"name":"TwentyFour Durban","address":"Umhlanga, Durban","phone":"+27 31 000 0000","latitude":-29.726,"longitude":31.070}]</pre>
    <p><strong>Note:</strong> Import adds new published store records. It does not overwrite or delete existing stores. Review imported locations after upload.</p></div>
    <?php
}

function v24sl_get_stores() {
    $posts = get_posts(array(
        'post_type' => 'v24sl_store',
        'post_status' => 'publish',
        'numberposts' => -1,
        'meta_key' => '_v24sl_featured',
        'orderby' => array('meta_value' => 'DESC', 'title' => 'ASC'),
        'order' => 'ASC',
    ));
    $stores = array();
    foreach ($posts as $post) {
        $stores[] = array(
            'id' => (int) $post->ID,
            'name' => get_the_title($post),
            'address' => (string) get_post_meta($post->ID, '_v24sl_address', true),
            'phone' => (string) get_post_meta($post->ID, '_v24sl_phone', true),
            'email' => (string) get_post_meta($post->ID, '_v24sl_email', true),
            'website' => (string) get_post_meta($post->ID, '_v24sl_website', true),
            'lat' => get_post_meta($post->ID, '_v24sl_latitude', true),
            'lng' => get_post_meta($post->ID, '_v24sl_longitude', true),
            'featured' => get_post_meta($post->ID, '_v24sl_featured', true) === '1',
        );
    }
    return $stores;
}

function v24sl_enqueue_assets() {
    wp_enqueue_style('v24sl-locator', V24SL_URL . 'assets/store-locator.css', array(), V24SL_VERSION);
    wp_enqueue_script('v24sl-locator', V24SL_URL . 'assets/store-locator.js', array(), V24SL_VERSION, true);
}

function v24sl_shortcode($atts = array()) {
    v24sl_enqueue_assets();
    $key = get_option('v24sl_google_maps_key', '');
    $stores = v24sl_get_stores();
    $instance = 'v24sl-' . wp_generate_uuid4();
    wp_localize_script('v24sl-locator', 'v24slConfig', array(
        'apiKey' => $key,
        'stores' => $stores,
        'instance' => $instance,
        'markerIcon' => V24SL_URL . 'assets/cap-marker.png',
        'defaultCenter' => array('lat' => -29.8587, 'lng' => 31.0218),
        'strings' => array(
            'mapMissing' => 'Add your Google Maps key in Store Locator → Settings to display the interactive map.',
            'noStores' => 'No stores have been added yet.',
            'noResults' => 'No stores match your search.',
            'locationError' => 'We could not access your location. Please allow location access in your browser.',
        ),
    ));
    ob_start();
    ?>
    <section class="v24sl" id="<?php echo esc_attr($instance); ?>">
      <aside class="v24sl-panel">
        <div class="v24sl-panel-head">
          <h2>FIND YOUR NEAREST RESELLER<span>.</span></h2>
          <p class="v24sl-intro">Come and say hi!</p>
          <div class="v24sl-search-wrap">
            <span class="v24sl-search-icon" aria-hidden="true">⌕</span>
            <input class="v24sl-search" type="search" placeholder="Search reseller, suburb or address..." aria-label="Search resellers">
          </div>
          <button type="button" class="v24sl-locate">◎ <span>USE MY LOCATION</span></button>
        </div>
        <div class="v24sl-results" aria-live="polite">
          <?php if (empty($stores)) : ?><p class="v24sl-empty"><?php echo esc_html('No stores have been added yet.'); ?></p><?php endif; ?>
        </div>
        <div class="v24sl-count"></div>
      </aside>
      <div class="v24sl-map-wrap">
        <div class="v24sl-map" role="region" aria-label="Map showing store locations"></div>
        <div class="v24sl-map-loading">Loading store map…</div>
      </div>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode('twentyfour_store_locator', 'v24sl_shortcode');
