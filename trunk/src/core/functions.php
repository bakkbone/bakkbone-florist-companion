<?php
/**
 * @author BAKKBONE Australia
 * @package BKF_Functions
 * @license GNU General Public License (GPL) 3.0
**/

defined("__BKF_EXEC__") or die("Ah, sweet silence.");

function bkf_calc_cost($cost){
	if($cost == '') {
		$cost = 0;
	} elseif(!is_float($cost)) {
        if(str_contains($cost, '[')){
            $cost = 999999;
        } else {
            include_once WC()->plugin_path() . '/includes/libraries/class-wc-eval-math.php';
            $sum = preg_replace( '/\s+/', '', $cost );
            $sum = str_replace( wc_get_price_decimal_separator(), '.', $sum );
            $cost = WC_Eval_Math::evaluate($sum);
        }
    }
    $taxrates = bkf_shipping_tax_rates();
    if(!empty($taxrates)){
        foreach($taxrates as $rate){
            $rateval = $rate['rate'];
            $ratepc = $rateval / 100;
            $ratecalc = $ratepc + 1;
            $cost = $cost * $ratecalc;
        }
    }
    return $cost;
}

function bkf_shipping_tax_rates(){
    $tax = new WC_Tax();
    $rates = $tax->get_rates();
    $result = [];
    foreach($rates as $rate){
        if($rate['shipping'] == "yes"){
            $result[] = $rate;
        }
    }
    return $result;
}

function bkf_get_shipping_methods(){
	$allzones = WC_Data_Store::load('shipping-zone');
	$rawzones = $allzones->get_zones();
	$zones = [];
	$zones[] = new WC_Shipping_Zone( 0 );
	foreach($rawzones as $rawzone){
		$zones[] = new WC_Shipping_Zone( $rawzone );
	}

	$sm = [];
	foreach($zones as $zone){
		$items = $zone->get_shipping_methods();
		foreach($items as $item){
			$sm[] = $item;
		}

	}

	return $sm;
}

function bkf_get_shipping_zones(){
	$allzones = WC_Data_Store::load('shipping-zone');
	$rawzones = $allzones->get_zones();
	$zones = [];
	$zones[] = new WC_Shipping_Zone( 0 );
	foreach($rawzones as $rawzone){
		$zones[] = new WC_Shipping_Zone( $rawzone );
	}

	$zones_result = [];

	foreach($zones as $zone){
		$array = [];
		$methods = $zone->get_shipping_methods();
		foreach($methods as $method){
			$method_type = $method->id;
			$method_is_enabled = $method->is_enabled();
			$method_instance_id = $method->get_instance_id();
			$method_rate_id = $method->get_rate_id();
			$title = $method->get_method_title();
			$instance = $method->instance_settings;
			$usertitle = $instance['title'];
			$taxable = array_key_exists('tax_status', $instance) ? $instance['tax_status'] : 'none';
			$cost = array_key_exists('cost', $instance) ? bkf_calc_cost($instance['cost']) : '0';
			$methodsuburbs = $method_type == 'floristpress' ? explode("\r\n", $instance['method_suburbs']) : [];

			$array[] = array(
				'method'		=> $method,
				'type'			=> $method_type,
				'enabled'		=> $method_is_enabled,
				'instanceid'	=> $method_instance_id,
				'settings'		=> $instance,
				'rateid'		=> $method_rate_id,
				'usertitle'		=> $usertitle,
				'tax_status'	=> $taxable,
				'cost'			=> $cost,
				'title'			=> $title,
				'method_suburbs'=> $methodsuburbs
			);

		}
		$zones_result[] = [
			'name'		=>	$zone->get_zone_name(),
			'id'		=>	$zone->get_id(),
			'locations'	=>	$zone->get_zone_locations(),
			'location'	=>	$zone->get_formatted_location(),
			'methods'	=>	$array
		];
	}

	return $zones_result;
}

function bkf_get_shipping_methods_array(){
	$allzones = WC_Data_Store::load('shipping-zone');
	$rawzones = $allzones->get_zones();
	$zones = [];
	$zones[] = new WC_Shipping_Zone( 0 );
	foreach($rawzones as $rawzone){
		$zones[] = new WC_Shipping_Zone( $rawzone );
	}

	$sm = [];
	foreach($zones as $zone){
		$items = $zone->get_shipping_methods();
		foreach($items as $item){
			$sm[] = array(
				'zone'		=>	array(
					'name'		=>	$zone->get_zone_name(),
					'id'		=>	$zone->get_id(),
					'locations'	=>	$zone->get_zone_locations(),
					'location'	=>	$zone->get_formatted_location()
				),
				'type'		=>  $item->id,
				'method'	=>	$item,
				'methodid'	=>	$item->get_instance_id(),
				'suburbs'	=>	$item->id == 'floristpress' ? $item->instance_settings['method_suburbs'] : '',
			);
		}

	}

	return $sm;
}

