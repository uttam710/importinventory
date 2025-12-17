jQuery(document).ready( function($) {
	
	/*
	* Function to check/uncheck all checkboxes
	*/
	$("#CheckAll").click( function() {
		
		if($(this).is(":checked")){
			$(".MycheckBox").prop('checked', true);
		}else{
			$(".MycheckBox").prop('checked', false);
		}
		
	});
		
});

/*
* Function to delete multiple logs.
*/
function deleteMessages(){
		var logIds='';
		var pad='';
		jQuery('input.MycheckBox:checkbox:checked').each(function () {
			logIds += pad+jQuery(this).val();
			pad=",";
		});	
		
		if(logIds == ''){
			alert("Please select at least one record to delete");
		}else{
			if(confirm("Are you sure you want to delete the records?")){
				document.viewMessages.log_id.value=logIds;
				document.viewMessages.actToDo.value='recordDelete';
				document.viewMessages.submit();
			}
		}
}
