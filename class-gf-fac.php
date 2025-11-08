<?php

GFForms::include_payment_addon_framework();

class GF_FAC extends GFPaymentAddOn
{

    protected $_version = GF_FAC_VERSION;
    protected $_min_gravityforms_version = '2.3.0';
    protected $_slug = 'fac-gateway';
    protected $_path = GF_FAC_PLUGIN_PATH;
    protected $_full_path = __FILE__;
    protected $_title = 'FAC Add-On';
    protected $_short_title = 'FAC';
    protected $_requires_credit_card = true;
	
	// Payment Gateway Related Variables
	protected $_merchId = '88803938';
	protected $_acquirerId = '464748';
	protected $_api_url = "https://ecm.firstatlanticcommerce.com/PGServiceXML";
	protected $_merchPwd = "Fe3eygHB";
	protected $_currency = "044";

    private static $_instance = null;

    public static function get_instance()
    {
        if (self::$_instance == null) {
            self::$_instance = new GF_FAC();
        }
        return self::$_instance;
    }

    //----- SETTINGS PAGES ----------//
    public function plugin_settings_fields() {
        $description = wpautop(esc_html__('FAC is a payment gateway for merchants. Use Gravity Forms to collect payment information and automatically integrate to your FAC account.', 'gf-fac'));
       
        return array(
            array(
                'title'       => esc_html__('FAC Account Information', 'gf-fac'),
                'description' => $description,
                'fields'      => array(
                    array(
                        'name'          => 'mode',
                        'label'         => esc_html__('Mode', 'gf-fac'),
                        'type'          => 'radio',
                        'default_value' => 'test',
                        'choices'       => array(
                            array(
                                'label' => esc_html__('Production', 'gf-fac'),
                                'value' => 'production',
                            ),
                            array(
                                'label' => esc_html__('Test', 'gf-fac'),
                                'value' => 'test',
                            ),
                        ),
                        'horizontal'    => true,
                    ),
                    array(
                        'name'              => 'loginId',
                        'label'             => esc_html__('Gateway Username', 'gf-plugn-pay'),
                        'description'       => '<small>' . esc_html__('Enter your Gateway Username with the gateway.', 'gf-plugn-pay') . '</small>',
                        'type'              => 'text',
                        'required'            => true,
                        'class'             => 'medium',
                        'feedback_callback' => array($this, 'is_setting_valid'),
                    ),
                    array(
                        'name'              => 'transactionKey',
                        'label'             => esc_html__('Password (Optional)', 'gf-plugn-pay'),
                        'description'       => '<small>' . esc_html__('Enter your account password. Required only if it does not work without one.', 'gf-plugn-pay') . '</small>',
                        'type'              => 'text',
                        'input_type'        => 'password',
                        'required'            => false,
                        'class'             => 'medium',
                    ),
                ),
            ),
        );
    }
	
	public function is_payment_gateway( $entry_id ) {

		if ( $this->is_payment_gateway ) {
			return true;
		}

		$gateway = gform_get_meta( $entry_id, 'payment_gateway' );

		return in_array( $gateway, array( 'FAC Gateway', $this->_slug ) );
	}
	