function bkf_get_shipping_rates(){
	$methods = bkf_get_shipping_methods_array();

	$sr = [];

	foreach($methods as $thismethod){
		$method = $thismethod['method'];
		$zone = $thismethod['zone'];
		$method_is_enabled = $method->is_enabled();
		$method_instance_id = $method->get_instance_id();
		$method_rate_id = $method->get_rate_id();
		$title = $method->get_method_title();
		$instance = $method->instance_settings;
		$usertitle = $instance['title'];
		$taxable = array_key_exists('tax_status',$instance) ? $instance['tax_status'] : 'none';
		$cost = array_key_exists('cost',$instance) ? $instance['cost'] : '0';
		$ratetype = $thismethod['type'];
		$methodsuburbs = $ratetype == 'floristpress' ? explode("\r\n", $instance['method_suburbs']) : [];
		
	    include_once WC()->plugin_path() . '/includes/libraries/class-wc-eval-math.php';
        $sum = preg_replace( '/\s+/', '', $cost );
        $sum = str_replace( wc_get_price_decimal_separator(), '.', $sum );
        $cost = WC_Eval_Math::evaluate($sum);
        
		if($ratetype == 'local_pickup'){
			$pickup = true;
		} else {
			$pickup = false;
		}

		$sr[] = array(
			'enabled'		=> $method_is_enabled,
			'instanceid'	=> $method_instance_id,
			'rateid'		=> $method_rate_id,
			'usertitle'		=> $usertitle,
			'tax_status'	=> $taxable,
			'cost'			=> $cost,
			'title'			=> $title,
			'zone'			=> $zone['name'],
			'zoneid'        => $zone['id'],
			'zonelocations'	=> $zone['locations'],
			'zonelocation'	=> $zone['location'],
			'pickup'		=> $pickup,
			'type'			=> $ratetype,
			'method_suburbs'=> $methodsuburbs
		);
	}
	return $sr;
}

function bkf_get_shipping_rates_by_zone($zone_id){
	$methods = bkf_get_shipping_methods_array();

	$sr = [];

	foreach($methods as $thismethod){
		$method = $thismethod['method'];
		$zone = $thismethod['zone'];
		$method_is_enabled = $method->is_enabled();
		$method_instance_id = $method->get_instance_id();
		$method_rate_id = $method->get_rate_id();
		$title = $method->get_method_title();
		$instance = $method->instance_settings;
		$usertitle = $instance['title'];
		$taxable = array_key_exists('tax_status',$instance) ? $instance['tax_status'] : 'none';
		$cost = array_key_exists('cost',$instance) ? $instance['cost'] : '0';
		$ratetype = $thismethod['type'];
		$methodsuburbs = explode("\r\n", $thismethod['suburbs']);
		
	    include_once WC()->plugin_path() . '/includes/libraries/class-wc-eval-math.php';
        $sum = preg_replace( '/\s+/', '', $cost );
        $sum = str_replace( wc_get_price_decimal_separator(), '.', $sum );
        $cost = WC_Eval_Math::evaluate($sum);
        
		if($ratetype == 'local_pickup'){
			$pickup = true;
		} else {
			$pickup = false;
		}

		if($zone['id'] == $zone_id){
    		$sr[] = array(
    			'enabled'		=> $method_is_enabled,
    			'instanceid'	=> $method_instance_id,
    			'rateid'		=> $method_rate_id,
    			'usertitle'		=> $usertitle,
    			'tax_status'	=> $taxable,
    			'cost'			=> $cost,
    			'title'			=> $title,
    			'zone'			=> $zone['name'],
    			'zoneid'        => $zone['id'],
    			'zonelocations'	=> $zone['locations'],
    			'zonelocation'	=> $zone['location'],
    			'pickup'		=> $pickup,
    			'type'			=> $ratetype,
    			'method_suburbs'=> $methodsuburbs
    		);
		}
	}
	return $sr;
}

function bkf_get_shipping_rates_associative(){
	$methods = bkf_get_shipping_methods_array();

	$sr = [];

	foreach($methods as $thismethod){
		$method = $thismethod['method'];
		$zone = $thismethod['zone'];
		$method_is_enabled = $method->is_enabled();
		$method_instance_id = $method->get_instance_id();
		$method_rate_id = $method->get_rate_id();
		$title = $method->get_method_title();
		$instance = $method->instance_settings;
		$usertitle = $instance['title'];
		$taxable = array_key_exists('tax_status',$instance) ? $instance['tax_status'] : 'none';
		$cost = array_key_exists('cost',$instance) ? $instance['cost'] : '0';
		
	    include_once WC()->plugin_path() . '/includes/libraries/class-wc-eval-math.php';
        $sum = preg_replace( '/\s+/', '', $cost );
        $sum = str_replace( wc_get_price_decimal_separator(), '.', $sum );
        $cost = WC_Eval_Math::evaluate($sum);
        
		if($ratetype == 'local_pickup'){
			$pickup = true;
		} else {
			$pickup = false;
		}

		$sr[$method_rate_id] = array(
			'enabled'		=> $method_is_enabled,
			'instanceid'	=> $method_instance_id,
			'rateid'		=> $method_rate_id,
			'usertitle'		=> $usertitle,
			'tax_status'	=> $taxable,
			'cost'			=> $cost,
			'title'			=> $title,
			'zone'			=> $zone['name'],
			'zoneid'        => $zone['id'],
			'zonelocations'	=> $zone['locations'],
			'zonelocation'	=> $zone['location'],
			'pickup'		=> $pickup,
			'type'			=> $ratetype,
			'method_suburbs'=> $methodsuburbs
		);
	}
	return $sr;
}

