<?php
/*
  Plugin Name: Import Product Inventory from Momentis
  Plugin URI: http://www.bluesharksolution.com/
  Description: Fetch inventory data from Momentis.
  Version: 1.0
  Author: Uttam Thakor
  Author URI: http://www.bluesharksolution.com/
  License: GPLv2+
  Text Domain: importinventory
*/
require __DIR__ . '/lib/vendor/autoload.php';
use Automattic\WooCommerce\Client;
use Automattic\WooCommerce\HttpClient\HttpClientException;

class WP_Import_Inventory{

  	/*
	* Constructor fucntion. 
	* Add plugin menu links in WordPress admin panel menu.
	* Include Stylesheet
	* Register activation and deactivation hooks to perform actions on plugin activation and deactivation.
	*/
	
	var $paginationLimit = 30;
	
	// Added by developer 1
	var $imageDirURL = 'https://storagealphi.blob.core.windows.net/sfcalphilive/images/';
	// Added by developer 1
	
    function __construct() {
        add_action( 'admin_menu', array( $this, 'wpsh_add_menu' ));
		add_action( 'admin_enqueue_scripts', array( $this, 'wpsh_assets') );
				
		
		//Define Cron
		add_action( 'wp', array( $this, 'wpsh_cron_activator') );
		add_action( 'importinventorycron', array( $this, 'wpsh_import_inventory_cron_function') );		
		add_action( 'importwarehousecron', array( $this, 'wpsh_import_warehouse_cron_function') );
		add_action( 'importcatalogcron', array( $this, 'wpsh_import_catalog_cron_function') );
		add_action( 'importcatalogstylecron', array( $this, 'wpsh_import_catalogstyle_cron_function') );
		add_action( 'importcatalogstyleavailablecron', array( $this, 'wpsh_import_catalogstyle_available_cron_function') );
		add_action( 'init',array( $this, 'register_iminv_session') );
		
		
		//
		
        register_activation_hook( __FILE__, array( $this, 'wpsh_install' ) );
        register_deactivation_hook( __FILE__, array( $this, 'wpsh_uninstall' ) );
		
		//unschedule event upon plugin deactivation
		register_deactivation_hook( __FILE__, array( $this, 'wpsh_cron_deactivator' ) );
    }
	
	function register_iminv_session(){
		if( !session_id() )
			session_start();	
			
		add_filter('cron_schedules',array( $this, 'alphi_custom_cron_schedule'));				
	}
	
	function alphi_custom_cron_schedule( $schedules ) {
		$schedules['every_fifteen_minutes'] = array(
			'interval' => 900, // Every fifteen minutes
			'display'  => __( 'Every fifteen minutes' ),
		);
		
		$schedules['every_half_hours'] = array(
			'interval' => 1800, // Every half hour
			'display'  => __( 'Every half hour' ),
		);
		
		$schedules['every_one_hours'] = array(
			'interval' => 3600, // Every 1 hour
			'display'  => __( 'Every 1 hour' ),
		);
		
		$schedules['every_two_hours'] = array(
			'interval' => 7200, // Every 2 hours
			'display'  => __( 'Every 2 hours' ),
		);
		
		$schedules['every_three_hours'] = array(
			'interval' => 10800, // Every 3 hours
			'display'  => __( 'Every 3 hours' ),
		);
		
		$schedules['every_four_hours'] = array(
			'interval' => 14400, // Every 3 hours
			'display'  => __( 'Every 4 hours' ),
		);
		
		$schedules['every_five_hours'] = array(
			'interval' => 18000, // Every 3 hours
			'display'  => __( 'Every 5 hours' ),
		);
		
		$schedules['every_six_hours'] = array(
			'interval' => 21600, // Every 6 hours
			'display'  => __( 'Every 6 hours' ),
		);
		return $schedules;
	}		

	/**
	* Create a scheduled event
	*/	
	function wpsh_cron_activator(){
		if( !wp_next_scheduled( 'importinventorycron' ) ) {  
		   //wp_schedule_event( time()+30, 'twicedaily', 'importinventorycron' );  		  
	     	//wp_schedule_event( time(), 'every_half_hours', 'importinventorycron' );
			wp_schedule_event( time(), 'every_half_hours', 'importinventorycron' );
		}
		if( !wp_next_scheduled( 'importwarehousecron' ) ) {  
		   wp_schedule_event( time(), 'twicedaily', 'importwarehousecron' );  		  
		}
		if( !wp_next_scheduled( 'importcatalogcron' ) ) {  
		   wp_schedule_event( time(), 'twicedaily', 'importcatalogcron' );  		   	  
		}
		if( !wp_next_scheduled( 'importcatalogstylecron' ) ) {  
		   wp_schedule_event( time(), 'every_four_hours', 'importcatalogstylecron' );  
		}				
		if( !wp_next_scheduled( 'importcatalogstyleavailablecron' ) ) {  
		   //wp_schedule_event( time(), 'every_two_hours', 'importcatalogstyleavailablecron' );
		   wp_schedule_event( time(), 'every_half_hours', 'importcatalogstyleavailablecron' );
		}	
	}
		
	/**
	* Unschedule event upon plugin deactivation
	*/	
	function wpsh_cron_deactivator(){
		// find out when the last event was scheduled
		$timestamp = wp_next_scheduled ('importinventorycron');
		// unschedule previous event if any
		wp_unschedule_event ($timestamp, 'importinventorycron');
		
		$timestamp = wp_next_scheduled ('importwarehousecron');
		wp_unschedule_event ($timestamp, 'importwarehousecron');
		
		$timestamp = wp_next_scheduled ('importcatalogcron');
		wp_unschedule_event ($timestamp, 'importcatalogcron');
		
		$timestamp = wp_next_scheduled ('importcatalogstylecron');
		wp_unschedule_event ($timestamp, 'importcatalogstylecron');
		
		$timestamp = wp_next_scheduled ('importcatalogstyleavailablecron');
		wp_unschedule_event ($timestamp, 'importcatalogstyleavailablecron');
	}
	
	
	/*
	 * Actions perform at loading of admin menu
	 * Add Menu and submenus of the plugin.
	 */
    function wpsh_add_menu() {
        add_menu_page( 'Momentis', 'Momentis', 'manage_options', 'importinventory-importdata', array(
                          __CLASS__,
                         'wpsh_page_file_path'
                        ), plugins_url('images/logo.png', __FILE__),'7');		 		
		 
		 add_submenu_page( 'importinventory-importdata', 'Momentis :: ' . ' Import Log', 'Import Log', 'manage_options', 'importinventory-importdata', array(
                              __CLASS__,
                             'wpsh_page_file_path'
                        ));
						
		 add_submenu_page( 'importinventory-importdata', 'Momentis :: ' . ' Warehouses', 'Warehouses', 'manage_options', 'importinventory-warehouses', array(
                              __CLASS__,
                             'wpsh_page_file_path'
                        ));
		add_submenu_page( 'importinventory-importdata', 'Momentis :: ' . ' Catalogs', 'Catalogs', 'manage_options', 'importinventory-catalogs', array(
                              __CLASS__,
                             'wpsh_page_file_path'
                        ));
		
		add_submenu_page( 'importinventory-importdata', 'Momentis :: ' . ' Catalog Styles', 'Catalog Styles', 'manage_options', 'importinventory-catalogstyles', array(
                              __CLASS__,
                             'wpsh_page_file_path'
                        ));
		
        add_submenu_page( 'importinventory-importdata', 'Momentis :: ' . ' Configuration', 'Configuration', 'manage_options', 'importinventory-configuration', array(
                              __CLASS__,
                             'wpsh_page_file_path'
                        ));	
    }

    /*
     * Actions perform on loading of menu pages
     */
    function wpsh_page_file_path() {
		$screen = get_current_screen();
        if ( strpos( $screen->base, 'importinventory-configuration' ) !== false ) {
            include( dirname(__FILE__) . '/includes/importinventory-configuration.php' );
        }else if(strpos( $screen->base, 'importinventory-importdata' ) !== false) {
            include( dirname(__FILE__) . '/includes/importinventory-importdata.php' );
        }else if(strpos( $screen->base, 'importinventory-warehouses' ) !== false) {
            include( dirname(__FILE__) . '/includes/importinventory-warehouses.php' );
        }else if(strpos( $screen->base, 'importinventory-catalogstyles' ) !== false) {
            include( dirname(__FILE__) . '/includes/importinventory-catalogstyles.php' );
        }else if(strpos( $screen->base, 'importinventory-catalogs' ) !== false) {
            include( dirname(__FILE__) . '/includes/importinventory-catalogs.php' );
        }
    }

    /*
     * Actions perform on activation of plugin
     */
    function wpsh_install() {
			global $wpdb;
			
			// Creating Import log Database Table
			$sql = "CREATE TABLE IF NOT EXISTS `" . $wpdb->prefix."importinventory_cron_import_log` (
			  `log_id` int(11) NOT NULL AUTO_INCREMENT,			  
			  `last_import_datetime` datetime NOT NULL,
			  `records_added` int(10) DEFAULT NULL,
			  `records_updated` int(10) DEFAULT NULL,
			  `import_status` enum('Success','Fail') DEFAULT NULL,
			  `import_type` varchar(255) DEFAULT NULL,		 
			  PRIMARY KEY (`log_id`)
			) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;";
			
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			dbDelta($sql);	
			
