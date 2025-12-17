<?php
/**
 * Plugin Name: Burdinola - Langileak
 * Description: Langileak (burdinola2 -> langileak) AJAX bidez irakurri eta langile berriak gehitzen ditu.
 * Version: 1.0
 * Author: Joanes
 */

if (!defined('ABSPATH')) exit;

/**
 * Asset-ak kargatu
 */
function burdinola_langileak_kargatu_assetak() {

    wp_enqueue_style(
        'burdinola-langileak-estiloa',
        plugin_dir_url(__FILE__) . 'estiloa.css',
        array(),
        '1.0'
    );

    wp_enqueue_script(
        'burdinola-langileak-app',
        plugin_dir_url(__FILE__) . 'app.js',
        array(),
        '1.0',
        true
    );

    // JS-rako datuak
    wp_localize_script('burdinola-langileak-app', 'burdinola_langileak', array(
        'ajax_url'    => admin_url('admin-ajax.php'),
        'nonce'       => wp_create_nonce('burdinola_langileak_nonce'),
        'action_get'  => 'burdinola_langileak_lortu',
        'action_add'  => 'burdinola_langileak_gehitu',
    ));
}
add_action('wp_enqueue_scripts', 'burdinola_langileak_kargatu_assetak');


/**
 * Shortcode-a: [burdinola_langileak_taula]
 * UI: taula (JS-k beteko du)
 */
function burdinola_langileak_shortcode_taula() {
    ob_start(); ?>

    <table class="burdinola-taula" id="burdinola_langileak_taula">
        <thead>
            <tr>
                <th>id</th>
                <th>izena</th>
                <th>abizenak</th>
                <th>dni</th>
                <th>telefonoa</th>
                <th>departamentua</th>
                <th>alta_data</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="7">Kargatzen...</td></tr>
        </tbody>
    </table>

    <?php
    return ob_get_clean();
}
add_shortcode('burdinola_langileak_taula', 'burdinola_langileak_shortcode_taula');


/**
 * Shortcode-a: [burdinola_langileak_form]
 * UI: formularioa (JS-k bidaliko du)
 */
function burdinola_langileak_shortcode_form() {
    ob_start(); ?>

    <form id="burdinola_langileak_form" class="burdinola-inprimakia">
        <div class="burdinola-inprimakia-sarea">

            <label class="bl-izena">
                Izena
                <input type="text" name="nombre" required>
            </label>

            <label class="bl-abizenak">
                Abizenak
                <input type="text" name="apellidos" required>
            </label>

            <label class="bl-dni">
                DNI
                <input type="text" name="dni" required>
            </label>

            <label class="bl-telefonoa">
                Telefonoa
                <input type="text" name="telefono" required>
            </label>

            <label class="bl-departamentua">
                Departamentua
                <input type="text" name="departamento" required placeholder="Kalitatea / Bulegoak / Produkzioa">
            </label>

            <label class="bl-alta-data">
                Alta data
                <input type="date" name="fecha_alta" required>
            </label>

        </div>

        <button type="submit" class="burdinola-botoia">Langilea gehitu</button>

        <p id="burdinola_langileak_mezua" class="burdinola-mezua" aria-live="polite"></p>
    </form>

    <?php
    return ob_get_clean();
}
add_shortcode('burdinola_langileak_form', 'burdinola_langileak_shortcode_form');


/**
 * === AJAX endpoint-ak ===
 */
add_action('wp_ajax_burdinola_langileak_lortu', 'burdinola_langileak_lortu');
add_action('wp_ajax_nopriv_burdinola_langileak_lortu', 'burdinola_langileak_lortu');

add_action('wp_ajax_burdinola_langileak_gehitu', 'burdinola_langileak_gehitu');
add_action('wp_ajax_nopriv_burdinola_langileak_gehitu', 'burdinola_langileak_gehitu');


/**
 * DB konekzioa (wpdb)
 */
function burdinola_langileak_db() {
    $db_host = '127.0.0.1';
    $db_user = 'root';
    $db_pass = 'M@ri@DB123$$';
    $db_name = 'burdinola2';

    $db = new wpdb($db_user, $db_pass, $db_name, $db_host . ':3306');

    if (!empty($db->error)) return null;
    return $db;
}


/**
 * GET: langileak lortu (azken 50)
 */
function burdinola_langileak_lortu() {

    $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
    if (!wp_verify_nonce($nonce, 'burdinola_langileak_nonce')) {
        wp_send_json_error(array('mezua' => 'Nonce okerra.'), 403);
    }

    $db = burdinola_langileak_db();
    if (!$db) {
        wp_send_json_error(array('mezua' => 'Ezin izan da datu-basera konektatu.'), 500);
    }

    $sql = "
        SELECT id, nombre, apellidos, dni, telefono, departamento, fecha_alta
        FROM langileak
        ORDER BY id DESC
        LIMIT 50
    ";

    $datuak = $db->get_results($sql, ARRAY_A);

    if ($datuak === null) {
        wp_send_json_error(array('mezua' => 'Errorea kontsultan.'), 500);
    }

    wp_send_json_success(array('datuak' => $datuak));
}


/**
 * ADD: langile berria gehitu
 */
function burdinola_langileak_gehitu() {

    $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
    if (!wp_verify_nonce($nonce, 'burdinola_langileak_nonce')) {
        wp_send_json_error(array('mezua' => 'Nonce okerra.'), 403);
    }

    $izena         = isset($_POST['nombre']) ? sanitize_text_field($_POST['nombre']) : '';
    $abizenak      = isset($_POST['apellidos']) ? sanitize_text_field($_POST['apellidos']) : '';
    $dni           = isset($_POST['dni']) ? sanitize_text_field($_POST['dni']) : '';
    $telefonoa     = isset($_POST['telefono']) ? sanitize_text_field($_POST['telefono']) : '';
    $departamentua = isset($_POST['departamento']) ? sanitize_text_field($_POST['departamento']) : '';
    $alta_data     = isset($_POST['fecha_alta']) ? sanitize_text_field($_POST['fecha_alta']) : '';

    if ($izena === '' || $abizenak === '' || $dni === '' || $telefonoa === '' || $departamentua === '' || $alta_data === '') {
        wp_send_json_error(array('mezua' => 'Bete eremu guztiak.'), 400);
    }

    // Data formatua (YYYY-MM-DD)
    $dt = DateTime::createFromFormat('Y-m-d', $alta_data);
    if (!$dt || $dt->format('Y-m-d') !== $alta_data) {
        wp_send_json_error(array('mezua' => 'Alta data ez da zuzena (YYYY-MM-DD).'), 400);
    }

    $db = burdinola_langileak_db();
    if (!$db) {
        wp_send_json_error(array('mezua' => 'Ezin izan da datu-basera konektatu.'), 500);
    }

    $ok = $db->insert(
        'langileak',
        array(
            'nombre'       => $izena,
            'apellidos'    => $abizenak,
            'dni'          => $dni,
            'telefono'     => $telefonoa,
            'departamento' => $departamentua,
            'fecha_alta'   => $alta_data,
        ),
        array('%s','%s','%s','%s','%s','%s')
    );

    if ($ok === false) {
        wp_send_json_error(array('mezua' => 'Errorea langilea sartzean.'), 500);
    }

    wp_send_json_success(array(
        'mezua' => 'Langilea gehituta.',
        'id'    => (int)$db->insert_id,
    ));
}