function bkf_get_shipping_rates_for_location($suburbraw, $postcode, $state, $country){
	$allrates = bkf_get_shipping_rates();
	$rates = [];
	
	$suburb = stripslashes($suburbraw);
	
	foreach($allrates as $rate){

		$pass = '';
		$countrypass = '';
		$countryarray = [];
		$passarray = [];
		$pcfail = [];

		if ($rate['type'] == 'floristpress') {
			$suburbs = $rate['method_suburbs'];
			foreach($suburbs as &$value){
				$value = strtoupper($value);
			}
			if(!in_array(strtoupper($suburb), $suburbs)) {
				unset($rate);
			} elseif(!empty($rate['zonelocations'])){
				$postcodes = wp_list_filter($rate['zonelocations'],array('type'=>'postcode'));
				$haspostcodes = !empty($postcodes) ? true : false;

				if($haspostcodes){
					foreach($rate['zonelocations'] as $location){
						if($location->type == 'postcode'){
							if(preg_match('/[\d\w]{1,10}...[\d\w]{1,10}/',$location->code)){
								$rangelimits = explode('...',$location->code);
								if($postcode < $rangelimits[0] || $postcode > $rangelimits[1]){
									$pcfail[] = 'fail';
								} else {
									$pcfail[] = 'pass';
								}
							} else {
								if($postcode !== $location->code){
									$pcfail[] = 'fail';
								} else {
									$pcfail[] = 'pass';
								}
							}
						} elseif($location->type == 'state'){
							$locationarray = explode(':',$location->code);
							$locationcountry = $locationarray[0];
							$locationstate = $locationarray[1];

							if($locationstate === $state && $locationcountry === $country){
								$passarray[] = 'true';
							} else {
								$passarray[] = 'false';
							}
						} elseif($location->type == 'country') {
							if($location->code !== $country){
								$countryarray[] = 'false';
							} else {
								$countryarray[] = 'true';
							}
						}
					}
				} else {
					foreach($rate['zonelocations'] as $location){
						if($location->type == 'state'){
							$locationarray = explode(':',$location->code);
							$locationcountry = $locationarray[0];
							$locationstate = $locationarray[1];

							if($locationstate === $state && $locationcountry === $country){
								$passarray[] = 'true';
							} else {
								$passarray[] = 'false';
							}
						} elseif($location->type == 'country') {
							if($location->code !== $country){
								$countryarray[] = 'false';
							} else {
								$countryarray[] = 'true';
							}
						}
					}
				}

				if(empty($pcfail)){
					$pcfailed = '';
				} elseif(in_array('pass',$pcfail)){
					$pcfailed = '';
				} else {
					$pcfailed = 'fail';
				}

				if(empty($passarray)){
					$pass = 'true';
				} elseif((in_array('true',$passarray))){
					$pass = 'true';
				} else {
					$pass = 'false';
				}

				if(empty($countryarray)){
					$countrypass = 'true';
				} elseif((in_array('true',$countryarray))){
					$countrypass = 'true';
				} else {
					$countrypass = 'false';
				}

				if($pcfailed == '' && $pass == 'true' && $countrypass == 'true'){
					$rates[] = $rate;
				}
			}
		} elseif(!empty($rate['zonelocations'])){
				$postcodes = wp_list_filter($rate['zonelocations'],array('type'=>'postcode'));
				$haspostcodes = !empty($postcodes) ? true : false;

				if($haspostcodes){
					foreach($rate['zonelocations'] as $location){
						if($location->type == 'postcode'){
							if(preg_match('/[\d\w]{1,10}...[\d\w]{1,10}/',$location->code)){
								$rangelimits = explode('...',$location->code);
								if($postcode < $rangelimits[0] || $postcode > $rangelimits[1]){
									$pcfail[] = 'fail';
								} else {
									$pcfail[] = 'pass';
								}
							} else {
								if($postcode !== $location->code){
									$pcfail[] = 'fail';
								} else {
									$pcfail[] = 'pass';
								}
							}
						} elseif($location->type == 'state'){
							$locationarray = explode(':',$location->code);
							$locationcountry = $locationarray[0];
							$locationstate = $locationarray[1];

							if($locationstate === $state && $locationcountry === $country){
								$passarray[] = 'true';
							} else {
								$passarray[] = 'false';
							}
						} elseif($location->type == 'country') {
							if($location->code !== $country){
								$countryarray[] = 'false';
							} else {
								$countryarray[] = 'true';
							}
						}
					}
				} else {
					foreach($rate['zonelocations'] as $location){
						if($location->type == 'state'){
							$locationarray = explode(':',$location->code);
							$locationcountry = $locationarray[0];
							$locationstate = $locationarray[1];

							if($locationstate === $state && $locationcountry === $country){
								$passarray[] = 'true';
							} else {
								$passarray[] = 'false';
							}
						} elseif($location->type == 'country') {
							if($location->code !== $country){
								$countryarray[] = 'false';
							} else {
								$countryarray[] = 'true';
							}
						}
					}
				}
				if(empty($pcfail)){
					$pcfailed = '';
				} elseif(in_array('pass',$pcfail)){
					$pcfailed = '';
				} else {
					$pcfailed = 'fail';
				}

				if(empty($passarray)){
					$pass = 'true';
				} elseif((in_array('true',$passarray))){
					$pass = 'true';
				} else {
					$pass = 'false';
				}

				if(empty($countryarray)){
					$countrypass = 'true';
				} elseif((in_array('true',$countryarray))){
					$countrypass = 'true';
				} else {
					$countrypass = 'false';
				}

				if($pcfailed == '' && $pass == 'true' && $countrypass == 'true'){
					$rates[] = $rate;
				}
		} elseif(empty($rates)) {
			$rates[] = $rate;
		}
	}

	return $rates;
}

