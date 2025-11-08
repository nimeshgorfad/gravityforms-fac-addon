<?php
/*
Plugin Name: Gravity Forms FAC Gateway
Plugin URI:
Description: Extends Gravity Forms to process payments with FAC payment gateway
Version: 1.0.0
Author: T Eneyew
Author URI:
Text Domain: gf-fac
*/

define( 'GF_FAC_VERSION', '1.0.0' );
define( 'GF_FAC_PLUGIN_DIR', dirname( __FILE__ ) );
define( 'GF_FAC_PLUGIN_URL', plugins_url( plugin_basename( GF_FAC_PLUGIN_DIR ) ) );
define( 'GF_FAC_PLUGIN_PATH', plugin_basename( __FILE__ ) );

class GF_FAC_Bootstrap {

    public static function load() {

        if ( ! method_exists( 'GFForms', 'include_payment_addon_framework' ) ) {
            return;
        }


        require_once( 'class-gf-fac.php' );

        GFAddOn::register( 'GF_FAC' );
    }

}
add_action( 'gform_loaded', array( 'GF_FAC_Bootstrap', 'load' ), 5 );

function gf_fac() {
    return GF_FAC::get_instance();
}
