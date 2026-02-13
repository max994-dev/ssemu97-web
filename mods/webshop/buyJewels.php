<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();

$config = $blackmu['webshop']['buyJewels'];
$itemsConfig = getWebBankItemsConfig('alias');

if (!$config['enabled']) {
    echo "<p style='text-align:center'>Buy Jewels is disabled.</p>";
} else if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
            <script type="text/javascript">
                function updateTotalPrice() {
                    var price = $("select[name='jewel']").find("option:selected").data('price');
                    var amount = $("select[name='amount']").val();

                    if (price && amount) {
                        var totalPrice = price * amount;
                        $("#totalPrice").html(totalPrice.toLocaleString('en-US'));
                    } else {
                        $("#totalPrice").html(0);
                    }
                }

                $(function () {
                    $("form[name='buyJewels']").submit(function () {
                        var form = $(this);
                        $.post('mods/webshop/buyJewels.php', 'submit=buyJewels&' + form.serialize(), function (data) {
                            data = $.parseJSON(data);

                            if (data.code == 'ok') {
                                form.trigger('reset');
                                reloadUserCredits();
                                reloadUserItemsInBank();
                                updateTotalPrice();
                            }

                            showMessage('message', data.code, data.message);
                        });

                        return false;
                    });

                    $("form[name='buyJewels']").on("change", "select[name='jewel'], select[name='amount']", function () {
                        updateTotalPrice();
                    });
                });
            </script>

            <div class="alert alert-info mb-3">
                <h6 class="alert-heading mb-2">Information</h6>
                <p class="mb-1">Here you can buy jewels.</p>
                <p class="mb-0">Jewels bought from here will be added to the Web Bank.</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0 text-uppercase fw-bold">Buy Jewels</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="" name="buyJewels">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Jewel</label>
                            <select name="jewel" class="form-select flex-fill">
                                <option value="">Select Jewel</option>
                            <? foreach ($config['jewels'] as $jewel => $price): ?>
                                <? if ($itemsConfig[$jewel]): ?>
                                        <option value="<?= $jewel ?>" data-price="<?= $price ?>">
                                        <?= $itemsConfig[$jewel]['name'] ?>
                                        </option>
                                <? endif ?>
                            <? endforeach ?>
                            </select>
                        </div>
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Amount</label>
                            <select name="amount" class="form-select flex-fill">
                                <option value="">Select Amount</option>
                            <? foreach ($config['availableAmounts'] as $amount): ?>
                                    <option value="<?= $amount ?>">
                                    <?= $amount ?>
                                    </option>
                            <? endforeach ?>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Total price</label>
                            <span id="totalPrice">0</span> credits
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary">Buy Jewels</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mb-3">
                <div class="message" id="message"></div>
            </div>

    <? } elseif ($_POST["submit"] == "buyJewels") {
        $acc = secure($_SESSION["username"]);
        $amount = intval($_POST['amount']);
        $jewel = $_POST['jewel'];

        try {
            if (!$jewel) {
                throw new Exception('Jewel not selected.');
            }

            if (!$amount) {
                throw new Exception('Amount not selected.');
            }

            if (!isset($itemsConfig[$jewel])) {
                throw new Exception('Invalid jewel selected.');
            }

            if (!in_array($amount, $config['availableAmounts'])) {
                throw new Exception('Invalid resets amount selected.');
            }

            $totalPrice = $amount * $config['jewels'][$jewel];

            if ($totalPrice < 1) {
                throw new Exception('Webshop error. Please contact server administrator.');
            }

            if (getCredits($acc) < $totalPrice) {
                throw new Exception('You don\'t have enough credits.');
            }

            if (!canUseWebshop($acc)) {
                throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
            }

            reduceCredits($acc, $totalPrice);
            bankAddItem($acc, $amount, $jewel);

            WebLog(
                $acc,
                "WebshopBuyJewels",
                "Bought " . $amount . " x " . $itemsConfig[$jewel]['name'] . " for " . $totalPrice . " credits."
            );

            $result = array(
                'code' => 'ok',
                'message' => 'Jewels added successfully to the Web Bank.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
