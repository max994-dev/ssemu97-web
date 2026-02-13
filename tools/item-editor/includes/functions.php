<?php
if ($new == 0) {
    $ver = '.old';
} else {
    $ver = '.new';
}
require 'includes/sajax.php';
// WebLog, decode_class, and char_online functions are already defined in app/core/functions.php, no need to require them

// Define generateItemSerial() function here to avoid including functions.items.php
// (which has itemInfo() that conflicts with item editor's iteminfo())
if (!function_exists('generateItemSerial')) {
    function generateItemSerial()
    {
        // Use microtime + random for uniqueness
        $timestamp = time();
        $random = mt_rand(0, 0xFFFF);
        
        // Combine: use lower 16 bits of timestamp + random for 32-bit value
        $serialInt = (($timestamp & 0xFFFF) << 16) | ($random & 0xFFFF);
        
        // Ensure it's not zero
        if ($serialInt == 0) {
            $serialInt = 1;
        }
        
        return sprintf("%08x", $serialInt);
    }
}

// Include item editor's iteminfo() - it returns CSS style strings for item display
// This is different from the main site's itemInfo() which returns item data arrays
require 'includes/function.iteminfo' . $ver . '.php';
require 'includes/function.itemcat.php';
require 'includes/function.equipt' . $ver . '.php';
require 'includes/function.delete_item' . $ver . '.php';
require 'includes/function.add_item' . $ver . '.php';
require 'includes/function.save_option.php';

header('Content-Type: text/html; charset=Windows-1251');
$sajax_request_type = "GET";
sajax_init();
sajax_export("equipt", "delete_item", "save_option", "save_option2", "save_option3", "item_cat", "add_item");
sajax_handle_client_request();

echo '<script type="text/javascript">' . sajax_javascript() . '
function change_ws(contents) {
	document.getElementById("item_content").innerHTML = contents;
}
function wsic(thething) {
	x_item_cat(thething, change_ws);
}

function save_option(id) {
	x_save_option(id, 0);
}

function save_option2(id) {
	x_save_option2(id, 0);
}

function save_option3(id) {
	x_save_option3(id, 0);
}

function options(contents) {
	document.getElementById("item_options").innerHTML = contents;
}

function item_options(thething) {
	x_item_cat(thething, options);
}

function show(content) {
	document.getElementById("equipted_items").innerHTML = content;
}
function show_items(thething) {
	x_equipt(thething, show);
}

function add_item(iid,item_level,item_option,item_skill,item_luck,ancient,ex1,ex2,ex3,ex4,ex5,ex6,character,id) {
	x_add_item(iid,item_level,item_option,item_skill,item_luck,ancient,ex1,ex2,ex3,ex4,ex5,ex6,character,id,function(result){
		if (result && result.status) {
			// New format with status and message
			alert(result.message);
			show(result.html);
		} else {
			// Old format (just HTML string) - for backward compatibility
			show(result);
		}
	});
}

function confirm_delete_item(id,character) {
	var answer = confirm("Delete Item From Database?")
	if (answer){
		x_delete_item(character,id,function(result){
			if (result && result.status) {
				// New format with status and message
				alert(result.message);
				show(result.html);
			} else {
				// Old format (just HTML string) - for backward compatibility
				show(result);
			}
		});
	}
}
</script>
';

?>