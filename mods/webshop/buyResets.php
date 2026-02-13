<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (!$blackmu['webshop']['buyResets']['enabled']) {
    echo "<p style='text-align:center'>Buy resets is disabled untill the end of the resets competition.</p>";
} else {
    if (logged()) {
        if (!isset($_POST["submit"])) {
            ?>
            <script type="text/javascript">
                function updateTotalPrice() {
                    var totalPrice = $("select[name='resetsCount']").find("option:selected").data('totalPrice');
                    if (totalPrice) {
                        $("#totalPrice").html(totalPrice);
                    } else {
                        $("#totalPrice").html(0);
                    }
                }

                $(function () {
                    // Load character selects for all features
                    $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'buyResets' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelect').html(data.characterSelect);
                            $('#characterSelect select').addClass('form-select');
                        }
                    }, 'json');

                    $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'buyDoubleStats' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelectDoubleStats').html(data.characterSelect);
                            $('#characterSelectDoubleStats select').addClass('form-select');
                        }
                    }, 'json');

                    $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'changeClass' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelectChangeClass').html(data.characterSelect);
                            $('#characterSelectChangeClass select').addClass('form-select');
                        }
                    }, 'json');

                    $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'changeName' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelectChangeName').html(data.characterSelect);
                            $('#characterSelectChangeName select').addClass('form-select');
                        }
                    }, 'json');

                    $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'resetStats' }, function (data) {
                        if (data.characterSelect) {
                            $('#characterSelectResetStats').html(data.characterSelect);
                            $('#characterSelectResetStats select').addClass('form-select');
                        }
                    }, 'json');

                    // Buy Resets form handler
                    $("form[name='buyResets']").submit(function () {
                        var form = $(this);
                        $.post('mods/webshop/buyResets.php', 'submit=buyResets&' + form.serialize(), function (data) {
                            data = $.parseJSON(data);

                            if (data.code == 'ok') {
                                form.trigger('reset');
                                $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'buyResets' }, function (data) {
                                    if (data.characterSelect) {
                                        $('#characterSelect').html(data.characterSelect);
                                        $('#characterSelect select').addClass('form-select');
                                    }
                                }, 'json');
                                reloadUserCredits();
                                updateTotalPrice();
                            }

                            showMessage('message', data.code, data.message);
                        });

                        return false;
                    });

                    // Buy Double Stats form handler
                    $("form[name='buyDoubleStats']").submit(function () {
                        var form = $(this);
                        $.post('mods/webshop/buyResets.php', 'submit=buyDoubleStats&' + form.serialize(), function (data) {
                            data = $.parseJSON(data);

                            if (data.code == 'ok') {
                                form.trigger('reset');
                                $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'buyDoubleStats' }, function (data) {
                                    if (data.characterSelect) {
                                        $('#characterSelectDoubleStats').html(data.characterSelect);
                                        $('#characterSelectDoubleStats select').addClass('form-select');
                                    }
                                }, 'json');
                                reloadUserCredits();
                            }

                            showMessage('message', data.code, data.message);
                        });

                        return false;
                    });

                    // Reset Stats form handler
                    $("form[name='resetStats']").submit(function () {
                        var form = $(this);
                        $.post('mods/webshop/buyResets.php', 'submit=resetStats&' + form.serialize(), function (data) {
                            data = $.parseJSON(data);

                            if (data.code == 'ok') {
                                form.trigger('reset');
                                $.post('mods/webshop/buyResets.php', { submit: 'getCharacterSelect', action: 'resetStats' }, function (data) {
                                    if (data.characterSelect) {
                                        $('#characterSelectResetStats').html(data.characterSelect);
                                        $('#characterSelectResetStats select').addClass('form-select');
                                    }
                                }, 'json');
                                reloadUserCredits();
                            }

                            showMessage('message', data.code, data.message);
                        });

                        return false;
                    });

                    $("form[name='buyResets']").on("change", "select[name='resetsCount']", function () {
                        updateTotalPrice();
                    });
                });
            </script>
            <div class="row">
                <div class="col-9">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Resets and Stats</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <!-- Buy Resets Card -->
                                    <div class="card border-primary mb-3">
                                        <div class="card-header bg-primary bg-opacity-10">
                                            <h6 class="mb-0"><i class="fas fa-redo me-2"></i>Buy Resets</h6>
                                        </div>
                                        <div class="card-body">
                                            <form method="POST" action="" name="buyResets">
                                                <div class="mb-3 d-flex align-items-center gap-3">
                                                    <label class="form-label mb-0 text-end"
                                                        style="min-width: 100px;">Character</label>
                                                    <div id="characterSelect" class="flex-fill"></div>
                                                </div>
                                                <div class="mb-3 d-flex align-items-center gap-3">
                                                    <label class="form-label mb-0 text-end" style="min-width: 100px;">Resets</label>
                                                    <select name="resetsCount" class="form-select flex-fill">
                                                        <option value="">Select Amount</option>
                                                        <?
                                                        foreach ($blackmu['webshop']['buyResets']['availableAmounts'] as $amount) {
                                                            echo '<option value="' . $amount . '" data-total-price="' . number_format($amount * $blackmu['webshop']['buyResets']['price']) . '">' . $amount . '</option>';
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="d-flex align-items-center gap-3 mb-3">
                                                    <label class="form-label mb-0 text-end" style="min-width: 100px;">Total
                                                        Price</label>
                                                    <div class="flex-fill">
                                                        <span id="totalPrice" class="text-primary fw-bold">0</span> credits
                                                    </div>
                                                </div>
                                                <div class="d-flex mb-0 justify-content-center">
                                                    <button type="submit" class="btn btn-primary">Buy Resets</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <!-- Buy Double Stats Card -->
                                    <div class="card border-warning mb-3">
                                        <div class="card-header bg-warning bg-opacity-10">
                                            <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Buy Double Stats</h6>
                                        </div>
                                        <div class="card-body">
                                            <form method="POST" action="" name="buyDoubleStats">
                                                <div class="mb-3 d-flex align-items-center gap-3">
                                                    <label class="form-label mb-0 text-end"
                                                        style="min-width: 100px;">Character</label>
                                                    <div id="characterSelectDoubleStats" class="flex-fill"></div>
                                                </div>
                                                <div class="d-flex gap-2 justify-content-center">
                                                    <button type="submit" class="btn btn-warning">Buy Double Stats</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <!-- Reset Stats Card -->
                                    <div class="card border-danger mb-3">
                                        <div class="card-header bg-danger bg-opacity-10">
                                            <h6 class="mb-0"><i class="fas fa-redo me-2"></i>Reset Stats</h6>
                                        </div>
                                        <div class="card-body">
                                            <form method="POST" action="" name="resetStats">
                                                <div class="mb-3 d-flex align-items-center gap-3">
                                                    <label class="form-label mb-0 text-end"
                                                        style="min-width: 100px;">Character</label>
                                                    <div id="characterSelectResetStats" class="flex-fill"></div>
                                                </div>
                                                <div class="d-flex gap-2 justify-content-center">
                                                    <button type="submit" class="btn btn-danger">Reset Stats</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="alert alert-info mb-3">
                        <h6 class="alert-heading mb-2">Information</h6>
                        <p class="mb-1">Here you can buy resets, double stats, change class and name, and reset stats.</p>
                        <p class="mb-1">You can buy resets, double stats, change class and name, and reset stats.</p>
                        <p class="mb-0 text-primary fw-bold">The price of 1 reset is
                            <?= $blackmu['webshop']['buyResets']['price']; ?> credits.
                        </p>
                        <p class="mb-0 text-primary fw-bold">The price of 1 double stat is
                            <?= $blackmu['webshop']['buyDoubleStats']['price']; ?> credits.
                        </p>
                        <p class="mb-0 text-primary fw-bold">The price of 1 class change is
                            <?= $blackmu['webshop']['changeClass']['price']; ?> credits.
                        </p>
                        <p class="mb-0 text-primary fw-bold">The price of 1 name change is
                            <?= $blackmu['webshop']['changeName']['price']; ?> credits.
                        </p>
                        <p class="mb-0 text-primary fw-bold">The price of 1 stat reset is
                            <?= $blackmu['webshop']['resetStats']['price']; ?> credits.
                        </p>

                    </div>
                </div>
            </div>

            <div class="mb-3">
                <div class="message" id="message"></div>
            </div>

        <? } else {
            if ($_POST["submit"] == "buyResets") {
                $acc = secure($_SESSION["username"]);
                $character = getCharacterDetails($acc, $_POST['character']);
                $resetsCount = intval($_POST['resetsCount']);
                $totalPrice = $resetsCount * $blackmu['webshop']['buyResets']['price'];
                $newResets = $character['Resets'] + $resetsCount;

                try {
                    if (!$character) {
                        throw new Exception('Character not selected.');
                    }

                    if (!$resetsCount) {
                        throw new Exception('Resets amount not selected.');
                    }

                    if (!in_array($resetsCount, $blackmu['webshop']['buyResets']['availableAmounts'])) {
                        throw new Exception('Invalid resets amount selected.');
                    }

                    if ($totalPrice < 1) {
                        throw new Exception('Webshop error. Please contact server administrator.');
                    }

                    $maxResets = getMaxResets();

                    if ($newResets > $maxResets) {
                        throw new Exception('Your current resets + new resets amount exceeds the maximum of ' . $maxResets . ' resets.');
                    }

                    if (getCredits($acc) < $totalPrice) {
                        throw new Exception('You don\'t have enough credits.');
                    }

                    if (acc_online($acc) && !isGM($acc)) {
                        throw new Exception('Your account must be offline in order to buy resets.');
                    }

                    if (!canUseWebshop($acc)) {
                        throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
                    }

                    // resetTime is stored as Unix timestamp (INT) and used with PHP date()/strtotime in admin/user modules
                    // So we must store time() here, NOT GETDATE(), otherwise admin shows 1970-01-01.
                    $resetTime = time();
                    mssql_query("UPDATE Character SET Resets = " . $newResets . ", resetTime = " . $resetTime . " WHERE AccountID = '" . $acc . "' AND Name = '" . $character['Name'] . "'");
                    reduceCredits($acc, $totalPrice);
                    addStatsForResets($acc, $character['Name'], $resetsCount);
                    WebLog(
                        $acc,
                        "WebshopBuyResets",
                        "Bought " . $resetsCount . " resets for character " . $character['Name'] . " for " . $totalPrice . " credits."
                    );

                    $result = array(
                        'code' => 'ok',
                        'message' => 'Resets added successfully to character ' . $character['Name'] . '.'
                    );
                } catch (Exception $e) {
                    $result = array('code' => 'error', 'message' => $e->getMessage());
                }

                echo json_encode($result);
            } else if ($_POST["submit"] == "buyDoubleStats") {
                $acc = secure($_SESSION["username"]);
                $character = getCharacterDetails($acc, $_POST['character']);
                $price = $blackmu['webshop']['buyDoubleStats']['price'];

                try {
                    if (!$character) {
                        throw new Exception('Character not selected.');
                    }

                    if (isDoubleStatsActive($character)) {
                        throw new Exception('Double stats are already active for this character.');
                    }

                    if (getCredits($acc) < $price) {
                        throw new Exception('You don\'t have enough credits.');
                    }

                    if (acc_online($acc) && !isGM($acc)) {
                        throw new Exception('Your account must be offline.');
                    }

                    reduceCredits($acc, $price);

                    $baseClass = getCharacterBaseClass($character['Class']);
                    $defaultStats = $blackmu['reset_system']['defaultStats'][$baseClass];

                    if ($character['StatsId']) {
                        mssql_query("UPDATE CharacterStats 
                            SET Strength = " . $defaultStats['str'] . ",
                                Dexterity = " . $defaultStats['agi'] . ",
                                Vitality = " . $defaultStats['vit'] . ",
                                Energy = " . $defaultStats['ene'] . ",
                                Leadership = " . $defaultStats['cmd'] . "
                            WHERE Name = '" . $character['Name'] . "';
                            UPDATE Character 
                            SET StatsExpiry=" . strtotime('+' . $blackmu['webshop']['buyDoubleStats']['validity'] . ' days') . " 
                            WHERE Name='" . $character['Name'] . "';");
                    } else {
                        // Insert into CharacterStats and get the inserted ID
                        $insertQuery = "INSERT INTO CharacterStats ([Name],[Strength],[Dexterity],[Vitality],[Energy],[Leadership]) 
                            OUTPUT INSERTED.Id
                            VALUES ('" . $character['Name'] . "'," . $defaultStats['str'] . "," . $defaultStats['agi'] . "," . $defaultStats['vit'] . "," . $defaultStats['ene'] . "," . $defaultStats['cmd'] . ")";

                        $result = mssql_query($insertQuery);
                        if (!$result) {
                            throw new Exception('Failed to insert character stats. Database error.');
                        }

                        $row = mssql_fetch_assoc($result);
                        $statsId = $row['Id'];

                        // Update Character table with the new StatsId
                        mssql_query("UPDATE Character 
                            SET StatsId=" . $statsId . ", 
                                StatsExpiry=" . strtotime('+' . $blackmu['webshop']['buyDoubleStats']['validity'] . ' days') . " 
                            WHERE Name='" . $character['Name'] . "'");
                    }

                    syncCharacterStats($acc, $character['Name']);

                    WebLog(
                        $acc,
                        'WebshopBuyDoubleStats',
                        'Buy Double Stats for character ' . $character['Name'] . '.'
                    );

                    $result = array(
                        'code' => 'ok',
                        'message' => 'Double stats for character ' . $character['Name'] . ' has been activated successfully.'
                    );
                } catch (Exception $e) {
                    $result = array('code' => 'error', 'message' => $e->getMessage());
                }

                echo json_encode($result);
            } else if ($_POST["submit"] == "changeClass") {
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

                    WebLog(
                        $acc,
                        "WebshopChangeClass",
                        "Changed class of character " . $character['Name'] . " from " . decode_class($character['Class']) . " to " . decode_class($newClass) . "."
                    );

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

                    WebLog(
                        $acc,
                        "WebshopChangeName",
                        "Changed name of character " . $character['Name'] . " to " . $newName . "."
                    );

                    $result = array(
                        'code' => 'ok',
                        'message' => 'You successfully changed ' . $character['Name'] . '\'s name to ' . $newName . '.'
                    );
                } catch (Exception $e) {
                    $result = array('code' => 'error', 'message' => $e->getMessage());
                }

                echo json_encode($result);
            } else if ($_POST["submit"] == "resetStats") {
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
                        throw new Exception('Your account must be offline in order to reset stats.');
                    }

                    if (!canUseWebshop($acc)) {
                        throw new Exception('You should have sent at least one SMS or buy credits via PayPal to use the WebShop.');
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
            } else {
                if ($_POST["submit"] == "getCharacterSelect") {
                    $action = isset($_POST['action']) ? $_POST['action'] : 'buyResets';

                    if ($action === 'buyResets') {
                        $content = '<select name="character" class="form-select">
                            <option value="">Select Character</option>';
                        $query = mssql_query("SELECT Name, Resets FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                        while ($result = mssql_fetch_array($query)) {
                            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - Resets [' . $result['Resets'] . ']</option>';
                        }
                        $content .= '</select>';
                    } else if ($action === 'buyDoubleStats') {
                        $content = '<select name="character" class="form-select">
                            <option value="">Select Character</option>';
                        $query = mssql_query("SELECT Name, StatsId, StatsExpiry FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                        while ($result = mssql_fetch_array($query)) {
                            $doubleStatsStatus = isDoubleStatsActive($result) ? 'Expire in: ' . getTimeLeft($result['StatsExpiry']) : 'Inactive';
                            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - ' . $doubleStatsStatus . '</option>';
                        }
                        $content .= '</select>';
                    } else if ($action === 'changeClass') {
                        $content = '<select name="character" class="form-select">
                            <option value="">Select Character</option>';
                        $query = mssql_query("SELECT Name, Class FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                        while ($result = mssql_fetch_array($query)) {
                            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - Class [' . decode_class($result["Class"]) . ']</option>';
                        }
                        $content .= '</select>';
                    } else if ($action === 'changeName') {
                        $content = '<select name="character" class="form-select">
                            <option value="">Select Character</option>';
                        $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                        while ($result = mssql_fetch_array($query)) {
                            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . '</option>';
                        }
                        $content .= '</select>';
                    } else if ($action === 'resetStats') {
                        $content = '<select name="character" class="form-select">
                            <option value="">Select Character</option>';
                        $query = mssql_query("SELECT Name, LevelUpPoint FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

                        while ($result = mssql_fetch_array($query)) {
                            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - Level Up Points [' . $result['LevelUpPoint'] . ']</option>';
                        }
                        $content .= '</select>';
                    }

                    echo json_encode(array('characterSelect' => $content));
                }
            }
        }
    }
}
?>