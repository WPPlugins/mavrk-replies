<?php
/**
 * Plugin Name:       MAVRK Replies
 * Plugin URI:        https://mavrk.ai/ai-chatbot-for-wordpress
 * Description:       Adds the MAVRK Replies AI chat to your site. It answers visitors from your website content and takes booking requests. Requires a free MAVRK account.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            MAVRK
 * Author URI:        https://mavrk.ai
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mavrk-replies
 *
 * The plugin prints the same one-line embed an owner would paste by hand:
 *
 *   <script src="https://mavrk.ai/widget.js" data-mavrk-app="app-XXXXXXXX" async></script>
 *
 * plus the optional data-mavrk-color / data-mavrk-theme attributes. Nothing
 * is loaded and nothing is printed until a valid App ID has been saved.
 */

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

define( 'MAVRK_REPLIES_VERSION', '1.1.0' );
define( 'MAVRK_REPLIES_OPTION', 'mavrk_replies_settings' );
// Version 1.0.0 was called MAVRK Front Desk and saved its settings here.
define( 'MAVRK_REPLIES_LEGACY_OPTION', 'mavrk_front_desk_settings' );
define( 'MAVRK_REPLIES_OPTION_GROUP', 'mavrk_replies' );
define( 'MAVRK_REPLIES_PAGE_SLUG', 'mavrk-replies' );
define( 'MAVRK_REPLIES_SCRIPT_HANDLE', 'mavrk-replies' );
define( 'MAVRK_REPLIES_WIDGET_URL', 'https://mavrk.ai/widget.js' );
define( 'MAVRK_REPLIES_APP_ID_PATTERN', '/^app-[a-z0-9]{8}$/i' );
// Six-digit hex only: it mirrors the dashboard's own rule, and the value ends
// up inside an attribute on the customer's site, so anything looser is a risk.
define( 'MAVRK_REPLIES_COLOR_PATTERN', '/^#[0-9a-f]{6}$/' );

/* -------------------------------------------------------------------------
 * Settings storage
 * ---------------------------------------------------------------------- */

/**
 * Default settings. One option row, four keys.
 *
 * @return array
 */
function mavrk_replies_defaults() {
  return array(
    'app_id'          => '',
    'color'           => '',
    'theme'           => 'auto',
    'enable_on_admin' => false,
  );
}

/**
 * Theme choices shown in the select and accepted by the sanitizer.
 *
 * @return array
 */
function mavrk_replies_theme_choices() {
  return array(
    'auto'  => __( 'Auto (follow the visitor\'s device)', 'mavrk-replies' ),
    'light' => __( 'Light', 'mavrk-replies' ),
    'dark'  => __( 'Dark', 'mavrk-replies' ),
  );
}

/**
 * Saved settings merged over the defaults.
 *
 * @return array
 */
function mavrk_replies_get_settings() {
  $saved = get_option( MAVRK_REPLIES_OPTION, null );
  if ( ! is_array( $saved ) || empty( $saved['app_id'] ) ) {
    // Nothing saved under the current name: keep a 1.0.0 install working.
    $legacy = get_option( MAVRK_REPLIES_LEGACY_OPTION, null );
    if ( is_array( $legacy ) && ! empty( $legacy['app_id'] ) ) {
      $saved = $legacy;
    }
  }
  if ( ! is_array( $saved ) ) {
    $saved = array();
  }
  return array_merge( mavrk_replies_defaults(), $saved );
}

/**
 * True when a well-formed App ID is saved — the only condition under which
 * anything is printed on the site.
 *
 * @param array $settings Settings array.
 * @return bool
 */
function mavrk_replies_is_configured( $settings ) {
  return isset( $settings['app_id'] )
    && '' !== $settings['app_id']
    && 1 === preg_match( MAVRK_REPLIES_APP_ID_PATTERN, $settings['app_id'] );
}

/**
 * Register a settings error once. WordPress runs the sanitize callback twice
 * the first time an option is created (update_option falls through to
 * add_option), which would otherwise show every message twice.
 *
 * @param string $code    Error code.
 * @param string $message Message shown to the user.
 */
