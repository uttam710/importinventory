<?php
$wp_importevents = new WP_Import_Events();
$paginationLimit =  $wp_importevents->paginationLimit;

$wpa_get_last_cron_run = $wp_importevents->wpa_get_last_cron_run();
$pageName="importevents-importdata";
$max = $paginationLimit;
$p = filter_input(INPUT_GET, 'pg') ? absint(filter_input(INPUT_GET, 'pg')) : 1;
$limit = ($p - 1) * $max;
$prev = $p - 1;
$next = $p + 1;
$limits = (int)($p - 1) * $max;
?>
<div class="wrap">
  <span class='opt-title'><?php echo __( 'Import Inventory', 'importinventory' ); ?></span>
   <?php   if (!empty($update_message)){ echo $update_message;}   ?>
  		<?php
		 $total_logs = $wp_importevents->wpa_get_log_count();		 
         $importlogs = $wp_importevents->wpa_get_logs($limits,$max);
        ?>     
 		<div class="tablenav top">
            <div class="alignleft actions">
            	&nbsp;
            </div>
            <div class="totalChannelDiv">
            	&nbsp;
            </div>
            <br class="clear">
        </div> 
        <div>
             <form action="<?php echo str_replace( '%7E', '~', $_SERVER['REQUEST_URI']); ?>" method="post" name="settings_form" id="settings_form">
                <table width="1004" class="form-table" >
                  <tbody>
                  <tr>
                      <th><?php esc_html_e('Enable/Disable Event Import:')?> </th>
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
                      <th><?php esc_html_e('Import Schedule:')?> </th>
                      <td>
                        <?php $import_schedule_type = get_option('import_schedule_type');?>
                        <select name="import_schedule_type">
                            <option value="Every Day" <?php if($import_schedule_type == "Every Day") {echo "Selected";}?>>Every Day</option>
                            <option value="Every Week" <?php if($import_schedule_type == "Every Week") {echo "Selected";}?>>Every Week</option>
                            <option value="Twice a Week" <?php if($import_schedule_type == "Twice a Week") {echo "Selected";}?>>Twice a Week</option>
                            <option value="Every Month" <?php if($import_schedule_type == "Every Month") {echo "Selected";}?>>Every Month</option>
                            <option value="Twice a Month" <?php if($import_schedule_type == "Twice a Month") {echo "Selected";}?>>Twice a Month</option>
                        </select>                
                      </td>
                    </tr>
                    <tr>
                      <th><?php esc_html_e('Next Import Date:')?> </th>
                      <td>
                        <?php 
                        $next_import_datetime = get_option('next_import_datetime');
                        if(!empty($next_import_datetime)){
                            echo date("d-M-Y",strtotime($next_import_datetime))." 00:00:00";
                        }else{
                            echo "-";
                        }
                        ?>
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
    	<div class="">      
         	 <div class="import_btn_div">
             	<input type="button" class="button-primary" value="Import Events" name="import_events_btn" id="import_events_btn" onclick="javascript:document.viewMessages.actToDo.value='importEvents';document.viewMessages.submit();;" />
             </div>
             <div class="pagination pagination_div">             
                &nbsp;
             </div>
         </div>
 <form name="viewMessages" id="viewMessages" action="<?php echo admin_url( 'admin.php?page=importevents-importdata' )?>" method="post">
 <input type="hidden" name="log_id" value="">

 </form>
</div>