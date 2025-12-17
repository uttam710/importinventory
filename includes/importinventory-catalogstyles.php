<?php
$wp_importinventory = new WP_Import_Inventory();
$paginationLimit =  $wp_importinventory->paginationLimit;

if(isset($_POST['actToDo']) && $_POST['actToDo'] != ''){
	
	if($_POST['actToDo'] == "recordDelete"){
		$log_id = $_POST['log_id'];
		$wp_importinventory->wpsh_deleteCatalogStyle($log_id);
		 $update_message = 'Catalog Styles have been removed successfully.';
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
$pageName="importinventory-catalogstyles";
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
		 $total_records = $wp_importinventory->wpa_get_catalogstyle_count();		 
         $catalogStyles = $wp_importinventory->getCatalogStyles($limits,$max);
        ?>  
        <div class="top">
        <?php if(!empty($update_message)){?>
            <div class="alignleft actions">            
                     <div id="setting-error-settings_updated" class="updated settings-error below-h2"> 
                         <p><strong><?php echo $update_message;?></strong></p>
                     </div>                           
            </div>
        <?php }?>
        &nbsp;</div>
 			
         <!-- Tab links -->
            <div class="tab">
              <button class="tablinks" onclick="location.href='admin.php?page=importinventory-warehouses'">Warehouses</button>
              <button class="tablinks" onclick="location.href='admin.php?page=importinventory-catalogs'">Catalogs</button>
              <button class="tablinks active" onclick="location.href='admin.php?page=importinventory-catalogstyles'">Catalog Styles</button>
            </div>
            
            <!-- Tab content -->
             <div id="Warehouses" class="tabcontent">
              <h3>Warehouses</h3>              
            </div>
            
             <div id="Catalogs" class="tabcontent">
              <h3>Catalogs</h3>             
            </div>   
            
            <div id="Catalogstyles" class="tabcontent active">
            	<div class="top">
                     <div class="alignleft actions" style="padding: 10px 10px;">Note: Catalog Styles will be imported automatically <strong>every four hours</strong>. </div>
                    <div class="totalChannelDiv">
                         <?php if(!empty($total_records)) {?>Total Records: <?php echo $total_records?> <?php }?>&nbsp;
                    </div>
                    <br class="clear">
                </div>
				<?php if($total_records > 0) {?>
    <table class='wp-list-table widefat fixed striped posts'>
        <tr>
            <th width="5%" style="text-align:center"><input type="checkbox" name="CheckAll" id="CheckAll" value="1"></th>
            <th width="10%"><b>Sr.No</b></th>
            <th width="15%" class="manage-colum"><b>Catalog Style ID</b></th>
            <th width="15%"  class="manage-column"><b>Total Sizes</b></th>			
            <th width="15%" class="manage-column"><b>Catalog Name</b></th>
            <th width="15%" class="manage-column"><b>Added On</b></th>
            <th width="15%" class="manage-column"><b>Updated On</b></th>            
            <th width="15%"  class="manage-column"><b>Action</b></th>				
        </tr>
        
        <?php
        $i=($limit+1);			
         foreach ($catalogStyles as $catalogStyle) { 			 
         ?>
            <tr>
                  <td style="text-align:center"><input type="checkbox" name="chatroom_check" id="chatroom_check_<?php echo $catalogStyle->style1Id ?>" value="<?php echo $catalogStyle->style1Id ?>" class="MycheckBox"></td>
                <td class="ss-list-width"><?php echo $i++; ?></td>
                <td  class="ss-list-width"><?php echo $catalogStyle->style1Id ?></td>
                <td class="ss-list-width" align="center"><?php echo $catalogStyle->sizeCount ?></td>
                <td class="ss-list-width" align="center"><?php echo $catalogStyle->catalogCode ?></td>	
                <td class="ss-list-width"><?php if($catalogStyle->addedOn) {echo date("M d Y H:i:s",strtotime($catalogStyle->addedOn)) ; } else{ echo "-"; } ?></td>	
                <td class="ss-list-width"><?php if($catalogStyle->updatedOn) {echo date("M d Y H:i:s",strtotime($catalogStyle->updatedOn)) ; } else{ echo "-"; } ?></td>	
                <td class="ss-list-width"><a href="javascript:;" onclick="if(confirm('Are you sure you want to remove the record?')){ document.viewMessages.log_id.value='<?php echo $catalogStyle->style1Id ?>'; document.viewMessages.actToDo.value='recordDelete';document.viewMessages.submit(); }">Delete</a></td>					
            </tr>
        <?php } ?>
    </table>                 
     
   <?php }else{?>     
               <table class='wp-list-table widefat fixed'>
                  <tr>
                     <td><div id="setting-error-settings_updated" class="updated settings-error below-h2">
                    <p><strong><?php  print(_e( 'No records found.', 'importinventory' )); ?></strong></p> 
                </div>   </td>
                  </tr>
               </table>    
             <?php }?>
             <div class="">      
                 <div class="delete_btn_div">
                 <?php if($total_records > 0){?>
                        <input type="button" class="button-primary" value="Delete" name="delete_log_btn" id="delete_log_btn" onclick="deleteMessages();" />&nbsp;<?php }?> <input type="button" class="button-primary" value="Import Catalog Styles" name="import_catalogStyle_btn" id="import_catalogStyle_btn" onclick="javascript:document.viewMessages.actToDo.value='importCatalogStyles';document.viewMessages.submit();" />
                 </div>
                 <div class="pagination pagination_div">             
                     <?php             
                         $totalposts = ceil($total_records / $max);
                         $lpm1 = $total_records - 1;
                         echo $wp_importinventory->pagination($totalposts,$p,$lpm1,$prev,$next,$pageName);                 
                     ?>
                 </div>
             </div>   
             <div class="top">&nbsp;</div>                 
            </div>  
 <form name="viewMessages" id="viewMessages" action="<?php echo admin_url( 'admin.php?page=importinventory-catalogstyles' )?>" method="post">
 <input type="hidden" name="log_id" value="">
 <input type="hidden" name="actToDo" value="">
 <input type="hidden" name="manI" value="<?php echo $_REQUEST['manI']?>">
 </form>
</div>