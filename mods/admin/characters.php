<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");

language();
if (admin_code()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {

                $('#form').submit(function () {
                    $("#info").empty().html('<img src="assets/images/loading.gif" alt="" />');
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/characters.php",
                        type: "POST",
                        data: "submit=characters&" + str,
                        success: function (data) {
                            $("#info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });

            });
        </script>

        <form method="POST" action="" id="form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Characters Management</h6>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Search By</label>
                            <select name="searchby" class="form-select flex-fill">
                                <option value="1" selected>Name</option>
                                <? if (admin_code() >= 0.5) {
                                    echo '<option value="2">Account</option>';
                                } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Name</label>
                            <input name="charname" type="text" maxlength="10" class="form-control flex-fill">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </div>
            </div>
        </form>
        <div id="info" class="mt-3"></div>
    <?php } elseif ($_POST["submit"] == "edit" && admin_code() >= 0.5) {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='edit_character_form']").submit(function () {

                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/characters.php",
                        type: "POST",
                        data: "submit=edit_save&" + str,
                        success: function (data) {
                            $("#edit_info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });

                $("input[name='clear_inv']").click(function () {
                    var charname = $("input[name='oldname']").val();
                    if (confirm("Are you sure you want to clear " + charname + "\'s inventory?")) {

                        $.post('mods/admin/characters.php', { submit: 'clear_inv', character: charname }, function (data) {
                            $("#edit_info").hide().html(data).fadeIn("fast");
                        });

                    }
                    return false;

                });

            });
        </script>
        <?php

        if (admin_code() >= 2) {
            ?>
            <script type="text/javascript">

                $(function () {
                    $("#addRena").click(function () {
                        var charname = $("input[name='oldname']").val();
                        var renaCount = $("input[name='renaCount']").val();
                        if (confirm("Are you sure you want to proceed?")) {

                            $.post('mods/admin/characters.php', { submit: 'add_rena', character: charname, renaCount: renaCount }, function (data) {
                                $("#edit_info").hide().html(data).fadeIn("fast");
                            });

                        }
                        return false;

                    });

                    $("#addStone").click(function () {
                        var charname = $("input[name='oldname']").val();
                        var stoneCount = $("input[name='stoneCount']").val();
                        if (confirm("Are you sure you want to proceed?")) {

                            $.post('mods/admin/characters.php', { submit: 'add_stone', character: charname, stoneCount: stoneCount }, function (data) {
                                $("#edit_info").hide().html(data).fadeIn("fast");
                            });

                        }
                        return false;

                    });
                });
            </script>
            <?php
        }

        $char_name = secure($_POST["editname"]);
        $info = mssql_fetch_row(mssql_query("Select name,class,clevel,ctlcode,resets,money,strength,dexterity,vitality,energy,experience,pklevel,leveluppoint,eventPoints, resetTime, questNumber from character where name='$char_name '"));


        // if(mssql_num_rows(@mssql_query("select name from T_GensSystem where CHAR_NAME='$char_name'")) <=0 )
        // mssql_query("insert into T_GensSystem (CHAR_NAME,GRADUATION,FAMILY,RANKING,CONTRIBUITION) values('$char_name','0','0','0','0')");
        // $gens=mssql_fetch_row(@mssql_query("select graduation,family,ranking,contribuition from t_genssystem where CHAR_NAME='$char_name'"));


        if (admin_code() >= 2 && hasRightsToManageCharacter($char_name)) {
            if ($info[3] == 1) {
                $mode = "<option value='1'>Banned</option><option value='0'>Normal</option><option value='$blackmu[admin_ctlcode]'>GM</option>";
            } elseif ($info[3] == 0) {
                $mode = "<option value='0'>Normal</option><option value='$blackmu[admin_ctlcode]'>GM</option><option value='1'>Banned</option>";
            } elseif ($info[3] == $blackmu['admin_ctlcode']) {
                $mode = "<option value='$blackmu[admin_ctlcode]'>GM</option><option value='0'>Normal</option><option value='1'>Banned</option>";
            }

            // if($gens[0] == 14 and $gens[1] == 1){$gens_stat = "<option value='1'>Duprian</option><option value='2'>Vanert</option><option value='0'>None</option>"; }
            // elseif($gens[0] == 14 and $gens[1] == 2){$gens_stat = "<option value='2'>Vanert</option><option value='1'>Duprian</option><option value='0'>None</option>"; }
            // else{$gens_stat = "<option value='0'>None</option><option value='1'>Duprian</option><option value='2'>Vanert</option>"; }

        } else {
            if ($info[3] == 1) {
                $mode = "<input name='gm' type=hidden value='1'><label class='text-danger'><?= text_banned ?></label>";
            } elseif ($info[3] == 0) {
                $mode = "<input name='gm' type=hidden value='0'><label class='text-success'><?= text_normal ?></label>";
            } elseif ($info[3] == $blackmu['admin_ctlcode']) {
                $mode = "<input name='gm' type=hidden value='$blackmu[admin_ctlcode]'><label class='text-primary'><?= text_gm ?></label>";
            }
        }

        if ($info[1] == 0) {
            $dw = "selected";
        } elseif ($info[1] == 1) {
            $sm = "selected";
        } elseif ($info[1] == 2) {
            $gm = "selected";
        } elseif ($info[1] == 16) {
            $dk = "selected";
        } elseif ($info[1] == 17) {
            $bk = "selected";
        } elseif ($info[1] == 18) {
            $bm = "selected";
        } elseif ($info[1] == 32) {
            $elf = "selected";
        } elseif ($info[1] == 33) {
            $me = "selected";
        } elseif ($info[1] == 34) {
            $he = "selected";
        } elseif ($info[1] == 80) {
            $sum = "selected";
        } elseif ($info[1] == 81) {
            $bs = "selected";
        } elseif ($info[1] == 82) {
            $dem = "selected";
        } elseif ($info[1] == 48) {
            $mg = "selected";
        } elseif ($info[1] == 50) {
            $dm = "selected";
        } elseif ($info[1] == 64) {
            $dl = "selected";
        } elseif ($info[1] == 66) {
            $le = "selected";
        } elseif ($info[1] == 96) {
            $rf = "selected";
        } elseif ($info[1] == 98) {
            $fm = "selected";
        }

        $class = "<option value='0' $dw>Dark Wizard</option>
            <option value='1' $sm>Soul Master</option>
            <option value='2' $gm>Grand Master</option>
            <option value='16' $dk>Dark Knight</option>
            <option value='17' $bk>Blade Knight</option>
            <option value='18' $bm>Blade Master</option>
            <option value='32' $elf>Elf</option>
            <option value='33' $me>Muse Elf</option>
            <option value='34' $he>High Elf</option>
            <option value='48' $mg>Magic Gladiator</option>
            <option value='50' $dm>Duel Master</option>
            <option value='64' $dl>Dark Lord</option>
            <option value='66' $le>Lord Emperor</option>";

        if ($info[11] == 1) {
            $_1 = "selected";
        }
        if ($info[11] == 2) {
            $_2 = "selected";
        }
        if ($info[11] == 3) {
            $_3 = "selected";
        }
        if ($info[11] == 4) {
            $_4 = "selected";
        }
        if ($info[11] == 5) {
            $_5 = "selected";
        }
        if ($info[11] == 6) {
            $_6 = "selected";
        }
        $pk = "<option value='1' $_1>Hero Level 2</option>
            <option value='2' $_2>Hero Level 1</option>
            <option value='3' $_3>Commoner</option>
            <option value='4' $_4>1st Degree Murder</option>
            <option value='5' $_5>PKiller</option>
            <option value='6' $_6>Phonomania</option>
            ";
        ?>
        <br />
        <form action="" method="post" name="edit_character_form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Edit Character</h6>
            </div>
            <div class="card-body">
                <input type="hidden" name="oldname" value="<?= $info[0] ?>" />
                <div class="row g-3">
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Name</label>
                            <input type="text" name="name" value="<?= $info[0] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <?php
                    if (admin_code() >= 1) {
                        ?>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Event Points</label>
                                <input type="text" name="eventPoints" value="<?= $info[13] ?>" class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Quest Number</label>
                                <input type="text" name="questNumber" value="<?= $info[15] ?>" class="form-control flex-fill" />
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Resets</label>
                            <input type="text" name="resets" value="<?= $info[4] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Level</label>
                            <input type="text" name="level" value="<?= $info[2] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Experience</label>
                            <input type="text" name="exp" value="<?= $info[10] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">PK</label>
                            <select name="pk" class="form-select flex-fill"><?= $pk ?></select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Zen</label>
                            <input type="text" name="zen" value="<?= $info[5] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Status</label>
                            <div class="flex-fill">
                                <?php
                                if (admin_code() >= 2 && hasRightsToManageCharacter($char_name)) {
                                    echo '<select name="gm" class="form-select">' . $mode . '</select>';
                                } else {
                                    echo $mode;
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Class</label>
                            <select name="class" class="form-select flex-fill"><?= $class ?></select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Level Up Points</label>
                            <input type="text" name="levelup" value="<?= $info[12] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Strength</label>
                            <input type="text" name="str" value="<?= $info[6] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Agility</label>
                            <input type="text" name="agi" value="<?= $info[7] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Vitality</label>
                            <input type="text" name="vit" value="<?= $info[8] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Energy</label>
                            <input type="text" name="ene" value="<?= $info[9] ?>" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Inventory</label>
                            <div class="flex-fill">
                                <button type="submit" name="clear_inv" class="btn btn-warning btn-sm">Clear</button>
                            </div>
                        </div>
                    </div>
                    <?php
                    if (admin_code() >= 2) {
                        ?>
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Rena</label>
                                <div class="flex-fill d-flex gap-2 align-items-center">
                                    <span style="min-width: 60px;">Max count</span>
                                    <input type="text" value="0" name="renaCount" maxlength="2" 
                                        class="form-control flex-fill">
                                    <button type="submit" id="addRena" class="btn btn-primary btn-sm" style="min-width: 120px;">Try to add</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Stone</label>
                                <div class="flex-fill d-flex gap-2 align-items-center">
                                    <span style="min-width: 60px;">Max count</span>
                                    <input type="text" value="0" name="stoneCount" maxlength="2"
                                        class="form-control flex-fill">
                                    <button type="submit" id="addStone" class="btn btn-primary btn-sm" style="min-width: 120px;">Try to add</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Reset Time</label>
                                <input type="datetime-local" name="resetTime"
                                    value="<?= date('Y-m-d H:i:s', $info[14] > 0 ? $info[14] : time()) ?>"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                <div id="edit_info" class="mt-3" style="height:20px;line-height:20px;"></div>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>
            </div>
        </form>

        <?php
    } elseif ($_POST["submit"] == "edit_save" && admin_code() >= 0.5) {
        $char_name = secure($_POST["oldname"]);
        $character = mssql_fetch_assoc(mssql_query("select clevel,resets,class,experience,money,pklevel,pkcount,ctlcode,strength,dexterity,vitality,energy,leveluppoint,eventPoints,resetTime,accountId,name,questNumber from character where name='$char_name'"));
        if (!$character) {
            echo "<font color='#b81e1e'>Character does not exist.</font>";
        } elseif (char_online($char_name)) {
            echo "<font color='#b81e1e'>Character must be offline.</font>";
        } elseif (admin_code() >= 2 && strtotime($_POST['resetTime']) <= 0) {
            echo "<font color='#b81e1e'>Invalid Reset Time format.</font>";
        } else {
            $level = (int) $_POST["level"];
            $resets = (int) $_POST["resets"];
            $class = (int) $_POST["class"];
            $exp = (int) $_POST["exp"];
            $zen = (int) $_POST["zen"];
            $pk = (int) $_POST["pk"];

            if (hasRightsToManageCharacter($char_name)) {
                $gm = (int) $_POST["gm"];
            } else {
                $gm = $character['ctlcode'];
            }

            $gens = (int) $_POST["gens"];
            $ranking = (int) $_POST["ranking"];
            $contribution = (int) $_POST["contribution"];
            $str = (int) $_POST["str"];
            $agi = (int) $_POST["agi"];
            $vit = (int) $_POST["vit"];
            $ene = (int) $_POST["ene"];
            $levelup = (int) $_POST["levelup"];

            switch ($pk) {
                case 3:
                    $pkcount = '0';
                    break;
                case 4:
                    $pkcount = '1';
                    break;
                case 5:
                    $pkcount = '2';
                    break;
                case 6:
                    $pkcount = '3';
                    break;
                default:
                    $pkcount = '-1';
            }

            if (admin_code() >= 2) {
                $resetTime = strtotime($_POST['resetTime']);
            } else {
                $resetTime = $character['resetTime'];
            }

            if (admin_code() >= 1) {
                $eventPoints = (int) $_POST["eventPoints"];
                $questNumber = (int) $_POST["questNumber"];
            } else {
                $eventPoints = $character['eventPoints'];
                $questNumber = $character['questNumber'];
            }

            $new_char_name = secure($_POST["name"]);

            if ($level < 1 || $level > 1000) {
                echo "<font color='#b81e1e'>Level value must be 1~1000.</font>";
            } elseif ($resets < 0 || $resets > 1000) {
                echo "<font color='#b81e1e'>Resets value must be 1~1000.</font>";
            } elseif ($str < 0 || $str > 32767) {
                echo "<font color='#b81e1e'>Strength value must be 1~32767.</font>";
            } elseif ($agi < 0 || $agi > 32767) {
                echo "<font color='#b81e1e'>Agility value must be 1~32767.</font>";
            } elseif ($vit < 0 || $vit > 32767) {
                echo "<font color='#b81e1e'>Vitality value must be 1~32767.</font>";
            } elseif ($ene < 0 || $ene > 32767) {
                echo "<font color='#b81e1e'>Energy value must be 1~32767.</font>";
            } elseif ($new_char_name != $char_name && (strlen($new_char_name) < 3 || strlen($new_char_name) > 10)) {
                echo "<font color='#b81e1e'>Char name does not match required length (3~10 symbols).</font>";
            } elseif ($new_char_name != $char_name && mssql_num_rows(mssql_query("select name from character where name='$new_char_name'")) > 0) {
                echo "<font color='#b81e1e'>Character with name $new_char_name already exist.</font>";
            } else {
                mssql_query("update character set clevel='$level',resets='$resets',class='$class',experience='$exp',money='$zen',pklevel='$pk',pkcount='$pkcount',ctlcode='$gm',strength='$str',dexterity='$agi',vitality='$vit',energy='$ene',leveluppoint='$levelup',eventPoints = '$eventPoints',resetTime = '$resetTime',questNumber='$questNumber' where name='$char_name'");

                syncCharacterStats($character['accountId'], $character['name']);

                $updatedValues = array();

                if ($character['eventPoints'] != $eventPoints) {
                    $updatedValues[] = 'Event Points: ' . $character['eventPoints'] . ' => ' . $eventPoints;
                }
                if ($character['questNumber'] != $questNumber) {
                    $updatedValues[] = 'Quest Number: ' . $character['questNumber'] . ' => ' . $questNumber;
                }
                if ($character['resets'] != $resets) {
                    $updatedValues[] = 'Res: ' . $character['resets'] . ' => ' . $resets;
                }
                if ($character['clevel'] != $level) {
                    $updatedValues[] = 'Lvl: ' . $character['clevel'] . ' => ' . $level;
                }
                if ($character['experience'] != $exp) {
                    $updatedValues[] = 'Exp: ' . $character['experience'] . ' => ' . $exp;
                }
                if ($character['pklevel'] != $pk) {
                    $updatedValues[] = 'PK: ' . decode_pklevel($character['pklevel']) . ' => ' . decode_pklevel($pk);
                }
                if ($character['money'] != $zen) {
                    $updatedValues[] = 'Zen: ' . $character['money'] . ' => ' . $zen;
                }
                if ($character['ctlcode'] != $gm) {
                    $updatedValues[] = 'Status: ' . decode_status($character['ctlcode']) . ' => ' . decode_status($gm);
                }
                if ($character['class'] != $class) {
                    $updatedValues[] = 'Class: ' . decode_class($character['class']) . ' => ' . decode_class($class);
                }
                if ($character['leveluppoint'] != $levelup) {
                    $updatedValues[] = 'LvlUpPnt: ' . $character['leveluppoint'] . ' => ' . $levelup;
                }
                if ($character['strength'] != $str) {
                    $updatedValues[] = 'Str: ' . $character['strength'] . ' => ' . $str;
                }
                if ($character['dexterity'] != $agi) {
                    $updatedValues[] = 'Agi: ' . $character['dexterity'] . ' => ' . $agi;
                }
                if ($character['vitality'] != $vit) {
                    $updatedValues[] = 'Vit: ' . $character['vitality'] . ' => ' . $vit;
                }
                if ($character['energy'] != $ene) {
                    $updatedValues[] = 'Ene: ' . $character['energy'] . ' => ' . $ene;
                }

                $log = 'Update character Name: ' . $char_name . ($char_name != $new_char_name ? ' => ' . $new_char_name : '') . (count($updatedValues) > 0 ? ', ' . implode(
                    ', ',
                    $updatedValues
                ) : '') . '.';

                if ($char_name != $new_char_name) {
                    $log_newname = "[NewName] $new_char_name, ";
                    mssql_query("UPDATE [Character] set [Name]='$new_char_name' where [Name]='$char_name';
                        UPDATE [AccountCharacter] set [GameID1]='$new_char_name' where [GameID1]='$char_name';
                        UPDATE [AccountCharacter] set [GameID2]='$new_char_name' where [GameID2]='$char_name';
                        UPDATE [AccountCharacter] set [GameID3]='$new_char_name' where [GameID3]='$char_name';
                        UPDATE [AccountCharacter] set [GameID4]='$new_char_name' where [GameID4]='$char_name';
                        UPDATE [AccountCharacter] set [GameID5]='$new_char_name' where [GameID5]='$char_name';
                        UPDATE [AccountCharacter] set [GameIDC]='$new_char_name' where [GameIDC]='$char_name';
                        UPDATE [Guild] set [G_Master]='$new_char_name' where [G_Master]='$char_name';
                        UPDATE [GuildMember] set [Name]='$new_char_name' where [Name]='$char_name';
                        UPDATE [OptionData] set [Name]='$new_char_name' where [Name]='$char_name';
                        UPDATE [EVENT_INFO] set [CharacterName]='$new_char_name' where [CharacterName]='$char_name';
                        UPDATE [EVENT_INFO_BC] set [CharacterName]='$new_char_name' where [CharacterName]='$char_name';
                        UPDATE [BloodCastle_Ranking] set [Name]='$new_char_name' where [Name]='$char_name';
                        UPDATE [desban] set [Name]='$new_char_name' where [Name]='$char_name';
                        UPDATE [warnings] set [Name]='$new_char_name' where [Name]='$char_name';
                        UPDATE [CharacterStats] set [Name]='$new_char_name' where [Name]='$char_name';
                    ");
                }
                WebLog($_SESSION["username"], "EditCharacter", $log);
                echo "<font color='#56910f'>Character was successfully updated.</font>";
            }
        }
    } elseif ($_POST["submit"] == "clear_inv" && admin_code() >= 0.5) {
        $name = secure($_POST["character"]);

        mssql_query("UPDATE Character SET [inventory]=" . str_pad("0x", 1522, "F") . " WHERE Name='$name'");

        WebLog($_SESSION["username"], "EditCharacter", "Clear inventory character " . $name . ".");

        echo "<font color='#56910f'>$name's inventory was successfully cleared.</font>";
    } elseif ($_POST["submit"] == "add_rena" && admin_code() >= 2) {
        $name = secure($_POST["character"]);
        $renaCount = intval($_POST["renaCount"]);

        if ($renaCount > 0 && $renaCount <= 64) {
            $addedRena = 0;

            for ($i = 1; $i <= $renaCount; $i++) {
                if (!addItemToInventory($name, 14, 21, 0)) {
                    break;
                }

                $addedRena++;
            }

            if ($addedRena > 0) {
                WebLog($_SESSION["username"], "AddRena", "Add " . $addedRena . " rena to character " . $name . ".");
                echo "<font color='#56910f'>Successfully added $addedRena rena to $name's inventory.</font>";
            } else {
                echo "<font color='#b81e1e'>There is no enough space in $name's inventory.</font>";
            }
        } else {
            echo "<font color='#b81e1e'>Rena max count value must be in the range 1~64.</font>";
        }
    } elseif ($_POST["submit"] == "add_stone" && admin_code() >= 2) {
        $name = secure($_POST["character"]);
        $stoneCount = intval($_POST["stoneCount"]);

        if ($stoneCount > 0 && $stoneCount <= 64) {
            $addedStone = 0;

            for ($i = 1; $i <= $stoneCount; $i++) {
                if (!addItemToInventory($name, 14, 21, 0, 1)) {
                    break;
                }

                $addedStone++;
            }

            if ($addedStone > 0) {
                WebLog($_SESSION["username"], "AddStone", "Add " . $addedStone . " stone to character " . $name . ".");
                echo "<font color='#56910f'>Successfully added $addedStone stone to $name's inventory.</font>";
            } else {
                echo "<font color='#b81e1e'>There is no enough space in $name's inventory.</font>";
            }
        } else {
            echo "<font color='#b81e1e'>Stone max count value must be in the range 1~64.</font>";
        }
    } elseif ($_POST["submit"] == "ban") {

        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name=\'ban_character_form\']").submit(function () {

                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/characters.php",
                        type: "POST",
                        data: "submit=ban_save&" + str,
                        success: function (data) {
                            $("#ban_info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });

            });
        </script>
        <?php
        $char_name = secure($_POST["banname"]);
        ?>
        <br />
        <form action="" method="post" name="ban_character_form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Ban Character</h6>
            </div>
            <div class="card-body">
                <input type="hidden" name="name" value="<?= $char_name ?>" />
                <div class="row g-3">
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Name</label>
                            <input type="text" value="<?= $char_name ?>" disabled="disabled" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Screen1</label>
                            <input type="text" name="screen1" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Screen2</label>
                            <input type="text" name="screen2" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Screen3</label>
                            <input type="text" name="screen3" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Reason</label>
                            <input type="text" name="reason" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Days</label>
                            <input type="text" name="days" class="form-control flex-fill" />
                        </div>
                    </div>
                </div>
                <div id="ban_info" class="mt-3" style="height:20px;line-height:20px;"></div>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <button type="submit" class="btn btn-danger">Ban Character</button>
                </div>
            </div>
        </form>
        <?php
    } elseif ($_POST["submit"] == "ban_save") {
        $char_name = secure($_POST["name"]);
        $exist = mssql_query("select ctlcode from character where name='$char_name'");
        $cltcode = mssql_fetch_row($exist);
        if (mssql_num_rows($exist) < 1) {
            echo "<font color='#b81e1e'>Character does not exist.</font>";
        } elseif ($cltcode[0] == "1") {
            echo "<font color='#b81e1e'>Character is already banned.</font>";
        } elseif (!hasRightsToManageCharacter($char_name)) {
            echo "<font color='#b81e1e'>You don't have rights to ban this character.</font>";
        } else {
            $who = mssql_fetch_row(mssql_query("SELECT TOP 1 name FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' AND ctlcode >='8' ORDER BY adminlevel DESC"));
            $screen1 = secure($_POST["screen1"]);
            $screen2 = secure($_POST["screen2"]);
            $screen3 = secure($_POST["screen3"]);
            $reason = secure($_POST["reason"]);
            $days = (int) $_POST["days"];
            if (strlen($reason) < 5) {
                echo "<font color='#b81e1e'>Reason should be at least 5 symbols.</font>";
            } elseif ($days < 1) {
                echo "<font color='#b81e1e'>Enter days value.</font>";
            } else {
                $time1 = time();
                $time2 = $time1 + (24 * 60 * 60 * $days);
                $date1 = date("m/d/Y G:i:s", $time1);
                $date2 = date("m/d/Y G:i:s", $time2);
                mssql_query("insert into desban (name,bantime,unbantime,vbantime,vunbantime,reason,bdays,who,screen1,screen2,screen3) VALUES ('$char_name','$time1','$time2','$date1','$date2','$reason','$days','$who[0]','$screen1','$screen2','$screen3')");
                mssql_query("update character set ctlcode='1' where name='$char_name'");

                WebLog(
                    $_SESSION["username"],
                    "BanCharacter",
                    "Ban character $char_name for $days with reason $reason."
                );

                echo "<font color='#56910f'>Character was successfully banned.</font>";
            }
        }
    } elseif ($_POST["submit"] == "warn") {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name=\'warn_character_form\']").submit(function () {

                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/characters.php",
                        type: "POST",
                        data: "submit=warn_save&" + str,
                        success: function (data) {
                            $("#warn_info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });

            });
        </script>
        <?php
        $char_name = secure($_POST["warnname"]);
        ?>
        <br />
        <form action="" method="post" name="warn_character_form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Warn Character</h6>
            </div>
            <div class="card-body">
                <input type="hidden" name="name" value="<?= $char_name ?>" />
                <div class="row g-3">
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Name</label>
                            <input type="text" value="<?= $char_name ?>" disabled="disabled" class="form-control flex-fill" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Reason</label>
                            <input type="text" name="reason" class="form-control flex-fill" />
                        </div>
                    </div>
                </div>
                <div id="warn_info" class="mt-3" style="height:20px;line-height:20px;"></div>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <button type="submit" class="btn btn-warning">Warn Character</button>
                </div>
            </div>
        </form>
        <?php
    } elseif ($_POST["submit"] == "warn_save") {
        $char_name = secure($_POST["name"]);
        $exist = mssql_query("select ctlcode from character where name='$char_name'");
        $cltcode = mssql_fetch_row($exist);
        if (mssql_num_rows($exist) < 1) {
            echo "<font color='#b81e1e'>Character does not exist.</font>";
        } elseif (!hasRightsToManageCharacter($char_name)) {
            echo "<font color='#b81e1e'>You don't have rights to warn this character.</font>";
        } else {
            $who = mssql_fetch_row(mssql_query("SELECT TOP 1 name FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' AND ctlcode >='8' ORDER BY adminlevel DESC"));
            $reason = secure($_POST["reason"]);

            if (strlen($reason) < 5) {
                echo "<font color='#b81e1e'>Reason should be at least 5 symbols.</font>";
            } else {

                $warn_info = mssql_fetch_row(mssql_query("Select name,warning,reason1,reason2,reason3,who1,who2,who3 from warnings where name='$char_name'"));

                if ($warn_info[1] == '1') {
                    mssql_query("update warnings set warning='2',who2='$who[0]',reason2='$reason' where name='$char_name'");
                    echo "<font color='#56910f'>Character was successfully warned for the second time.</font>";
                    WebLog(
                        $_SESSION["username"],
                        "WarnCharacter",
                        "Warn character $char_name for second time with reason $reason."
                    );
                } elseif ($warn_info[1] == '2') {

                    mssql_query("update warnings set warning='3',who3='$who[0]',reason3='$reason' where name='$char_name'");
                    $time1 = time();
                    $time2 = $time1 + (24 * 60 * 60 * 7);
                    $date1 = date("m/d/Y G:i:s", $time1);
                    $date2 = date("m/d/Y G:i:s", $time2);
                    mssql_query("insert into desban (name,bantime,unbantime,vbantime,vunbantime,reason,bdays,who) VALUES ('$char_name','$time1','$time2','$date1','$date2','100% warning','7','$who[0]')");
                    mssql_query("update character set ctlcode='1' where name='$char_name'");
                    WebLog(
                        $_SESSION["username"],
                        "WarnCharacter",
                        "Warn character $char_name for third time with reason $reason."
                    );
                    echo "<font color='#56910f'>Character was successfully warned for the third time and banned for 7 days.</font>";
                } elseif ($warn_info[1] == '3') {
                    echo "<font color='#56910f'>Character already has 100% warning.</font>";
                } else {
                    mssql_query("insert into warnings (name,warning,reason1,who1) VALUES ('$char_name','1','$reason','$who[0]')");
                    WebLog(
                        $_SESSION["username"],
                        "WarnCharacter",
                        "Warn character $char_name for first time with reason $reason."
                    );
                    echo "<font color='#56910f'>Character was successfully warned for the first time.</font>";
                }
            }
        }
    } else {
        $name = str_replace(" ", "", str_replace("%", "", secure($_POST["charname"])));
        $searchby = (int) $_POST["searchby"];

        if (strlen($name) < 2 || strlen($name) > 10) {
            echo "<font color='#b81e1e'>Search word can't contain less than 2 symbols.</font>";
        } else {
            if ($searchby == '1') {
                $query = mssql_query("select name,clevel,resets,class,accountid,ctlcode from character where name like '%$name%' order by name asc");
            } elseif ($searchby == '2' && admin_code() >= 0.5) {
                $query = mssql_query("select name,clevel,resets,class,accountid,ctlcode from character where accountid like '%$name%' order by accountid asc");
            }
            $results = mssql_num_rows($query);
            if ($results > 0) {
                ?>
                <script type="text/javascript">
                    $(function () {
                        // Use event delegation for dynamically loaded forms
                        $(document).on('submit', "form[name='edit'],form[name='ban'],form[name='warn'],form[name='achieve']", function (e) {
                            e.preventDefault();
                            if (!$("#manage").length) {
                                $('.mt-3:last').after('<div id="manage" class="mt-3"></div>');
                            }
                            $("#manage").empty().html('<img src="assets/images/loading.gif" alt="" />');
                            var str = $(this).serialize();
                            var formName = $(this).attr('name');
                            var url = 'mods/admin/characters.php';
                            $.ajax({
                                url: url,
                                type: "POST",
                                data: "submit=" + formName + "&" + str,
                                success: function (data) {
                                    $("#manage").hide().html(data).fadeIn("fast");
                                },
                                error: function(xhr, status, error) {
                                    $("#manage").html('<div class="alert alert-danger">Error: ' + error + '</div>');
                                }
                            });
                            return false;
                        });

                        $(document).on('submit', "form[name='eventWins']", function (e) {
                            e.preventDefault();
                            if (!$("#manage").length) {
                                $('.mt-3:last').after('<div id="manage" class="mt-3"></div>');
                            }
                            $("#manage").empty().html('<img src="assets/images/loading.gif" alt="" />');
                            var str = $(this).serialize();
                            var url = 'mods/admin/characters/eventWins.php';
                            $.ajax({
                                url: url,
                                type: "POST",
                                data: "submit=eventWins&" + str,
                                success: function (data) {
                                    $("#manage").hide().html(data).fadeIn("fast");
                                },
                                error: function(xhr, status, error) {
                                    $("#manage").html('<div class="alert alert-danger">Error: ' + error + '</div>');
                                }
                            });
                            return false;
                        });
                    });
                </script>

                <div class="mt-3">
                    <h6 class="mb-3"><b>Search Results (<?= $results ?>)</b></h6>
                    <table class="table table-dark table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <?php
                                if (admin_code() >= 1) {
                                    echo '<th>Account</th>';
                                }
                                ?>
                                <th><?= text_name ?></th>
                                <th><?= text_level ?></th>
                                <th><?= text_resets ?></th>
                                <th>On</th>
                                <th>Status</th>
                                <?php
                                if (admin_code() >= 0.5) {
                                    echo '<th>Edit</th>';
                                }
                                ?>
                                <th>Ban</th>
                                <th>Warn</th>
                                <?php
                                if (admin_code() >= 1) {
                                    echo '<th>Events</th>';
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            for ($i = 0; $i < $results; ++$i) {
                                $rank = $i + 1;
                                $row = mssql_fetch_row($query);
                                if (!char_online($row[0])) {
                                    $on[0] = '<img src="' . asset("images/OFFLINE.GIF") . '" width=12 height=12 ></center>';
                                } else {
                                    $on[0] = '<img src="' . asset("images/ONLINE.GIF") . '" width=12 height=12 ></center>';
                                }

                                if ($row[5] == 1) {
                                    $status = "<span class='badge bg-danger p-2'>Banned</span>";
                                } elseif ($row[5] == 0) {
                                    $status = "<span class='badge bg-success p-2'>Normal</span>";
                                } elseif ($row[5] == $blackmu['admin_ctlcode']) {
                                    $status = "<span class='badge bg-primary p-2'>GM</span>";
                                }

                                ?>
                                <tr>
                                    <td><?= $rank ?></td>

                                    <?php
                                    if (admin_code() >= 1) {
                                        echo "<td>" . $row[4] . "</td>";
                                    }
                                    ?>
                                    <td><?= $row[0] ?></td>
                                    <td><?= $row[1] ?></td>
                                    <td>[<?= number_format($row[2]) ?>]</td>
                                    <td><?= $on[0] ?></td>
                                    <td><?= $status ?></td>
                                    <?php
                                    if (admin_code() >= 0.5) {
                                        ?>
                                        <td class='text-center'>
                                            <form method='POST' name='edit' action="#" style="display: inline;">
                                                <input name='editname' type='hidden' value='<?= $row[0] ?>' />
                                                <button type='submit' class='btn btn-primary'>Edit</button>
                                            </form>
                                        </td>
                                        <?php
                                    }
                                    ?>
                                    <td class="text-center">
                                        <form method='POST' name='ban' action="" style="display: inline;">
                                            <input name='banname' type='hidden' value='<?= $row[0] ?>' />
                                            <button type='submit' class='btn btn-danger'>Ban</button>
                                        </form>
                                    </td>
                                    <td class="text-center">
                                        <form method='POST' name='warn' action="" style="display: inline;">
                                            <input name='warnname' type='hidden' value='<?= $row[0] ?>' />
                                            <button type='submit' class='btn btn-warning'>Warn</button>
                                        </form>
                                    </td>
                                    <?php
                                    if (admin_code() >= 1) {
                                        ?>
                                        <td class='text-center'>
                                            <form method='POST' name='eventWins' action='' style="display: inline;">
                                                <input name='name' type='hidden' value='<?= $row[0] ?>' />
                                                <button type='submit' class='btn btn-info'>Events</button>
                                            </form>
                                        </td>
                                        <?php
                                    }
                                    ?>
                                </tr>
                                <?php
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <!-- Container for edit/ban/warn/events forms -->
                <div id="manage" class="mt-3"></div>
                <?php
            } else {
                echo "<div class='mt-3'><div class='alert alert-danger'>Sorry we can't find any character with name like <b>$name</b>.</div></div>";
            }
        }
    }
}
?>