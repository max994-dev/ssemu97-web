<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
<script type="text/javascript">
    $(function() {
        $.post('mods/webshop/changeName.php', { submit: 'getCharacterSelect', action: 'changeClass' }, function (data) {
            if (data.characterSelect) {
                $('#characterSelectChangeClass').html(data.characterSelect);
                $('#characterSelectChangeClass select').addClass('form-select');
            }
        }, 'json');

        $.post('mods/webshop/changeName.php', { submit: 'getCharacterSelect', action: 'changeName' }, function (data) {
            if (data.characterSelect) {
                $('#characterSelectChangeName').html(data.characterSelect);
                $('#characterSelectChangeName select').addClass('form-select');
            }
        }, 'json');

        $("form[name='changeClass']").submit(function() {
            var form = $(this);
            $.post('mods/webshop/changeName.php', 'submit=changeClass&' + form.serialize(), function(data) {
                data = $.parseJSON(data);

                if (data.code == 'ok') {
                    form.trigger('reset');
                    $.post('mods/webshop/changeName.php', { submit: 'getCharacterSelect', action: 'changeClass' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelectChangeClass').html(data.characterSelect);
                            $('#characterSelectChangeClass select').addClass('form-select');
                        }
                    }, 'json');
                    reloadUserCredits();
                }

                showMessage('message', data.code, data.message);
            });

            return false;
        });

        $("form[name='changeName']").submit(function() {
            var form = $(this);
            $.post('mods/webshop/changeName.php', 'submit=changeName&' + form.serialize(), function(data) {
                data = $.parseJSON(data);

                if (data.code == 'ok') {
                    form.trigger('reset');
                    $.post('mods/webshop/changeName.php', { submit: 'getCharacterSelect', action: 'changeName' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelectChangeName').html(data.characterSelect);
                            $('#characterSelectChangeName select').addClass('form-select');
                        }
                    }, 'json');
                    reloadUserCredits();
                }

                showMessage('message', data.code, data.message);
            });

            return false;
        });
    });
</script>

<div class="row">
    <div class="col-9">
        <div class="card mb-3">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Change Class & Name</h6>
            </div>
            <div class="card-body">
                <!-- Change Class Card -->
                <div class="card border-info mb-3">
                    <div class="card-header bg-info bg-opacity-10">
                        <h6 class="mb-0"><i class="fas fa-theater-masks me-2"></i>Change Class</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" name="changeClass">
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 100px;">Character</label>
                                <div id="characterSelectChangeClass" class="flex-fill"></div>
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
                                <button type="submit" class="btn btn-info">Change Class</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Name Card -->
                <div class="card border-success mb-3">
                    <div class="card-header bg-success bg-opacity-10">
                        <h6 class="mb-0"><i class="fas fa-pencil-alt me-2"></i>Change Name</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" name="changeName">
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 100px;">Character</label>
                                <div id="characterSelectChangeName" class="flex-fill"></div>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 100px;">New Name</label>
                                <input type="text" name="newName" maxlength="10" class="form-control flex-fill">
                            </div>
                            <div class="d-flex gap-2 justify-content-center">
                                <button type="submit" class="btn btn-success">Change Name</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="alert alert-info mb-3">
            <h6 class="alert-heading mb-2">Information</h6>
            <p class="mb-1"><strong>Change Class:</strong></p>
            <p class="mb-1">Here you can change your character's class.</p>
            <p class="mb-1">Please make sure that you have removed all items from your character. Lost items cannot be restored!</p>
            <p class="mb-1">Character's stats will be recalculated according to the new class.</p>
            <p class="mb-0 text-primary fw-bold">Change class costs <?= $blackmu['webshop']['changeClass']['price']; ?> credits.</p>
            <p class="mb-1 mt-3"><strong>Change Name:</strong></p>
            <p class="mb-1">Here you can change your character's name.</p>
            <p class="mb-1">Due to system restrictions you should left your guild before changing name.</p>
            <p class="mb-1">Allowed length: <?= $blackmu['webshop']['changeName']['minLength']; ?> ~ <?= $blackmu['webshop']['changeName']['maxLength']; ?> characters.</p>
            <p class="mb-1">Allowed symbols: numbers, letters, "!", "$", "-", "_", "|", "[", "]".</p>
            <p class="mb-0 text-primary fw-bold">Change name costs <?= $blackmu['webshop']['changeName']['price']; ?> credits.</p>
        </div>
    </div>