function bkf_get_bkf_methods(){
	$zones = bkf_get_shipping_zones();
	$bkfmethods = [];
	foreach ($zones as $zone) {
		$zonemethods = [];
		$methods = $zone['methods'];
		foreach ($methods as $key => $method) {
			if ($method['type'] == 'floristpress') {
				$zonemethods[] = $method;
			}
		}
		$bkfmethods = array_merge($bkfmethods, $zonemethods);
	}
	return $bkfmethods;
}

function bkf_get_suburbs(){
	$methods = bkf_get_bkf_methods();
	$suburbs = [];

	foreach ($methods as $method) {
		$area = $method['method_suburbs'];
		foreach ($area as $suburb) {
			if (isset($suburbs[$suburb])) {
				$suburbs[$suburb][] = $method;
			} else {
				$suburbs[$suburb] = [];
				$suburbs[$suburb][] = $method;
			}
		}
	}
	return $suburbs;
}

function bkf_currency_symbol( $echo = false ){
	if($echo){
		echo html_entity_decode(get_woocommerce_currency_symbol(get_woocommerce_currency()));
	} else {
		return html_entity_decode(get_woocommerce_currency_symbol(get_woocommerce_currency()));
	}
}

function bkf_get_rss_feed($feed_url) {
	$content = file_get_contents($feed_url);
	$x = new SimpleXmlElement($content);

	$items = [];
	foreach($x->channel->item as $entry) {
		$items[] = $entry;
	}
	return $items;
}

function bkf_full_count(){
	$statuslist = wc_get_order_statuses();
	$total = 0;
	foreach($statuslist as $key => $value){
		$count = wc_orders_count($key);
		$total += $count;
	}
	return $total;
}

function bkf_all_count(){
	$allstatus = [
		"wc-processing",
		"wc-made",
		"wc-collect",
		"wc-out",
		"wc-scheduled",
		"wc-new",
		"wc-accept",
		"wc-invoiced",
		"wc-phone-draft"
	];
	$total = 0;
	foreach($allstatus as $key){
		$count = wc_orders_count($key);
		$total += $count;
	}
	return $total;
}

function bkf_cart_has_physical(){
	$has_physical = false;
	
	$cart = WC()->cart !== null ? WC()->cart->get_cart() : [];
	
	foreach ( $cart as $cart_item ) {
		if ( ! $cart_item['data']->is_virtual() ) {
			$has_physical = true;
			break;
		}
	}

	return $has_physical;
}

function bkf_order_has_physical($orderid){
	$order = new WC_Order($orderid);
	return $order->needs_shipping_address();
}

function bkf_shop_has_pickup(){
	$sm = bkf_get_shipping_rates();
	$pu = [];
	foreach($sm as $smethod){
		if($smethod['enabled'] && $smethod['pickup']){
			$pu[] = $smethod;
		}
	}
	if(!empty($pu)){
		return true;
	} else {
		return false;
	}
}

