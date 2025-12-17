<?php
$wp_importinventory = new WP_Import_Inventory();

if (! function_exists( 'curl_init' ) ) {
  esc_html_e('This plugin requires the CURL PHP extension');
	return false;
}

if (! function_exists( 'json_decode' ) ) {
	esc_html_e('This plugin requires the JSON PHP extension');
	return false;
}



  // Save access code
  if ( isset( $_POST["save_code"]) ) {
	  $update_message='';	 
		//if(isset($_POST["CustomerUserEmailAddress"]) and isset($_POST["import_schedule_type"])){
			if( $wp_importinventory->wpa_save_data( $_POST )){
				$update_message = '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Configuration saved successfully.</strong></p></div>';
		//}	
    }
  }

// Clear Authorization and other data
  if (isset($_POST[ "clear" ])) {
delete_option( 'CustomerUserEmailAddress' );   
delete_option( 'Password' );   
delete_option( 'ApplicationCode' );   
delete_option( 'MasterDivisionNo' );    
delete_option( 'import_schedule_type' );
    $update_message = '<div id="setting-error-settings_updated" class="updated settings-error below-h2"> 
                        <p><strong>Configuration information cleared. Add valid configuration values to keep the plugin working.</strong></p></div>';
  }

$CustomerUserEmailAddress = get_option('CustomerUserEmailAddress');
$Password = get_option('Password');
$ApplicationCode = get_option('ApplicationCode');
$MasterDivisionNo = get_option('MasterDivisionNo');
$MomentisAPIUrl = get_option('MomentisAPIUrl');
$CustomerKey = get_option('CustomerKey');
$CustomerSecret = get_option('CustomerSecret');

$notification_message='';
if(empty($CustomerUserEmailAddress) && empty($Password) && empty($ApplicationCode) && empty($MasterDivisionNo)){
	$notification_message = '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Add "CustomerUserEmailAddress" , "Password", "Application Code" and "Master Division No" to keep the plugin working.</strong></p></div>';
}else{
	if(empty($CustomerUserEmailAddress)){
		$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Add valid "CustomerUserEmailAddress" to keep the plugin working.</strong></p></div>';
	}
	if(empty($Password)){
		$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Add valid "Password" to keep the plugin working.</strong></p></div>';
	}
	if(empty($ApplicationCode)){
		$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Add valid "Application Code" to keep the plugin working.</strong></p></div>';
	}
	if(empty($MasterDivisionNo)){
		$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Add valid "Master Division No" to keep the plugin working.</strong></p></div>';
	}
}
if(empty($CustomerKey)){
	$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>The valid value of "Customer Key" is required.</strong></p></div>';
}

if(empty($CustomerSecret)){
	$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>The valid value of "Customer Secret" is required.</strong></p></div>';
}

if(empty($MomentisAPIUrl)){
	$notification_message .= '<div id="setting-error-settings_updated" class="updated settings-error below-h2"><p><strong>Add valid "API URL" to keep the plugin working.</strong></p></div>';
}
?>
<style>
#footer-thankyou{
display:none;
}
</style>
<div class="wrap" style="margin-bottom:30px;">
  <span class="opt-title"><?php echo __( 'Import Inventory Configuration', 'importinventory'); ?></span>
  <?php   if (!empty($notification_message)){ echo $notification_message;}  
  		  else if (!empty($update_message)) {echo $update_message; } ?>
  <form action="<?php echo str_replace( '%7E', '~', $_SERVER['REQUEST_URI']); ?>" method="post" name="settings_form" id="settings_form">
        <table width="1004" class="form-table" >
          <tbody>
          <tr>
              <th><?php esc_html_e('Enable/Disable Inventory Import:')?> </th>
            <td>
              	<?php $import_cron_status = get_option('import_cron_status');?>
                <select name="import_cron_status">
               	  <option value="Enable" <?php if($import_cron_status == "Enable") {echo "Selected";}?>>Enable</option>
                <option value="Disable" <?php if($import_cron_status == "Disable") {echo "Selected";}?>>Disable</option>
                </select>  
                <br>Note: Selection of the "Disable" option will stop importing the inventory from Momentis.
              </td>
            </tr>
         	<tr>
              <th><?php esc_html_e('Customer/User Email Address:')?> </th>
              <td>
                <input type="text" name="CustomerUserEmailAddress" value="<?php echo get_option('CustomerUserEmailAddress');?>" style="width:450px;"/>
                <br>Note: "CustomerUserEmailAddress" from Momentis. 
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e('Password:')?> </th>
              <td>
                <input type="password" name="Password" value="<?php echo get_option('Password');?>" style="width:450px;"/>
                <br>Note: "Password" from Momentis. 
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e('Application Code:')?> </th>
              <td>
                <input type="text" name="ApplicationCode" value="<?php echo get_option('ApplicationCode');?>" style="width:450px;"/>
                <br>Note: "ApplicationCode" from Momentis. 
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e('Master Division No:')?> </th>
              <td>
                <input type="text" name="MasterDivisionNo" value="<?php echo get_option('MasterDivisionNo');?>" style="width:450px;"/>
                <br>Note: "MasterDivisionNo" from Momentis. 
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e('API URL:')?> </th>
              <td>
              	<input type="text" name="MomentisAPIUrl" value="<?php echo get_option('MomentisAPIUrl');?>" style="width:450px;"/>
                <br>Note: Momentis API URL.               
              </td>
            </tr>  
            <tr>
            	<td colspan="2" style="padding-left:0px"> <span class="opt-title"><?php echo __( 'WooCommerce API Configuration', 'importinventory'); ?></span><br><span><strong>Note:</strong> <a href="https://docs.woocommerce.com/document/woocommerce-rest-api/" target="_blank">Click Here</a> to know how to get the WooCommerce API Keys.</span></td>
            </tr>    
            <tr>
              <th><?php esc_html_e('Customer Key:')?> </th>
              <td>
              	<input type="text" name="CustomerKey" value="<?php echo get_option('CustomerKey');?>" style="width:450px;"/>
              </td>
            </tr>  
            <tr>
              <th><?php esc_html_e('Customer Secret:')?> </th>
              <td>
              	<input type="text" name="CustomerSecret" value="<?php echo get_option('CustomerSecret');?>" style="width:450px;"/>
              </td>
            </tr>        
            <tr>
              <td>&nbsp;</td>
              <td>
                <p class="submit">
                  <input type="submit" class="button-primary" value = "Save Changes" name = "save_code" />
                </p>
              </td>
            </tr>
          </tbody>
        </table>
  </form>
</div>
</div>
</div>