<?php
/**
 * Plugin Name: Concert Wishlist Tracker
 * Description:A plugin to track favorite artists, albums and concerts using the MusicBrainz API?
 * Version: 0.1
 * Author: Rüveyda 
 */


// Voorkomt dat iemand het PHP-bestand rechtstreeks opent.
if (!defined('ABSPATH')) {
    exit;
}

//eerste is hook wanneer 2e is wat jet gaat doen

 // Voegt een eigen menu toe aan het WordPress-dashboard.
add_action('admin_menu', 'concert_wishlist_tracker_menu');

function concert_wishlist_tracker_menu() {

    // Maakt een nieuwe pagina in het dashboard.
    add_menu_page(
        'Concert Wishlist Settings',
        'Concert Wishlist',
        'manage_options',
        'concert-wishlist-tracker',
        'cwt_settings_page',
        'dashicons-heart',
        25
    );
}

// Bepaalt wat er op de instellingenpagina staat.
function cwt_settings_page() {
    ?>
    <div class="wrap">
        <h1>Concert Wishlist Tracker Settings</h1>
        <p>Manage your favorite artists and API settings.</p>
    </div>
    <?php
}

// De basis-URL van de MusicBrainz API.
define('CWT_API_URL', 'https://musicbrainz.org/ws/2/');

