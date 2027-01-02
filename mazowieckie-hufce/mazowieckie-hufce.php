<?php
/**
 * Plugin Name: Mapa hufców Chorągwi Mazowieckiej ZHP
 * Description: Interaktywna mapa Mazowsza z edytowalnymi przypisaniami gmin i powiatów. Shortcode: [mapa_hufcow].
 * Version: 2.2.2
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) { exit; }

define('MAZOWIECKIE_HUFCE_VERSION', '2.2.2');
define('MAZOWIECKIE_HUFCE_OPTION', 'mazowieckie_hufce_przypisania');
define('MAZOWIECKIE_HUFCE_LINKS_OPTION', 'mazowieckie_hufce_links');
define('MAZOWIECKIE_HUFCE_LINK_TARGET_OPTION', 'mazowieckie_hufce_link_target');

function mazowieckie_hufce_data() {
    static $data = null;
    if ($data === null) {
        $data = json_decode(file_get_contents(__DIR__ . '/dane.json'), true);
    }
    return $data;
}
function mazowieckie_hufce_defaults() {
    $result = array();
    foreach (mazowieckie_hufce_data()['gminy'] as $code => $gmina) {
        $result[$code] = (int) $gmina['default'];
    }
    return $result;
}
function mazowieckie_hufce_assignments() {
    $result = mazowieckie_hufce_defaults();
    $stored = get_option(MAZOWIECKIE_HUFCE_OPTION, array());
    if (is_array($stored)) {
        foreach ($result as $code => $default) {
            if (isset($stored[$code]) && is_scalar($stored[$code]) && preg_match('/^(?:[1-9]|1[0-9]|2[0-6])$/D', (string) $stored[$code])) {
                $result[$code] = (int) $stored[$code];
            }
        }
    }
    return $result;
}
function mazowieckie_hufce_clean_submission($input) {
    $defaults = mazowieckie_hufce_defaults();
    if (!is_array($input) || count($input) !== count($defaults)) { return false; }
    $result = array();
    foreach ($defaults as $code => $default) {
        if (!isset($input[$code]) || !is_scalar($input[$code]) || !preg_match('/^(?:[1-9]|1[0-9]|2[0-6])$/D', (string) $input[$code])) { return false; }
        $result[$code] = (int) $input[$code];
    }
    return $result;
}

// URLs are independent of territorial assignments and their reset operation.
function mazowieckie_hufce_default_links() {
    $result = array();
    foreach (mazowieckie_hufce_data()['hufce'] as $id => $hufiec) {
        if ((int) $id !== 26) { $result[$id] = $hufiec['url']; }
    }
    return $result;
}
function mazowieckie_hufce_clean_url($value) {
    if (!is_string($value)) { return false; }
    $value = trim($value);
    if ($value === '') { return ''; }
    if (!preg_match('~^https?://~i', $value) || preg_match('/[\x00-\x20\x7f]/', $value)) { return false; }
    $url = esc_url_raw($value, array('http','https'));
    $parts = wp_parse_url($url);
    if (!$url || !is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) { return false; }
    return $url;
}
function mazowieckie_hufce_links() {
    $result = mazowieckie_hufce_default_links();
    $stored = get_option(MAZOWIECKIE_HUFCE_LINKS_OPTION, array());
    if (is_array($stored)) {
        foreach ($result as $id => $default) {
            if (array_key_exists($id, $stored)) {
                $url = mazowieckie_hufce_clean_url($stored[$id]);
                if ($url !== false) { $result[$id] = $url; }
            }
        }
    }
    return $result;
}
function mazowieckie_hufce_link_target() {
    return get_option(MAZOWIECKIE_HUFCE_LINK_TARGET_OPTION, 'same') === 'new' ? 'new' : 'same';
}
add_action('admin_post_mazowieckie_hufce_save_links', function () {
    if (!current_user_can('manage_options')) { wp_die('Brak uprawnień.', '', array('response' => 403)); }
    check_admin_referer('mazowieckie_hufce_save_links');
    $base = admin_url('options-general.php?page=mazowieckie-hufce');
    $current = mazowieckie_hufce_links();
    $revision = isset($_POST['links_revision']) && is_string($_POST['links_revision']) ? sanitize_text_field(wp_unslash($_POST['links_revision'])) : '';
    $status = 'links_invalid';
    if (!hash_equals(hash('sha256', wp_json_encode(array($current, mazowieckie_hufce_link_target()))), $revision)) {
        $status = 'links_conflict';
    } else {
        $input = isset($_POST['links']) ? wp_unslash($_POST['links']) : array();
        if (is_array($input) && count($input) === count($current)) {
            $clean = array();
            foreach ($current as $id => $old) {
                if (!array_key_exists($id, $input)) { break; }
                $url = mazowieckie_hufce_clean_url($input[$id]);
                if ($url === false) { break; }
                $clean[$id] = $url;
            }
            if (count($clean) === count($current)) {
                $target = isset($_POST['new_tab']) && $_POST['new_tab'] === '1' ? 'new' : 'same';
                update_option(MAZOWIECKIE_HUFCE_LINKS_OPTION, $clean, false);
                update_option(MAZOWIECKIE_HUFCE_LINK_TARGET_OPTION, $target, false);
                $status = mazowieckie_hufce_links() === $clean && mazowieckie_hufce_link_target() === $target ? 'links_saved' : 'links_invalid';
            }
        }
    }
    wp_safe_redirect(add_query_arg('mh_status', $status, $base) . '#mh-links'); exit;
});

// Read-only public endpoint: municipality codes, hufiec IDs and public links.
add_action('rest_api_init', function () {
    register_rest_route('mazowieckie-hufce/v1', '/przypisania', array(
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {
            $response = rest_ensure_response(array('assignments' => (object) mazowieckie_hufce_assignments(), 'links' => (object) mazowieckie_hufce_links(), 'link_target' => mazowieckie_hufce_link_target()));
            $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            return $response;
        },
    ));
});
// Public fallback for old iframe embeds. Explicitly allow anonymous reading from sandboxed frames.
function mazowieckie_hufce_public_ajax() {
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] !== 'GET') { wp_die('', '', array('response' => 405)); }
    nocache_headers();
    header('Access-Control-Allow-Origin: *');
    wp_send_json(array('assignments' => (object) mazowieckie_hufce_assignments(), 'links' => (object) mazowieckie_hufce_links(), 'link_target' => mazowieckie_hufce_link_target()));
}
add_action('wp_ajax_nopriv_mazowieckie_hufce_read', 'mazowieckie_hufce_public_ajax');
add_action('wp_ajax_mazowieckie_hufce_read', 'mazowieckie_hufce_public_ajax');

add_shortcode('mapa_hufcow', function () {
    wp_enqueue_script('mazowieckie-hufce-resize', plugins_url('resize.js', __FILE__), array(), MAZOWIECKIE_HUFCE_VERSION, true);
    $url = add_query_arg(array('ver' => MAZOWIECKIE_HUFCE_VERSION, 'api' => rest_url('mazowieckie-hufce/v1/przypisania')), plugins_url('mapa.html', __FILE__));
    return '<iframe data-mapa-hufcow="1" title="Mapa hufców Chorągwi Mazowieckiej ZHP" src="' . esc_url($url) . '" loading="lazy" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation" style="display:block;width:100%;height:clamp(850px,90vw,1050px);border:0;" referrerpolicy="no-referrer"></iframe>';
});

add_action('admin_menu', function () {
    add_options_page('Mapa hufców ZHP', 'Mapa hufców ZHP', 'manage_options', 'mazowieckie-hufce', 'mazowieckie_hufce_settings_page');
});
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=mazowieckie-hufce')) . '">Ustawienia / instrukcja</a>');
    return $links;
});
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'settings_page_mazowieckie-hufce') { return; }
    wp_enqueue_style('mazowieckie-hufce-admin', plugins_url('admin.css', __FILE__), array(), MAZOWIECKIE_HUFCE_VERSION);
    wp_enqueue_script('mazowieckie-hufce-admin', plugins_url('admin.js', __FILE__), array(), MAZOWIECKIE_HUFCE_VERSION, true);
});
add_action('admin_post_mazowieckie_hufce_save', function () {
    if (!current_user_can('manage_options')) { wp_die('Brak uprawnień.', '', array('response' => 403)); }
    check_admin_referer('mazowieckie_hufce_save');
    $base = admin_url('options-general.php?page=mazowieckie-hufce');
    $current = mazowieckie_hufce_assignments();
    $submitted_revision = isset($_POST['revision']) && is_string($_POST['revision']) ? sanitize_text_field(wp_unslash($_POST['revision'])) : '';
    if (!hash_equals(hash('sha256', wp_json_encode($current)), $submitted_revision)) {
        wp_safe_redirect(add_query_arg('mh_status', 'conflict', $base)); exit;
    }
    if (isset($_POST['reset_defaults']) && $_POST['reset_defaults'] === '1') {
        if (!isset($_POST['confirm_reset']) || $_POST['confirm_reset'] !== '1') { wp_safe_redirect(add_query_arg('mh_status', 'invalid', $base)); exit; }
        delete_option(MAZOWIECKIE_HUFCE_OPTION); $status = 'reset';
    } else {
        $input = isset($_POST['assign']) ? wp_unslash($_POST['assign']) : array();
        $clean = mazowieckie_hufce_clean_submission($input);
        if ($clean === false) { wp_safe_redirect(add_query_arg('mh_status', 'invalid', $base)); exit; }
        update_option(MAZOWIECKIE_HUFCE_OPTION, $clean, false); $status = 'saved';
    }
    wp_safe_redirect(add_query_arg('mh_status', $status, $base)); exit;
});

function mazowieckie_hufce_options($hufce, $chosen = 0, $placeholder = false) {
    if ($placeholder) { echo '<option value="">Wybierz hufiec lub chorągiew</option>'; }
    foreach ($hufce as $id => $hufiec) {
        echo '<option value="' . esc_attr($id) . '"' . selected((int) $chosen, (int) $id, false) . '>' . esc_html($hufiec['name']) . '</option>';
    }
}
function mazowieckie_hufce_settings_page() {
    if (!current_user_can('manage_options')) { return; }
    $data = mazowieckie_hufce_data(); $assigned = mazowieckie_hufce_assignments(); $links = mazowieckie_hufce_links();
    $status = isset($_GET['mh_status']) && is_string($_GET['mh_status']) ? sanitize_key($_GET['mh_status']) : '';
    $messages = array('links_saved' => 'Zapisano adresy hufców i sposób otwierania linków.', 'links_invalid' => 'Nie zapisano adresów. Wpisz pełne adresy https:// lub http:// albo pozostaw pole puste.', 'links_conflict' => 'Adresy zmieniły się od otwarcia formularza. Sprawdź aktualne dane i spróbuj ponownie.', 'saved' => 'Zapisano przypisania. Mapa korzysta z nowych danych.', 'reset' => 'Przywrócono przypisania startowe.', 'invalid' => 'Nie zapisano zmian: formularz jest niepełny lub zawiera nieprawidłowe dane.', 'conflict' => 'Inna osoba zmieniła przypisania od momentu otwarcia formularza. Sprawdź aktualne dane i wprowadź zmiany ponownie.');
    $groups = array(); foreach ($data['gminy'] as $code => $gmina) { $groups[$gmina['county']][$code] = $gmina; }
    $preview_url = add_query_arg(array('ver' => MAZOWIECKIE_HUFCE_VERSION, 'api' => rest_url('mazowieckie-hufce/v1/przypisania')), plugins_url('mapa.html', __FILE__));
    ?>
    <div class="wrap mh-wrap">
      <h1>Mapa hufców ZHP</h1>
      <?php if (isset($messages[$status])) : ?><div class="notice notice-<?php echo in_array($status,array('saved','reset','links_saved'),true)?'success':'error'; ?> is-dismissible"><p><?php echo esc_html($messages[$status]); ?></p></div><?php endif; ?>
      <p class="mh-intro">Zarządzaj przypisaniami 314 gmin i 42 powiatów województwa mazowieckiego. Zapisane granice są automatycznie odświeżane na publicznej mapie.</p>
      <nav class="mh-nav" aria-label="Sekcje ustawień"><a href="#mh-przypisania">Przypisania</a><a href="#mh-links">Adresy hufców</a><a href="#mh-instrukcja">Instrukcja obsługi</a><a href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener">Podgląd zapisanej mapy ↗</a></nav>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="mh-form">
        <input type="hidden" name="action" value="mazowieckie_hufce_save">
        <input type="hidden" name="revision" value="<?php echo esc_attr(hash('sha256', wp_json_encode($assigned))); ?>">
        <?php wp_nonce_field('mazowieckie_hufce_save'); ?>
        <section class="mh-card" id="mh-przypisania">
          <div class="mh-header"><div><h2>Przypisania terytorialne</h2><p>Rozwiń powiat, aby zmienić pojedyncze gminy lub przypisać cały powiat do jednego hufca.</p></div><div class="mh-save"><span id="mh-dirty" role="status">Brak niezapisanych zmian</span><?php submit_button('Zapisz zmiany', 'primary', 'submit', false); ?></div></div>
          <div class="mh-filters"><label>Powiat lub gmina<input type="search" id="mh-search" placeholder="np. Grójec, Belsk Duży"></label><label>Filtruj według hufca<select id="mh-filter"><option value="">Wszystkie hufce i chorągwie</option><?php mazowieckie_hufce_options($data['hufce']); ?></select></label><button type="button" class="button" id="mh-clear">Wyczyść filtry</button></div>
          <div id="mh-count" class="mh-result" aria-live="polite">42 powiaty · 314 gmin</div>
          <div id="mh-counties">
          <?php foreach ($data['powiaty'] as $county_code => $county_name) : $gminy = $groups[$county_code]; $ids = array_unique(array_map(function($code) use ($assigned) { return $assigned[$code]; }, array_keys($gminy))); $uniform = count($ids) === 1 ? reset($ids) : 0; ?>
            <details class="mh-county" data-county="<?php echo esc_attr($county_code); ?>" data-name="<?php echo esc_attr($county_name); ?>">
              <summary><span class="mh-county-name"><?php echo esc_html($county_name); ?></span><span class="mh-county-count"><?php echo esc_html(count($gminy)); ?> gmin</span><span class="mh-county-state"><?php echo esc_html($uniform ? $data['hufce'][$uniform]['name'] : 'Podzielony między hufce'); ?></span></summary>
              <div class="mh-county-body"><div class="mh-bulk"><label>Przypisz cały powiat: <select class="mh-bulk-select"><?php mazowieckie_hufce_options($data['hufce'], $uniform, true); ?></select></label><button type="button" class="button mh-apply">Przypisz wszystkie gminy</button></div>
              <table class="widefat striped mh-table"><thead><tr><th>Gmina</th><th>TERYT</th><th>Przynależność</th></tr></thead><tbody>
              <?php foreach($gminy as $code => $gmina) : ?>
                <tr class="mh-row" data-name="<?php echo esc_attr($gmina['name']); ?>"><td><?php echo esc_html($gmina['name']); ?><small><?php echo esc_html($gmina['type']); ?></small></td><td class="mh-teryt"><?php echo esc_html($code); ?></td><td><label class="screen-reader-text" for="mh-<?php echo esc_attr($code); ?>">Przypisz <?php echo esc_html($gmina['name'] . ' (' . $gmina['type'] . ')'); ?></label><select class="mh-assignment" id="mh-<?php echo esc_attr($code); ?>" name="assign[<?php echo esc_attr($code); ?>]" data-original="<?php echo esc_attr($assigned[$code]); ?>"><?php mazowieckie_hufce_options($data['hufce'], $assigned[$code]); ?></select></td></tr>
              <?php endforeach; ?>
              </tbody></table></div>
            </details>
          <?php endforeach; ?>
          </div>
          <div class="mh-bottom"><?php submit_button('Zapisz zmiany', 'primary', 'submit_bottom', false); ?></div>
        </section>
        <section class="mh-card" id="mh-instrukcja"><h2>Instrukcja obsługi</h2>
          <ol class="mh-guide"><li><strong>Mapa:</strong> kliknij lub dotknij obszaru, aby go zaznaczyć i zobaczyć nazwę pod mapą. Klawiaturą użyj Tab i Enter. Przycisk × lub klawisz Escape usuwa zaznaczenie.</li><li><strong>Cały powiat:</strong> rozwiń powiat, wybierz docelowy hufiec i kliknij „Przypisz wszystkie gminy”. To zastąpi również indywidualne przypisania w tym powiecie.</li><li><strong>Pojedyncza gmina:</strong> wybierz hufiec z listy przy danej gminie. Możesz dzielić powiat między kilka hufców. Każda gmina ma dokładnie jednego właściciela; Chorągiew Stołeczna jest jedną z opcji.</li><li><strong>Zapis:</strong> kliknij „Zapisz zmiany”. Filtry tylko ukrywają pozycje i nie usuwają przypisań. Zmiany obu rodzajów zapisują się razem, w bazie WordPressa.</li><li><strong>Podgląd:</strong> otwórz link „Podgląd zapisanej mapy”. Osadzenie <code>[mapa_hufcow]</code> oraz dotychczasowe osadzenie iframe pliku mapa.html korzystają z tych samych danych. Odśwież stronę po zapisie; jeśli widzisz starą wersję, wyczyść cache strony/przeglądarki.</li><li><strong>Adresy hufców:</strong> w sekcji „Adresy hufców” można zmieniać linki niezależnie od przypisań. Kliknij „Zapisz adresy”. Puste pole ukrywa przycisk „Strona hufca”. Przełącznik „Otwieraj w nowej karcie” zmienia sposób otwierania linków. Domyślnie strona hufca otwiera się w tej samej karcie całej witryny.</li><li><strong>Aktualizacja wtyczki:</strong> wgraj nową wersję jako zastąpienie obecnej. Własne przypisania pozostają w bazie WordPressa. Zmieniać je mogą administratorzy z prawem manage_options.</li></ol>
          <p>Granice administracyjne pochodzą z danych PRG / GeoJSON Polska 2025. Wtyczka zarządza przypisaniami do istniejących 25 hufców, nie tworzy nowych gmin ani hufców.</p>
          <details class="mh-reset"><summary>Przywróć ustawienia początkowe</summary><p>Usunie wszystkie własne przypisania i przywróci podział dostarczony w pakiecie. Nie ma cofnięcia po zapisie.</p><label><input type="checkbox" name="confirm_reset" value="1"> Potwierdzam przywrócenie wszystkich przypisań startowych.</label> <button type="submit" class="button" name="reset_defaults" value="1">Przywróć podział startowy</button></details>
        </section>
      </form>

      <section class="mh-card" id="mh-links">
        <h2>Adresy hufców</h2>
        <p>Po wybraniu obszaru pod mapą pojawia się nazwa hufca oraz przycisk „Strona hufca”. Domyślne adresy pochodzą z wykazu hufców Chorągwi Mazowieckiej. Pozostaw puste pole, aby wyłączyć link dla danego hufca. Zapis adresów nie zmienia granic mapy.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="mh-links-form">
          <input type="hidden" name="action" value="mazowieckie_hufce_save_links">
          <input type="hidden" name="links_revision" value="<?php echo esc_attr(hash('sha256', wp_json_encode(array($links, mazowieckie_hufce_link_target())))); ?>">
          <?php wp_nonce_field('mazowieckie_hufce_save_links'); ?>
          <div class="mh-link-target"><label class="mh-switch"><input type="checkbox" name="new_tab" value="1" role="switch" <?php checked(mazowieckie_hufce_link_target(), 'new'); ?>><span>Otwieraj w nowej karcie</span></label><p class="description">Wyłączone: strona hufca zastępuje bieżącą stronę. Włączone: otwiera nową kartę, pozostawiając mapę.</p></div>
          <table class="widefat striped mh-links-table"><thead><tr><th>Hufiec</th><th>Adres strony</th></tr></thead><tbody>
          <?php foreach ($links as $id => $url) : ?>
            <tr><td><label for="mh-url-<?php echo esc_attr($id); ?>"><?php echo esc_html($data['hufce'][$id]['name']); ?></label></td><td><input type="url" id="mh-url-<?php echo esc_attr($id); ?>" name="links[<?php echo esc_attr($id); ?>]" value="<?php echo esc_attr($url); ?>" placeholder="https://" class="regular-text" autocomplete="off"></td></tr>
          <?php endforeach; ?>
          </tbody></table>
          <?php submit_button('Zapisz adresy'); ?>
        </form>
      </section>
    </div>
    <?php
}
