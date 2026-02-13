<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/core/functions.items.php");
language();
if (admin_code() >= 2) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='edit']").submit(function () {
                    $("#manage").empty().html('<img src="assets/images/loading.gif" alt="" />');
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/admins.php",
                        type: "POST",
                        data: "submit=" + this.name + "&" + str,
                        success: function (data) {
                            $("#manage").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });

            });
        </script>
        <div id="manage"></div>

        <table class="table table-dark" border="0" cellpadding="2" cellspacing="2">
            <tr class="head">
                <td>#</td>
                <td>Character</td>
                <td>Account</td>
                <td>Credits</td>
                <td>Rank</td>
                <td>Level</td>
                <td>Skype</td>
                <td>Hidden</td>
                <td>Edit</td>
            </tr>
            <?php
            $query = mssql_query("SELECT name,adminlevel,color,accountid,customcolor,rank,admincode,hidden FROM character WHERE ctlcode>='8' AND adminlevel<'4' ORDER BY priority DESC, adminlevel DESC,rank DESC");

            for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                $rank = $i + 1;
                $row = mssql_fetch_row($query);
                $skype = mssql_fetch_row(mssql_query("select skype from memb_info where memb___id='$row[3]'"));

                $credits = mssql_fetch_row(mssql_query("SELECT credits FROM MEMB_CREDITS WHERE memb___id='$row[3]'"));

                if ($i % 2 == 0) {
                    $class = "alt1";
                } else {
                    $class = "alt2";
                }

                if ($row[1] == 0.1) {
                    $row[1] = 'GM Rookie';
                } elseif ($row[1] == 0.2) {
                    $row[1] = 'GameMaster';
                } elseif ($row[1] == 0.5) {
                    $row[1] = 'Super GM';
                } else {
                    $row[1] = "Admin Level $row[1]";
                }

                if ($row[4] != "0") {
                    $color = "#$row[4]";
                    $cvqt = "#$row[4]";
                } else {
                    if ($row[2] == 1) {
                        $color = "Red";
                    }
                    if ($row[2] == 2) {
                        $color = "Blue";
                    }
                    if ($row[2] == 3) {
                        $color = "Yellow";
                    }
                    if ($row[2] == 4) {
                        $color = "Orange";
                    }
                    if ($row[2] == 5) {
                        $color = "Green";
                    }
                    if ($row[2] == 6) {
                        $color = "White";
                    }
                    if ($row[2] == 7) {
                        $color = "Purple";
                    }
                    if ($row[2] == 8) {
                        $color = "Pink";
                    }

                    if ($row[2] == 0) {
                        $color = "#666666";
                        $cvqt = 'Grey';
                    } else {
                        $cvqt = "$color";
                    }
                }
                ?>
                <form method="POST" name="edit" action="">
                    <tr class="<?= $class ?>">
                        <td>
                            <?= $rank ?>
                        </td>
                        <td>
                            <?= $row[0] ?>
                        </td>
                        <td>
                            <?= $row[3] ?>
                        </td>
                        <td>
                            <?= number_format($credits[0]) ?>
                        </td>
                        <td><img src="assets/images/adminranks/rank_small_<?= $row[5] ?>.gif" alt="" /></td>
                        <td><span style="color:<?= $color ?>;">
                                <?= $row[1] ?>
                            </span></td>
                        <td><a href="skype:<?= $skype[0] ?>?chat">
                                <?= $skype[0] ?>
                            </a></td>
                        <td>
                            <?= ($row[7] ? 'Yes' : 'No') ?>
                        </td>
                        <td>
                            <input name="editname" type="hidden" value="<?= $row[0] ?>" />
                            <button type="submit" class="btn btn-primary">Edit</button>
                        </td>
                    </tr>
                </form>
                <?php
            }
            ?>
        </table>
        <?php

    } elseif ($_POST["submit"] == "edit") {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='edit_admin_form']").submit(function () {

                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/admins.php",
                        type: "POST",
                        data: "submit=edit_save&" + str,
                        success: function (data) {
                            $("#edit_info").hide().html(data).fadeIn("fast");
                        }
                    });
                    return false;

                });

            });
        </script>
        <?php

        $char_name = secure($_POST["editname"]);


        $row = mssql_fetch_row(mssql_query("Select name,adminlevel,color,accountid,customcolor,rank,admincode,customTitle,hidden from character where name='$char_name'"));
        $contact = mssql_fetch_row(mssql_query("select skype,langs from memb_info where memb___id='$row[3]'"));

        if ($row[2] == 0) {
            $clr0 = "selected";
        }
        if ($row[2] == 1) {
            $clr1 = "selected";
        }
        if ($row[2] == 2) {
            $clr2 = "selected";
        }
        if ($row[2] == 3) {
            $clr3 = "selected";
        }
        if ($row[2] == 4) {
            $clr4 = "selected";
        }
        if ($row[2] == 5) {
            $clr5 = "selected";
        }
        if ($row[2] == 6) {
            $clr6 = "selected";
        }
        if ($row[2] == 7) {
            $clr7 = "selected";
        }
        if ($row[2] == 8) {
            $clr8 = "selected";
        }

        if ($row[1] == 0.1) {
            $level_1 = "selected";
        }
        if ($row[1] == 0.2) {
            $level0 = "selected";
        }
        if ($row[1] == 0.5) {
            $level05 = "selected";
        }
        if ($row[1] == 1) {
            $level1 = "selected";
        }
        if ($row[1] == 2) {
            $level2 = "selected";
        }

        $rank[$row[5]] = "selected";

        $color = "
            <option value='0' $clr0>Grey</option>
            <option value='1' $clr1>Red</option>
            <option value='2' $clr2>Blue</option>
            <option value='3' $clr3>Yellow</option>
            <option value='4' $clr4>Orange</option>
            <option value='5' $clr5>Green</option>
            <option value='6' $clr6>White</option>
            <option value='7' $clr7>Purple</option>
            <option value='8' $clr8>Pink</option>
            ";


        $level = "
            <option value='0.1' $level_1>GM Rookie</option>
            <option value='0.2' $level0>GameMaster</option>
            <option value='0.5' $level05>Super GM</option>
            <option value='1' $level1>Admin Level 1</option>";

        if ($row[1] == 2) {
            $level .= "<option value='2' $level2>Admin Level 2</option>";
        }

        $rank = "
            <option value='1' $rank[1]>Rank 1</option>
            <option value='2' $rank[2]>Rank 2</option>
            <option value='3' $rank[3]>Rank 3</option>
            <option value='4' $rank[4]>Rank 4</option>
            <option value='5' $rank[5]>Rank 5</option>
            <option value='6' $rank[6]>Rank 6</option>
            <option value='7' $rank[7]>Rank 7</option>
            ";

        ?>

        <form action="" method="post" name="edit_admin_form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Edit Admin Rights</h6>
            </div>
            <div class="card-body">
                <input type="hidden" name="name" value="<?= $row[0] ?>" />
                <input type="hidden" name="account" value="<?= $row[3] ?>" />
                <div class="row g-3">
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Name</label>
                            <input type="text" class="form-control flex-fill" value="<?= $row[0] ?>" disabled="disabled" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Level</label>
                            <select name="level" class="form-select flex-fill"><?= $level ?></select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Rank</label>
                            <select name="rank" class="form-select flex-fill"><?= $rank ?></select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Color</label>
                            <select name="color" class="form-select flex-fill"><?= $color ?></select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Custom Color</label>
                            <input name="customcolor" type="text" class="form-control flex-fill" value="<?= trim($row[4]) ?>" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Custom Title</label>
                            <input name="customTitle" type="text" class="form-control flex-fill" value="<?= trim($row[7]) ?>" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Skype</label>
                            <input name="skype" type="text" class="form-control flex-fill" value="<?= trim($contact[0]) ?>" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Languages</label>
                            <input name="langs" type="text" class="form-control flex-fill" value="<?= trim($contact[1]) ?>" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">AdminCode</label>
                            <input name="admincode" type="text" class="form-control flex-fill" value="<?= trim($row[6]) ?>"
                                maxlength="10" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Hidden</label>
                            <div class="flex-fill">
                                <input name="hidden" type="checkbox" class="form-check-input" value="1" <?= ($row[8] ? ' checked="checked"' : '') ?> />
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Credits</label>
                            <input name="credits" type="text" class="form-control flex-fill"
                                value="<?= getCredits($row[3]) ?>" />
                        </div>
                    </div>
                </div>
                <div id="edit_info" class="mt-3" style="height:20px;line-height:20px;"></div>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>
            </div>
        </form>
        <br />


        <?php
    } else {
        if ($_POST["submit"] == "edit_save") {

            $char_name = secure($_POST["name"]);
            $account = secure($_POST["account"]);
            $characterDetails = getCharacterDetails($account, $char_name);
            $rank = secure($_POST["rank"]);
            $level = secure($_POST["level"]);
            $color = secure($_POST["color"]);
            $customcolor = secure($_POST["customcolor"]);
            $customTitle = secure($_POST["customTitle"]);
            $skype = secure($_POST["skype"]);
            $langs = secure($_POST["langs"]);
            $admincode = secure($_POST["admincode"]);
            $hidden = intval($_POST["hidden"]);
            if (strlen($customcolor) < 2) {
                $customcolor = 0;
            }

            if ($characterDetails['adminlevel'] < 2 && $level >= 2) {
                echo "<span style='color:#ff7050;'><b>You can't set adminlevel 2 from the website.</b></span>";
            } else {
                if ($characterDetails['adminlevel'] != $level && !hasRightsToManageAccount($account)) {
                    echo "<span style='color:#ff7050;'><b>You don't have rights to change adminlevel of this character.</b></span>";
                } else {
                    if (strlen($admincode) != 10 && strlen($admincode) > 0) {
                        echo "<span style='color:#ff7050;'><b>Admin code should be 10 symbols long.</b></span>";
                    } else {
                        mssql_query("update character set adminlevel='$level',color='$color',customcolor='$customcolor',rank='$rank',admincode='$admincode', customTitle='$customTitle', hidden='$hidden' where name='$char_name'");
                        mssql_query("update memb_info set skype='$skype',langs='$langs' where memb___id='$account'");

                        WebLog(
                            $_SESSION["username"],
                            "AdminManage",
                            "Update admin [character] $char_name [account] $account."
                        );

                        updateCredits($account, $_POST['credits']);

                        echo "<span style='color:#56910f;'><b>Admin was successfully updated.</b></span>";
                    }
                }
            }
        }
    }
}


?>