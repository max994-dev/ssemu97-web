<?
require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    ?>

    <script type="text/javascript">
        function change() {

            var amount = $('select[name="amount"]').val();

            if (amount == 2) $('input[name="item_number"]').val('2100');
            else if (amount == 5) $('input[name="item_number"]').val('5500');
            else if (amount == 10) $('input[name="item_number"]').val('11000');
            else if (amount == 20) $('input[name="item_number"]').val('22500');
            else if (amount == 30) $('input[name="item_number"]').val('35000');
            else if (amount == 50) $('input[name="item_number"]').val('58000');
            else if (amount == 70) $('input[name="item_number"]').val('85000');
            else if (amount == 500) $('input[name="item_number"]').val('125000');

        }

        $(function () {
            $('select[name="amount"]').change(function () {
                change();
            });
        });
    </script>

    <form id="paypal" action="https://www.paypal.com/cgi-bin/webscr" method="post">
        <table class="table table-dark" width="300" cellspacing="2" cellpadding="2" border="0">
            <tr class="head">
                <td colspan="2">Buy Credits</td>
            </tr>
            <tr class="alt1">
                <td>Account</td>
                <td><input type="text" name="custom" value="<? echo $_SESSION["username"]; ?>" readonly="readonly"/>
                </td>
            </tr>
            <tr class="alt2">
                <td>Price</td>
                <td><select name="amount">
                        <option value="2">2 EUR</option>
                        <option value="5">5 EUR</option>
                        <option value="10">10 EUR</option>
                        <option value="20">20 EUR</option>
                        <option value="30">30 EUR</option>
                        <option value="50">50 EUR</option>
                        <option value="70">70 EUR</option>
                        <option value="500">500 EUR</option>

                    </select></td>
            </tr>
            <tr class="alt1">
                <td>Credits</td>
                <td><input type="text" name="item_number" value="2100" readonly="readonly"/>
                </td>
            </tr>
        </table>


        <input type="hidden" name="cmd" value="_donations"/>
        <input type="hidden" name="business" value="devilmu@abv.bg"/>
        <input type="hidden" name="item_name" value="Buy Credits for DevilMU Easy"/>
        <input type="hidden" name="no_shipping" value="1"/>
        <input type="hidden" name="shipping" value="0.00"/>
        <input type="hidden" name="return" value="http://devilmu.org/"/>
        <input type="hidden" name="cancel_return" value="http://devilmu.org/"/>
        <input type="hidden" name="notify_url" value="http://devilmu.org/paypal_credits.php"/>
        <input type="hidden" name="currency_code" value="EUR"/>

        <input type="hidden" name="no_note" value="1"/>


        <input type="hidden" name="tax" value="0.00"/><br/>
        <button type="submit" class="btn btn-primary">Buy Credits via PayPal</button>

    </form>
    <div class="infoy75"><br/>You will receive your credits immediately after payment. Sometimes is possible delay due
        to PayPal.
    </div>
    <img src="assets/images/Paypal_verified.png"></center>

    <?
}

?>