</div>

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
        } else if ($_POST["submit"] == "changeName") {
            $acc = secure($_SESSION["username"]);
            $character = getCharacterDetails($acc, $_POST['character']);
            $newName = secure($_POST['newName']);

            try {
                if (!$character) {
                    throw new Exception('Character not selected.');
                }

                if (!$newName) {
                    throw new Exception('Name is empty.');
                }

                if (strlen($newName) < $blackmu['webshop']['changeName']['minLength'] || strlen($newName) > $blackmu['webshop']['changeName']['maxLength']) {
                    throw new Exception('The new name length is invalid.');
                }

                if (strtolower($newName) == strtolower($character['Name'])) {
                    throw new Exception('The current name of your charater is the same as the new name.');
                }

                if (in_array(strtolower($newName), $blackmu['webshop']['changeName']['restrictedNames'])) {
                    throw new Exception('The new name is forbidden.');
                }

                if (!preg_match('/^[a-z0-9\!\$\-\_\|\[\]]+$/i', $newName)) {
                    throw new Exception('The new name contains invalid symbols.');
                }

                if (characterExists($newName)) {
                    throw new Exception('Character with the new name already exists.');
                }

                if (hasGuild($character['Name']) || isGuildMaster($character['Name'])) {
                    throw new Exception('Your character is in guild. Please left the guild first.');
                }

                if (getCredits($acc) < $blackmu['webshop']['changeName']['price']) {
                    throw new Exception('You don\'t have enough credits.');
                }

                if (acc_online($acc) && !isGM($acc)) {
                    throw new Exception('Your account must be offline in order to change your character\'s name.');
                }

                if (!canUseWebshop($acc)) {
                    throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
                }

                mssql_query("UPDATE [Character] SET [Name] = '" . $newName . "' WHERE [Name] = '" . $character['Name'] . "';
                    UPDATE [AccountCharacter] SET [GameID1] = '" . $newName . "' WHERE [GameID1] = '" . $character['Name'] . "';
                    UPDATE [AccountCharacter] SET [GameID2] = '" . $newName . "' WHERE [GameID2] = '" . $character['Name'] . "';
                    UPDATE [AccountCharacter] SET [GameID3] = '" . $newName . "' WHERE [GameID3] = '" . $character['Name'] . "';
                    UPDATE [AccountCharacter] SET [GameID4] = '" . $newName . "' WHERE [GameID4] = '" . $character['Name'] . "';
                    UPDATE [AccountCharacter] SET [GameID5] = '" . $newName . "' WHERE [GameID5] = '" . $character['Name'] . "';
                    UPDATE [AccountCharacter] SET [GameIDC] = '" . $newName . "' WHERE [GameIDC] = '" . $character['Name'] . "';
                    UPDATE [Guild] SET [G_Master] = '" . $newName . "' WHERE [G_Master] = '" . $character['Name'] . "';
                    UPDATE [GuildMember] SET [Name] = '" . $newName . "' WHERE [Name] = '" . $character['Name'] . "';
                    UPDATE [OptionData] SET [Name] = '" . $newName . "' WHERE [Name] = '" . $character['Name'] . "';
                    UPDATE [EVENT_INFO] SET [CharacterName] = '" . $newName . "' WHERE [CharacterName] = '" . $character['Name'] . "';
                    UPDATE [EVENT_INFO_BC] SET [CharacterName] = '" . $newName . "' WHERE [CharacterName] = '" . $character['Name'] . "';
                    UPDATE [desban] SET [Name] = '" . $newName . "' WHERE [Name] = '" . $character['Name'] . "';
                    UPDATE [warnings] SET [Name] = '" . $newName . "' WHERE [Name] = '" . $character['Name'] . "';
                    UPDATE [CharacterStats] SET [Name] = '" . $newName . "' WHERE [Name] = '" . $character['Name'] . "';
		        ");

                reduceCredits($acc, $blackmu['webshop']['changeName']['price']);

                WebLog($acc, "WebshopChangeName",
                    "Changed name of character " . $character['Name'] . " to " . $newName . ".");

                $result = array(
                    'code' => 'ok',
                    'message' => 'You successfully changed ' . $character['Name'] . '\'s name to ' . $newName . '.'
                );
            } catch (Exception $e) {
                $result = array('code' => 'error', 'message' => $e->getMessage());
            }

            echo json_encode($result);
        } else {
            if ($_POST["submit"] == "getCharacterSelect") {
                $action = isset($_POST['action']) ? $_POST['action'] : 'changeName';

                if ($action === 'changeClass') {
                    $content = '<select name="character" class="form-select">
                        <option value="">Select Character</option>';
                    $query = mssql_query("SELECT Name, Class FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                    while ($result = mssql_fetch_array($query)) {
                        $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - Class [' . decode_class($result["Class"]) . ']</option>';
                    }
                    $content .= '</select>';
                } else {
                    $content = '<select name="character" class="form-select">
                        <option value="">Select Character</option>';
                    $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                    while ($result = mssql_fetch_array($query)) {
                        $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . '</option>';
                    }
                    $content .= '</select>';
                }

                echo json_encode(array('characterSelect' => $content));
            }
        }
    }
}


?>