	public function get_payment_postdata( $feed, $submission_data, $form, $entry ) {

		$feed_name = rgar( $feed['meta'], 'feedName' );
		$ordNum = $this->genOrderNumber();
		$amount = $this->amountFormatted( $submission_data['payment_amount'] );
		$this->log_debug( __METHOD__ . "(): Initializing new FAC object based on feed #{$feed['id']} - {$feed_name}." );
		
		$CardExpiryMonth = str_pad( $submission_data['card_expiration_date'][0], 2, '0', STR_PAD_LEFT );
		$CardExpiryYear = $submission_data['card_expiration_date'][1];
		if ( strlen( $CardExpiryYear ) == 4 ) {
			$CardExpiryYear = $CardExpiryYear[2] . $CardExpiryYear[3];
		}
		
		$postdata["MerchantResponseURL"]= site_url()."/facmoduletest/response.php";

		$postdata["CardDetails"]=array(
			"CardNumber" => $submission_data['card_number'],
			"CardExpiryDate" => $CardExpiryMonth . $CardExpiryYear,
			"CardCVV2" => $submission_data['card_security_code'],
			"IssueNumber" => "",
			"StartDate" => "",
		);
		
		$postdata["TransactionDetails"]=array(
			"AcquirerId" => $this->_acquirerId,
			"MerchantId" => $this->_merchId,
			"OrderNumber" => $ordNum,
			"TransactionCode" => "4096",
			"Amount" => $amount,
			"Currency" => $this->_currency,
			"CurrencyExponent" => "2",
			"SignatureMethod" => "SHA1",
			"Signature" => $this->GenerateSignature( $ordNum, $amount ),
			"CustomData" => "",
			"CustomerReference"=>""
		);
		$postdata["BillingDetails"]=array(
			"BillToAddress" => rgar( $submission_data, 'address' ) . ' ' . rgar( $submission_data, 'address2' ),
			/*"BillToAddress2"=>"",*/
			"BillToZipPostCode" => rgar( $submission_data, 'zip' ),
			"BillToFirstName" => rgar( $submission_data, 'firstName' ) ? rgar( $submission_data, 'firstName' ) : rgar( $names, 'first_name' ),
			"BillToLastName" => rgar( $submission_data, 'lastName' ) ? rgar( $submission_data, 'lastName' ) : rgar( $names, 'last_name' ),
			"BillToCity"=> rgar( $submission_data, 'city' ),
			"BillToState" => rgar( $submission_data, 'state' ),
			"BillToEmail" => rgar( $submission_data, 'email' ),
		);
		$postdata["ShippingDetails"]=array(
			"ShipToAddress" => rgar( $submission_data, 'address' ) . ' ' . rgar( $submission_data, 'address2' ),
			"ShipToZipPostCode" => rgar( $submission_data, 'zip' ),
			"ShipToFirstName" => rgar( $submission_data, 'firstName' ) ? rgar( $submission_data, 'firstName' ) : rgar( $names, 'first_name' ),
			"ShipToLastName" => rgar( $submission_data, 'lastName' ) ? rgar( $submission_data, 'lastName' ) : rgar( $names, 'last_name' ),
			"ShipToCity"=> rgar( $submission_data, 'city' ),
			"ShipToState" => rgar( $submission_data, 'state' ),
			"ShipToEmail" => rgar( $submission_data, 'email' ),
		);
		return $postdata;
	}
	
	public function amountFormatted( $amount ){
		return str_pad('' . ( $amount * 100 ), 12, "0", STR_PAD_LEFT );
	}
	
	public function GenerateSignature( $merchPwd, $merchId, $ordNum, $amount, $currency ){
		global $acquirerId;
		$amount=amountFormatted( $amount );
		$stringtohash = $merchPwd . $merchId . $acquirerId . $ordNum . $amount . $currency;
		$hash = sha1( $stringtohash, true );
		$signature = base64_encode( $hash );
		return $signature;
	}
	
	public function genOrderNumber(){
		return 'Ord' . (string)round( microtime( 1 ) * 1000 );
	}
	
	public function toXMLData( $postdata ) {
		$xmldata = '<?xml version="1.0" encoding="utf-8"?>
			<Authorize3DSRequest xmlns:i="http://www.w3.org/2001/XMLSchema-instance" xmlns="http://schemas.firstatlanticcommerce.com/gateway/data">';

		foreach( $postdata as $postdata_key => $postdata_item ) {
			$xmldata .= '<' . $postdata_key . '>';
			if ( is_array( $postdata_item ) ) {
				foreach( $postdata_item as $item_key => $item_value ) {
					if ( ! empty( $item_value ) ) {
						$xmldata .= '<' . $item_key . '>' . $item_value . '</' . $item_key . '>';
					}
				}
			} elseif ( ! empty( $postdata_item ) ) {
				$xmldata .= $postdata_item;
			}
			$xmldata .= '</' . $postdata_key . '>';
		}
		$xmldata .= '</Authorize3DSRequest>';
		return $xmldata;
	}
	
	public function stringStartsWith( $haystack, $needle, $case = true ) {
		if ( $case ) {
			return strpos( $haystack, $needle, 0 ) === 0;
		}
		return stripos( $haystack, $needle, 0 ) === 0;
	}
	