function mavrk_replies_add_error( $code, $message ) {
  foreach ( get_settings_errors( MAVRK_REPLIES_OPTION ) as $existing ) {
    if ( isset( $existing['code'] ) && $existing['code'] === $code ) {
      return;
    }
  }
  add_settings_error( MAVRK_REPLIES_OPTION, $code, $message, 'error' );
}

/**
 * Sanitize callback for register_setting(). Invalid input never reaches the
 * database: a bad App ID keeps the previous valid one, a bad colour is
 * dropped, an unknown theme falls back to auto.
 *
 * @param mixed $input Raw form input.
 * @return array
 */
function mavrk_replies_sanitize( $input ) {
  $previous = mavrk_replies_get_settings();
  $clean    = mavrk_replies_defaults();
  $input    = is_array( $input ) ? $input : array();

  // App ID.
  $app_id = isset( $input['app_id'] ) ? trim( sanitize_text_field( $input['app_id'] ) ) : '';
  if ( '' !== $app_id && 1 !== preg_match( MAVRK_REPLIES_APP_ID_PATTERN, $app_id ) ) {
    mavrk_replies_add_error(
      'app_id',
      __( 'That does not look like a MAVRK App ID. It looks like app-1a2b3c4d — find yours at mavrk.ai/receptionist.', 'mavrk-replies' )
    );
    $app_id = mavrk_replies_is_configured( $previous ) ? $previous['app_id'] : '';
  }
  $clean['app_id'] = $app_id;

  // Brand colour (optional).
  $color = isset( $input['color'] ) ? strtolower( trim( sanitize_text_field( $input['color'] ) ) ) : '';
  if ( '' !== $color ) {
    if ( '#' !== substr( $color, 0, 1 ) ) {
      $color = '#' . $color;
    }
    if ( 1 !== preg_match( MAVRK_REPLIES_COLOR_PATTERN, $color ) ) {
      mavrk_replies_add_error(
        'color',
        __( 'Brand colour must be a six-digit hex value like #16a34a. It was left blank.', 'mavrk-replies' )
      );
      $color = '';
    }
  }
  $clean['color'] = $color;

  // Theme.
  $theme = isset( $input['theme'] ) ? sanitize_key( $input['theme'] ) : 'auto';
  if ( ! array_key_exists( $theme, mavrk_replies_theme_choices() ) ) {
    $theme = 'auto';
  }
  $clean['theme'] = $theme;

  // Admin pages: off unless the box is ticked.
  $clean['enable_on_admin'] = ! empty( $input['enable_on_admin'] );

  return $clean;
}

/**
 * Create the option on activation so the first save updates rather than
 * inserts (see mavrk_replies_add_error for why that matters).
 */
function mavrk_replies_activate() {
  add_option( MAVRK_REPLIES_OPTION, mavrk_replies_defaults() );
}
register_activation_hook( __FILE__, 'mavrk_replies_activate' );

/* -------------------------------------------------------------------------
 * Front end: the one-line embed
 * ---------------------------------------------------------------------- */

/**
 * The exact tag printed on the page. Built from scratch rather than patched
 * onto WordPress's default tag so the output is the documented embed and
 * nothing more (no id, no type, no version query string).
 *
 * @param array $settings Settings array.
 * @return string
 */
function mavrk_replies_build_tag( $settings ) {
  $attributes  = ' src="' . esc_url( MAVRK_REPLIES_WIDGET_URL ) . '"';
  $attributes .= ' data-mavrk-app="' . esc_attr( $settings['app_id'] ) . '"';
  if ( ! empty( $settings['color'] ) ) {
    $attributes .= ' data-mavrk-color="' . esc_attr( $settings['color'] ) . '"';
  }
  if ( ! empty( $settings['theme'] ) && 'auto' !== $settings['theme'] ) {
    $attributes .= ' data-mavrk-theme="' . esc_attr( $settings['theme'] ) . '"';
  }
  return '<script' . $attributes . ' async></script>' . "\n";
}

