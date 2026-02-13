<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function getStatsSelect() {
                $.post('mods/characters/addstats.php', {
                    submit: 'getStatsSelect',
                    character: $('#character').val()
                }, function (data) {

                    data = $.parseJSON(data);
                    var $statsSelect = $('#statsSelect');
                    var $howToBuyStats = $('#howToBuyStats');

                    if (data.statsSelect) {
                        $('#statsSelect').html(data.statsSelect);
                        $('#statsExpiry').html(data.statsExpiry);
                        $statsSelect.removeClass('hidden');
                        $howToBuyStats.addClass('hidden');
                    } else {
                        $statsSelect.addClass('hidden');
                        $howToBuyStats.removeClass('hidden');
                    }
                });
            }

            function updateStats(data) {
                $('#lvlup_value').html(data.leveluppoint);
                $('#str_value').html(data.strength);
                $('#agi_value').html(data.dexterity);
                $('#vit_value').html(data.vitality);
                $('#ene_value').html(data.energy);
                $('#cmd_value').html(data.leadership);

                if (data.class >= 64 && data.class <= 66) {
                    $("#onlyForDL").show();
                } else {
                    $("#onlyForDL").hide();
                }

                $("input[name='str'],input[name='agi'],input[name='vit'],input[name='ene'],input[name='cmd']").val('');
            }

            $(function () {
                $("input[name='str'],input[name='agi'],input[name='ene'],input[name='vit'],input[name='cmd']").keydown(function (event) {
                    if (!(event.keyCode == 46 || event.keyCode == 8 || event.keyCode == 9) && (event.keyCode < 48 || event.keyCode > 57) && (event.keyCode < 96 || event.keyCode > 105)) {
                        event.preventDefault();
                    }
                });

                $('#addstats').submit(function () {
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/characters/addstats.php",
                        type: "POST",
                        data: "submit=addstats&" + str,
                        success: function (data) {
                            data = $.parseJSON(data);
                            showMessage('message', data.code, data.message);

                            if (data.code === 'ok') {
                                updateStats(data.character);
                            }
                        }
                    });
                    return false;

                });

                $('#activateStats').click(function () {
                    var str = $(this).closest('form').serialize();
                    $.ajax({
                        url: "mods/characters/addstats.php",
                        type: "POST",
                        data: "submit=activateStats&" + str,
                        success: function (data) {
                            data = $.parseJSON(data);
                            showMessage('message', data.code, data.message);

                            if (data.code === 'ok') {
                                $('#character').trigger('change');
                            }
                        }
                    });
                });

                $('#character').change(function () {
                    getStatsSelect();

                    $.post('mods/characters/addstats.php', {
                        submit: 'get_stats',
                        character: $(this).val()
                    }, function (data) {
                        data = $.parseJSON(data);

                        if (data.error) {
                            $('#str_value, #agi_value, #vit_value, #ene_value, #cmd_value, #lvlup_value').html('N/A');
                            $("#onlyForDL").hide();
                        } else {
                            updateStats(data);
                        }
                    });
                });

                $('#character').trigger('change');
            });
        </script>

        <form method="POST" action="" id="addstats">
            <div class="row g-3">
                <div class="alert alert-info hidden" id="howToBuyStats">
                    <h6 class="alert-heading mb-2">Double Stats</h6>
                    <p class="mb-1">You don't have double stats option enabled for this character.</p>
                    <p class="mb-1">If you want to activate it please visit <a href="#!webshop#buy-double-stats"
                            class="excellentLink"><b>Buy Double Stats</b></a>.</p>
                    <p class="mb-0">
                        <?= text_addstatsinfo; ?>
                    </p>
                </div>
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold"><?= text_character; ?></h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;"><?= text_character; ?></label>
                                <select id="character" name="character" class="form-select flex-fill">
                                    <?php
                                    $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                                    while ($result = mssql_fetch_array($query)) {
                                        echo "<option value='$result[Name]'>$result[Name]</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">
                                    Stats
                                </label>
                                <div id="statsSelect" class="flex-fill"></div>
                            </div>
                            <div class="mb-3">
                                <p id="statsExpiry" class="flex-fill"></p>
                            </div>
                            <div class="d-flex gap-2 justify-content-center">
                                <button type="button" id="activateStats" class="btn btn-primary">Activate Stats</button>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold"><?= text_add_stats; ?></h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end"
                                    style="min-width: 120px;"><?= text_leveluppoints; ?></label>
                                <div class="flex-fill">
                                    <span id="lvlup_value" class="fw-bold">N/A</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Strength</label>
                                <div class="flex-fill d-flex align-items-center">
                                    <span id="str_value" class="fw-bold" style="min-width: 50px;">N/A</span>
                                    <input type="text" name="str" maxlength="5" class="form-control flex-fill" />
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Agility</label>
                                <div class="flex-fill d-flex align-items-center">
                                    <span id="agi_value" class="fw-bold" style="min-width: 50px;">N/A</span>
                                    <input type="text" name="agi" maxlength="5" class="form-control flex-fill" />
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Vitality</label>
                                <div class="flex-fill d-flex align-items-center">
                                    <span id="vit_value" class="fw-bold" style="min-width: 50px;">N/A</span>
                                    <input type="text" name="vit" maxlength="5" class="form-control flex-fill" />
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Energy</label>
                                <div class="flex-fill d-flex align-items-center">
                                    <span id="ene_value" class="fw-bold" style="min-width: 50px;">N/A</span>
                                    <input type="text" name="ene" maxlength="5" class="form-control flex-fill" />
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-2" id="onlyForDL" style="display:none">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Command</label>
                                <div class="flex-fill d-flex align-items-center">
                                    <span id="cmd_value" class="fw-bold" style="min-width: 50px;">N/A</span>
                                    <input type="text" name="cmd" maxlength="5" class="form-control flex-fill" />
                                </div>
                            </div>
                            <div class="d-flex gap-2 justify-content-center">
                                <button type="submit" class="btn btn-primary">Add Stats</button>
                            </div>
                        </div>
                    </div>


                </div>
            </div>
            <div class="message-container mt-3">
                <div class="message" id="message"></div>
            </div>
        </form>
    <?php } else if ($_POST["submit"] == "activateStats") {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);
        $statsId = intval($_POST["stats"]);
        $character = getCharacterDetails($acc, $name, ['Name', 'StatsId', 'StatsExpiry']);

        try {
            if (!$character) {
                throw new Exception('Character not selected.');
            }

            if (!isDoubleStatsActive($character)) {
                throw new Exception('Double stats option is inactive for this character.');
            }

            if (acc_online($acc)) {
                throw new Exception('Your account must be offline in order to activate stats.');
            }

            if ($statsId == $character['StatsId']) {
                throw new Exception('These stats are already activated.');
            }

            $activateSuccess = activateCharacterStats($acc, $name, $statsId);

            if (!$activateSuccess) {
                throw new Exception('Unable to activate your stats please contact administrator.');
            }

            $result = array(
                'code' => 'ok',
                'message' => 'Stats activated successfully.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST["submit"] == "getStatsSelect") {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);
        $character = getCharacterDetails($acc, $name, ['Name', 'StatsId', 'StatsExpiry']);
        $content = '';
        $statsExpiry = '';

        if (isDoubleStatsActive($character)) {
            $statsExpiry = 'Expire in: ' . getTimeLeft($character['StatsExpiry']);
            $statsArray = getCharacterStats($character['Name']);

            if (count($statsArray)) {
                $content = '<select name="stats" class="form-select">';
                $counter = 0;

                foreach ($statsArray as $stats) {
                    $counter++;
                    $status = $character['StatsId'] == $stats['Id'] ? 'Active' : 'Inactive';
                    $selected = $status === 'Active' ? 'selected' : '';
                    $content .= '<option value="' . $stats['Id'] . '" ' . $selected . '>Stats ' . $counter . ' - ' . $status . '</option>';
                }
                $content .= '</select>';
            }
        }

        echo json_encode(array('statsSelect' => $content, 'statsExpiry' => $statsExpiry));
    } else if ($_POST["submit"] == "get_stats") {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);
        $character = getCharacterDetails($acc, $name, ['Strength', 'Dexterity', 'Vitality', 'Energy', 'Leadership', 'Class', 'LevelUpPoint']);

        if ($character) {
            echo json_encode(array_change_key_case($character, CASE_LOWER));
        } else {
            echo json_encode(array('error' => true));
        }
    } else {
        try {
            if (
                !empty($_POST["str"]) && !preg_match('/^([0-9])+$/', $_POST["str"])
                || !empty($_POST["agi"]) && !preg_match('/^([0-9])+$/', $_POST["agi"])
                || !empty($_POST["vit"]) && !preg_match('/^([0-9])+$/', $_POST["vit"])
                || !empty($_POST["ene"]) && !preg_match('/^([0-9])+$/', $_POST["ene"])
                || !empty($_POST["cmd"]) && !preg_match('/^([0-9])+$/', $_POST["cmd"])
            ) {
                throw new Exception('Use only numbers.');
            }

            $acc = secure($_SESSION["username"]);
            $name = secure($_POST["character"]);

            $str = intval($_POST["str"]);
            $agi = intval($_POST["agi"]);
            $vit = intval($_POST["vit"]);
            $ene = intval($_POST["ene"]);
            $cmd = intval($_POST["cmd"]);

            $character = getCharacterDetails($acc, $name);

            if (!$character) {
                throw new Exception('Select Character.');
            }
            if (acc_online($acc)) {
                throw new Exception('Your account is online. Log Off first.');
            }
            if ($str == 0 && $agi == 0 && $vit == 0 && $ene == 0 && $cmd == 0) {
                throw new Exception('Fill at least one field.');
            }

            $baseClass = getCharacterBaseClass($character['Class']);
            $maxPoints = $blackmu['addStats']['maxPoints'][$baseClass];

            $new_str = $character['Strength'] + $str;
            $new_agi = $character['Dexterity'] + $agi;
            $new_vit = $character['Vitality'] + $vit;
            $new_ene = $character['Energy'] + $ene;
            $new_cmd = $character['Leadership'] + $cmd;

            $new_levelup = $character['LevelUpPoint'] - $str - $agi - $vit - $ene - $cmd;

            if ($baseClass !== 'DL' && $cmd > 0) {
                throw new Exception('You can add command only to Dark Lord.');
            }
            if ($new_levelup < 0) {
                throw new Exception('Not enough points.');
            }
            if ($str > 0 && $new_str > $maxPoints['str']) {
                throw new Exception("You can't add more than " . $maxPoints['str'] . " strength.");
            }
            if ($agi > 0 && $new_agi > $maxPoints['agi']) {
                throw new Exception("You can't add more than " . $maxPoints['agi'] . " agility.");
            }
            if ($vit > 0 && $new_vit > $maxPoints['vit']) {
                throw new Exception("You can't add more than " . $maxPoints['vit'] . " vitality.");
            }
            if ($ene > 0 && $new_ene > $maxPoints['ene']) {
                throw new Exception("You can't add more than " . $maxPoints['ene'] . " energy.");
            }
            if ($cmd > 0 && $new_cmd > $maxPoints['cmd']) {
                throw new Exception("You can't add more than " . $maxPoints['cmd'] . " command.");
            }

            updateCharacterDetails($acc, $name, [
                'Strength' => $new_str,
                'Dexterity' => $new_agi,
                'Vitality' => $new_vit,
                'Energy' => $new_ene,
                'Leadership' => $new_cmd,
                'LevelUpPoint' => $new_levelup
            ]);

            syncCharacterStats($acc, $name);

            $result = array(
                'code' => 'ok',
                'message' => 'Your stats were successfully added.',
                'character' => [
                    'strength' => $new_str,
                    'dexterity' => $new_agi,
                    'vitality' => $new_vit,
                    'energy' => $new_ene,
                    'leadership' => $new_cmd,
                    'leveluppoint' => $new_levelup,
                    'class' => $character['Class']
                ]
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
