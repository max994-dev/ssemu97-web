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
                getCharacterSelect('mods/webshop/changeClass.php');

                $("form[name='changeClass']").submit(function () {
                    var form = $(this);
                    $.post('mods/webshop/changeClass.php', 'submit=changeClass&' + form.serialize(), function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            form.trigger('reset');
                            getCharacterSelect('mods/webshop/changeClass.php');
                            reloadUserCredits();
                        }

                        showMessage('message', data.code, data.message);
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" name="changeClass" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Change Class</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-7">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Character</label>
                            <div id="characterSelect" class="flex-fill"></div>
                        </div>
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">New Class</label>
                            <select name="newClass" class="form-select flex-fill">
                                <option value="">Select Class</option>
                                <?
                                foreach ($blackmu['webshop']['changeClass']['availableClasses'] as $class) {
                                    echo '<option value="' . $class . '">' . decode_class($class) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary">Change Class</button>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="alert alert-info mb-3 h-100">
                            <h6 class="alert-heading mb-2">Information</h6>
                            <p class="mb-1">Here you can change your character's class.</p>
                            <p class="mb-1">Please make sure that you have removed all items from your character.
                                Lost items cannot be restored!</p>
                            <p class="mb-1">Character's stats will be recalculated according to the new class.</p>
                            <p class="mb-0 text-primary fw-bold">Change class costs <?= $blackmu['webshop']['changeClass']['price']; ?> credits.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <div class="mt-3">
            <div class="message" id="message"></div>
        </div>
    <? } else {
        if ($_POST["submit"] == "changeClass") {
            $acc = secure($_SESSION["username"]);
            $character = getCharacterDetails($acc, $_POST['character']);
            $newClass = intval($_POST['newClass']);

            try {
                if (!$character) {
                    throw new Exception('Character not selected.');
                }

                if (!$newClass) {
                    throw new Exception('Class not selected.');
                }

                if (!in_array($newClass, $blackmu['webshop']['changeClass']['availableClasses'])) {
                    throw new Exception('Invalid class selected.');
                }

                if ($character['Class'] == $newClass) {
                    throw new Exception('The current class of your charater is the same as the new class.');
                }

                if (getCredits($acc) < $blackmu['webshop']['changeClass']['price']) {
                    throw new Exception('You don\'t have enough credits.');
                }

                if (acc_online($acc) && !isGM($acc)) {
                    throw new Exception('Your account must be offline in order to change your character\'s class.');
                }

                if (!canUseWebshop($acc)) {
                    throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
                }

                mssql_query("UPDATE Character SET Class = " . $newClass . " WHERE AccountID = '" . $acc . "' AND Name = '" . $character['Name'] . "'");
                reduceCredits($acc, $blackmu['webshop']['changeClass']['price']);
                resetCharacterStats($acc, $character['Name']);

                WebLog($acc, "WebshopChangeClass",
                    "Changed class of character " . $character['Name'] . " from " . decode_class($character['Class']) . " to " . decode_class($newClass) . ".");

                $result = array(
                    'code' => 'ok',
                    'message' => 'You successfully changed ' . $character['Name'] . '\'s class to ' . decode_class($newClass) . '.'
                );
            } catch (Exception $e) {
                $result = array('code' => 'error', 'message' => $e->getMessage());
            }

            echo json_encode($result);
        } else {
            if ($_POST["submit"] == "getCharacterSelect") {
                $content = '<select name="character">
			<option value="">Select Character</option>';
                $query = mssql_query("SELECT Name, Class FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                while ($result = mssql_fetch_array($query)) {
                    $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - Class [' . decode_class($result["Class"]) . ']</option>';
                }
                $content .= '</select>';

                echo json_encode(array('characterSelect' => $content));
            }
        }
    }
}


?>