/**
 * Enqueue the widget loader in the footer. No version (null) on purpose: the
 * file is served by mavrk.ai with its own cache rules, and a ?ver= query
 * string would break the documented one-line embed.
 */
function mavrk_replies_enqueue() {
  if ( ! mavrk_replies_is_configured( mavrk_replies_get_settings() ) ) {
    return;
  }
  // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hosted file with its own cache rules; see the comment above.
  wp_enqueue_script( MAVRK_REPLIES_SCRIPT_HANDLE, MAVRK_REPLIES_WIDGET_URL, array(), null, true );
}
add_action( 'wp_enqueue_scripts', 'mavrk_replies_enqueue' );

/**
 * Same widget inside wp-admin, only when the owner opted in.
 */
function mavrk_replies_enqueue_admin() {
  $settings = mavrk_replies_get_settings();
  if ( empty( $settings['enable_on_admin'] ) ) {
    return;
  }
  mavrk_replies_enqueue();
}
add_action( 'admin_enqueue_scripts', 'mavrk_replies_enqueue_admin' );

/**
 * Replace WordPress's generated <script> tag for our handle with the exact
 * embed, async and data attributes included. Every other handle passes
 * through untouched.
 *
 * @param string $tag    The generated tag.
 * @param string $handle Script handle.
 * @return string
 */
function mavrk_replies_script_tag( $tag, $handle ) {
  if ( MAVRK_REPLIES_SCRIPT_HANDLE !== $handle ) {
    return $tag;
  }
  $settings = mavrk_replies_get_settings();
  if ( ! mavrk_replies_is_configured( $settings ) ) {
    return '';
  }
  return mavrk_replies_build_tag( $settings );
}
add_filter( 'script_loader_tag', 'mavrk_replies_script_tag', 10, 2 );

/* -------------------------------------------------------------------------
 * Admin: Settings → MAVRK Replies
 * ---------------------------------------------------------------------- */

/**
 * Menu entry under Settings.
 */
function mavrk_replies_admin_menu() {
  add_options_page(
    __( 'MAVRK Replies', 'mavrk-replies' ),
    __( 'MAVRK Replies', 'mavrk-replies' ),
    'manage_options',
    MAVRK_REPLIES_PAGE_SLUG,
    'mavrk_replies_render_settings_page'
  );
}
add_action( 'admin_menu', 'mavrk_replies_admin_menu' );

/**
 * Settings API registration: one setting, one section, four fields.
 */
function mavrk_replies_admin_init() {
  register_setting(
    MAVRK_REPLIES_OPTION_GROUP,
    MAVRK_REPLIES_OPTION,
    array(
      'type'              => 'array',
      'description'       => __( 'MAVRK Replies widget settings.', 'mavrk-replies' ),
      'sanitize_callback' => 'mavrk_replies_sanitize',
      'show_in_rest'      => false,
      'default'           => mavrk_replies_defaults(),
    )
  );

  add_settings_section(
    'mavrk_replies_main',
    __( 'Widget', 'mavrk-replies' ),
    'mavrk_replies_section_intro',
    MAVRK_REPLIES_PAGE_SLUG
  );

  add_settings_field(
    'app_id',
    __( 'App ID (required)', 'mavrk-replies' ),
    'mavrk_replies_field_app_id',
    MAVRK_REPLIES_PAGE_SLUG,
    'mavrk_replies_main',
    array( 'label_for' => 'mavrk_replies_app_id' )
  );
  add_settings_field(
    'color',
    __( 'Brand colour', 'mavrk-replies' ),
    'mavrk_replies_field_color',
    MAVRK_REPLIES_PAGE_SLUG,
    'mavrk_replies_main',
    array( 'label_for' => 'mavrk_replies_color' )
  );
  add_settings_field(
    'theme',
    __( 'Theme', 'mavrk-replies' ),
    'mavrk_replies_field_theme',
    MAVRK_REPLIES_PAGE_SLUG,
    'mavrk_replies_main',
    array( 'label_for' => 'mavrk_replies_theme' )
  );
  add_settings_field(
    'enable_on_admin',
    __( 'Admin pages', 'mavrk-replies' ),
    'mavrk_replies_field_enable_on_admin',
    MAVRK_REPLIES_PAGE_SLUG,
    'mavrk_replies_main',
    array( 'label_for' => 'mavrk_replies_enable_on_admin' )
  );
}
add_action( 'admin_init', 'mavrk_replies_admin_init' );

