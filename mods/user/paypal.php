<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    $baseUrl = getBaseUrl();
    $config = $blackmu['payments']['paypal'];
?>
    <script type="text/javascript">
        function updateCredits() {
            var selectedOption = $('select[name="amount"] option:selected');
            $('input[name="item_number"]').val(selectedOption.data('credits'));
        }

        $(function() {
            $('select[name="amount"]').change(updateCredits);
            updateCredits();
        });
    </script>

    <form id="paypal" action="https://www.paypal.com/cgi-bin/webscr" method="post">
        <table class="table table-dark" width="300" cellspacing="2" cellpadding="2" border="0">
            <tr class="head">
                <td colspan="2">Buy Credits</td>
            </tr>
            <tr class="alt1">
                <td>Account</td>
                <td><input type="text" name="custom" value="<? echo $_SESSION["username"]; ?>" readonly="readonly" />
                </td>
            </tr>
            <tr class="alt2">
                <td>Price</td>
                <td>
                    <select name="amount">
                        <? foreach ($config['pricing'] as $price => $credits) : ?>
                            <option value="<?= $price ?>" data-credits="<?= $credits ?>">
                                <?= $price ?> <?= $config['currency'] ?>
                            </option>
                        <? endforeach ?>
                    </select>
                </td>
            </tr>
            <tr class="alt1">
                <td>Credits</td>
                <td><input type="text" name="item_number" value="" readonly="readonly" />
                </td>
            </tr>
        </table>
        <input type="hidden" name="cmd" value="_donations" />
        <input type="hidden" name="business" value="<?= $config['email'] ?>" />
        <input type="hidden" name="item_name" value="<?= $config['description'] ?>" />
        <input type="hidden" name="no_shipping" value="1" />
        <input type="hidden" name="shipping" value="0.00" />
        <input type="hidden" name="return" value="<?= $baseUrl ?>" />
        <input type="hidden" name="cancel_return" value="<?= $baseUrl ?>#!user#paypal" />
        <input type="hidden" name="notify_url" value="<?= $config['ipnUrl'] ?>" />
        <input type="hidden" name="currency_code" value="<?= $config['currency'] ?>" />

        <input type="hidden" name="no_note" value="1" />

        <input type="hidden" name="tax" value="0.00" /><br />
        <button type="submit" class="btn btn-primary">Buy Credits via PayPal</button>
    </form>
    <br />
    <div class="infoy75">You will receive your credits immediately after payment.</div>
    <img src="<?= asset('images/Paypal_verified.png') ?>">

<?
}
