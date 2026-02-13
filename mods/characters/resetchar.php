<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    $maxResets = getMaxResets();

    if (!isset($_POST["submit"])) { ?>
        <script type="text/javascript">
            $(function () {
                var formSubmited = false;

                $('#form').submit(function () {
                    if (formSubmited) {
                        return false;
                    }

                    var action = $('select[name="action"]').val();
                    var name = $('select[name="character"]').val();

                    if (name === 'SelectCharacter') {
                        showMessage('message', 'error', 'Select Character.');
                        return false;
                    }

                    var url = '';
                    var submitValue = '';

                    if (action === 'resetchar') {
                        url = 'mods/characters/resetchar.php';
                        submitValue = 'resetchar';
                    } else if (action === 'clearskills') {
                        if (!confirm("Are you sure you want to clear " + name + "'s skills?")) {
                            return false;
                        }
                        url = 'mods/characters/clearskills.php';
                        submitValue = 'clearskills';
                    } else if (action === 'clearpk') {
                        url = 'mods/characters/clearpk.php';
                        submitValue = 'clearpk';
                    }

                    if (!url) {
                        return false;
                    }

                    formSubmited = true;

                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            submit: submitValue,
                            character: name
                        },
                        success: function (data) {
                            formSubmited = false;
                            $('#message').html(data);
                        }
                    });

                    return false;
                });
            });
        </script>

        <div class="alert alert-info">
            <p class="mb-1">
                <? echo text_maxres . ': ' . $maxResets; ?>
            </p>
            <?php if ($blackmu['reset_system']['reset_stats']) {
                $bonusPoints = $blackmu['reset_system']['bonus_points'];
                ?>
                <p class="mb-1">
                    <?= text_resetpoints ?>: SM -
                    <?= $bonusPoints['SM'] ?>, BK -
                    <?= $bonusPoints['BK'] ?>, ELF -
                    <?= $bonusPoints['ELF'] ?>, MG -
                    <?= $bonusPoints['MG'] ?>,
                    <?= $bonusPoints['DL'] > 0 ? 'DL - ' . $bonusPoints['DL'] : '' ?>
                </p>
            <?php } ?>
            <p class="mb-1">
                <?= text_levelres ?>:
                <?= $blackmu['reset_system']['required_level'] ?>
            </p>
            <p class="mb-0">
                <?= text_resetinfo ?>.
            </p>
        </div>
        <form method="POST" action="" id="form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold"><? echo text_reset_char; ?></h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">
                                <? echo text_character; ?>
                            </label>
                            <select name="character" class="form-select flex-fill">
                                <?
                                $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                                echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                                while ($result = mssql_fetch_array($query)) {
                                    echo "<option value='$result[Name]'>$result[Name]</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">
                                Action
                            </label>
                            <select name="action" class="form-select flex-fill">
                                <option value="resetchar"><? echo text_reset_char; ?></option>
                                <option value="clearskills"><? echo text_clear_skills; ?></option>
                                <option value="clearpk"><? echo text_clearcharpk; ?></option>
                            </select>
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary">Apply</button>
                        </div>
                    </div>

                </div>
            </div>
        </form>
        <div class="message-container mt-3">
            <div class="message" id="message"></div>
        </div>

        <?php if ($blackmu['reset_system']['required_zen'] > 0) { ?>
            <p class="mb-1"><?= text_resetzen ?>: <?= number_format($blackmu['reset_system']['required_zen']) ?>
                <?= $blackmu['reset_system']['required_zen_formula'] == 2 ? ' x resets' : '' ?>
            </p>
        <?php } ?>
    <? } else {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);

        $query = mssql_query("select Clevel,Resets,Money,LevelUpPoint,class,serialResets,firstResetTime,ctlcode from Character WHERE Name='$name' and accountid='$acc'");

        if (mssql_num_rows($query) < 1) {
            ?>
            <p class="mb-1 text-danger">Select Character.</p>
            <?php
        } else {
            $row = mssql_fetch_row($query);
            $nextReset = $row[1] + 1;

            if ($blackmu['reset_system']['required_zen_formula'] == 1) {
                $requiredZen = $blackmu['reset_system']['required_zen'];
            } else {
                if ($blackmu['reset_system']['required_zen_formula'] == 2) {
                    $requiredZen = $nextReset * $blackmu['reset_system']['required_zen'];
                }
            }

            $resetmoney = $row[2] - $requiredZen;

            if ($row[7] == 1) {
                ?>
                <p class="mb-1 text-danger">You cannot reset because your character is blocked.</p>
                <?php
            } elseif ($nextReset > $maxResets) {
                ?>
                <p class="mb-1 text-danger">Max reset is <?= $maxResets ?>.</p>
                <?php
            } elseif ($row[0] < $blackmu['reset_system']['required_level']) {
                ?>
                <p class="mb-1 text-danger">You should be <?= $blackmu['reset_system']['required_level'] ?> level to reset your
                    character.</p>
                <?php
            } elseif ($resetmoney < 0) {
                ?>
                <p class="mb-1 text-danger">Not enough money. You need <?= number_format($requiredZen) ?> to reset.</p>
                <?php
            } elseif (acc_online($acc)) {
                ?>
                <p class="mb-1 text-danger">Your account is online. Log Off first.</p>
                <?php
            } else {
                if ($blackmu['reset_system']['clear_inventory'] == 1) {
                    mssql_query("UPDATE Character SET [inventory]=CONVERT(varbinary(1560), null) WHERE Name='$name' and accountid='$acc'");
                }
                if ($blackmu['reset_system']['clear_skills'] == 1) {
                    mssql_query("UPDATE Character SET [magiclist]=CONVERT(varbinary(180), null) WHERE Name='$name' and accountid='$acc'");
                }

                if ($row[5] < 1 || $row[5] >= 10 || time() - $row[6] > 1800) {
                    $firstResetTime = time();
                    $serialResets = 1;
                } else {
                    $firstResetTime = $row[6];
                    $serialResets = $row[5] + 1;
                }

                $resetTime = time();

                mssql_query("update Character SET clevel=1 , Resets = '$nextReset' , experience = '0' , money = '$resetmoney' , MapNumber = '0' , MapPosX= '125' , MapPosY= '125', serialResets = '$serialResets', firstResetTime = '$firstResetTime', resetTime = '$resetTime' WHERE Name='$name' and accountid='$acc'");

                if ($blackmu['reset_system']['reset_stats']) {
                    resetCharacterStats($acc, $name);
                }

                if ($serialResets >= 10 && time() - $firstResetTime <= 1800) {
                    $time1 = time();
                    $time2 = $time1 + 24 * 60 * 60 * 7;
                    $date1 = date("m/d/Y G:i:s", $time1);
                    $date2 = date("m/d/Y G:i:s", $time2);
                    mssql_query("insert into desban (name,bantime,unbantime,vbantime,vunbantime,reason,bdays,who) VALUES ('$name','$time1','$time2','$date1','$date2','Probably using hack. Please contact administrator.','7','Antihack System')");
                    mssql_query("update character set ctlcode='1' WHERE Name='$name' and accountid='$acc'");
                }

                ?>
                <p class="mb-1 text-success">Your character successfully made his <?= $nextReset ?> reset.</p>
                <?php
            }
        }
    }
}