// Functie gegevens op te halen uit MusicBrainz.
function cwt_get_api_data(string $endpoint) {

    //volledige API-URL
    $url = CWT_API_URL . $endpoint;

    // Maakt een unieke naam voor de opgeslagen API-gegevens.
    $cache_key = 'cwt_' . md5($url);

    // Controleert of de gegevens al opgeslagen zijn.
    $cached_data = get_transient($cache_key);

    // Gebruikt de opgeslagen gegevens als deze bestaan.
    if ($cached_data !== false) {
        return $cached_data;
    }

    // verzoek naar MusicBrainz
    $response = wp_remote_get($url, array(
        'headers' => array(
            'User-Agent' => 'ConcertWishlistTracker/1.0 (ruveydabal024@gmail.com)'
        ),
        'timeout' => 15
    ));

    // Controleert op verbindingsfout is
    if (is_wp_error($response)) {
        return false;
    }

    // Controleert verzoek succesvol 
    if (wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    // Haalt het antwoord van de API op.
    $body = wp_remote_retrieve_body($response);

    // Zet de JSON om naar een PHP-array.
    $data = json_decode($body, true);

    // Controleert of de gegevens geldig zijn.
    if (!is_array($data)) {
        return false;
    }

    // Bewaart de gegevens tijdelijk voor één uur.
    set_transient($cache_key, $data, HOUR_IN_SECONDS);

    // Geeft de gegevens terug.
    return $data;
}


function cwt_test_api() {

    // Maakt een zoekformulier voor de bezoeker.
    $output = '
        <form method="get" class="cwt-search-form">
            <input type="text"
                   name="cwt_search"
                   placeholder="Search for an artist..."
                   required>

            <button type="submit">Search</button>
        </form>
    ';

    // Controleert of de bezoeker iets heeft gezocht.
    if (empty($_GET['cwt_search'])) {
        return $output;
    }

    // Haalt de ingevoerde artiestnaam veilig op.
    $artist = sanitize_text_field(
        wp_unslash($_GET['cwt_search'])
    );

    // Zoekt de artiest op via MusicBrainz.
    $data = cwt_get_api_data(
        'artist?query=' . rawurlencode($artist)
        . '&fmt=json&limit=1'
    );

    // Controleert of de API-call is gelukt.
    if (!is_array($data)) {
        return $output . '<p>API connection failed.</p>';
    }

    // Controleert of er een artiest is gevonden.
    if (empty($data['artists'])) {
        return $output . '<p>No artist found.</p>';
    }

    // Pakt de eerste gevonden artiest.
    $artist_data = $data['artists'][0];

    // Haalt de informatie uit de API-resultaten.
    $name = $artist_data['name'] ?? 'Unknown';
    $type = $artist_data['type'] ?? 'Unknown';
    $country = $artist_data['area']['name'] ?? 'Unknown';
    $city = $artist_data['begin-area']['name'] ?? 'Unknown';

    // Voegt het artiestenkaartje toe aan het formulier.
   // Maakt het artiestenkaartje met een wishlist-knop.
    $output .= '
        <div class="cwt-artist-card">
            <h2>' . esc_html($name) . '</h2>
            <p>Type: ' . esc_html($type) . '</p>
            <p>Country: ' . esc_html($country) . '</p>
            <p>City: ' . esc_html($city) . '</p>

            <button class="cwt-add-button"
                    type="button"
                    data-id="' . esc_attr($artist_data['id']) . '"
                    data-name="' . esc_attr($name) . '"
                    data-country="' . esc_attr($country) . '">
                ♡ Add to Wishlist
            </button>
        </div>
    ';
    // Toont het formulier en het resultaat.

    // Haalt de albums van de gevonden artiest op.
    $output .= cwt_get_albums($artist_data['id']);

    return $output;
}

// Laadt het CSS-bestand van mijn plugin.
function cwt_load_styles() {
    wp_enqueue_style(
        'cwt-style',
        plugin_dir_url(__FILE__) . 'style.css'
    );
}

// Laadt de styling aan de voorkant van de website.
add_action('wp_enqueue_scripts', 'cwt_load_styles');

// Registreert een shortcode voor de API-test.
add_shortcode('cwt_test', 'cwt_test_api');
// Laadt het JavaScript-bestand van mijn plugin.
function cwt_load_scripts() {
    wp_enqueue_script(
        'cwt-script',
        plugin_dir_url(__FILE__) . 'script.js',
        array(),
        '1.0',
        true
    );
}

// Laadt JavaScript aan de voorkant van de website.
add_action('wp_enqueue_scripts', 'cwt_load_scripts');

// Maakt een overzicht voor de opgeslagen artiesten.
function cwt_show_wishlist() {
    return '
        <section class="cwt-wishlist">
            <h2>My Artist Wishlist ♡</h2>
            <p>Artists I would love to see live.</p>

            <div class="cwt-wishlist-grid"></div>
        </section>
    ';
}

// Registreert de shortcode voor de wishlist.
add_shortcode('cwt_wishlist', 'cwt_show_wishlist');
// Haalt albums van een specifieke artiest op.
function cwt_get_albums(string $artist_id) {

    // Vraagt maximaal 6 albums op via MusicBrainz.
    $data = cwt_get_api_data(
        'release-group?artist=' . rawurlencode($artist_id)
        . '&type=album&fmt=json&limit=6'
    );

    // Controleert of er albums zijn gevonden.
    if (empty($data['release-groups'])) {
        return '<p>No albums available.</p>';
    }

    // Maakt een container voor de albums.
    $output = '<div class="cwt-albums">';
    $output .= '<h2>Albums</h2>';
    $output .= '<div class="cwt-album-grid">';

    // Loopt door alle ontvangen albums heen.
    foreach ($data['release-groups'] as $album) {

        $title = $album['title'] ?? 'Unknown';
        $date = $album['first-release-date'] ?? 'Unknown';

        // Haalt het unieke ID van het album op.
        $album_id = $album['id'];

        // Maakt de URL voor de albumcover.
        $cover = 'https://coverartarchive.org/release-group/'
            . rawurlencode($album_id) . '/front-250';

        // Maakt voor ieder album een kaartje.
        // Maakt voor ieder album een kaartje.
        $output .= '
            <div class="cwt-album-card">

                <img class="cwt-album-cover"
                    src="' . esc_url($cover) . '"
                    alt="' . esc_attr($title) . '"
                    loading="lazy">

                <h3>' . esc_html($title) . '</h3>
                <p>Release date: ' . esc_html($date) . '</p>

            </div>
        ';
    }

    $output .= '</div></div>';

    return $output;
}