			// Creating Warehouse Database Table
			$sql = "CREATE TABLE IF NOT EXISTS `" . $wpdb->prefix."importinventory_warehouses` (
			  `warehouseId` int(11) NOT NULL AUTO_INCREMENT,
			  `warehouseName` varchar(255) NOT NULL,
			  `warehouseNo` varchar(10) NOT NULL,
			  `warehouseGroupNo` varchar(10) NOT NULL,
			  `addedOn` datetime NOT NULL,
			  `updatedOn` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,		
			  `isImported` INT(1) NOT NULL DEFAULT '0',	 
			  PRIMARY KEY (`warehouseId`)
			) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;";
			dbDelta($sql);	
			
			// Creating Catalog Database Table
			$sql = "CREATE TABLE IF NOT EXISTS `" . $wpdb->prefix."importinventory_catalogs` (
			  `catalogId` int(11) NOT NULL AUTO_INCREMENT,
			  `catalogCode` varchar(100) NOT NULL,
			  `catalogDescription` varchar(255) NOT NULL,
			  `catalogStatusCode` varchar(10) NOT NULL,
			  `addedOn` datetime NOT NULL,
			  `updatedOn` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,		
			  `isImported` INT(1) NOT NULL DEFAULT '0',	 
			  PRIMARY KEY (`catalogId`)
			) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;";
			dbDelta($sql);	
			
			// Creating Catalog Style Database Table
			$sql = "CREATE TABLE IF NOT EXISTS `" . $wpdb->prefix."importinventory_catalogstyles` (
			  `catalogStyleId` int(11) NOT NULL AUTO_INCREMENT,
			  `catalogId` int(11) DEFAULT NULL,
			  `style1Id` varchar(100) DEFAULT NULL,
			  `style2Id` varchar(100) DEFAULT NULL,
			  `styleId` varchar(100) DEFAULT NULL,
			  `sizeCount` varchar(50) DEFAULT NULL,
			  `sizeCode` varchar(50) DEFAULT NULL,
			  `addedOn` datetime NOT NULL,
			  `updatedOn` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,		
			  `isImported` INT(1) NOT NULL DEFAULT '0',
			  PRIMARY KEY (`catalogStyleId`)
			) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;";
			dbDelta($sql);	
			
			
						
			update_option( 'import_cron_status', "Enable" );
			update_option( 'next_import_datetime', date("Y-m-d") );
    }

    /*
     * Actions perform on de-activation of plugin
     */
    function wpsh_uninstall() { 
		/*delete_option( 'import_schedule_number' );
		delete_option( 'import_schedule_type' );
		delete_option( 'import_cron_status' );
		delete_option( 'next_import_datetime' );
		delete_option('CustomerUserEmailAddress ');	
		delete_option('Password');	
		delete_option('ApplicationCode');
		delete_option('MasterDivisionNo');	
		delete_option('MomentisAPIUrl');	*/
    }
	
	/**
	 * Save Configuration values
	 */
	public function wpa_save_data( $data ) {	
	
		$import_cron_status = $data['import_cron_status'];
		$CustomerUserEmailAddress = $data['CustomerUserEmailAddress'];
		$Password = $data['Password'];
		$ApplicationCode = $data['ApplicationCode'];
		$MasterDivisionNo = $data['MasterDivisionNo'];
		$MomentisAPIUrl = $data['MomentisAPIUrl'];       
		$CustomerKey = $data['CustomerKey'];       
		$CustomerSecret = $data['CustomerSecret'];       
   
		update_option( 'import_cron_status', $import_cron_status );      
		update_option( 'CustomerUserEmailAddress', $CustomerUserEmailAddress );
		update_option( 'Password', $Password );
		update_option( 'ApplicationCode', $ApplicationCode );
		update_option( 'MasterDivisionNo', $MasterDivisionNo );
		update_option( 'MomentisAPIUrl', $MomentisAPIUrl );
		update_option( 'CustomerKey', $CustomerKey );
		update_option( 'CustomerSecret', $CustomerSecret );
		
        return true;
    }
	
		
	/**
	 * Styling: loading stylesheets nand Javascript files required.
	 */
	public function wpsh_assets( $page ) {	
		wp_enqueue_style('wp-importinventory-style', plugins_url('css/importinventory.css', __FILE__));
		
		// Load JS file
		wp_enqueue_script('wp-importinventory-javascript', plugins_url('js/importinventory.js', __FILE__));
		
		// Make the ajaxurl var available to the above script
		wp_localize_script('wp-importinventory-javascript', 'importinventory_ajax_script', array( 'ajaxurl' => admin_url( 'admin-ajax.php' ) ) );
		wp_localize_script('wp-importinventory-javascript', 'importinventory_imagespath', array( 'imagespath' => plugins_url( '/importinventory/images/' ) ) );
	}
	
	
	/**
	 * Get Log count
	 */
	public function wpa_get_log_count() {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_cron_import_log";
        $rows = $wpdb->get_results("SELECT count(log_id) as cnt from $table_name");
		$totalCnt = $rows[0]->cnt;
		return $totalCnt;
    }
	
	public function wpa_get_warehouse_count() {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_warehouses";
        $rows = $wpdb->get_results("SELECT count(warehouseId) as cnt from $table_name");
		$totalCnt = $rows[0]->cnt;
		return $totalCnt;
    }
	
	public function wpa_get_catalog_count() {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_catalogs";
        $rows = $wpdb->get_results("SELECT count(catalogId) as cnt from $table_name");
		$totalCnt = $rows[0]->cnt;
		return $totalCnt;
    }
	
	public function wpa_get_catalogstyle_count() {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_catalogstyles";
        $rows = $wpdb->get_results("SELECT count(DISTINCT(style1Id)) as cnt from $table_name");	
		
		$totalCnt = $rows[0]->cnt;
		return $totalCnt;
    }
	
		
	/**
	 * Get Logs for listing
	 */
	public function wpa_get_logs($start,$max ) {		
		global $wpdb;
        
		$logs_table=$wpdb->prefix . "importinventory_cron_import_log";
		$sql = "SELECT *		
				FROM $logs_table 
				ORDER BY log_id DESC" ;
		if(!empty($max)){
			$sql .= " limit ".$start.",".$max."";		
		}
        $rows = $wpdb->get_results($sql);		
		return $rows;
    }
		
		
	/**
	 * Get Last cron run datetime
	 */
	public function wpa_get_last_cron_run() {		
		global $wpdb;
        $cron_log_table = $wpdb->prefix . "importinventory_cron_import_log";	
        $rows = $wpdb->get_results("SELECT last_import_datetime from $cron_log_table order by log_id desc limit 1");
		$last_import_datetime = $rows[0]->last_import_datetime;
		return $last_import_datetime;
    }	
	
	/**
	 * Delete log entry
	 */
	public function wpsh_delelteLog($log_id) {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_cron_import_log";
		
		$sql = "Delete from $table_name where `log_id` IN (".$log_id.")";    
		$wpdb->query($sql); 		
    }
	
	
	public function wpsh_deleteWarehouse($warehouseId) {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_warehouses";
		
		$sql = "Delete from $table_name where `warehouseId` IN (".$warehouseId.")";    
		$wpdb->query($sql); 		
    }
	
	public function wpsh_deleteCatalog($catalogId) {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_catalogs";
		
		$sql = "Delete from $table_name where `catalogId` IN (".$catalogId.")";    
		$wpdb->query($sql); 		
		
		$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";	
		$sql = "Delete from $catalogStyle_table where `catalogId` IN (".$catalogId.")";    
		$wpdb->query($sql);
    }
	
	
	public function wpsh_deleteCatalogStyle($style1Id) {		
		global $wpdb;
        $table_name = $wpdb->prefix . "importinventory_catalogs";
						
		$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";	
		$sql = "Delete from $catalogStyle_table where `style1Id` IN (".$style1Id.")";    
		$wpdb->query($sql);
    }
				
	/**
	 * Cron Function which runs per cron schedule
	*/
	function wpsh_import_warehouse_cron_function() {	
		global $wpdb;
		
		$import_cron_status = get_option('import_cron_status');				
		if($import_cron_status == "Enable"){
			$fetchLog =$this->fetchWarehouses();
		}
	}
	
	/**
	 * Cron Function which runs per cron schedule
	*/
	function wpsh_import_catalog_cron_function() {	
		global $wpdb;
		
		$import_cron_status = get_option('import_cron_status');				
		if($import_cron_status == "Enable"){
			$fetchLog =$this->fetchCatalogs();			
		}		
	}
	
	/**
	 * Cron Function which runs per cron schedule
	*/
	function wpsh_import_catalogstyle_cron_function() {	
		global $wpdb;
		
		$import_cron_status = get_option('import_cron_status');				
		if($import_cron_status == "Enable"){
			$fetchLog =$this->fetchCatalogStyles();			
		}	
	}
	
	
	/**
	 * Cron Function which runs per cron schedule
	*/
	function wpsh_import_catalogstyle_available_cron_function() {	
		global $wpdb;
		
		$import_cron_status = get_option('import_cron_status');				
		if($import_cron_status == "Enable"){
			$fetchLog =$this->fetchCatalogStylesAvailable();			
		}	
	}
	
	/**
	 * Cron Function which runs as per cron schedule
	*/
	function wpsh_import_inventory_cron_function() {	
		global $wpdb;
		
		$import_cron_status = get_option('import_cron_status');				
		if($import_cron_status == "Enable"){
			$fetchLog =$this->importStylesInventory();
		}
		
	}
	
	protected function importWarehouses(){
		global $wpdb;
		
		$filePath = plugins_url('json/warehouse/warehouses.json', __FILE__);
		$wareHouses = @file_get_contents($filePath);
		$wareHouseData = json_decode($wareHouses,true);	
		
		$insertCount=0;
		$updateCount=0;
		for($i=0;$i<count($wareHouseData);$i++){			
			$wareHouseName = $wareHouseData[$i]["warehouseGroup"]["description"];
			$wareHouseNo = $wareHouseData[$i]["no"];
			$wareHouseGroupNo = $wareHouseData[$i]["warehouseGroupNo"];
			
			if(!empty($wareHouseGroupNo)){				
				$warehouse_table = $wpdb->prefix . "importinventory_warehouses";	
				$sql = "SELECT count(warehouseId) as cnt FROM $warehouse_table where warehouseGroupNo='".$wareHouseGroupNo."'" ;				
				$rows = $wpdb->get_results($sql);		
				$recCount=$rows[0]->cnt;
				
				if($recCount == 0)	{
					$sql = "INSERT INTO $warehouse_table (warehouseName,warehouseNo,warehouseGroupNo,addedOn,updatedOn,isImported) VALUES ('".$wareHouseName."','".$wareHouseNo."','".$wareHouseGroupNo."','".date("Y-m-d H:i:s")."','".date("Y-m-d H:i:s")."',0)";
					$wpdb->query($sql);
					$insertCount++;
				}else{
					$sql = "UPDATE $warehouse_table SET warehouseName='".$wareHouseName."',warehouseNo='".$wareHouseNo."',warehouseGroupNo='".$wareHouseGroupNo."',updatedOn='".date("Y-m-d H:i:s")."',isImported='0' WHERE warehouseGroupNo='".$wareHouseGroupNo."'";
					$wpdb->query($sql);
					$updateCount++;
				}
			}
			
		}			
		$msg = "Total $insertCount warehouses added and $updateCount warehouses updated.";
		$cron_log_table = $wpdb->prefix . "importinventory_cron_import_log";	
		$sql = "INSERT INTO $cron_log_table  (last_import_datetime,records_added,records_updated,import_status,import_type) VALUES ('".date("Y-m-d H:i:s")."','".$insertCount."','".$updateCount."','Success','Warehouses')";
		$wpdb->query($sql);		
		
		return $msg;	
		
	}
	
	protected function importCatalogs(){
		global $wpdb;
		
		$filePath = plugins_url('/json/catalogs/catalogs.json', __FILE__);
		$catalogs = @file_get_contents($filePath);
		$catalogData = json_decode($catalogs,true);	
		
				
		$insertCount=0;
		$updateCount=0;
		for($i=0;$i<count($catalogData);$i++){					
			$catalogCode = $catalogData[$i]["code"];
			$catalogDescription = $catalogData[$i]["description"];
			$catalogStatusCode = $catalogData[$i]["statusCode"];
			
			if(!empty($catalogCode)){				
				$catalogs_table = $wpdb->prefix . "importinventory_catalogs";	
				$sql = "SELECT count(catalogId) as cnt FROM $catalogs_table where catalogCode='".$catalogCode."'" ;				
				$rows = $wpdb->get_results($sql);		
				$recCount=$rows[0]->cnt;
				
				if($recCount == 0)	{
					$sql = "INSERT INTO $catalogs_table (catalogCode,catalogDescription,catalogStatusCode,addedOn,updatedOn,isImported) VALUES ('".$catalogCode."','".$catalogDescription."','".$catalogStatusCode."','".date("Y-m-d H:i:s")."','".date("Y-m-d H:i:s")."','1')";
					$wpdb->query($sql);
					$insertCount++;
				}else{
					$sql = "UPDATE $catalogs_table SET catalogCode='".$catalogCode."',catalogDescription='".$catalogDescription."',catalogStatusCode='".$catalogStatusCode."',updatedOn='".date("Y-m-d H:i:s")."',isImported='1' WHERE catalogCode='".$catalogCode."'";
					$wpdb->query($sql);
					$updateCount++;
				}
			}
			
		}			
		$msg = "Total $insertCount catalogs added and $updateCount catalogs updated.";
		$cron_log_table = $wpdb->prefix . "importinventory_cron_import_log";	
		$sql = "INSERT INTO $cron_log_table  (last_import_datetime,records_added,records_updated,import_status,import_type) VALUES ('".date("Y-m-d H:i:s")."','".$insertCount."','".$updateCount."','Success','Catalogs')";
		$wpdb->query($sql);		
		
		return $msg;	
		
	}
	
	protected function importCatalogStyles(){
		global $wpdb;
						
		$insertCount=0;
		$updateCount=0;
		$catalogs = $this->getCatalogs('0');				
		if(count($catalogs) > 0){
			foreach ($catalogs as $catalog) { 			 
				$catalogCode = $catalog->catalogCode;
				$catalogId = $catalog->catalogId;
				
				$filePath = plugins_url('json/catalogstyles/catalogstyles_'.$catalogCode.'.json', __FILE__);
				$catalogStyle = @file_get_contents($filePath);
				$catalogStyleData = json_decode($catalogStyle,true);	
								
				$catalogStyleData = $catalogStyleData["lines"];
				$insertStyleCount=0;
				$updateStyleCount=0;
				for($i=0;$i<count($catalogStyleData);$i++){
					$style1Id = $catalogStyleData[$i]["style"]["style1ID"];
					$style2Id = $catalogStyleData[$i]["style"]["style2ID"];
					$styleId = $catalogStyleData[$i]["style"]["id"];
					$sizeCount = $catalogStyleData[$i]["style"]["sizeCount"];
					$sizeCode = $catalogStyleData[$i]["style"]["sizeCode"];
					
					 if(!empty($style1Id) && !empty($styleId)){				
						$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";	
						$sql = "SELECT count(catalogStyleId) as cnt FROM $catalogStyle_table where style1Id='".$style1Id."' and styleId='".$styleId."'" ;				
						$rows = $wpdb->get_results($sql);		
						$recCount=$rows[0]->cnt;
						
						if($recCount == 0)	{
							$sql = "INSERT INTO $catalogStyle_table (catalogId,style1Id,style2Id,styleId,sizeCount,sizeCode,addedOn,updatedOn,isImported) VALUES ('".$catalogId."','".$style1Id."','".$style2Id."','".$styleId."','".$sizeCount."','".$sizeCode."','".date("Y-m-d H:i:s")."','".date("Y-m-d H:i:s")."','1')";
							$wpdb->query($sql);
							$insertCount++;
						}/*else{
							$sql = "UPDATE $catalogStyle_table SET catalogId='".$catalogId."',sizeCount='".$sizeCount."',sizeCode='".$sizeCode."',updatedOn='".date("Y-m-d H:i:s")."',isImported='1' WHERE style1Id='".$style1Id."' and styleId='".$styleId."'";
							$wpdb->query($sql);
							$updateCount++;
					    }*/
					}
				}
				
				$catalog_table = $wpdb->prefix . "importinventory_catalogs";	
				$sql = "UPDATE $catalog_table SET isImported = '1' WHERE catalogCode='".$catalogCode."'" ;		
				$wpdb->query($sql);
				
				/*if($updateStyleCount){
					$updateCount++;
				}else{
					$insertCount++;
				}*/
			}
		}
		
		$msg = "Total $insertCount catalog styles added and $updateCount catalog styles updated.";
		$cron_log_table = $wpdb->prefix . "importinventory_cron_import_log";	
		$sql = "INSERT INTO $cron_log_table  (last_import_datetime,records_added,records_updated,import_status,import_type) VALUES ('".date("Y-m-d H:i:s")."','".$insertCount."','".$updateCount."','Success','Catalog Styles')";
		$wpdb->query($sql);
		
		return $msg;	
		
	}
	
	protected function importStylesInventory(){
		global $wpdb;
		
		ini_set('max_execution_time', 0);
		$autheticationToken = $this->getAccessToken();
		$startTime = date("Y-m-d H:i:s");
		$insertCount=0;
		$updateCount=0;
		$CustomerKey = get_option('CustomerKey');
		$CustomerSecret = get_option('CustomerSecret');
		$catalogStyles = $this->getDistinctCatalogStyles('0');	
		
		if(count($catalogStyles) > 0){						
			$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";
			$sql = "UPDATE $catalogStyle_table SET isImported = '2' WHERE catalogStyleId IN (SELECT * FROM (SELECT DISTINCT(catalogStyleId) FROM $catalogStyle_table WHERE isImported = '0' ORDER BY catalogStyleId ASC) t)";
			$wpdb->query($sql);
			

			$woocommerce = new Client(
				/*'http://localhost/slack',*/
				'https://alphi.ca',
				$CustomerKey,
				$CustomerSecret,
				array(
					'wp_api'  => true,
					'version' => 'wc/v3',
					'timeout' => 400
				)
			);

			$allAttributes = $woocommerce->get('products/attributes');			
			$colorAttribId=0;
			$sizeAttribId=0;
			$colorAttribSlug='';
			$sizeAttribSlug='';
			foreach($allAttributes as $allAttribute){
				if($allAttribute->name == "Color"){
					$colorAttribId = $allAttribute->id;
					$colorAttribSlug = $allAttribute->slug;
				}
				if($allAttribute->name == "Size"){
					$sizeAttribId = $allAttribute->id;
					$sizeAttribSlug = $allAttribute->slug;
				}
			}		
						
			
			foreach ($catalogStyles as $catalogStyle) { 	
				//$style1Id = $catalogStyle->style1Id;
				$productSKU = $catalogStyle->style1Id;
				$style2Id = $catalogStyle->style2Id;
								

				if(1){
				
				$filePath = plugins_url() . '/importinventory/json/styleavailable/CatalogStyleAvailableToOrder_'.$productSKU.$style2Id.'.json';
				$catalogAvailalbleStyle = @file_get_contents($filePath);
				$catalogAvailalbleStyleData = json_decode($catalogAvailalbleStyle,true);													
				//$tempArr = $catalogAvailalbleStyleDataArray["lines"];
				$tempArr = $catalogAvailalbleStyleData;
				$catalogAvailalbleStyleData = array_uintersect($tempArr, array(array("style" => array("style2ID" => $style2Id))), 'compareMoreDeepValueForFiles');
				array_splice($catalogAvailalbleStyleData, 0, 0);
				//$catalogAvailalbleStyleData = $catalogAvailalbleStyleDataArray["lines"];
				
				/******For US Pricing******/
				$usPricingFilePath = plugins_url() . '/importinventory/json/styleavailable/CatalogStyleAvailableToOrder_'.$productSKU.$style2Id.'_US.json';
				$catalogAvailalbleStyleUS = @file_get_contents($usPricingFilePath);
				$catalogAvailalbleStyleUSData = json_decode($catalogAvailalbleStyleUS,true);													
				//$tempArrUS = $catalogAvailalbleStyleUSDataArray["lines"];
				$tempArrUS = $catalogAvailalbleStyleUSData;
				$catalogAvailalbleStyleUSData = array_uintersect($tempArrUS, array(array("style" => array("style2ID" => $style2Id))), 'compareMoreDeepValueForFiles');
				array_splice($catalogAvailalbleStyleUSData, 0, 0);
				/******For US Pricing******/
	
				$styleAvailableFilePath = plugins_url() . '/importinventory/json/styleavailable/StyleAvailable_'.$productSKU.$style2Id.'.json';
				$availalbleStyle = @file_get_contents($styleAvailableFilePath);
				$availalbleStyleDataArray = json_decode($availalbleStyle,true);
				if(empty($availalbleStyleDataArray)){
					$availalbleStyleDataArray = array();
				}
				
				//Add Long Description, Short Description And Bullet Points
				$bulletPoints = "";
				$proDescription = "";
				$prodShortDescription = "";
				if(!empty($autheticationToken)){			
					
					//Bullet Points
					$responseData = '';
					$URI="StyleMarketingBulletDescriptions/StyleMarketingBulletDescriptions?style1ID=".$productSKU."&style2ID=".$style2Id."&languageCode=en-us";
					$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);
					if($responseData){
						$bulletPointsArray = json_decode($responseData,true);
						$bulletPoints = "\r\n\r\n";
						foreach($bulletPointsArray as $bulletPoint){
							$bulletPoints .= $bulletPoint["bulletDescription"]."\r\n";
						}
					}
					
					//Short And Long Description
					$responseData = '';
					$URI="StyleMarketingDescriptions/Descriptions?style1ID=".$productSKU."&style2ID=".$style2Id."&styleColorID=";
					$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);
					if($responseData){
						$descriptionArray = json_decode($responseData,true);
						$proDescription = $descriptionArray[0]["extendedDescription"];
						$prodShortDescription = $descriptionArray[0]["description"].$bulletPoints;
					}elseif(!empty($bulletPoints)){
						$prodShortDescription = $bulletPoints;
					}
				}								
				
				$catalog_description = $catalogAvailalbleStyleData[0]["style"]["division"]["name"];
				$catalog_category = sanitize_title($catalog_description);
				if(!empty($catalog_category)){
					$categoryBySlug = get_term_by( 'slug', $catalog_category, 'product_cat' );
					$categoryId = $categoryBySlug->term_id;
				}
				if(!empty($categoryId)){
					$prodCategories = array( array( 'id' => $categoryId ) );
				}else{
					$catData = array( 'name' => $catalog_description );
					$woocommerce->post('products/categories', $catData);
					$categoryBySlug = get_term_by( 'slug', $catalog_category, 'product_cat' );
					$categoryId = $categoryBySlug->term_id;
				}
				
				if(!empty($catalogAvailalbleStyleData[0]["style"]["garmentType"]["description"])){
					$tags = array($catalogAvailalbleStyleData[0]["style"]["garmentType"]["description"]);
				}else{
					$tags = array();
				}
												

				$productId = $this->get_product_by_sku($productSKU.$style2Id);					
				$french_post_id = apply_filters( 'wpml_object_id', $productId, 'attachment', FALSE, 'fr' );
				if(!empty($french_post_id)){
					if( metadata_exists('post', $french_post_id, '_attribute_translated')){
						update_post_meta($french_post_id, '_attribute_translated', '0');
					}elseif( ! metadata_exists('post', $french_post_id, '_attribute_translated')){
						add_post_meta($french_post_id, '_attribute_translated', '0');
					}
				}
																						
				$colorArttributes=array();
				$sizeArttributes=array();
				$ProductVariationsAll = array();
				$ProductVariations = array();
				$createVariations = array();
				$updateVariations=  array();
				$totalQuantity=0;
				
				$txtFile= dirname(__FILE__) . '/logs/variations-'.$productSKU.'.txt';
				$fp = fopen($txtFile, 'w');
				fwrite($fp, $productSKU."-".date("Y-m-d H:i:s"));
				fwrite($fp, "\r\n==========================\r\n");

				$swatchImgArr = array();
				$firstPictureFileFullName='';
				$styleColorSwatchPicture='';
				
				$featuredImageLoded = '';
				$featuredImageSrc = '';
				for($i=0;$i<count($catalogAvailalbleStyleData);$i++){
															
					//$sizeQuantityItems = $catalogAvailalbleStyleData[$i]["availableStockSizes"]["items"];
					$sizeColor = $catalogAvailalbleStyleData[$i]["style"]["colorDescription"];
					$sizeColorId = $catalogAvailalbleStyleData[$i]["style"]["styleColorID"];
					$productName = $catalogAvailalbleStyleData[$i]["style"]["description"];
					//$sizeQuantityTotal = $catalogAvailalbleStyleData[$i]["availableStockSizes"]["quantityTotal"];
					$wholesalePrice = $catalogAvailalbleStyleData[$i]["style"]["wholesalePrice"];
					$wholesalePriceUS = $catalogAvailalbleStyleUSData[$i]["style"]["wholesalePrice"];
					$retailPrice = $catalogAvailalbleStyleData[$i]["style"]["retailPrice"];
					$retailPriceUS = $catalogAvailalbleStyleUSData[$i]["style"]["retailPrice"];
					$firstPictureFileFullName = $catalogAvailalbleStyleData[$i]["style"]["firstPictureFileFullName"];
					$styleColorSwatchPicture = $catalogAvailalbleStyleData[$i]["style"]["styleColorSwatchPicture"]["fileName"];
					$totalQuantity += $sizeQuantityTotal;

					if(!empty(trim($sizeColorId)) && !empty(trim($sizeColor))){
						
						$dataFromArrayAvailableStyles = array_uintersect($availalbleStyleDataArray, array(array("style" => array("style1ID" => $productSKU, "style2ID" => $style2Id, 'styleColorID' => $sizeColorId, 'colorDescription' => $sizeColor))), 'compareMoreDeepValue');
						if(!empty($dataFromArrayAvailableStyles)){
							array_splice($dataFromArrayAvailableStyles, 0, 0);
							$sizeQuantityItems = $dataFromArrayAvailableStyles[0]["sizeQuantities"]["items"];
							$sizeQuantityTotal = $dataFromArrayAvailableStyles[0]["sizeQuantities"]["quantityTotal"];
							
							$colorArttributes[] = trim($sizeColorId)." ".trim($sizeColor);
							//$sizeArttributes =array();								
							
							//For Variation Image
							if(!empty($firstPictureFileFullName)){
								$imageSrc = $this->imageDirURL . $firstPictureFileFullName;
							}else{
								$imageFileNameUsingNotations = $catalogAvailalbleStyleData[$i]["style"]["style1ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["style2ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["styleColorID"].'_Momentis.jpg';
								$imageSrc = $this->imageDirURL . $imageFileNameUsingNotations;
							}
							/*if ( ! @getimagesize($imageSrc )) {
								$imageSrc = '';
							}*/
							$headers=get_headers(str_replace(' ','%20',$imageSrc)); 
							if (! stripos($headers[0],"200 OK")){
							  $imageSrc='';
							}else{
								if($featuredImageLoded == 0){
									$featuredImageSrc = $imageSrc;
									$featuredImageLoded = 1;
								}
							}
							
							//For Swatches Image
							if(!empty($styleColorSwatchPicture)){
								$styleColorSwatchImgSrc = $this->imageDirURL . $styleColorSwatchPicture;
								$fnameForSwatch = $styleColorSwatchPicture;
							}else{
								$swatchImageFileNameUsingNotations = $catalogAvailalbleStyleData[$i]["style"]["style1ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["style2ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["styleColorID"].'_Color Swatch.jpg';
								$styleColorSwatchImgSrc = $this->imageDirURL . $swatchImageFileNameUsingNotations;
								$fnameForSwatch = $swatchImageFileNameUsingNotations;
							}
							
							// Added by developer 1	
							$swatchImgArr[trim($sizeColorId)." ".trim($sizeColor)]["imgSrc"] = $styleColorSwatchImgSrc;
							$swatchImgArr[trim($sizeColorId)." ".trim($sizeColor)]["imgName"] = $fnameForSwatch;
							
							for($j=0;$j<count($sizeQuantityItems);$j++){
								$sizeQuantity = $sizeQuantityItems[$j]["quantity"];
								$sizeName = $sizeQuantityItems[$j]["description"];
								
								if(!in_array($sizeName,$sizeArttributes)){
									$sizeArttributes[]=trim($sizeName);
								}
							
								$variationPrice='';
								if(!empty($wholesalePrice)){
									$variationPrice = $wholesalePrice;
								}elseif(!empty($retailPrice)){
									$variationPrice = $retailPrice;
								}
								
								$variationPriceUS='';
								if(!empty($wholesalePriceUS)){
									$variationPriceUS = $wholesalePriceUS;
								}elseif(!empty($retailPrice)){
									$variationPriceUS = $retailPriceUS;
								}else{
									$variationPriceUS = $variationPrice;
								}
		
								if(!empty($imageSrc) && $sizeArttributes[0] == trim($sizeName)){ // The variation data if image is available and size is default
									$variation_data =  array(
										'attributes' => array(
														array(
															'id' => $colorAttribId,
															'name'  => "Color",												
															'option' => trim($sizeColorId)." ".trim($sizeColor),
														),
														array(
															'id' => $sizeAttribId,
															'name'  => "Size",												
															'option' => trim($sizeName),
														)								
										),
										
										// Added by developer 1
										'image' => array(
											'id' => 0,
											'date_created' => '2017-03-22T22:19:40',
											'date_created_gmt' => '2017-03-23T04:19:40',
											'date_modified' => '2017-03-22T22:19:40',
											'date_modified_gmt' => '2017-03-23T04:19:40',
											'src' => $imageSrc,
											'name' => '',
											'alt' => ''
										),
										// Added by developer 1
										
										'stock_quantity' => $sizeQuantity,
										'manage_stock' => true,
										'regular_price' => $variationPrice,
										'meta_data' => array(
															array('key' => '_ca_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_ca_price_method', 'value'  => 'manual', ),
															array('key' => '_ca_sale_price', 'value'  => '', ),
															array('key' => '_ca_regular_price', 'value'  => $variationPrice, ),
															array('key' => '_ca_price', 'value'  => $variationPrice, ),
															array('key' => '_us_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_us_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_us_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_us_price_method', 'value'  => 'manual', ),
															array('key' => '_us_sale_price', 'value'  => '', ),
															array('key' => '_us_regular_price', 'value'  => $variationPriceUS, ),
															array('key' => '_us_price', 'value'  => $variationPriceUS, ),
														),
									);		
								}else{ // The variation data if image is not available
									$variation_data =  array(
										'attributes' => array(
														array(
															'id' => $colorAttribId,
															'name'  => "Color",												
															'option' => trim($sizeColorId)." ".trim($sizeColor),
														),
														array(
															'id' => $sizeAttribId,
															'name'  => "Size",												
															'option' => trim($sizeName),
														)								
										),
										'stock_quantity' => $sizeQuantity,
										'manage_stock' => true,
										'regular_price' => $variationPrice,
										'meta_data' => array(
															array('key' => '_ca_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_ca_price_method', 'value'  => 'manual', ),
															array('key' => '_ca_sale_price', 'value'  => '', ),
															array('key' => '_ca_regular_price', 'value'  => $variationPrice, ),
															array('key' => '_ca_price', 'value'  => $variationPrice, ),
															array('key' => '_us_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_us_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_us_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_us_price_method', 'value'  => 'manual', ),
															array('key' => '_us_sale_price', 'value'  => '', ),
															array('key' => '_us_regular_price', 'value'  => $variationPriceUS, ),
															array('key' => '_us_price', 'value'  => $variationPriceUS, ),								
														),
									);		
								}
								
								// check if variation exists
								if(!empty($productId)){	
									// check if variation exists
									$colorMetaVal = trim($sizeColorId)." ".trim($sizeColor);	
									$colorMetaVal =sanitize_title(strtolower($colorMetaVal));
									$colorMetaValFr =$colorMetaVal."-fr";
									$sizeMetaVal = trim($sizeName);	
									$sizeMetaVal =sanitize_title(strtolower($sizeMetaVal));												
									$sql = "SELECT p.ID FROM `".$wpdb->prefix ."posts` p, `".$wpdb->prefix ."postmeta` m1, `".$wpdb->prefix ."postmeta` m2 WHERE p.ID = m1.post_id and p.ID = m2.post_id AND m1.meta_key = 'attribute_pa_color' AND (m1.meta_value = '".$colorMetaVal."' OR m1.meta_value = '".$colorMetaValFr."') AND m2.meta_key = 'attribute_pa_size' AND m2.meta_value =  '".$sizeMetaVal."' AND p.post_type = 'product_variation' AND p.post_parent = '".$productId."' limit 1";								
									$rows = $wpdb->get_results($sql);	
									fwrite($fp, $sql);
									//fwrite($fp, "\r\n==========================\r\n");	
									if(count($rows) > 0){
										$varationId = $rows[0]->ID;
										if(!empty($varationId)){
											fwrite($fp, "- VariationId=".$varationId);	
											fwrite($fp, "\r\n==========================\r\n");	
											update_post_meta($varationId, '_stock', $variation_data['stock_quantity']);
											if($variation_data['regular_price'] != ''){
												update_post_meta($varationId, '_price', $variation_data['regular_price']);
												update_post_meta($varationId, 'regular_price', $variation_data['regular_price']);
											}
											
											//Initiating french translation update for product
											$variation_post_id = apply_filters( 'wpml_object_id', $varationId, 'attachment', FALSE, 'fr' );
											if(!empty($variation_post_id)){
												if( metadata_exists('post', $variation_post_id, '_attribute_translated')){
													update_post_meta($variation_post_id, '_attribute_translated', '0');
												}elseif( ! metadata_exists('post', $variation_post_id, '_attribute_translated')){
													add_post_meta($variation_post_id, '_attribute_translated', '0');
												}
											}
											//update_post_meta($varationId, '_price', $variation['price']);
											//update_post_meta($varationId, '_regular_price',$variation['price']);								
										}else{
											$createVariations[] = $variation_data;	
											fwrite($fp, "No Variation Exists\r\n==========================\r\n");	
										}
									}else{
										$createVariations[] = $variation_data;	
										fwrite($fp, "No Row Exists\r\n==========================\r\n");	
									}																								
									
									$ProductVariationsAll[]=$variation_data;						
								}else{
									$createVariations[] = $variation_data;	
									$ProductVariationsAll[]=$variation_data;	
								}
								
								/*$createVariations[] = $variation_data;	
								$ProductVariationsAll[]=$variation_data;*/
																
							}
						}else{
							$sizeQuantityItems = $catalogAvailalbleStyleData[$i]["availableStockSizes"]["items"];
							$sizeQuantityTotal = $catalogAvailalbleStyleData[$i]["availableStockSizes"]["quantityTotal"];
							
							$colorArttributes[] = trim($sizeColorId)." ".trim($sizeColor);
							//$sizeArttributes =array();	
							
							//For Variation Image
							if(!empty($firstPictureFileFullName)){
								$imageSrc = $this->imageDirURL . $firstPictureFileFullName;
							}else{
								$imageFileNameUsingNotations = $catalogAvailalbleStyleData[$i]["style"]["style1ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["style2ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["styleColorID"].'_Momentis.jpg';
								$imageSrc = $this->imageDirURL . $imageFileNameUsingNotations;
							}

							$headers=get_headers(str_replace(' ','%20',$imageSrc)); 
							if (! stripos($headers[0],"200 OK")){
							  $imageSrc='';
							}else{
								if($featuredImageLoded == 0){
									$featuredImageSrc = $imageSrc;
									$featuredImageLoded = 1;
								}
							}
							
							//For Swatches Image
							if(!empty($styleColorSwatchPicture)){
								$styleColorSwatchImgSrc = $this->imageDirURL . $styleColorSwatchPicture;
								$fnameForSwatch = $styleColorSwatchPicture;
							}else{
								$swatchImageFileNameUsingNotations = $catalogAvailalbleStyleData[$i]["style"]["style1ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["style2ID"].'_'.$catalogAvailalbleStyleData[$i]["style"]["styleColorID"].'_Color Swatch.jpg';
								$styleColorSwatchImgSrc = $this->imageDirURL . $swatchImageFileNameUsingNotations;
								$fnameForSwatch = $swatchImageFileNameUsingNotations;
							}
							
							// Added by developer 1	
							$swatchImgArr[trim($sizeColorId)." ".trim($sizeColor)]["imgSrc"] = $styleColorSwatchImgSrc;
							$swatchImgArr[trim($sizeColorId)." ".trim($sizeColor)]["imgName"] = $fnameForSwatch;
							
							for($j=0;$j<count($sizeQuantityItems);$j++){
								$sizeQuantity = $sizeQuantityItems[$j]["quantity"];
								$sizeName = $sizeQuantityItems[$j]["description"];
								
								if(!in_array($sizeName,$sizeArttributes)){
									$sizeArttributes[]=trim($sizeName);
								}
							
								$variationPrice='';
								if(!empty($wholesalePrice)){
									$variationPrice = $wholesalePrice;
								}elseif(!empty($retailPrice)){
									$variationPrice = $retailPrice;
								}
								
								$variationPriceUS='';
								if(!empty($wholesalePriceUS)){
									$variationPriceUS = $wholesalePriceUS;
								}elseif(!empty($retailPrice)){
									$variationPriceUS = $retailPriceUS;
								}else{
									$variationPriceUS = $variationPrice;
								}
				
								if(!empty($imageSrc) && $sizeArttributes[0] == trim($sizeName)){ // The variation data if image is available and size is default
									$variation_data =  array(
										'attributes' => array(
														array(
															'id' => $colorAttribId,
															'name'  => "Color",												
															'option' => trim($sizeColorId)." ".trim($sizeColor),
														),
														array(
															'id' => $sizeAttribId,
															'name'  => "Size",												
															'option' => trim($sizeName),
														)								
										),
										
										// Added by developer 1
										'image' => array(
											'id' => 0,
											'date_created' => '2017-03-22T22:19:40',
											'date_created_gmt' => '2017-03-23T04:19:40',
											'date_modified' => '2017-03-22T22:19:40',
											'date_modified_gmt' => '2017-03-23T04:19:40',
											'src' => $imageSrc,
											'name' => '',
											'alt' => ''
										),
										// Added by developer 1
										
										'stock_quantity' => $sizeQuantity,
										'manage_stock' => true,
										'regular_price' => $variationPrice,
										'meta_data' => array(
															array('key' => '_ca_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_ca_price_method', 'value'  => 'manual', ),
															array('key' => '_ca_sale_price', 'value'  => '', ),
															array('key' => '_ca_regular_price', 'value'  => $variationPrice, ),
															array('key' => '_ca_price', 'value'  => $variationPrice, ),
															array('key' => '_us_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_us_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_us_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_us_price_method', 'value'  => 'manual', ),
															array('key' => '_us_sale_price', 'value'  => '', ),
															array('key' => '_us_regular_price', 'value'  => $variationPriceUS, ),
															array('key' => '_us_price', 'value'  => $variationPriceUS, ),							
														),
									);		
								}else{ // The variation data if image is not available
									$variation_data =  array(
										'attributes' => array(
														array(
															'id' => $colorAttribId,
															'name'  => "Color",												
															'option' => trim($sizeColorId)." ".trim($sizeColor),
														),
														array(
															'id' => $sizeAttribId,
															'name'  => "Size",												
															'option' => trim($sizeName),
														)								
										),
										'stock_quantity' => $sizeQuantity,
										'manage_stock' => true,
										'regular_price' => $variationPrice,
										'meta_data' => array(
															array('key' => '_ca_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_ca_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_ca_price_method', 'value'  => 'manual', ),
															array('key' => '_ca_sale_price', 'value'  => '', ),
															array('key' => '_ca_regular_price', 'value'  => $variationPrice, ),
															array('key' => '_ca_price', 'value'  => $variationPrice, ),
															array('key' => '_us_sale_price_dates_to', 'value'  => '', ),
															array('key' => '_us_sale_price_dates_from', 'value'  => '', ),
															array('key' => '_us_sale_price_dates', 'value'  => 'default', ),
															array('key' => '_us_price_method', 'value'  => 'manual', ),
															array('key' => '_us_sale_price', 'value'  => '', ),
															array('key' => '_us_regular_price', 'value'  => $variationPriceUS, ),
															array('key' => '_us_price', 'value'  => $variationPriceUS, ),								
														),
									);		
								}
								
								// check if variation exists
								if(!empty($productId)){	
									// check if variation exists
									$colorMetaVal = trim($sizeColorId)." ".trim($sizeColor);	
									$colorMetaVal =sanitize_title(strtolower($colorMetaVal));
									$colorMetaValFr =$colorMetaVal."-fr";
									$sizeMetaVal = trim($sizeName);	
									$sizeMetaVal =sanitize_title(strtolower($sizeMetaVal));												
									$sql = "SELECT p.ID FROM `".$wpdb->prefix ."posts` p, `".$wpdb->prefix ."postmeta` m1, `".$wpdb->prefix ."postmeta` m2 WHERE p.ID = m1.post_id and p.ID = m2.post_id AND m1.meta_key = 'attribute_pa_color' AND (m1.meta_value = '".$colorMetaVal."' OR m1.meta_value = '".$colorMetaValFr."') AND m2.meta_key = 'attribute_pa_size' AND m2.meta_value =  '".$sizeMetaVal."' AND p.post_type = 'product_variation' AND p.post_parent = '".$productId."' limit 1";								
									$rows = $wpdb->get_results($sql);	
									fwrite($fp, $sql);
									if(count($rows) > 0){
										$varationId = $rows[0]->ID;
										if(!empty($varationId)){
											fwrite($fp, "- VariationId=".$varationId);	
											fwrite($fp, "\r\n==========================\r\n");	
											update_post_meta($varationId, '_stock', $variation_data['stock_quantity']);
											if($variation_data['regular_price'] != ''){
												update_post_meta($varationId, '_price', $variation_data['regular_price']);
												update_post_meta($varationId, 'regular_price', $variation_data['regular_price']);
											}
											
											//Initiating french translation update for product
											$variation_post_id = apply_filters( 'wpml_object_id', $varationId, 'attachment', FALSE, 'fr' );
											if(!empty($variation_post_id)){
												if( metadata_exists('post', $variation_post_id, '_attribute_translated')){
													update_post_meta($variation_post_id, '_attribute_translated', '0');
												}elseif( ! metadata_exists('post', $variation_post_id, '_attribute_translated')){
													add_post_meta($variation_post_id, '_attribute_translated', '0');
												}
											}
										}else{
											$createVariations[] = $variation_data;	
											fwrite($fp, "No Variation Exists\r\n==========================\r\n");	
										}
									}else{
										$createVariations[] = $variation_data;	
										fwrite($fp, "No Row Exists\r\n==========================\r\n");	
									}
									$ProductVariationsAll[]=$variation_data;						
								}else{
									$createVariations[] = $variation_data;	
									$ProductVariationsAll[]=$variation_data;	
								}
							}
						}
					}
				}	
				
				fclose($fp);			

				if(count($createVariations)>0){												
					// Chunk The variation array into small pieces.
					$chunkSize=10;
					$createVariationsArr=array();
					$updateVariationsArr=array();
					if(count($createVariations)>0){
						$createVariationsArr = (array_chunk($createVariations, $chunkSize));
					}
					/*if(count($updateVariations)>0){
						$updateVariationsArr = (array_chunk($updateVariations, $chunkSize));
					}		*/				
					for($i=0;$i<count($createVariationsArr);$i++){
						$ProductVariations["create"][]=$createVariationsArr[$i];
					}							
				}
								
				$txtFile= dirname(__FILE__) . '/logs/import-log-'.$productSKU.'.txt';
				$fp = fopen($txtFile, 'w');
				fwrite($fp, $productSKU."-".date("Y-m-d H:i:s"));
				fwrite($fp, "\r\n==========================\r\n");
				fwrite($fp, print_r($ProductVariations, TRUE));
				fwrite($fp, "\r\n==========================\r\n");
				fclose($fp);
				
				//Preparing Attributes
				$attributes	=array();
				$defaultAttributes	=array();
				if(count($colorArttributes) > 0){					
					$attributes[] = array(
										'id' => $colorAttribId,
										'name' => 'Color',
										'position' => 0,
										'visible' => true,
										'variation' => true,
										'options' =>$colorArttributes
									);
					$defaultAttributes[] = array(
										'id' => $colorAttribId,						
										'option' =>$colorArttributes[0]
									);
				}
				if(count($sizeArttributes) > 0){
					$attributes[] = array(	
										'id' => $sizeAttribId,
										'name' => 'Size',
										'position' => 0,
										'visible' => true,
										'variation' => true,
										'options' =>$sizeArttributes
									);
					$defaultAttributes[] = array(	
										'id' => $sizeAttribId,
										'option' =>$sizeArttributes[0]
									);
				}	
				
			
				// Add/Update Products
				if(!empty($productId)){	// Update Product					 
					update_post_meta($productId, '_stock', $totalQuantity);

					 // Updating with new product Attribute if any.
					 if(count($attributes) > 0){
						 
						 //$allAttributes = $woocommerce->get('products/attributes');						
						 $product = wc_get_product($productId);	
						 $ProductAttributes = $product->get_attributes();
						 
						 $new_attributes =array();						
						 if(count($ProductAttributes) > 0){			
						 	 
							 for($i=0;$i<count($attributes);$i++){								 						 
								 if($attributes[$i]["name"] == "Color"){
									 $availalbeColorOptions =$attributes[$i]["options"];
									 
									 foreach($ProductAttributes as $ProductAttribute){
										  if($ProductAttribute["name"] == "Color"){
											  $productColorOptions =$ProductAttribute["options"];
											  break;
										  }
									 }	
									 if(is_array($availalbeColorOptions) && is_array($productColorOptions)){
										 $diff_result = array_diff($availalbeColorOptions, $productColorOptions);	
										 if(count($diff_result) > 0) { //Update only if there are new attributes availalble
											 $ColorOptions = array_merge($productColorOptions,$diff_result);									
											 $new_attributes[]=array(
													'id' => $colorAttribId,	
													'position' => 0,
													'visible' => true,
													'variation' => true,
													'options' =>$ColorOptions
											 );
										 }
									 }
								 }											 					 
								 if($attributes[$i]["name"] == "Size"){
									 $availalbeSizeOptions =$attributes[$i]["options"];
									 
									 foreach($ProductAttributes as $ProductAttribute){
										  if($ProductAttribute["name"] == "Size"){
											  $productSizeOptions =$ProductAttribute["options"];
											  break;
										  }
									 }
									 if(is_array($availalbeSizeOptions) && is_array($productSizeOptions)){
										 $diff_result = array_diff($availalbeSizeOptions, $productSizeOptions);
										 if(count($diff_result) > 0) { //Update only if there are new attributes available
											 $SizeOptions = array_merge($productSizeOptions,$diff_result);	
											 $new_attributes[]=array(
													'id' => $sizeAttribId,	
													'position' => 0,
													'visible' => true,
													'variation' => true,
													'options' =>$SizeOptions
											 );
										 }
									 }					
								 }		
							 }		
							 							 
						 }else{
							 $new_attributes = $attributes;
						 }		
					 						 					
						 if(count($new_attributes) > 0){	
								$stock_status = "outofstock";
								if($totalQuantity > 0){
									$stock_status = "instock";
								}					 
							 $prod_data = array(
							 	'name'          => $productName,
								'attributes' 	=> $new_attributes,
								'type'          => 'variable',									
								'stock_status'  => $stock_status,
								'description' => $proDescription,
								'short_description' => $prodShortDescription,
								'categories' => $prodCategories
							 );
														
							$woocommerce->put('products/'.$productId, $prod_data);
						 }	
					 }					 
					 $updateCount++;
					
				}else{	// Add Product		    
					$stock_status = "outofstock";
					if($totalQuantity > 0){
						$stock_status = "instock";
					}
					if(!empty($featuredImageSrc)){
					$prod_data = array(
						'name'          => $productName,
						'sku'           => $productSKU.$style2Id,
						'type'          => 'variable',	
						'stock_status'  => $stock_status,
						'attributes' 	=> $attributes,
						'default_attributes' => $defaultAttributes,
						'description' => $proDescription,
						'short_description' => $prodShortDescription,
						'categories' => $prodCategories,
						'images' 	=> array(
										array(
											'src' => $featuredImageSrc
										)
						),
						'meta_data' => array(
											array('key' => '_us_max_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_us_max_variation_sale_price', 'value'  => '', ),
											array('key' => '_us_min_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_us_min_variation_sale_price', 'value'  => '', ),
											array('key' => '_us_max_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_us_max_variation_regular_price', 'value'  => '', ),
											array('key' => '_us_min_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_us_min_variation_regular_price', 'value'  => '', ),
											array('key' => '_us_max_price_variation_id', 'value'  => '', ),
											array('key' => '_us_max_variation_price', 'value'  => '', ),
											array('key' => '_us_min_price_variation_id', 'value'  => '', ),
											array('key' => '_us_min_variation_price', 'value'  => '', ),
											array('key' => '_us_price_method', 'value'  => 'nothing', ),
											array('key' => '_ca_max_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_max_variation_sale_price', 'value'  => '', ),
											array('key' => '_ca_min_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_min_variation_sale_price', 'value'  => '', ),
											array('key' => '_ca_max_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_max_variation_regular_price', 'value'  => '', ),
											array('key' => '_ca_min_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_min_variation_regular_price', 'value'  => '', ),
											array('key' => '_ca_max_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_max_variation_price', 'value'  => '', ),
											array('key' => '_ca_min_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_min_variation_price', 'value'  => '', ),
											array('key' => '_ca_price_method', 'value'  => 'nothing', ),
										),

					);
					}else{
					$prod_data = array(
						'name'          => $productName,
						'sku'           => $productSKU.$style2Id,
						'type'          => 'variable',	
						'stock_status'  => $stock_status,
						'attributes' 	=> $attributes,
						'default_attributes' => $defaultAttributes,
						'description' => $proDescription,
						'short_description' => $prodShortDescription,
						'categories' => $prodCategories,
						'meta_data' => array(
											array('key' => '_us_max_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_us_max_variation_sale_price', 'value'  => '', ),
											array('key' => '_us_min_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_us_min_variation_sale_price', 'value'  => '', ),
											array('key' => '_us_max_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_us_max_variation_regular_price', 'value'  => '', ),
											array('key' => '_us_min_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_us_min_variation_regular_price', 'value'  => '', ),
											array('key' => '_us_max_price_variation_id', 'value'  => '', ),
											array('key' => '_us_max_variation_price', 'value'  => '', ),
											array('key' => '_us_min_price_variation_id', 'value'  => '', ),
											array('key' => '_us_min_variation_price', 'value'  => '', ),
											array('key' => '_us_price_method', 'value'  => 'nothing', ),
											array('key' => '_ca_max_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_max_variation_sale_price', 'value'  => '', ),
											array('key' => '_ca_min_sale_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_min_variation_sale_price', 'value'  => '', ),
											array('key' => '_ca_max_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_max_variation_regular_price', 'value'  => '', ),
											array('key' => '_ca_min_regular_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_min_variation_regular_price', 'value'  => '', ),
											array('key' => '_ca_max_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_max_variation_price', 'value'  => '', ),
											array('key' => '_ca_min_price_variation_id', 'value'  => '', ),
											array('key' => '_ca_min_variation_price', 'value'  => '', ),
											array('key' => '_ca_price_method', 'value'  => 'nothing', ),
										),

					);
					}
					
					$woocommerce->post( 'products', $prod_data );
					$productId = $this->get_product_by_sku($productSKU.$style2Id);
					
					if(!empty($productId)){
						if(!empty($tags)){
							wp_set_object_terms($productId, $tags, 'product_tag');
						}
					$multiCurrencyQueryCAMin = "SELECT post_id, meta_key, CAST(meta_value AS UNSIGNED) min_variation FROM `".$wpdb->prefix ."postmeta` WHERE meta_key = '_ca_price' AND `post_id` IN ( SELECT `ID` FROM `".$wpdb->prefix ."posts` WHERE `post_parent` = '".$productId."' AND post_status = 'publish' ) ORDER BY min_variation DESC LIMIT 1";
					$multiCurrencyQueryCAMax = "SELECT post_id, meta_key, CAST(meta_value AS UNSIGNED) max_variation FROM `".$wpdb->prefix ."postmeta` WHERE meta_key = '_ca_price' AND `post_id` IN ( SELECT `ID` FROM `".$wpdb->prefix ."posts` WHERE `post_parent` = '".$productId."' AND post_status = 'publish' ) ORDER BY max_variation ASC LIMIT 1";
					$multiCurrencyQueryUSMin = "SELECT post_id, meta_key, CAST(meta_value AS UNSIGNED) min_variation FROM `".$wpdb->prefix ."postmeta` WHERE meta_key = '_us_price' AND `post_id` IN ( SELECT `ID` FROM `".$wpdb->prefix ."posts` WHERE `post_parent` = '".$productId."' AND post_status = 'publish' ) ORDER BY min_variation DESC LIMIT 1";
					$multiCurrencyQueryUSMax = "SELECT post_id, meta_key, CAST(meta_value AS UNSIGNED) max_variation FROM `".$wpdb->prefix ."postmeta` WHERE meta_key = '_us_price' AND `post_id` IN ( SELECT `ID` FROM `".$wpdb->prefix ."posts` WHERE `post_parent` = '".$productId."' AND post_status = 'publish' ) ORDER BY max_variation ASC LIMIT 1";
					
					$multiCurrencyResultsCAMin = $wpdb->get_results($multiCurrencyQueryCAMin);
					$multiCurrencyResultsCAMax = $wpdb->get_results($multiCurrencyQueryCAMax);
					$multiCurrencyResultsUSMin = $wpdb->get_results($multiCurrencyQueryUSMin);
					$multiCurrencyResultsUSMax = $wpdb->get_results($multiCurrencyQueryUSMax);
					
					update_post_meta($productId, '_us_max_regular_price_variation_id', $multiCurrencyResultsUSMax[0]->post_id);
					update_post_meta($productId, '_us_max_variation_regular_price', $multiCurrencyResultsUSMax[0]->max_variation);
					update_post_meta($productId, '_us_min_regular_price_variation_id', $multiCurrencyResultsUSMin[0]->post_id);
					update_post_meta($productId, '_us_min_variation_regular_price', $multiCurrencyResultsUSMin[0]->min_variation);
					update_post_meta($productId, '_us_max_price_variation_id', $multiCurrencyResultsUSMax[0]->post_id);
					update_post_meta($productId, '_us_max_variation_price', $multiCurrencyResultsUSMax[0]->max_variation);
					update_post_meta($productId, '_us_min_price_variation_id', $multiCurrencyResultsUSMin[0]->post_id);
					update_post_meta($productId, '_us_min_variation_price', $multiCurrencyResultsUSMin[0]->min_variation);
					update_post_meta($productId, '_ca_max_regular_price_variation_id', $multiCurrencyResultsCAMax[0]->post_id);
					update_post_meta($productId, '_ca_max_variation_regular_price', $multiCurrencyResultsCAMax[0]->max_variation);
					update_post_meta($productId, '_ca_min_regular_price_variation_id', $multiCurrencyResultsCAMin[0]->post_id);
					update_post_meta($productId, '_ca_min_variation_regular_price', $multiCurrencyResultsCAMin[0]->min_variation);
					update_post_meta($productId, '_ca_max_price_variation_id', $multiCurrencyResultsCAMax[0]->post_id);
					update_post_meta($productId, '_ca_max_variation_price', $multiCurrencyResultsCAMax[0]->max_variation);
					update_post_meta($productId, '_ca_min_price_variation_id', $multiCurrencyResultsCAMin[0]->post_id);
					update_post_meta($productId, '_ca_min_variation_price', $multiCurrencyResultsCAMin[0]->min_variation);
					
					$swatches = array();
					foreach($attributes as $attribute){
						$attrName = 'pa_' . strtolower($attribute["name"]);
						$attrOptions = $attribute["options"];
			
						$swatchOptions = array();
						foreach($attrOptions as $attrOption){
							$swatchImgId = 0;

							$styleColorSwatchImgSrc = $swatchImgArr[$attrOption]["imgSrc"];
							$fnameForSwatch = $swatchImgArr[$attrOption]["imgName"];
							
							$swatchHeaders=get_headers(str_replace(' ','%20',$styleColorSwatchImgSrc)); 
							if (! stripos($swatchHeaders[0],"200 OK")){
								$styleColorSwatchImgId = 0;
							}else{
								$uploaddir = wp_upload_dir();
								$uploadfile = $uploaddir['path'] . '/' . str_replace(" ","-",$fnameForSwatch);
								$wp_filetype = wp_check_filetype(basename($fnameForSwatch), null );
								$temp_file = download_url( $styleColorSwatchImgSrc, 5 );
								$file = array(
									'name'     => $fnameForSwatch, // ex: wp-header-logo.png
									'type'     => $wp_filetype["type"],
									'tmp_name' => $temp_file,
									'error'    => 0,
									'size'     => filesize($temp_file),
								);
								$overrides = array(
									'test_form' => false,
									'test_size' => true,
								);
								// Move the temporary file into the uploads directory
								$results = wp_handle_sideload( $file, $overrides );
								@unlink( $tmp_file );
								$attachment = array(
									'post_mime_type' => $wp_filetype["type"],
									'post_title' => str_replace(" ","-",$fnameForSwatch),
									'post_content' => '',
									'post_status' => 'inherit'
								);
								
								$swatchImgId = wp_insert_attachment( $attachment, $uploadfile );
							}

							if(!empty($swatchImgId)){
								$swtType = 'image';
								$swtColor = '#FFFFFF';
								$swtImgId = $swatchImgId;
							}else{
								$swtType = 'color';
								$swtColor = '#FFFFFF';
								$swtImgId = '0';
							}
							$attrSlug = sanitize_title($attrOption);
							$swatchOption = array(
								'type' => $swtType, // color / image
								'color' => $swtColor, // color code
								'image' => $swtImgId, // attachment type post id
							);
							$swatchOptions[md5($attrSlug)] = $swatchOption;
						}
						if($attrName == 'pa_color'){$opType = 'product_custom';}else{$opType = 'default';}
						$swatch = array(
							'type' => $opType,
							'layout' => 'default',
							'size' => 'swatches_image_size',
							'attributes' => $swatchOptions
						);
						$swatches[md5($attrName)] = $swatch;
					}
					if ( metadata_exists( 'post', $productId, '_swatch_type_options' ) ) {
						update_post_meta($productId, '_swatch_type_options', $swatches);
					}else{
						add_post_meta( $productId, '_swatch_type_options', $swatches, true );
					}
					if ( metadata_exists( 'post', $productId, '_swatch_type' ) ) {
						update_post_meta($productId, '_swatch_type', 'pickers');
					}else{
						add_post_meta( $productId, '_swatch_type', 'pickers', true );
					}
					if ( metadata_exists( 'post', $productId, 'product_visiblity_option' ) ) {
						update_post_meta($productId, 'product_visiblity_option', 'yes');
					}else{
						add_post_meta( $productId, 'product_visiblity_option', 'yes', true );
					}
					
				}										
					
					$insertCount++;									
				}			
				
				
				// Add/update variations
				if(!empty($productId)){							
					if(!empty($ProductVariations)){
						if(!empty($ProductVariations["create"])){
							if(count($ProductVariations["create"])>0){	
								for($i=0;$i<count($ProductVariations["create"]);$i++){
									 $newVariations["create"] = $ProductVariations["create"][$i];
									 $woocommerce->post('products/'.$productId.'/variations/batch', $newVariations);
								}					   	
							}
						}						

					}					
				}
				
				if(!empty($style2Id)){
					$sbSQL = " AND style2Id='".$style2Id."'";
				}else{
					$sbSQL = " AND style2Id = ''";
				}
				
				$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";	
				$sql = "UPDATE $catalogStyle_table SET isImported = '1',updatedOn='".date("Y-m-d H:i:s")."' WHERE style1Id='".$productSKU."'".$sbSQL;		
				$wpdb->query($sql);		
				
				}
				//fclose($importLogFile);
			}
			
			$msg = "Total $insertCount styles added and $updateCount styles updated.";
			$cron_log_table = $wpdb->prefix . "importinventory_cron_import_log";	
			$sql = "INSERT INTO $cron_log_table  (last_import_datetime,records_added,records_updated,import_status,import_type) VALUES ('".date("Y-m-d H:i:s")."','".$insertCount."','".$updateCount."','Success','Style Inventory')";
			$wpdb->query($sql);
		}
						
		return $msg;	
		
	}
	
	protected function createWooProduct($productName,$productSKU){
		$post_id=NULL;
		if(!empty($productName) && !empty($productSKU)){
			$post_id = wp_insert_post( array(
				'post_author' => 1,
				'post_title' => $productName,
				'post_content' => $productName,
				'post_status' => 'publish',
				'post_type' => "product",
			) );
			wp_set_object_terms( $post_id, 'variable', 'product_type' );
			update_post_meta($post_id,'_sku',$productSKU);
			update_post_meta($post_id,'_manage_stock',true);
			update_post_meta($post_id, '_stock_status', 'instock');
			update_post_meta($post_id, '_stock', 10);
		}
		
		return $post_id;
	}
	
	protected function get_product_by_sku( $sku ) {
	  global $wpdb;
	
	  $product_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_sku' AND meta_value='%s' ORDER BY meta_id ASC LIMIT 1", $sku ) );
	
	  //if ( $product_id ) return new WC_Product( $product_id );
	  if ( $product_id ) return $product_id;
	
	  return null;
	}
	
	protected function get_product_variations_by_product_id( $productId ) {
	  global $wpdb;

	  $sql = "SELECT ID FROM $wpdb->posts WHERE post_parent='".$productId."'";								
	  $variation_ids = $wpdb->get_results($sql);

	  if ( !empty($variation_ids) ) return $variation_ids;
	
	  return null;
	}
	
	protected function getWarehouses($start=false,$max=false){
		global $wpdb;
		
		$warehouse_table = $wpdb->prefix . "importinventory_warehouses";	
		$sql = "SELECT * FROM $warehouse_table ORDER BY warehouseId ASC" ;	
		if(!empty($max)){
			$sql .= " limit ".$start.",".$max."";		
		}	
        $rows = $wpdb->get_results($sql);		
		return $rows;
		
	}
	
	protected function getCatalogs($isImported='All',$start=false,$max=false){
		global $wpdb;
		
		$subSql='';
		if($isImported == "1"){
			$subSql=" where isImported = '1'";
		}else if($isImported == "0"){
			$subSql=" where isImported = '0'";
		}
		
		$catalog_table = $wpdb->prefix . "importinventory_catalogs";	
		$sql = "SELECT * FROM $catalog_table $subSql ORDER BY catalogId ASC" ;	
		if(!empty($max)){
			$sql .= " limit ".$start.",".$max."";		
		}		
        $rows = $wpdb->get_results($sql);		
		return $rows;
		
	}
	
	protected function getDistinctCatalogStyles($isImported='All'){
		global $wpdb;
		
		$subSql='';
		if($isImported == "1"){
			$subSql=" where isImported = '1'";
		}else if($isImported == "0"){
			$subSql=" where isImported = '0'";
		}
		
		$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";			
		$sql = "SELECT style1Id, style2Id FROM $catalogStyle_table $subSql GROUP BY style1Id, style2Id ORDER BY catalogStyleId ASC" ;			
        $rows = $wpdb->get_results($sql);		
		return $rows;
		
	}
	
	protected function getCatalogStyles($start=false,$max=false){
		global $wpdb;
				
		$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles styles";	
		$catalog_table = $wpdb->prefix . "importinventory_catalogs catalog";					
		$sql = "SELECT styles.*,catalog.catalogCode FROM $catalogStyle_table,$catalog_table where styles.catalogId = catalog.catalogId GROUP By styles.`style1Id` ORDER BY styles.catalogStyleId ASC" ;
		if(!empty($max)){
			$sql .= " limit ".$start.",".$max."";		
		}			
        $rows = $wpdb->get_results($sql);		
		return $rows;
		
	}
	
	protected function getAccessToken(){		
		if(isset($_SESSION["AuthToken"]) && $_SESSION["AuthToken"] != ''){
			$autheticationToken = $_SESSION["AuthToken"];
		}else{			
			$URI="CustomerUserAuthentication/Login";		
			$CustomerUserEmailAddress = get_option('CustomerUserEmailAddress');
			$Password = get_option('Password');
			$ApplicationCode = get_option('ApplicationCode');
			$MasterDivisionNo = get_option('MasterDivisionNo');
			
			$Params = array(
			   "CustomerUserEmailAddress" => $CustomerUserEmailAddress,
			   "Password" => $Password,
			   "ApplicationCode" => $ApplicationCode,
			   "MasterDivisionNo" => $MasterDivisionNo
			);
			
			$responseData = $this->callMomentisAPI($URI,false,"POST",$Params);
			if(!empty($responseData)){
				$responseData = json_decode($responseData, TRUE);
				$autheticationToken = $responseData[0]["authenticationToken"];
			}else{
				$autheticationToken =false;
			}			
			$_SESSION["AuthToken"]=$autheticationToken;
		}		
		return $autheticationToken;
		
	}
	
	// Fetch Fucntions	
	protected function fetchWarehouses(){
		global $wpdb;		
		$autheticationToken = $this->getAccessToken();
		$msg=false;
		$filePath= dirname(__FILE__) . '/json/warehouse/warehouses.json';		
		if(!empty($autheticationToken)){			
			$URI="Warehouses/All";
			$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);	
			if($responseData){
				$fp = fopen($filePath, 'w');
				fwrite($fp, $responseData);
				fclose($fp);			
				$msg = $this->importWarehouses();			
			}
		}
		return $msg;
	}
	
	protected function fetchCatalogs(){
		global $wpdb;		
		$autheticationToken = $this->getAccessToken();
		$msg=false;
		$ApplicationCode = get_option('ApplicationCode');
		$filePath= dirname(__FILE__) . '/json/catalogs/catalogs.json';		
		if(!empty($autheticationToken)){			
			$URI="catalogsformarket/search?applicationCode=".$ApplicationCode;
			$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);	
			if($responseData){
				$fp = fopen($filePath, 'w');
				fwrite($fp, $responseData);
				fclose($fp);			
				$msg = $this->importCatalogs();			
			}
		}
		return $msg;
	}
	
	protected function fetchCatalogStyles(){		
		global $wpdb;
		$autheticationToken = $this->getAccessToken();
		$msg=false;
		$catalogs = $this->getCatalogs(1);
			
			if(count($catalogs) > 0){
				foreach ($catalogs as $catalog) { 			 
					$catalogCode = $catalog->catalogCode;
					$catalogId = $catalog->catalogId;
					
					$filePath= dirname(__FILE__) . '/json/catalogstyles/catalogstyles_'.$catalogCode.'.json';
					if(!empty($autheticationToken)){			
						$URI="catalogsformarketstyles/catalogstylesavailabletoorder?catalogcode=".$catalogCode;
						$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);													
						if($responseData){
							$fp = fopen($filePath, 'w');
							fwrite($fp, $responseData);
							fclose($fp);	
							
							$catalog_table = $wpdb->prefix . "importinventory_catalogs";	
							$sql = "UPDATE $catalog_table SET isImported = '0' WHERE catalogCode='".$catalogCode."'" ;
							$wpdb->query($sql);
						}
					}					
				}				
				$msg = $this->importCatalogStyles();		
			}			
		return $msg;
	}
	
	protected function fetchCatalogStylesAvailable(){		
		global $wpdb;
		$autheticationToken = $this->getAccessToken();
		$msg=false;
		$catalogStyles = $this->getDistinctCatalogStyles(1);
			
			if(count($catalogStyles) > 0){
				foreach ($catalogStyles as $catalogStyle) { 
					$productSKU = $catalogStyle->style1Id;
					$style2Id = $catalogStyle->style2Id;
					
					if(1){
						if(!empty($style2Id)){
							$subSQL = " AND styles.style2Id='".$style2Id."' ";
						}else{
							$subSQL = " AND styles.style2Id = '' ";
						}
					$catalogCode = $wpdb->get_var("SELECT catalogs.catalogCode FROM ".$wpdb->prefix."importinventory_catalogs catalogs, ".$wpdb->prefix."importinventory_catalogstyles styles WHERE styles.style1Id='".$productSKU."' ".$subSQL." AND styles.catalogId = catalogs.catalogId GROUP BY styles.catalogId");
										
					$filePathStyleAvailableStock = dirname(__FILE__) . '/json/styleavailable/StyleAvailable_'.$productSKU.$style2Id.'.json';
					$filePathCatalogStyleAvailableToOrderCA = dirname(__FILE__) . '/json/styleavailable/CatalogStyleAvailableToOrder_'.$productSKU.$style2Id.'.json';
					$filePathCatalogStyleAvailableToOrderUS = dirname(__FILE__) . '/json/styleavailable/CatalogStyleAvailableToOrder_'.$productSKU.$style2Id.'_US.json';
					if(!empty($autheticationToken)){
						$noResponse = 0;						
						$URI="styleinventory/StyleAvailableNow?style1ID=".$productSKU."&style2ID=".$style2Id."&warehousenumbers=01";
						$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);
						if($responseData){

							$fp = fopen($filePathStyleAvailableStock, 'w');
							fwrite($fp, $responseData);
							fclose($fp);
							$noResponse++;	
						}
						
						$responseData = '';
						$URI="catalogsformarketstyles/catalogstylesavailabletoorder?catalogcode=".$catalogCode."&style1ID=".$productSKU."&stylePricingCountryCode=CA";						
						$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);
						if($responseData){
							
							$catalogAvailalbleStyleDataArray = json_decode($responseData,true);													
							$tempArr = $catalogAvailalbleStyleDataArray["lines"];
							$catalogAvailalbleStyleData = array_uintersect($tempArr, array(array("style" => array("style1ID" => $productSKU))), 'compareDeepValue');							
							array_splice($catalogAvailalbleStyleData, 0, 0);
							$responseData = json_encode($catalogAvailalbleStyleData);

							$fp = fopen($filePathCatalogStyleAvailableToOrderCA, 'w');
							fwrite($fp, $responseData);
							fclose($fp);	
							$noResponse++;
						}
						
						$responseData = '';
						$URI="catalogsformarketstyles/catalogstylesavailabletoorder?catalogcode=".$catalogCode."&style1ID=".$productSKU."&stylePricingCountryCode=US";						
						$responseData = $this->callMomentisAPI($URI,$autheticationToken,"GET",false);
						if($responseData){
							
							$catalogAvailalbleStyleUSDataArray = json_decode($responseData,true);													
							$tempArrUS = $catalogAvailalbleStyleUSDataArray["lines"];
							$catalogAvailalbleStyleUSData = array_uintersect($tempArrUS, array(array("style" => array("style1ID" => $productSKU))), 'compareDeepValue');							
							array_splice($catalogAvailalbleStyleUSData, 0, 0);
							$responseData = json_encode($catalogAvailalbleStyleUSData);

							$fp = fopen($filePathCatalogStyleAvailableToOrderUS, 'w');
							fwrite($fp, $responseData);
							fclose($fp);	
							$noResponse++;
						}
						
						if($noResponse==3){
							if(!empty($style2Id)){
								$sbSQL = " AND style2Id='".$style2Id."' ";
							}else{
								$sbSQL = " AND style2Id = '' ";
							}
						
							$catalogStyle_table = $wpdb->prefix . "importinventory_catalogstyles";	
							$sql = "UPDATE $catalogStyle_table SET isImported = '0' WHERE style1Id='".$productSKU."'".$sbSQL ;		
							$wpdb->query($sql);
						}
					}					
				}
			}				
			}			
		return $msg;
	}
	
	protected function callMomentisAPI($URI,$autheticationToken=false,$requestMethod="GET",$Params=false){

		
		$MomentisAPIUrl = get_option('MomentisAPIUrl');
	    
		if($URI == "CustomerUserAuthentication/Login"){	
			$headers = array('Uri-Environment: alp01/alphiliveshopify/',
					  'accept-encoding: gzip,deflate',
					  'Content-Type: application/json'
			);
		}else{
			$headers = array('Uri-Environment: alp01/alphiliveshopify/',
					  'accept-encoding: gzip,deflate',
					  'Content-Type: application/json',
					  'Authentication-Token-Type: customer',
					  'Authentication-Token: '.$autheticationToken
			);
		}
		
		if(($URI != "CustomerUserAuthentication/Login") && empty($autheticationToken)){			
			return false;
		}
		
		$apiURI = $MomentisAPIUrl.$URI;
		$ch = curl_init();  
		curl_setopt($ch,CURLOPT_URL,$apiURI);
		curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);		
		curl_setopt($ch,CURLOPT_HTTPHEADER, $headers); 
		if($requestMethod == "POST"){
			curl_setopt($ch,CURLOPT_POST, 1);
			curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($Params) );  
		}		
		curl_setopt($ch,CURLOPT_ENCODING, 'identity');
		$output=curl_exec($ch); 
		$status = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
				
		if($status == 200) {			
			return $output;
		}else{
			return false;
		}
	}
	
	/**
	 * A function for pagination. 
	 * Returns pagination HTML.
	*/
	public function pagination($totalposts,$p,$lpm1,$prev,$next,$pageName,$otherData='') {		
		$adjacents = 3;
		if($totalposts > 1)
		{
			if(!empty($otherData)){
				$pageName = $pageName."&".$otherData;
			}
			$pagination .= "<div class='pagination_container'>";
			//previous button
			if ($p > 1)
			$pagination.= "<a href=\"?page=".$pageName."&pg=$prev\">Previous</a> ";
			else
			$pagination.= "<span class=\"disabled\">Previous</span> ";
			if ($totalposts < 7 + ($adjacents * 2)){
				for ($counter = 1; $counter <= $totalposts; $counter++){
					if ($counter == $p)
					$pagination.= "<span class=\"current\">$counter</span>";
					else
					$pagination.= " <a href=\"?page=".$pageName."&pg=$counter\">$counter</a> ";}
			}elseif($totalposts > 5 + ($adjacents * 2)){
				if($p < 1 + ($adjacents * 2)){
					for ($counter = 1; $counter < 4 + ($adjacents * 2); $counter++){
						if ($counter == $p)
						$pagination.= " <span class=\"current\">$counter</span> ";
						else
						$pagination.= " <a href=\"?page=".$pageName."&pg=$counter\">$counter</a> ";
					}
					$pagination.= "<a href='javascript:;'> ... </a> ";
					//$pagination.= " <a href=\"?page=".$pageName."&pg=$lpm1\">$lpm1</a> ";
					$pagination.= " <a href=\"?page=".$pageName."&pg=$totalposts\">$totalposts</a> ";
				}
				//in middle; hide some front and some back
				elseif($totalposts - ($adjacents * 2) > $p && $p > ($adjacents * 2)){
					$pagination.= " <a href=\"?page=".$pageName."&pg=1\">1</a> ";
					$pagination.= " <a href=\"?page=".$pageName."&pg=2\">2</a> ";
					$pagination.= "<a href='javascript:;'> ... </a>";
					for ($counter = $p - $adjacents; $counter <= $p + $adjacents; $counter++){
						if ($counter == $p)
						$pagination.= " <span class=\"current\">$counter</span> ";
						else
						$pagination.= " <a href=\"?page=".$pageName."&pg=$counter\">$counter</a> ";
					}
					$pagination.= "<a href='javascript:;'> ... </a>";
					//$pagination.= " <a href=\"?page=".$pageName."&pg=$lpm1\">$lpm1</a> ";
					$pagination.= " <a href=\"?page=".$pageName."&pg=$totalposts\">$totalposts</a> ";
				}else{
					$pagination.= " <a href=\"?page=".$pageName."&pg=1\">1</a> ";
					$pagination.= " <a href=\"?page=".$pageName."&pg=2\">2</a> ";
					$pagination.= "<a href='javascript:;'> ... </a> ";
					for ($counter = $totalposts - (2 + ($adjacents * 2)); $counter <= $totalposts; $counter++){
						if ($counter == $p)
						$pagination.= " <span class=\"current\">$counter</span> ";
						else
						$pagination.= " <a href=\"?page=".$pageName."&pg=$counter\">$counter</a> ";
					}
				}
			}
			if ($p < $counter - 1)
			$pagination.= " <a href=\"?page=".$pageName."&pg=$next\">Next</a>";
			else
			$pagination.= " <span class=\"disabled\">Next</span>";
			$pagination.= "\n";
		}
		return $pagination;
    }
}

new WP_Import_Inventory();
?>