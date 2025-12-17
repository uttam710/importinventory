<?php
$wp_importinventory = new WP_Import_Inventory();
$paginationLimit =  $wp_importinventory->paginationLimit;

if(isset($_POST['actToDo']) && $_POST['actToDo'] != ''){
	
	if($_POST['actToDo'] == "LogDelete"){
		$log_id = $_POST['log_id'];
		$wp_importinventory->wpsh_delelteLog($log_id);
		 $update_message = 'An import log has been removed successfully.';
	}else if ($_POST['actToDo'] == "importWarehouses"){
		$update_message = $wp_importinventory->fetchWarehouses();
	}else if ($_POST['actToDo'] == "importCatalogs"){
		$update_message = $wp_importinventory->fetchCatalogs();
	}else if ($_POST['actToDo'] == "importCatalogStyles"){
		$update_message = $wp_importinventory->fetchCatalogStyles();
	}else if ($_POST['actToDo'] == "importStyleInventory"){
		$update_message = $wp_importinventory->fetchCatalogStylesAvailable();
	}
}

$wpa_get_last_cron_run = $wp_importinventory->wpa_get_last_cron_run();
$pageName="importinventory-importdata";
$max = $paginationLimit;
$p = filter_input(INPUT_GET, 'pg') ? absint(filter_input(INPUT_GET, 'pg')) : 1;
$limit = ($p - 1) * $max;
$prev = $p - 1;
$next = $p + 1;
$limits = (int)($p - 1) * $max;
?>
<div class="wrap">
  <span class='opt-title'><?php echo __( 'Import History', 'importinventory' ); ?></span>  
  		<?php
		 $total_logs = $wp_importinventory->wpa_get_log_count();		 
         $importlogs = $wp_importinventory->wpa_get_logs($limits,$max);
        ?>     
 		<div class="tablenav top">
            <div class="alignleft actions">
            	<?php if(!empty($update_message)){?>
               		 <div id="setting-error-settings_updated" class="updated settings-error below-h2"> 
                		 <p><strong><?php echo $update_message;?></strong></p>
                     </div>               
                <?php }?>
            </div>
            <div class="totalChannelDiv">
            	<?php if(!empty($total_logs)) {?>Total Logs: <?php echo $total_logs?> <?php }?>&nbsp;
            </div>
            <br class="clear">
        </div>    
        
         <!-- Tab links -->
            <div class="tab">
              <button class="tablinks" onclick="location.href='admin.php?page=importinventory-warehouses'">Warehouse</button>
              <button class="tablinks" onclick="location.href='admin.php?page=importinventory-catalogs'">Catalogs</button>
              <button class="tablinks" onclick="location.href='admin.php?page=importinventory-catalogstyles'">Catalog Styles</button>
            </div>
            
            <!-- Tab content -->
            <div id="London" class="tabcontent">
              <h3>London</h3>
              <p>London is the capital city of England.</p>
            </div>
            
            <div id="Paris" class="tabcontent">
              <h3>Paris</h3>
              <p>Paris is the capital of France.</p>
            </div>
            
            <div id="Tokyo" class="tabcontent">
              <h3>Tokyo</h3>
              <p>Tokyo is the capital of Japan.</p>
            </div>   
       <?php if($total_logs > 0) {?>
        <table class='wp-list-table widefat fixed striped posts'>
            <tr>
            	<th width="5%" style="text-align:center"><input type="checkbox" name="CheckAll" id="CheckAll" value="1"></th>
                <th width="10%"><b>Sr.No</b></th>
				<th width="15%" class="manage-colum"><b>Last Imported On</b></th>
                <th width="15%" class="manage-column"><b>Records Added</b></th>
                <th width="15%" class="manage-column"><b>Records Updated</b></th>
				<th width="15%" class="manage-column"><b>Import Status</b></th>
				<th width="15%"  class="manage-column"><b>Import Type</b></th>			
                <th width="15%"  class="manage-column"><b>Action</b></th>				
            </tr>
			
            <?php
			$i=($limit+1);			
			 foreach ($importlogs as $importlog) { 			 
			 ?>
                <tr>
                	  <td style="text-align:center"><input type="checkbox" name="chatroom_check" id="chatroom_check_<?php echo $importlog->log_id ?>" value="<?php echo $importlog->log_id ?>" class="MycheckBox"></td>
                    <td class="ss-list-width"><?php echo $i++; ?></td>
					<td  class="ss-list-width"><?php if($importlog->last_import_datetime) {echo date("M, d Y H:i:s",strtotime($importlog->last_import_datetime)) ; } else{ echo "-"; } ?> </td>
					<td class="ss-list-width" align="center"><?php echo $importlog->records_added ?></td>
					<td class="ss-list-width" align="center"><?php echo $importlog->records_updated ?></td>	
                    <td class="ss-list-width" align="center"><?php echo $importlog->import_status ?></td>	
                    <td class="ss-list-width"><?php echo $importlog->import_type ?></td>	
                    <td class="ss-list-width"><a href="javascript:;" onclick="if(confirm('Are you sure you want to remove the log?')){ document.viewMessages.log_id.value='<?php echo $importlog->log_id ?>'; document.viewMessages.actToDo.value='LogDelete';document.viewMessages.submit(); }">Delete</a></td>					
                </tr>
            <?php } ?>
        </table>                 
         
       <?php }else{?>     
       <table class='wp-list-table widefat fixed'>
          <tr>
          	 <td><div id="setting-error-settings_updated" class="updated settings-error below-h2">
        	<p><strong><?php  print(_e( 'Import history not available.', 'importinventory' )); ?></strong></p> 
        </div>   </td>
          </tr>
       </table>    
 	 <?php }?>
     <div class="">      
         <div class="delete_btn_div">
                <input type="button" class="button-primary" value="Delete Logs" name="delete_log_btn" id="delete_log_btn" onclick="deleteMessages();" />
         </div>
         <div class="pagination pagination_div">             
             <?php             
                 $totalposts = ceil($total_logs / $max);
                 $lpm1 = $total_logs - 1;
                 echo $wp_importinventory->pagination($totalposts,$p,$lpm1,$prev,$next,$pageName);                 
             ?>
         </div>
     </div>          
     <div class="">      
         <div class="import_btn_div">
         <input type="button" class="button-primary" value="Import Warehouses" name="import_events_btn" id="import_events_btn" onclick="javascript:document.viewMessages.actToDo.value='importWarehouses';document.viewMessages.submit();" />&nbsp;&nbsp;<input type="button" class="button-primary" value="Import Catalogs" name="import_catalog_btn" id="import_catalog_btn" onclick="javascript:document.viewMessages.actToDo.value='importCatalogs';document.viewMessages.submit();" />&nbsp;&nbsp;<input type="button" class="button-primary" value="Import Catalog Styles" name="import_catalogStyle_btn" id="import_catalogStyle_btn" onclick="javascript:document.viewMessages.actToDo.value='importCatalogStyles';document.viewMessages.submit();" />&nbsp;&nbsp;<input type="button" class="button-primary" value="Import Style Inventory" name="import_styleInventory_btn" id="import_styleInventory_btn" onclick="javascript:document.viewMessages.actToDo.value='importStyleInventory';document.viewMessages.submit();" />
         </div>             
    </div>  
 <form name="viewMessages" id="viewMessages" action="<?php echo admin_url( 'admin.php?page=importinventory-importdata' )?>" method="post">
 <input type="hidden" name="log_id" value="">
 <input type="hidden" name="actToDo" value="">
 <input type="hidden" name="manI" value="<?php echo $_REQUEST['manI']?>">
 </form>
</div>