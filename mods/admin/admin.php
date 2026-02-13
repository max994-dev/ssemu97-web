<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
if (admin_code()) {
    ?>

    <script type="text/javascript">
        var module = "", moduleAndParams = (location.href.split("#!"))[1].split("#");

        parts = moduleAndParams[1].split("-");

        $.each(parts, function (key, val) {
            if (key > 0) {
                module += val.charAt(0).toUpperCase() + val.slice(1);
            }
            else {
                module += val;
            }
        });
        $.get('mods/admin/' + module + '.php', function (data) {
            $("#admin_mods").html(data);
        });
    </script>
    <div id="admin_mods"></div>
    <?
} else {
    echo "<img src='images/sorrybrat.png' alt=''>";
}
?>
