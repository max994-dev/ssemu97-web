<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();

$config = $blackmu['webshop']['buyZen'];
$itemsConfig = getWebBankItemsConfig('alias');

if (!$config['enabled']) {
    echo "<p style='text-align:center'>Buy Zen is disabled.</p>";
} else if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
            <script type="text/javascript">
                function updateTotalZen() {
                    var amount = $("select[name='amount']").val();
                    var conversionRate = <?= $config['conversionRate'] ?>;

                    if (amount) {
                        var totalZen = amount * conversionRate;
                        $("#totalZen").html(totalZen.toLocaleString('en-US'));
                    } else {
                        $("#totalZen").html(0);
                    }
                }

                $(function () {
                    $("form[name='buyZen']").submit(function () {
                        var form = $(this);
                        $.post('mods/webshop/buyZen.php', 'submit=buyZen&' + form.serialize(), function (data) {
                            data = $.parseJSON(data);

                            if (data.code == 'ok') {
                                form.trigger('reset');
                                reloadUserCredits();
                                reloadUserItemsInBank();
                                updateTotalZen();
                            }

                            showMessage('message', data.code, data.message);
                        });

                        return false;
                    });

                    $("form[name='buyZen']").on("change", "select[name='amount']", function () {
                        updateTotalZen();
                    });
                });
            </script>

            <div class="alert alert-info mb-3">
                <h6 class="alert-heading mb-2">Information</h6>
                <p class="mb-1">Here you can buy Zen with credits.</p>
                <p class="mb-1">Conversion rate: <?= number_format($config['conversionRate']) ?> Zen = 1 credit</p>
                <p class="mb-0">Zen bought from here will be added to the Web Bank.</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0 text-uppercase fw-bold">Buy Zen</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="" name="buyZen">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Credits</label>
                            <select name="amount" class="form-select flex-fill">
                                <option value="">Select Credits Amount</option>
                            <? foreach ($config['availableAmounts'] as $amount): ?>
                                    <option value="<?= $amount ?>">
                                    <?= number_format($amount) ?> credits
                                    </option>
                            <? endforeach ?>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Total Zen</label>
                            <span id="totalZen">0</span> Zen
                        </div>
                        <div class="d-flex gap-2 justify-content-center mt-3">
                            <button type="submit" class="btn btn-primary">Buy Zen</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mb-3">
                <div class="message" id="message"></div>
            </div>

    <? } elseif ($_POST["submit"] == "buyZen") {
        $acc = secure($_SESSION["username"]);
        $amount = intval($_POST['amount']);

        try {
            if (!$amount) {
                throw new Exception('Credits amount not selected.');
            }

            if (!in_array($amount, $config['availableAmounts'])) {
                throw new Exception('Invalid credits amount selected.');
            }

            $totalZen = $amount * $config['conversionRate'];

            if ($totalZen < 1) {
                throw new Exception('Webshop error. Please contact server administrator.');
            }

            if (getCredits($acc) < $amount) {
                throw new Exception('You don\'t have enough credits.');
            }

            if (!canUseWebshop($acc)) {
                throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
            }

            // Check Zen limit
            $zenConfig = null;
            foreach ($itemsConfig as $item) {
                if ($item['alias'] == 'zen') {
                    $zenConfig = $item;
                    break;
                }
            }

            if ($zenConfig) {
                $currentZen = bankGetItemCount($acc, 'zen');
                $newZen = $currentZen + $totalZen;
                
                if (isset($zenConfig['limit']) && $newZen > $zenConfig['limit']) {
                    throw new Exception('The limit of Zen is ' . number_format($zenConfig['limit']) . '. You would exceed this limit.');
                }
            }

            reduceCredits($acc, $amount);
            bankAddItem($acc, $totalZen, 'zen');

            WebLog(
                $acc,
                "WebshopBuyZen",
                "Bought " . number_format($totalZen) . " Zen for " . $amount . " credits."
            );

            $result = array(
                'code' => 'ok',
                'message' => 'Zen added successfully to the Web Bank.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
?>
