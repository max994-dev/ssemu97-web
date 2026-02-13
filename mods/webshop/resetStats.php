<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                getCharacterSelect('mods/webshop/resetStats.php');

                $("form[name='resetStats']").submit(function () {
                    var form = $(this);
                    $.post('mods/webshop/resetStats.php', 'submit=resetStats&' + form.serialize(), function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            form.trigger('reset');
                            getCharacterSelect('mods/webshop/resetStats.php');
                            reloadUserCredits();
                        }

                        showMessage('message', data.code, data.message);
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" name="resetStats" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Reset Stats</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-7">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Character</label>
                            <div id="characterSelect" class="flex-fill"></div>
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary">Reset Stats</button>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="alert alert-info mb-3 h-100">
                            <h6 class="alert-heading mb-2">Information</h6>
                            <p class="mb-1">Here you can reset stats.</p>
                            <p class="mb-1">Character's stats will be reset and all available points will be added as Level Up Points.</p>
                            <p class="mb-0 text-primary fw-bold">The price is <?= $blackmu['webshop']['resetStats']['price']; ?> credits.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <div class="mt-3">
            <div class="message" id="message"></div>
        </div>
    <? } else if ($_POST["submit"] == "resetStats") {
        $acc = secure($_SESSION["username"]);
        $character = getCharacterDetails($acc, $_POST['character']);
        $price = $blackmu['webshop']['resetStats']['price'];

        try {
            if (!$character) {
                throw new Exception('Character not selected.');
            }

            if (getCredits($acc) < $price) {
                throw new Exception('You don\'t have enough credits.');
            }

            if (acc_online($acc) && !isGM($acc)) {
                throw new Exception('Your account must be offline in order to buy resets.');
            }

            reduceCredits($acc, $price);
            resetCharacterStats($acc, $character['Name']);

            WebLog(
                $acc,
                'WebshopResetStats',
                'Reset stats of character ' . $character['Name'] . '.'
            );

            $result = array(
                'code' => 'ok',
                'message' => 'The stats of character ' . $character['Name'] . ' has been successfully reset.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST["submit"] == "getCharacterSelect") {
        $content = '<select name="character">
			<option value="">Select Character</option>';
        $query = mssql_query("SELECT Name, LevelUpPoint FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

        while ($result = mssql_fetch_array($query)) {
            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - Level Up Points [' . $result['LevelUpPoint'] . ']</option>';
        }
        $content .= '</select>';

        echo json_encode(array('characterSelect' => $content));
    }
}