function bkf_get_timeslots(){
	$ts = [];
	global $wpdb;
	$timeslots = $wpdb->get_results(
		"
			SELECT id, method, day, start, end, fee
			FROM {$wpdb->prefix}bkf_dd_timeslots
		"
	);
	foreach($timeslots as $timeslot){
		$ts[] = array(
			'id'		=>	$timeslot->id,
			'method'	=>	$timeslot->method,
			'day'		=>	$timeslot->day,
			'start'		=>	$timeslot->start,
			'end'		=>	$timeslot->end,
			'fee'		=>	$timeslot->fee
		);
	}
	uasort($ts, function($a,$b){ return strcmp($a['start'],$b['start']);} );
	return $ts;
}

function bkf_get_timeslots_associative(){
	$ts = [];
	global $wpdb;
	$timeslots = $wpdb->get_results(
		"
			SELECT id, method, day, start, end, fee
			FROM {$wpdb->prefix}bkf_dd_timeslots
		"
	);
	foreach($timeslots as $timeslot){
		$ts['ts'.$timeslot->id] = array(
			'id'		=>	$timeslot->id,
			'method'	=>	$timeslot->method,
			'day'		=>	$timeslot->day,
			'start'		=>	$timeslot->start,
			'end'		=>	$timeslot->end,
			'fee'		=>	$timeslot->fee
		);
	}
	uasort($ts, function($a,$b){ return strcmp($a['start'],$b['start']);} );
	return $ts;
}

function bkf_get_timeslots_for_order($method, $day){
	$ts = bkf_get_timeslots();

	$timeslots = [];
	foreach($ts as $tslot){
		if($tslot['day'] == strtolower($day) && $tslot['method'] == $method){
			$timeslots[] = $tslot;
		}
	}

	return $timeslots;
}

function bkf_get_timeslot_string($id){
	$result = bkf_get_timeslots_associative()['ts'.$id];

	$string = date("g:i a", strtotime($result['start'])).' - '.date("g:i a", strtotime($result['end']));

	return $string;
}

function bkf_get_catblocks(){
	global $wpdb;
	$cb = [];
	$catblocks = $wpdb->get_results(
		"
			SELECT id, category, date
			FROM {$wpdb->prefix}bkf_dd_catblocks
		"
	);
	foreach($catblocks as $catblock){
		$cb[] = array(
			'id'		=>	$catblock->id,
			'category'	=>	$catblock->category,
			'date'		=>	$catblock->date
		);
	}

	return $cb;
}

function bkf_get_blocks_all(){
	global $wpdb;
	$b = [];
	$blocks = $wpdb->get_results(
		"
			SELECT unix, type, date
			FROM {$wpdb->prefix}bkf_dd_blocks
		"
	);
	foreach($blocks as $block){
		$b[$block->unix] = array(
			'unix'	=>	$block->unix,
			'type'  =>	$block->type,
			'date'	=>	$block->date
		);
	}
	return $b;
}

function bkf_get_blocks_closed(){
	global $wpdb;
	$b = [];
	$blocks = $wpdb->get_results(
		"
			SELECT unix, type, date
			FROM {$wpdb->prefix}bkf_dd_blocks
		"
	);
	foreach($blocks as $block){
	    if($block->type == 'closed') {
    		$b[$block->unix] = array(
    			'unix'	=>	$block->unix,
    			'type'  =>	$block->type,
    			'date'	=>	$block->date
    		);
	    }
	}
	return $b;
}

function bkf_get_blocks_full(){
	global $wpdb;
	$b = [];
	$blocks = $wpdb->get_results(
		"
			SELECT unix, type, date
			FROM {$wpdb->prefix}bkf_dd_blocks
		"
	);
	foreach($blocks as $block){
	    if($block->type == 'full') {
    		$b[$block->unix] = array(
    			'unix'	=>	$block->unix,
    			'type'  =>	$block->type,
    			'date'	=>	$block->date
    		);
	    }
	}
	return $b;
}

function bkf_get_method_specific_leadtimes(){
	global $wpdb;
	$co = [];
	$cutoffs = $wpdb->get_results(
		"
			SELECT id, method, day, cutoff, leadtime
			FROM {$wpdb->prefix}bkf_dd_sameday_methods
		"
	);
	foreach($cutoffs as $cutoff){
		$co[$cutoff->method.'-'.$cutoff->day] = array(
			'id'		=>	$cutoff->id,
			'method'	=>	$cutoff->method,
			'day'		=>	$cutoff->day,
			'cutoff'	=>	$cutoff->cutoff,
			'leadtime'	=>	$cutoff->leadtime
		);
	}

	return $co;
}

function bkf_get_customers(){
	$userquery = get_users(['fields'=>'all']);
	$users = [];
	foreach($userquery as $thisuser){
		$user = new WC_Customer($thisuser->ID);
		$company = '';
		$company = $user->get_billing_company();
		$business = $company !== '' ? true : false;
		$users[] = array(
			'id'		=> $thisuser->ID,
			'name'		=> $user->get_billing_first_name() . ' ' . $user->get_billing_last_name(),
			'company'	=> $company,
			'email'		=> $user->get_billing_email(),
			'phone'		=> $user->get_billing_phone(),
			'business'	=> $business
		);
	}

	return $users;
}

