<?php
/**
 * Plugin Name: Burdinola - Sentsore Datuak
 * Description: Sentsoreetatik jasotako datuak (burdinola2 -> datuak) AJAX bidez irakurri eta taula batean erakusten ditu (azken 50).
 * Version: 1.1
 * Author: Joanes
 */

if (!defined('ABSPATH')) exit;

/**
 * Scriptak eta CSSa kargatu
 */
function burdinola_sd_kargatu_assetak() {

    wp_enqueue_style(
        'burdinola-sd-estiloa',
        plugin_dir_url(__FILE__) . 'estiloa.css',
        array(),
        '1.1'
    );

    wp_enqueue_script(
        'burdinola-sd-app',
        plugin_dir_url(__FILE__) . 'app.js',
        array(),
        '1.1',
        true
    );

    wp_localize_script('burdinola-sd-app', 'burdinola_sd', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('burdinola_sd_nonce'),
        'action'   => 'burdinola_sd_lortu_datuak',
    ));
}
add_action('wp_enqueue_scripts', 'burdinola_sd_kargatu_assetak');


/**
 * Shortcode-a: [burdinola_sentsore_datuak]
 * UI-a: TAULA BAKARRIK (JS-k beteko du)
 */
function burdinola_sd_shortcodea() {
    ob_start(); ?>

    <table class="burdinola-taula" id="burdinola_sd_taula">
        <thead>
            <tr>
                <th>id</th>
                <th>tenperatura</th>
                <th>hezetasuna</th>
                <th>soinua</th>
                <th>detect</th>
                <th>pir</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="6">Kargatzen...</td></tr>
        </tbody>
    </table>

    <?php
    return ob_get_clean();
}
add_shortcode('burdinola_sentsore_datuak', 'burdinola_sd_shortcodea');


/**
 * === “API” AJAX endpoint-a ===
 */
add_action('wp_ajax_burdinola_sd_lortu_datuak', 'burdinola_sd_lortu_datuak');
add_action('wp_ajax_nopriv_burdinola_sd_lortu_datuak', 'burdinola_sd_lortu_datuak');

function burdinola_sd_lortu_datuak() {

    // Nonce egiaztapena
    $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
    if (!wp_verify_nonce($nonce, 'burdinola_sd_nonce')) {
        wp_send_json_error(array('mezua' => 'Nonce okerra.'), 403);
    }

    //DB datuak
    $db_host = '127.0.0.1';
    $db_user = 'root';
    $db_pass = 'M@ri@DB123$$';
    $db_name = 'burdinola2';

    $db = new wpdb($db_user, $db_pass, $db_name, $db_host . ':3306');

    if (!empty($db->error)) {
        wp_send_json_error(array('mezua' => 'Ezin izan da datu-basera konektatu.'), 500);
    }

    $sql = "
        SELECT id, temperatura, humedad, sonido, detect, pir
        FROM datuak
        ORDER BY id DESC
        LIMIT 20
    ";

    $datuak = $db->get_results($sql, ARRAY_A);

    if ($datuak === null) {
        wp_send_json_error(array('mezua' => 'Errorea kontsultan.'), 500);
    }

    wp_send_json_success(array(
        'datuak' => $datuak,
    ));
}