	public function stringContains( $haystack, $needle, $case = true ) {
		if ( $case ) {
			return strpos( $haystack, $needle, 0 ) === 0;
		}
		return stripos( $haystack, $needle, 0 ) === 0;
	}
	
	public function fac_curl_response( $response ) {
		$headers = array();
		$response_parts = explode( "\r\n\r\n", $response );
		$partscount = count( $response_parts );
		$header_text = "";
		$body_text = "";
		if ( isset( $response_parts[ $partscount-2 ] ) ) {
			$header_text = $response_parts[ $partscount-2 ];
		}

		if ( isset( $response_parts[ $partscount-1 ] ) ) {
			$body_text = $response_parts[ $partscount-1 ];
		}
		$output["body"] = $body_text;

		foreach ( explode( "\r\n", $header_text ) as $i => $line ) {
			if ( $i === 0 ) {
				$headers['http_code'] = $line;
			} else {
				list ( $key, $value ) = explode( ': ', $line );
				$headers[ $key ] = $value;
			}
		}
		$output["headers"] = $headers;
		return $output;
	}
	
	public function fac_read_xml( $body ) {
		$results = "";
		if ( ! empty( $body ) ) {
			$xml = simplexml_load_string( $body, "SimpleXMLElement", LIBXML_NOCDATA );
			$json = json_encode( $xml );
			$results = json_decode( $json, TRUE );
		}
		return $results;
	}
	
	public function is_valued( $key, $value, $default = "" ) {
		if ( isset( $value[ $key ] ) ) {
			return $value[ $key ];
		} else {
			return $default;
		}
	}
	
	public function getFACHtmlForm( $postdata ){

		$results["success"] = false;
		$results["http_code"] = 0;
		$results["message"] = "";
		$results["form_html"] = "";

		try {
			$this->log_debug( 'Converting $postdata to XML using toXMLData()' );
			$xmldata = $this->toXMLData( $postdata );
			file_put_contents( "facxml.xml", $xmldata );

			$ch = curl_init();
			curl_setopt( $ch, CURLOPT_HTTPHEADER, array(
				"Content-Type: text/xml"
			) );
			curl_setopt( $ch, CURLOPT_URL, $this->_api_url."/Authorize3DS" );
			curl_setopt( $ch, CURLOPT_RETURNTRANSFER, TRUE );
			curl_setopt( $ch, CURLOPT_CUSTOMREQUEST, 'POST' );
			curl_setopt( $ch, CURLOPT_HEADER, 1 );
			curl_setopt( $ch, CURLOPT_VERBOSE, 1 );
			curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, 0 );
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, 0 );
			curl_setopt( $ch, CURLOPT_POST, TRUE );
			curl_setopt( $ch, CURLOPT_POSTFIELDS, $xmldata );

			$response = curl_exec( $ch );
			$response_error = curl_error( $ch );
			$response_info = curl_getinfo( $ch );
			curl_close( $ch );
			$fac_response = $this->fac_curl_response( $response );
			$headers = $this->is_valued( "headers", $fac_response );
			$body= $this->is_valued( "body", $fac_response );
			$body = $this->fac_read_xml( $body );

			$results["http_code"] = $this->is_valued( "http_code", $headers );

			$ResponseCode = $this->is_valued( "ResponseCode", $body );
			$ResponseCodeDescription = $this->is_valued( "ResponseCodeDescription", $body );
			$HTMLFormData = $this->is_valued( "HTMLFormData", $body );

			$htmloutput = "";