/**
 * Section intro.
 */
function mavrk_replies_section_intro() {
  echo '<p>' . esc_html__( 'The chat bubble appears bottom-right on every page of your site once an App ID is saved.', 'mavrk-replies' ) . '</p>';
}

/**
 * App ID field.
 */
function mavrk_replies_field_app_id() {
  $settings = mavrk_replies_get_settings();
  ?>
  <input
    type="text"
    id="mavrk_replies_app_id"
    name="<?php echo esc_attr( MAVRK_REPLIES_OPTION ); ?>[app_id]"
    value="<?php echo esc_attr( $settings['app_id'] ); ?>"
    class="regular-text code"
    placeholder="app-1a2b3c4d"
    pattern="app-[A-Za-z0-9]{8}"
    title="<?php echo esc_attr__( 'Looks like app-1a2b3c4d', 'mavrk-replies' ); ?>"
    autocomplete="off"
    spellcheck="false"
  />
  <p class="description">
    <?php
    printf(
      /* translators: %s: link to the MAVRK dashboard */
      esc_html__( 'Find your App ID at %s. It is the data-mavrk-app value in the embed code on your Website widget card.', 'mavrk-replies' ),
      '<a href="' . esc_url( 'https://mavrk.ai/receptionist' ) . '" target="_blank" rel="noopener noreferrer">mavrk.ai/receptionist</a>'
    );
    ?>
  </p>
  <?php
}

/**
 * Brand colour field.
 */
function mavrk_replies_field_color() {
  $settings = mavrk_replies_get_settings();
  ?>
  <input
    type="text"
    id="mavrk_replies_color"
    name="<?php echo esc_attr( MAVRK_REPLIES_OPTION ); ?>[color]"
    value="<?php echo esc_attr( $settings['color'] ); ?>"
    class="regular-text code"
    placeholder="#16a34a"
    pattern="#?[0-9A-Fa-f]{6}"
    title="<?php echo esc_attr__( 'Six-digit hex like #16a34a', 'mavrk-replies' ); ?>"
    autocomplete="off"
    spellcheck="false"
  />
  <p class="description">
    <?php esc_html_e( 'Optional. Six-digit hex, for example #16a34a. It paints the bubble instantly; the colour saved in your MAVRK dashboard then takes over. Leave blank to use the dashboard colour only.', 'mavrk-replies' ); ?>
  </p>
  <?php
}

/**
 * Theme field.
 */
function mavrk_replies_field_theme() {
  $settings = mavrk_replies_get_settings();
  ?>
  <select id="mavrk_replies_theme" name="<?php echo esc_attr( MAVRK_REPLIES_OPTION ); ?>[theme]">
    <?php foreach ( mavrk_replies_theme_choices() as $value => $label ) : ?>
      <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['theme'], $value ); ?>><?php echo esc_html( $label ); ?></option>
    <?php endforeach; ?>
  </select>
  <?php
}

/**
 * Enable-on-admin field.
 */
function mavrk_replies_field_enable_on_admin() {
  $settings = mavrk_replies_get_settings();
  ?>
  <label for="mavrk_replies_enable_on_admin">
    <input
      type="checkbox"
      id="mavrk_replies_enable_on_admin"
      name="<?php echo esc_attr( MAVRK_REPLIES_OPTION ); ?>[enable_on_admin]"
      value="1"
      <?php checked( ! empty( $settings['enable_on_admin'] ) ); ?>
    />
    <?php esc_html_e( 'Also show the chat bubble inside the WordPress dashboard', 'mavrk-replies' ); ?>
  </label>
  <p class="description"><?php esc_html_e( 'Off by default. Handy for trying the chat without leaving wp-admin.', 'mavrk-replies' ); ?></p>
  <?php
}