function bkf_get_all_products(){
	$pq = array(
		'numberposts'	=> '999999',
		'post_type'		=> 'product',
		'orderby'		=> 'title',
		'post_status'	=> 'any'
	);
	$productquery = get_posts($pq);
	$products = [];
	foreach($productquery as $item){
		$thisitem = wc_get_product($item->ID);
		$products[] = array(
			'id'	=> $item->ID,
			'name'	=> $thisitem->get_formatted_name(),
			'cat'	=> strip_tags(wc_get_product_category_list($item->ID)),
			'has_child'=>$thisitem->has_child(),
			'price'	=> $thisitem->get_price_html(),
			'value'	=> $thisitem->get_price(),
			'virtual'=> $thisitem->is_virtual()
		);
		if($thisitem->has_child()){
			$variations = $thisitem->get_available_variations();
			$variations_id = wp_list_pluck( $variations, 'variation_id' );
			foreach($variations_id as $child){
				$thischild = new WC_Product_Variation($child);
				$variation = wc_get_product($child);
				$products[] = array(
					'id'	=> $child,
					'name'	=> $variation->get_formatted_name(),
					'cat'	=> strip_tags(wc_get_product_category_list($thischild->get_parent_id())),
					'has_child'=>$variation->has_child(),
					'price'	=> $variation->get_price_html(),
					'value'	=> $variation->get_price(),
					'virtual'=> $thisitem->is_virtual()
				);
			}
		}
	}

	return $products;
}

function bkf_check_weekday_fee($day){
	$fees = get_option('bkf_wf_setting');
	$checkday = strtolower($day);
	if(array_key_exists($day,$fees)){
		if($fees[$day] !== ''){
			$fee = $fees[$day];
		} else {
			$fee = '0.00';
		}
	} else {
		$fee = '0.00';
	}

	return $fee;
}

function bkf_check_dd_fee($date){
	date_default_timezone_set(wp_timezone_string());
	$checkdate = strtotime($date);
	$fees = get_option('bkf_dd_ds_fees');
	if(array_key_exists($checkdate, $fees)){
		$fee = $fees[$checkdate];
	} else {
		$fee = [];
	}

	return $fee;
}

function bkf_get_monday(){
	if(wp_date('w') == 1){
		$date = wp_date('Y-m-d');
	} else {
		$date = date("Y-m-d", strtotime('previous monday'));
	}
	return $date;
}

function bkf_check_dd_availability($then, $cart){
	$totalresult = [];

	$tz = new DateTimeZone(wp_timezone_string());
	
	$categories = [];
	foreach($cart as $k => $v){
		$cat = wc_get_product_cat_ids($v['product_id']);
		foreach($cat as $c){
			$categories[] = $c;
		}
	}
	$weekday = strtolower($then->format('l'));
	$date = $then->format('j');
	$month = $then->format('n');
	$year = $then->format('Y');
	$open = get_option('bkf_dd_setting')[$weekday];

	if (!$open) {
		$result = ['pass' => false, 'outcome' => [false, 'closed', __('Closed', 'bakkbone-florist-companion')]];
	} else {
		$result = ['pass' => true, 'outcome' => [true]];

		$timenow = new DateTimeImmutable('now', $tz);

		$leadtime = get_option('bkf_sd_setting')[$weekday];
		$leaddays = isset(get_option('bkf_sd_setting')[$weekday.'lead']) ? get_option('bkf_sd_setting')[$weekday.'lead'] : '0';

		$cutoff = new DateTimeImmutable($date.'.'.$month.'.'.$year.' -'.$leaddays.' days '.$leadtime, $tz);

		if ($result['pass'] && $timenow >= $cutoff) {
			$result = ['pass' => false, 'outcome' => [false, 'sdc', __('Order Cutoff Passed for this day', 'bakkbone-florist-companion')]];
		}

		if ($result['pass'] && isset(get_option('bkf_dm_setting')[$weekday]) && !empty(get_option('bkf_dm_setting')[$weekday])) {
			$result['mr'] = get_option('bkf_dm_setting')[$weekday];
		}

		$closed = bkf_get_blocks_closed();
		if ($result['pass']) {
			foreach ($closed as $key => $data) {
			    $value = $data['date'];
				$closedtime = new DateTimeImmutable($value, $tz);
				if ($result && $closedtime == $then) {
					$result = ['pass' => false, 'outcome' => [false, 'closed', __('Closed', 'bakkbone-florist-companion')]];
				}
			}
		}

		$full = bkf_get_blocks_full();
		if ($result['pass']) {
			foreach ($full as $key => $data) {
			    $value = $data['date'];
				$fulltime = new DateTimeImmutable($value, $tz);
				if ($result && $fulltime == $then) {
					$result = ['pass' => false, 'outcome' => [false, 'booked', __('Fully Booked', 'bakkbone-florist-companion')]];
				}
			}
		}

		$catblocks = bkf_get_catblocks();
		if ($result['pass']) {
			foreach ($catblocks as $block) {
				$blocktime = new DateTimeImmutable($block['date'], $tz);
				if ($blocktime == $then && in_array($block['category'], $categories)) {
					$result = ['pass' => false, 'outcome' => [false, 'unavailable', __('Some items in your order are unavailable on this date', 'bakkbone-florist-companion')]];
				}
			}
		}

		$msl = bkf_get_method_specific_leadtimes();
		if ($result['pass']) {
			$thismsl = [];
			foreach ($msl as $lead) {
				if (strtolower($lead['day']) == $weekday) {
					$mslcutoff = new DateTimeImmutable($date.'.'.$month.'.'.$year.' -'.$lead['leadtime'].' days '.$lead['cutoff'], $tz);
					$passed = $timenow >= $mslcutoff ? true : false;
					$thismsl[] = [$lead['method'], $passed, $mslcutoff->format(DATE_RSS)];
				}
			}
			if (!empty($thismsl)){
				$result['msl'] = $thismsl;
			}
		}
	
	}
	return $result;
}

