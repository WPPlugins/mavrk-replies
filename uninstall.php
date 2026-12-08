<?php
/**
 * Runs when the plugin is deleted from the Plugins screen. Removes the
 * settings the plugin stores; nothing else is written to the database.
 *
 * @package mavrk-replies
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
  exit;
}

// The current option, and the one version 1.0.0 (MAVRK Front Desk) used.
$mavrk_replies_options = array( 'mavrk_replies_settings', 'mavrk_front_desk_settings' );

foreach ( $mavrk_replies_options as $mavrk_replies_option ) {
  delete_option( $mavrk_replies_option );
}

// Multisite: the options live per site, so clear them on every site too.
if ( is_multisite() ) {
  $mavrk_replies_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
  foreach ( $mavrk_replies_site_ids as $mavrk_replies_site_id ) {
    switch_to_blog( $mavrk_replies_site_id );
    foreach ( $mavrk_replies_options as $mavrk_replies_option ) {
      delete_option( $mavrk_replies_option );
    }
    restore_current_blog();
  }
}