/**
 * The settings page. Saved/error notices are printed by WordPress itself on
 * pages under the Settings menu, so settings_errors() is not called here
 * (calling it would show every message twice).
 */
function mavrk_replies_render_settings_page() {
  if ( ! current_user_can( 'manage_options' ) ) {
    return;
  }
  $settings = mavrk_replies_get_settings();
  ?>
  <div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <div class="notice notice-info inline">
      <p>
        <?php
        printf(
          /* translators: %s: link to the MAVRK dashboard */
          esc_html__( 'Find your App ID at %s. Sign in, open the Website widget card, and copy the data-mavrk-app value from the embed code.', 'mavrk-replies' ),
          '<a href="' . esc_url( 'https://mavrk.ai/receptionist' ) . '" target="_blank" rel="noopener noreferrer">mavrk.ai/receptionist</a>'
        );
        ?>
      </p>
    </div>

    <?php if ( mavrk_replies_is_configured( $settings ) ) : ?>
      <div class="notice notice-success inline">
        <p>
          <?php
          printf(
            /* translators: %s: the saved App ID */
            esc_html__( 'The widget is on for %s. It only shows when AI chat is switched on in your MAVRK dashboard.', 'mavrk-replies' ),
            '<code>' . esc_html( $settings['app_id'] ) . '</code>'
          );
          ?>
        </p>
      </div>
    <?php else : ?>
      <div class="notice notice-warning inline">
        <p><?php esc_html_e( 'The widget is off until you save an App ID.', 'mavrk-replies' ); ?></p>
      </div>
    <?php endif; ?>

    <?php
    // Pages under the Settings menu get their saved/error notices printed by
    // WordPress before this callback runs, which consumes the transient
    // options.php stored them in. Print them here only if that has not
    // happened, so the messages show exactly once either way.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag set by core's redirect, not a form action.
    if ( ! empty( $_GET['settings-updated'] ) && false !== get_transient( 'settings_errors' ) ) {
      settings_errors();
    }
    ?>

    <form action="options.php" method="post">
      <?php
      settings_fields( MAVRK_REPLIES_OPTION_GROUP );
      do_settings_sections( MAVRK_REPLIES_PAGE_SLUG );
      submit_button( __( 'Save settings', 'mavrk-replies' ) );
      ?>
    </form>

    <?php if ( mavrk_replies_is_configured( $settings ) ) : ?>
      <h2><?php esc_html_e( 'What the plugin adds to your pages', 'mavrk-replies' ); ?></h2>
      <p><?php esc_html_e( 'Exactly this one line, before the closing body tag:', 'mavrk-replies' ); ?></p>
      <p><code><?php echo esc_html( trim( mavrk_replies_build_tag( $settings ) ) ); ?></code></p>
    <?php endif; ?>

    <p class="description">
      <?php
      printf(
        /* translators: 1: link to the plugin page, 2: link to the support email */
        esc_html__( 'No account yet? Create a free one at %1$s. Need help? %2$s.', 'mavrk-replies' ),
        '<a href="' . esc_url( 'https://mavrk.ai/ai-chatbot-for-wordpress' ) . '" target="_blank" rel="noopener noreferrer">mavrk.ai/ai-chatbot-for-wordpress</a>',
        '<a href="' . esc_url( 'https://mavrk.ai/contact' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact MAVRK', 'mavrk-replies' ) . '</a>'
      );
      ?>
    </p>
  </div>
  <?php
}

/**
 * "Settings" link on the plugin's row in the Plugins list.
 *
 * @param array $links Existing action links.
 * @return array
 */
function mavrk_replies_action_links( $links ) {
  $url = admin_url( 'options-general.php?page=' . MAVRK_REPLIES_PAGE_SLUG );
  array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'mavrk-replies' ) . '</a>' );
  return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mavrk_replies_action_links' );