function bkf_get_checkout_datepicker_dates($cart){
	$length = get_option('bkf_ddi_setting')['ddi'] * 7;
	$tz = new DateTimeZone(wp_timezone_string());
	$singleday = new DateInterval('P1D');
	$today = new DateTimeImmutable('today', $tz);
	$dates = new DatePeriod($today, $singleday, $length);
	$yesterday = $today->sub($singleday);
    
	$results = [];
	
	$yesterday_date = $yesterday->format('j');
	$yesterday_month = $yesterday->format('n');
	$yesterday_year = $yesterday->format('Y');
	$results[$yesterday_date.'.'.$yesterday_month.'.'.$yesterday_year] = ['pass' => false, 'outcome' => [false]];
	
	foreach ($dates as $then) {
		$date = $then->format('j');
		$month = $then->format('n');
		$year = $then->format('Y');
	
		$results[$date.'.'.$month.'.'.$year] = bkf_check_dd_availability($then, $cart);
	}
	
	return $results;
}

function bkf_wc_admin_link($tab = 'bkf', $section = '', $echo = false) {
	$url = admin_url(
		add_query_arg(
			array(
				'page'    => 'wc-settings',
				'tab'     => $tab,
				'section' => $section,
			),
			'admin.php'
		)
	);
	if ($echo) {
		echo $url;
	} else {
		return $url;
	}
}

function bkf_get_shipping_classes(){
	$termsquery = get_terms(['taxonomy' => 'product_shipping_class', 'hide_empty' => false]);
	$terms = [];
	
	foreach ($termsquery as $term) {
		$nonfloral = get_option('bkf_shipping_class_'.$term->term_id.'_nonfloral', false);
		$terms[] = [
			'term_id'			=> $term->term_id,
			'name'				=> $term->name,
			'slug'				=> $term->slug,
			'term_group'		=> $term->term_group,
			'term_taxonomy_id'	=> $term->term_taxonomy_id,
			'taxonomy'			=> $term->taxonomy,
			'description'		=> $term->description,
			'parent'			=> $term->parent,
			'count'				=> $term->count,
			'filter'			=> $term->filter,
			'nonfloral'			=> $nonfloral,
			'object'			=> $term
		];
	}
	
	return $terms;
}

function bkf_not_nonfloral(){
	$result = false;
	if (bkf_cart_has_physical()) {
		$nonfloralitems = [];
		$floralitems = [];
		foreach (WC()->cart->get_cart() as $item) {
			$class = $item['data']->get_shipping_class_id();
			// Class 0 has no settings row, so it is always floral.
			$setting = $class ? get_option('bkf_shipping_class_'.$class.'_nonfloral', false) : false;
			if ($setting) {
				$nonfloralitems[] = $item;
			} else {
				$floralitems[] = $item;
			}
		}
		if (!empty($floralitems)) {
			$result = true;
		}
	} else {
		$result = true;
	}
	if (bkf_debug()) {
		$resultstring = $result ? 'true' : 'false';
		bkf_debug_log(__FUNCTION__.'(): '.$resultstring, 'debug');
	}
	return $result;
}

function bkf_fire_floristpress_methods(){
	if (get_option('bkf_nonfloral_exclude_shipping', false)) {
		return bkf_not_nonfloral();
	} else {
		return true;
	}
}

function bkf_run_migrations(){
	$version = get_option('bkf_migration_version', '0');
	if (version_compare($version, '7.8.9', '>=')) {
		return;
	}
	
	if (version_compare($version, '7.8.6', '<')) {
		bkf_migrate_786();
	}
	
	if (version_compare($version, '7.8.7', '<')) {
		bkf_migrate_787();
	}
	
	bkf_migrate_789();
	
	update_option('bkf_migration_version', '7.8.9');
}
add_action('plugins_loaded', 'bkf_run_migrations');

