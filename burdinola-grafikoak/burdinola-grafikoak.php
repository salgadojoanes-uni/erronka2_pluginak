<?php
/**
 * Plugin Name: Burdinola - Grafikoak
 * Description: Sentsoreetatik jasotako datuekin grafikoak erakusten ditu (AJAX + JS).
 * Version: 1.0
 * Author: Joanes
 */

if (!defined('ABSPATH')) exit;

/**
 * Asset-ak kargatu (CSS + Chart.js + gure JS)
 */
function burdinola_graf_kargatu_assetak() {

    // CSS
    wp_enqueue_style(
        'burdinola-graf-estiloa',
        plugin_dir_url(__FILE__) . 'estiloa.css',
        array(),
        '1.0'
    );

    // Chart.js (CDN)
    wp_enqueue_script(
        'burdinola-chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js',
        array(),
        null,
        true
    );

    // Gure JS
    wp_enqueue_script(
        'burdinola-graf-app',
        plugin_dir_url(__FILE__) . 'app.js',
        array('burdinola-chartjs'),
        '1.0',
        true
    );

    wp_localize_script('burdinola-graf-app', 'burdinola_graf', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('burdinola_graf_nonce'),
        'action'   => 'burdinola_graf_lortu_datuak',
    ));
}
add_action('wp_enqueue_scripts', 'burdinola_graf_kargatu_assetak');


/**
 * Shortcode-a: [burdinola_grafikoak]
 * UI-a: JS-k beteko du (canvas + kontrolak)
 */
function burdinola_graf_shortcodea() {
    ob_start(); ?>

    <div class="burdinola-graf-kutxa" id="burdinola_graf_kutxa">

        <div class="burdinola-graf-goiburua">
            <div class="burdinola-graf-izenburua">
                <h3>Burdinola - Grafikoak</h3>
                <p>Azken irakurketak grafikoetan</p>
            </div>

            <div class="burdinola-graf-kontrolak">
                <label class="burdinola-graf-etiketa" for="burdinola_graf_muga">Erregistro kopurua</label>
                <select id="burdinola_graf_muga" class="burdinola-graf-select">
                    <option value="20">20</option>
                    <option value="50" selected>50</option>
                    <option value="200">200</option>
                </select>

                <button type="button" class="burdinola-graf-botoia" id="burdinola_graf_berritu">
                    Berritu
                </button>
            </div>
        </div>

        <div class="burdinola-graf-oharra" id="burdinola_graf_mezua">Kargatzen...</div>

        <div class="burdinola-graf-sarea">
            <div class="burdinola-graf-txartela">
                <div class="burdinola-graf-titulua">Tenperatura + Hezetasuna</div>
                <div class="burdinola-graf-canvas-kutxa">
                    <canvas id="burdinola_graf_temp_heze"></canvas>
                </div>
            </div>

            <div class="burdinola-graf-txartela">
                <div class="burdinola-graf-titulua">Soinua</div>
                <div class="burdinola-graf-canvas-kutxa">
                    <canvas id="burdinola_graf_soinua"></canvas>
                </div>
            </div>

            <div class="burdinola-graf-txartela">
                <div class="burdinola-graf-titulua">Detect + PIR (0/1)</div>
                <div class="burdinola-graf-canvas-kutxa">
                    <canvas id="burdinola_graf_mugimendua"></canvas>
                </div>
            </div>
        </div>

    </div>

    <?php
    return ob_get_clean();
}
add_shortcode('burdinola_grafikoak', 'burdinola_graf_shortcodea');


/**
 * AJAX endpoint-a
 */
add_action('wp_ajax_burdinola_graf_lortu_datuak', 'burdinola_graf_lortu_datuak');
add_action('wp_ajax_nopriv_burdinola_graf_lortu_datuak', 'burdinola_graf_lortu_datuak');

function burdinola_graf_lortu_datuak() {

    $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
    if (!wp_verify_nonce($nonce, 'burdinola_graf_nonce')) {
        wp_send_json_error(array('mezua' => 'Nonce okerra.'), 403);
    }

    // Muga (frontetik etor daiteke)
    $muga = isset($_POST['muga']) ? absint($_POST['muga']) : 50;
    $onartuak = array(20, 50, 200);
    if (!in_array($muga, $onartuak, true)) $muga = 50;

    // DB datuak (zure berdinak)
    $db_host = '127.0.0.1';
    $db_user = 'root';
    $db_pass = 'M@ri@DB123$$';
    $db_name = 'burdinola2';

    $db = new wpdb($db_user, $db_pass, $db_name, $db_host . ':3306');

    if (!empty($db->error)) {
        wp_send_json_error(array('mezua' => 'Ezin izan da datu-basera konektatu.'), 500);
    }

    // Azken N erregistroak
    $sql = $db->prepare("
        SELECT id, temperatura, humedad, sonido, detect, pir
        FROM datuak
        ORDER BY id DESC
        LIMIT %d
    ", $muga);

    $datuak = $db->get_results($sql, ARRAY_A);

    if ($datuak === null) {
        wp_send_json_error(array('mezua' => 'Errorea kontsultan.'), 500);
    }

    wp_send_json_success(array(
        'datuak' => $datuak,
        'muga'   => $muga,
    ));
}
