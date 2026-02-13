<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    $config = $blackmu['payments']['fortumo'];

    if (!$config['enabled']) {
        die('This option is currently disabled.');
    }
?>
    <script src="<?= asset('js/jquery-1.7.1.min.js') ?>" type="text/javascript"></script>
    <script src="<?= asset('js/lazyload.js') ?>" type="text/javascript"></script>
    <script type="text/javascript">
        widgetConfig = {
            integrationUrl: "https://assets.fortumo.com/fmp",
            widgetLoadUrl: "//pay.fortumo.com"
        };

        $.getScript(widgetConfig.integrationUrl + "/fmp_loader.js");
    </script>
    <div class="infoy50">Here you have the opportunity to buy credits by sending sms. We support 86 different countries.
        If you want to proceed simply click on the "Pay by mobile" button below.
        <br /><br />
        <a id="fmp-button" href="#!user#fortumo" rel="<?= $config['serviceId'] ?>/<?= $_SESSION['username']; ?>">
            <img src="<?= asset('images/fmp/fortumopay_150x50_red.png') ?>" width="150" height="50" alt="Mobile Payments by Fortumo" border="0" />
        </a>
    </div>

<?
}
?>