function bkf_migrate_787(){
	// Earlier versions granted these roles Petals order caps, and add_cap persists, so they must be removed explicitly.
	$petals_caps = ['edit_petals_order', 'read_petals_order', 'delete_petals_order', 'edit_petals_orders', 'edit_others_petals_orders', 'delete_petals_orders', 'publish_petals_orders', 'read_private_petals_orders', 'create_petals_orders'];
	foreach (['editor', 'author', 'contributor'] as $role_name) {
		$role = get_role($role_name);
		if ($role) {
			foreach ($petals_caps as $cap) {
				$role->remove_cap($cap);
			}
		}
	}
}

function bkf_migrate_789(){
	// Earlier versions left every emailed invoice and worksheet in a public uploads folder.
	$pdfdir = trailingslashit(wp_upload_dir(null, false)['basedir']).'bkfpdf';
	if (is_dir($pdfdir)) {
		foreach (glob($pdfdir.'/*.pdf') ?: [] as $file) {
			wp_delete_file($file);
		}
		$remaining = scandir($pdfdir);
		if (is_array($remaining) && count($remaining) <= 2) {
			rmdir($pdfdir);
		}
	}
}

function bkf_migrate_786(){
	// No admin UI can set class 0, so any stored value was not set by an administrator.
	delete_option('bkf_shipping_class_0_nonfloral');
	
	// Earlier versions stored the string 'false', which is truthy.
	$exclude = get_option('bkf_nonfloral_exclude_shipping');
	if (false !== $exclude) {
		update_option('bkf_nonfloral_exclude_shipping', in_array($exclude, [true, 1, '1', 'true'], true));
	}
	
	$csvdir = trailingslashit(wp_upload_dir(null, false)['basedir']).'bkfcsv';
	if (is_dir($csvdir)) {
		foreach (glob($csvdir.'/*.csv') ?: [] as $file) {
			wp_delete_file($file);
		}
		$remaining = scandir($csvdir);
		if (is_array($remaining) && count($remaining) <= 2) {
			rmdir($csvdir);
		}
	}
}

function bkf_ajax($action, $args = [], $echo = false){
    
    $result = admin_url('admin-ajax.php?action='.$action);
    if (!empty($args)) {
        foreach ($args as $arg => $value) {
            $result .= '&'.$arg.'='.$value;
        } 
    }
    
    if ($echo) {
        echo $result;
    } else {
        return $result;
    }
    
}

function bkf_dd_block($unix, $date, $type = 'full'){
    global $wpdb;
	$unix = (int) $unix;
	$result = $wpdb->insert( $wpdb->prefix.'bkf_dd_blocks',
		array(
			'unix'	=>	$unix,
			'type'  =>  $type,
			'date'  =>  $date
		)
	);
	if($result !== false) {
	    if(bkf_debug()){
	       bkf_debug_log('bkf_dd_block() SUCCESS, input - Unix: '.$unix.', Date: '.$date.', Type: '.$type, 'info');
	    }
    	do_action('bkf_date_blocked', $unix, $date, $type);
	} else {
	    if(bkf_debug()){
	        bkf_debug_log('bkf_dd_block() FAIL, input - Unix: '.$unix.', Date: '.$date.', Type: '.$type, 'warning');
	    }
	}
}

function bkf_dd_block_bulk($input, $type = 'full'){
	foreach($input as $unix => $date){
		$unix = (int) $unix;
	    global $wpdb;
		$result = $wpdb->insert( $wpdb->prefix.'bkf_dd_blocks',
  			array(
  				'unix'	=>	$unix,
  				'type'  =>  $type,
  				'date'  =>  $date
  			)
		);
		if($result !== false){
			if(bkf_debug()){
				bkf_debug_log('bkf_dd_block_bulk() SUCCESS, input - Unix: '.$unix.', Date: '.$date.', Type: '.$type, 'info');
			}
			do_action('bkf_date_blocked', $unix, $date, $type);
		} else {
			bkf_debug_log('bkf_dd_block_bulk() FAIL, input - Unix: '.$unix.', Date: '.$date.', Type: '.$type, 'warning');
		}
		
	}
}

function bkf_dd_unblock($unix){
	$unix = (int) $unix;
    $date = date('l, j F Y', $unix);
	global $wpdb;
	$result = $wpdb->delete( $wpdb->prefix.'bkf_dd_blocks', ['unix' => $unix], '%d' );
	if($result !== false){
	    if(bkf_debug()){
	       bkf_debug_log('bkf_dd_unblock() SUCCESS, input - Unix: '.$unix);
	       do_action('bkf_date_unblocked', $unix, $date);
	} else {
	    if(bkf_debug()){
	        bkf_debug_log('bkf_dd_unblock() FAIL, input - Unix: '.$unix);
	    }
	}
	}
	
}
