<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();

if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                getCharacterSelect('mods/webshop/buyDoubleStats.php');

                $("form[name='buyDoubleStats']").submit(function () {
                    var form = $(this);
                    $.post('mods/webshop/buyDoubleStats.php', 'submit=buyDoubleStats&' + form.serialize(), function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            form.trigger('reset');
                            getCharacterSelect('mods/webshop/buyDoubleStats.php');
                            reloadUserCredits();
                        }

                        showMessage('message', data.code, data.message);
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" name="buyDoubleStats" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Buy Double Stats</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-7">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 100px;">Character</label>
                            <div id="characterSelect" class="flex-fill"></div>
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary">Buy Double Stats</button>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="alert alert-info mb-3 h-100">
                            <h6 class="alert-heading mb-2">Information</h6>
                            <p class="mb-1">Here you can buy double stats.</p>
                            <p class="mb-1">Once this option is activated you can switch your stats from Add Stats module.</p>
                            <p class="mb-1">Double stats option is active for
                                <?= $blackmu['webshop']['buyDoubleStats']['validity']; ?> days. After that you
                                should buy it again.</p>
                            <p class="mb-0 text-primary fw-bold">The price is
                                <?= $blackmu['webshop']['buyDoubleStats']['price']; ?> credits.</p>
                        </div>
                    </div>
                </div>
            </div>

        </form>
        <div class="mt-3">
            <div class="message" id="message"></div>
        </div>
    <?php } else if ($_POST["submit"] == "buyDoubleStats") {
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
    } else if ($_POST["submit"] == "getCharacterSelect") {
        $content = '<select name="character">
			<option value="">Select Character</option>';
        $query = mssql_query("SELECT Name, StatsId, StatsExpiry FROM Character WHERE AccountID='" . secure($_SESSION['username']) . "'");

        while ($result = mssql_fetch_array($query)) {
            $doubleStatsStatus = isDoubleStatsActive($result) ? 'Expire in: ' . getTimeLeft($result['StatsExpiry']) : 'Inactive';
            $content .= '<option value="' . $result['Name'] . '">' . $result['Name'] . ' - ' . $doubleStatsStatus . '</option>';
        }

        $content .= '</select>';

        echo json_encode(array('characterSelect' => $content));
    }
}