			if ( $results["http_code"] == "HTTP/1.1 200 OK" ) {
				$results["message"] = $ResponseCodeDescription;
				$results["form_html"] = $HTMLFormData;
				$results["success"] = true;
				$results["TransactionID"] = $postdata["TransactionDetails"]["OrderNumber"];
			} else {
				$results["message"] = $results["http_code"];
			}
		}
		catch ( Exception $ex ) {
			$results["message"] = $ex->getMessage();
		}
		return $results;
	}
	
	public function is_valid_plugin_settings() {
		$settings = $this->get_plugin_settings();
		return $this->is_setting_valid( rgar( $settings, 'loginId' ) );
	}
	
	public function is_setting_valid( $value ) {
		return !empty( $value );
 	}
	
	public function can_create_feed() {
		return $this->is_valid_plugin_settings();
	}
	
	public function feed_settings_fields() {
		$default_settings = parent::feed_settings_fields();

		//remove default options before adding custom
		$default_settings = $this->remove_field( 'transactionType', $default_settings );
		// $default_settings = $this->remove_field( 'options', $default_settings );
		// 
		$transaction_type = array(
			array(
				'name'     => 'transactionType',
				'label'    => esc_html__( 'Transaction Type', 'gravityforms' ),
				'type'     => 'select',
				'onchange' => "jQuery(this).parents('form').submit();",
				'choices'  => array(
					array(
						'label' => esc_html__( 'Select a transaction type', 'gravityforms' ),
						'value' => ''
					),
					array(
						'label' => esc_html__( 'Products and Services', 'gravityforms' ),
						'value' => 'product'
					),
				),
				'tooltip'  => '<h6>' . esc_html__( 'Transaction Type', 'gravityforms' ) . '</h6>' . esc_html__( 'Select a transaction type.', 'gravityforms' )
			),
		);
		$default_settings = $this->add_field_after( 'feedName', $transaction_type, $default_settings );

		$customer_receipt = array(
			'name'		=> 'customerReceipt',
			'label' 	=> esc_html__( 'Customer Receipt', 'gf-plugn-pay' ),
			'type'		=> 'checkbox',
			'choices' 	=> array(
				array(
					'label' => esc_html__( 'Send customer receipt', 'gf-plugn-pay' ),
					'name'  => 'customerReceipt',
				),
			),
			'tooltip'	=> '<h6>' . esc_html__( 'Customer Receipt', 'gf-plugn-pay' ) . '</h6>' . esc_html__( 'If enabled, the customer will be sent an email receipt from Plug\'n Pay. Not recommended unless you are not sending an email receipt generated from Gravity Forms.' , 'gf-plugn-pay' ),
		);
		$default_settings = $this->add_field_after( 'billingInformation', $customer_receipt, $default_settings );

		$override_settings = array(
			array(
				'name'     => 'apiSettingsEnabled',
				'label'    => esc_html__( 'API Settings', 'gf-plugn-pay' ),
				'type'     => 'checkbox',
				'tooltip'  => '<h6>' . esc_html__( 'API Settings', 'gf-plugn-pay' ) . '</h6>' . esc_html__( 'Override the settings provided on the Plug\'n Pay Settings page and use these instead for this feed.', 'gf-plugn-pay' ),
				'onchange' => "if(jQuery(this).prop('checked')){
									jQuery('#gaddon-setting-row-overrideMode').show();
									jQuery('#gaddon-setting-row-overrideLogin').show();
									jQuery('#gaddon-setting-row-overrideKey').show();
								} else {
									jQuery('#gaddon-setting-row-overrideMode').hide();
									jQuery('#gaddon-setting-row-overrideLogin').hide();
									jQuery('#gaddon-setting-row-overrideKey').hide();
									jQuery('#overrideLogin').val('');
									jQuery('#overrideKey').val('');
									jQuery('i').removeClass('icon-check fa-check gf_valid');
								}",
				'choices'  => array(
					array(
						'label' => 'Override Default Settings',
						'name'  => 'apiSettingsEnabled',
					),
				)
			),
			array(
				'name'          => 'overrideMode',
				'label'         => esc_html__( 'Mode', 'gf-plugn-pay' ),
				'type'          => 'radio',
				'default_value' => 'test',
				'hidden'        => ! $this->get_setting( 'apiSettingsEnabled' ),
				'tooltip'       => '<h6>' . esc_html__( 'Mode', 'gf-plugn-pay' ) . '</h6>' . esc_html__( 'Select either Production or Test mode to override the chosen mode on the Plug\'n Pay Settings page.', 'gf-plugn-pay' ),
				'choices'       => array(
					array(
						'label' => esc_html__( 'Production', 'gf-plugn-pay' ),
						'value' => 'production',
					),
					array(
						'label' => esc_html__( 'Test', 'gf-plugn-pay' ),
						'value' => 'test',
					),
				),
				'horizontal'    => true,
			),
			array(
				'name'              => 'overrideLogin',
				'label'             => esc_html__( 'Gateway Username', 'gf-plugn-pay' ),
				'type'              => 'text',
				'class'             => 'medium',
				'hidden'            => ! $this->get_setting( 'apiSettingsEnabled' ),
				'tooltip'           => '<h6>' . esc_html__( 'Gateway Username', 'gf-plugn-pay' ) . '</h6>' . esc_html__( 'Enter a new value to override the Gateway Username on the Plug\'n Pay Settings page.', 'gf-plugn-pay' ),
				'feedback_callback' => array( $this, 'is_valid_override_settings' ),
			),
			array(
				'name'              => 'overrideKey',
				'label'             => esc_html__( 'Password (Optional)', 'gf-plugn-pay' ),
				'type'              => 'text',
				'input_type'        => 'password',
				'class'             => 'medium',
				'hidden'            => ! $this->get_setting( 'apiSettingsEnabled' ),
				'tooltip'           => '<h6>' . esc_html__( 'Password (Optional)', 'gf-plugn-pay' ) . '</h6>' . esc_html__( 'Enter a new value to override the Password on the Plug\'n Pay Settings page.', 'gf-plugn-pay' ),
			),
		);
		$default_settings = $this->add_field_after( 'conditionalLogic', $override_settings, $default_settings );

		return $default_settings;
	}
	
	/**
	 * Append the phone field to the default billing_info_fields added by the framework.
	 *
	 * @return array
	 */
	public function billing_info_fields() {

		$fields = parent::billing_info_fields();

		array_unshift( $fields, array(
			'name' => 'lastName',
			'label' => esc_html__( 'Last Name', 'gf-plugn-pay' ),
			'required' => false
		) );
		array_unshift( $fields, array(
			'name' => 'firstName',
			'label' => esc_html__( 'First Name', 'gf-plugn-pay' ),
			'required' => false
		) );

		return $fields;
	}
	
	//------ PROCESSING SINGLE PAYMENT ------//
	public function authorize( $feed, $submission_data, $form, $entry ) {
		
		$postdata = $this->get_payment_postdata( $feed, $submission_data, $form, $entry );

		$this->log_debug( __METHOD__ . "(): FAC Gateway Capturing transaction of " . GFCommon::to_money( $submission_data['payment_amount'], GFCommon::get_currency() ) );
		$response = $this->getFACHtmlForm( $postdata );

		if ( $response['success'] === true ) {

			$this->log_debug( __METHOD__ . "(): " . sprintf( __( 'FAC Gateway payment done. (Transaction ID: %s)', 'gf-plugn-pay' ), $response['TransactionID'] ) );

			$captured_payment = array(
				'is_success'     => false,
				'error_message'  => '',
				'transaction_id' => $response['TransactionID'],
				'amount'         => $submission_data['payment_amount'],
			);
			$result = array(
				'is_authorized'    => true,
				'transaction_id'   => $response['TransactionID'],
				// 'captured_payment' => $captured_payment,
				'api_response'     => $response,
				'credit_card_page' => 236,
			);
		
		} else {
			$this->log_error( __METHOD__ . '(): FAC Gateway Payment could not be processed. Response => ' . print_r( $response, true ) );

			$result = array(
				'is_success'     => false,
				'transaction_id' => $response['TransactionID'],
				'error_message'  => $response['message'],
			);
		}

		return $result;

	}
	
	/**
	 * Add supported notification events.
	 *
	 * @param array $form The form currently being processed.
	 *
	 * @return array
	 */
	public function supported_notification_events( $form ) {
		if ( ! $this->has_feed( $form['id'] ) ) {
			return false;
		}
		return array(
			'complete_payment' => esc_html__( 'Payment Completed', 'gf-plugn-pay' ),
			'fail_payment'     => esc_html__( 'Payment Failed', 'gf-plugn-pay' ),
		);
	}
}

add_action('gform_post_submission', 'set_post_content', 10, 2);
function set_post_content($entry, $form)
{
    $entry['source_url'] = 'test.php';
    return $entry;
}
?>