<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.webBank.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                function loadItems() {
                    $.post('mods/webbank/webbank.php', {
                        submit: 'getItems'
                    }, function (data) {
                        if (data.itemsSelect) {
                            $("select[name='item']").html(data.itemsSelect);
                        }
                    }, 'json');
                }

                function loadCharacterSelect() {
                    var selectedItem = $("select[name='item']").val();
                    if (!selectedItem) {
                        $("select[name='character']").html('<option value="">Select Character</option>');
                        return;
                    }

                    $.post('mods/webbank/webbank.php', {
                        submit: 'getCharacterSelect',
                        item: selectedItem,
                        selectedCharacter: $('select[name="character"]').val()
                    }, function (data) {
                        if (data.characterSelect) {
                            $("select[name='character']").html(data.characterSelect);
                        }
                    }, 'json');
                }

                loadItems();

                $('#form').on('change', 'select[name="item"]', function () {
                    loadCharacterSelect();
                });

                $('#form').submit(function () {
                    var form = $(this);
                    $.post('mods/webbank/webbank.php', 'submit=webbank&' + form.serialize(), function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            reloadUserItemsInBank();
                            $('input[name="amount"]').val('');
                            $("select[name='character']").val('');
                            loadCharacterSelect();
                        }

                        showAlert('webbankInfo', data.code, data.message);
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="form">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold">Web Bank</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <div class="mb-3 d-flex align-items-center gap-3">
                                        <label for="action" style="min-width: 100px;"
                                            class="form-label mb-0 text-end">Action:</label>
                                        <select name="action" class="form-select flex-fill">
                                            <option value="deposit">Deposit</option>
                                            <option value="withdraw">Withdraw</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="mb-3 d-flex align-items-center gap-3">
                                        <label for="item" style="min-width: 100px;"
                                            class="form-label mb-0 text-end">Item:</label>
                                        <select name="item" class="form-select flex-fill">
                                            <option value="">Select Item</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="mb-3 d-flex align-items-center gap-3">
                                        <label for="character" style="min-width: 100px;"
                                            class="form-label mb-0 text-end">Character:</label>
                                        <select name="character" class="form-select flex-fill">
                                            <option value="">Select Character</option>
                                           
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="mb-3 d-flex align-items-center gap-3">
                                        <label for="amount" style="min-width: 100px;"
                                            class="form-label mb-0 text-end">Amount:</label>
                                        <input name="amount" type="number" maxlength="10" class="form-control flex-fill" />
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex gap-2 justify-content-center">
                                        <button type="submit" class="btn btn-primary">Web Bank Action</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 mt-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold">Items in Bank</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-2">

                                <?
                                $itemsStoredInBank = getStoredItemsInBank($_SESSION['username'], true);

                                foreach ($itemsStoredInBank as $key => $item) {
                                    if ($item['count'] > 0) {
                                        ?>
                                        <div class="card rounded-5 border-2 border-primary border-opacity-50">
                                            <div class="card-body d-flex align-items-center">
                                                <div
                                                    class="rounded-circle d-flex align-items-center justify-content-center overflow-hidden">
                                                    <img src="<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['name']) ?>"
                                                        class="img-fluid"
                                                        style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                                </div>
                                                <span class="text-truncate ms-2">
                                                    <?= htmlspecialchars($item['name']) ?>
                                                </span>
                                                <span class="badge bg-primary bg-opacity-75 ms-3">
                                                    <?= number_format($item['count']) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <? } else if ($_POST["submit"] == "getItems") {
        $itemsConfig = getWebBankItemsConfig();
        $content = '<option value="">Select Item</option>';

        foreach ($itemsConfig as $alias => $itemConfig) {
            $content .= '<option value="' . htmlspecialchars($alias) . '">' . htmlspecialchars($itemConfig['name']) . '</option>';
        }

        echo json_encode(array('itemsSelect' => $content));
    } else if ($_POST["submit"] == "getCharacterSelect") {
        $itemsConfig = getWebBankItemsConfig();
        $item = isset($_POST["item"]) ? secure($_POST["item"]) : '';
        $itemConfig = isset($itemsConfig[$item]) ? $itemsConfig[$item] : null;
        $selectedCharacter = isset($_POST['selectedCharacter']) ? secure($_POST['selectedCharacter']) : '';

        $content = '<option value="">Select Character</option>';
        
        if ($itemConfig) {
            $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

            while ($result = mssql_fetch_array($query)) {
                $itemCount = number_format(getItemCountInCharacter($itemConfig, $result['Name']));
                $selected = ($selectedCharacter == $result['Name']) ? ' selected' : '';
                $content .= '<option value="' . htmlspecialchars($result['Name']) . '"' . $selected . '>' . htmlspecialchars($result['Name']) . ' - ' . htmlspecialchars($itemConfig['name']) . ' [' . $itemCount . ']</option>';
            }
        }

        echo json_encode(array('characterSelect' => $content));
    } else {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);
        $action = secure($_POST["action"]);
        $amount = (int) $_POST["amount"];
        $character = getCharacterDetails($acc, $name);
        $itemsConfig = getWebBankItemsConfig();
        $itemConfig = $itemsConfig[$_POST["item"]];

        try {
            if (!$character) {
                throw new Exception('Character not selected.');
            }

            if (acc_online($acc)) {
                throw new Exception('Your account must be offline.');
            }

            if (!$itemConfig) {
                throw new Exception('Invalid item.');
            }

            if ($amount < 1) {
                throw new Exception('Invalid amount.');
            }

            if ($action == 'deposit') {
                $itemCount = getItemCountInCharacter($itemConfig, $name);

                if ($amount > $itemCount) {
                    throw new Exception('Not enough ' . $itemConfig['name'] . '.');
                }

                deleteItemFromCharacter($itemConfig, $name, $amount);
                bankAddItem($acc, $amount, $itemConfig['alias']);

                $message = 'You have successfully deposited ' . number_format($amount) . ' ' . $itemConfig['name'] . '.';
            } elseif ($action == 'withdraw') {
                $itemsStoredInBank = getStoredItemsInBank($acc);

                if ($amount > $itemsStoredInBank[$itemConfig['alias']]['count']) {
                    throw new Exception('Not enough ' . $itemConfig['name'] . '.');
                }

                bankWithdrawItem($itemConfig, $name, $amount);
                bankReduceItem($acc, $amount, $itemConfig['alias']);

                $message = 'You have successfully withdrawn ' . number_format($amount) . ' ' . $itemConfig['name'] . '.';
            }

            $result = array(
                'code' => 'ok',
                'message' => $message
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
?>