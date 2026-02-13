<?php
require(__DIR__ . "/../../config.php");

include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();

if (logged()) {
    $acc = secure($_SESSION["username"]);
    $config = $blackmu['scrapOption'];

    if (!$config['enabled']) {
        die('This option is currently disabled.');
    }

    $itemsConfig = getWebBankItemsConfig('alias');
    $requiredItem = [
        'count' => $config['exchangePrice']['count'],
        'alias' => $config['exchangePrice']['alias'],
        'name' => $itemsConfig[$config['exchangePrice']['alias']]['name']
    ];

    $reward = [
        'count' => $config['exchangeReward']['count'],
        'alias' => $config['exchangeReward']['alias'],
        'name' => $itemsConfig[$config['exchangeReward']['alias']]['name']
    ];

    $availableCount = bankGetItemCount($acc, $requiredItem['alias']);
    $minQty = $reward['count'];
    $maxQty = max($minQty, intval($availableCount / $requiredItem['count']));

    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $("#exchangeScrapForm").sendAjaxRequestOnSubmit(function (data) {
                    if (data.code == 'ok') {
                        reloadUserItemsInBank();

                        var $exchangeCount = $('input[name="exchangeCount"]');
                        $exchangeCount.val(data.minQty);
                        $exchangeCount.attr('min', data.minQty);
                        $exchangeCount.attr('max', data.maxQty);

                        $('#availableScrap').html(data.scrap);
                    }

                    showMessage('addItemInfo', data.code, data.message);
                });
            });
        </script>

        <div class="row g-2">
            <div class="col-9">
                <form id="exchangeScrapForm" action="mods/webshop/scrapExchange.php" class="card">
                    <input type="hidden" name="submit" value="exchange" />
                    <div class="card-header">
                        <h6 class="mb-0 text-uppercase fw-bold">Scrap Exchange</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 150px;">Available
                                <?= $requiredItem['name'] ?>
                            </label>
                            <div class="flex-fill">
                                <span id="availableScrap" class="fw-bold">
                                    <?= number_format($availableCount) ?>
                                </span>
                            </div>
                        </div>
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 150px;">
                                <?= $reward['name'] ?>
                            </label>
                            <input name="exchangeCount" type="number" class="form-control flex-fill" min="<?= $minQty ?>"
                                max="<?= $maxQty ?>" value="<?= $minQty ?>">
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary" id="getItem">EXCHANGE</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-3">
                <div class="alert alert-info">
                    <h6 class="alert-heading mb-2">Information</h6>
                    <p class="mb-1">Here you can exchange
                        <?= $requiredItem['name'] ?> for a reward. Exchange reward will be added to your Web Bank.
                    </p>
                    <p class="mb-0">
                        The current exchange rate is:
                        <span class="fw-bold text-primary">
                            <?= $requiredItem['count'] ?> x
                            <?= $requiredItem['name'] ?>
                        </span>
                        =
                        <span class="fw-bold text-primary">
                            <?= $reward['count'] ?> x
                            <?= $reward['name'] ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <div class="message" id="addItemInfo"></div>
        </div>

    <?php } else if ($_POST["submit"] == "exchange") {
        $exchangeCount = intval($_POST['exchangeCount']);
        $price = $exchangeCount * $requiredItem['count'];

        try {
            if ($exchangeCount < $minQty || $exchangeCount > $maxQty) {
                throw new Exception('You can only exchange between ' . $minQty . ' and ' . $maxQty . ' ' . $requiredItem['name'] . '.');
            }

            if ($price > $availableCount) {
                throw new Exception('You don\'t have enough ' . $requiredItem['name'] . '.');
            }

            $newScrap = bankReduceItem($acc, $price, $requiredItem['alias']);
            bankAddItem($acc, $exchangeCount, $reward['alias']);

            $result = array(
                'code' => 'ok',
                'message' => 'You have successfully exchanged ' . $price . ' ' . $requiredItem['name'] . '.',
                'scrap' => number_format($newScrap),
                'minQty' => $minQty,
                'maxQty' => max($minQty, intval($newScrap / $requiredItem['count']))
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
