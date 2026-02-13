<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once BASE_PATH . "/app/services/GeoIP2.php";
include_once BASE_PATH . "/app/core/functions.webBank.php";
language();

$GeoIP2 = new GeoIP2();

if (admin_code() >= 1) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {

                $('#form').submit(function () {
                    $("#info").empty().html('<img src="assets/images/loading.gif" alt="" />');
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/accounts.php",
                        type: "POST",
                        data: "submit=accounts&" + str,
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
                <h6 class="mb-0 text-uppercase fw-bold">Accounts Management</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-5">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Search By</label>
                            <select name="searchby" class="form-select flex-fill">
                                <option value="1" selected>Account</option>
                                <option value="2">IP</option>
                                <option value="3">Password</option>
                                <option value="4">Email</option>
                                <option value="5">Secret Question</option>
                                <option value="6">Secret Answer</option>
                                <option value="7">Notes</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Search Word</label>
                            <input name="account" type="text" maxlength="50" class="form-control flex-fill">
                        </div>
                    </div>
                    <div class="col-2 d-flex align-items-center">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </div>
            </div>
        </form>
        <div id="info" class="mt-3"></div>
    <? } elseif ($_POST["submit"] == "edit") {
        ?>
        <script type="text/javascript">

            $(function () {

                $("form[name='edit_acc_form']").submit(function () {

                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/admin/accounts.php",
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

        $acc_name = secure($_POST["editacc"]);

        if (hasRightsToManageAccount($acc_name)) {

            $whpw = mssql_fetch_row(mssql_query("Select pw from warehouse where accountid='$acc_name'"));

            if ($blackmu['md5'] == 1) {
                $query = mssql_query("Select memb___id,memb__pwd2,sno__numb,bloc_code,mail_addr,fpas_ques,fpas_answ,exception,notes, overrideCountry from MEMB_INFO where memb___id='$acc_name'");
            } elseif ($blackmu['md5'] == 0) {
                $query = mssql_query("Select memb___id,memb__pwd,sno__numb,bloc_code,mail_addr,fpas_ques,fpas_answ,exception,notes, overrideCountry from MEMB_INFO where memb___id='$acc_name'");
            }

            $info = mssql_fetch_row($query);

            if ($info[3] == 1) {
                $mode = "<option value='1'>Blocked</option><option value='0'>Normal</option>";
            } elseif ($info[3] == 0) {
                $mode = "<option value='0'>Normal</option><option value='1'>Blocked</option>";
            }
            if ($info[7]) {
                $exc_checked = "checked='checked'";
            }

            ?>
            <form action="" method="post" name="edit_acc_form" class="card">
                <div class="card-header">
                    <h6 class="mb-0 text-uppercase fw-bold">Edit Account</h6>
                </div>
                <div class="card-body">
                    <input type="hidden" name="acc" value="<?= $info[0] ?>" />
                    <input type="hidden" name="pass" value="<?= (admin_code() >= 1 ? $info[1] : " *hidden*") ?>" />
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Account</label>
                                <input type="text" name="account" value="<?= $info[0] ?>" disabled="disabled"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Password</label>
                                <input type="text" name="new_pass" value="<?= (admin_code() >= 1 ? $info[1] : "*hidden*") ?>"
                                    maxlength="10" class="form-control flex-fill" />
                            </div>
                        </div>

                        <?php
                        if (admin_code() >= 2) {
                            $storedItemsInBank = getStoredItemsInBank($info[0]);

                            ?>
                            <div class="col-6">
                                <div class="d-flex align-items-center gap-3">
                                    <label class="form-label mb-0 text-end" style="min-width: 120px;">Credits</label>
                                    <input type="text" name="credits" value="<?= getCredits($info[0]) ?>"
                                        class="form-control flex-fill" />
                                </div>
                            </div>
                            <?php
                            foreach ($storedItemsInBank as $item) {
                                echo '<div class="col-6">
                                    <div class="d-flex align-items-center gap-3">
                                        <label class="form-label mb-0 text-end" style="min-width: 120px;">' . $item['name'] . '</label>
                                        <input type="text" name="user_' . $item['alias'] . '" value="' . $item['count'] . '" class="form-control flex-fill" />
                                    </div>
                                </div>';
                            }

                            ?>
                            <div class="col-6">
                                <div class="d-flex align-items-center gap-3">
                                    <label class="form-label mb-0 text-end" style="min-width: 120px;">Override Country</label>
                                    <input type="text" name="overrideCountry" value="<?= $info[9] ?>" class="form-control flex-fill" />
                                </div>
                            </div>
                            <?php
                        }
                        ?>

                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">WH Pass</label>
                                <input type="text" name="whpass" value="<?= $whpw[0] ?>" maxlength="4"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Status</label>
                                <select name="status" class="form-select flex-fill"><?= $mode ?></select>
                            </div>
                        </div>
                        <!-- <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Exception</label>
                                <div class="flex-fill">
                                    <input type="checkbox" name="exception" value="1" class="form-check-input" <?= $exc_checked ?>>
                                </div>
                            </div>
                        </div> -->
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Email</label>
                                <input type="text" name="email" value="<?= $info[4] ?>" maxlength="50"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Secret Question</label>
                                <input type="text" name="squest" value="<?= $info[5] ?>" maxlength="20"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Secret Answer</label>
                                <input type="text" name="sansw" value="<?= $info[6] ?>" maxlength="20"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex align-items-start gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Notes</label>
                                <textarea name="notes" style="height:100px;"
                                    class="form-control flex-fill"><?= trim($info[8]) ?></textarea>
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

            <?php
        }
    } else {
        if ($_POST["submit"] == "edit_save") {
            $acc = secure($_POST["acc"]);

            if (hasRightsToManageAccount($acc)) {
                $exist = mssql_num_rows(mssql_query("select memb___id from memb_info where memb___id='$acc'"));
                if ($exist < 1) {
                    echo "<font color='#b81e1e'>Account does not exist.</font>";
                } else {
                    $pass = secure($_POST["pass"]);
                    $new_pass = secure($_POST["new_pass"]);
                    $whpass = (int) $_POST["whpass"];
                    $status = (int) $_POST["status"];
                    $exc = (int) $_POST["exception"];
                    $email = secure($_POST["email"]);
                    $squest = secure($_POST["squest"]);
                    $sansw = secure($_POST["sansw"]);
                    $notes = secure(trim($_POST["notes"]));

                    if (strlen($new_pass) < 1 || strlen($new_pass) > 10) {
                        echo "<font color='#b81e1e'>Password can't be blank.</font>";
                    } else {
                        mssql_query("update memb_info set bloc_code='$status',exception='$exc',mail_addr='$email',fpas_ques='$squest',fpas_answ='$sansw',notes='$notes' where memb___id='$acc'");
                        if ($pass != $new_pass && admin_code() >= 1) {
                            if ($blackmu['md5'] == 0) {
                                mssql_query("update memb_info set memb__pwd='$new_pass' where memb___id='$acc'");
                            } else {
                                if ($blackmu['md5'] == 1) {
                                    mssql_query("update memb_info set memb__pwd2='$new_pass',memb__pwd=[dbo].[fn_md5]('$new_pass','$acc') where memb___id='$acc'");
                                }
                            }
                        }

                        mssql_query("update warehouse set pw='$whpass' where accountid='$acc'");
                        WebLog($_SESSION["username"], "EditAccount", "Update account $acc.");


                        if (admin_code() >= 2) {
                            updateCredits($acc, $_POST['credits']);

                            $newRena = intval($_POST['rena']);
                            $renaDifference = $newRena - getRena($acc);

                            $addedItems = [];
                            $removedItems = [];
                            $storedItemsInBank = getStoredItemsInBank($acc);

                            foreach ($storedItemsInBank as $item) {
                                $newItemCount = intval($_POST['user_' . $item['alias']]);
                                $difference = $newItemCount - $item['count'];

                                if ($difference > 0) {
                                    bankAddItem($acc, $difference, $item['alias']);

                                    $addedItems[] = number_format($difference) . ' ' . $item['name'] . ' => ' . number_format($newItemCount);
                                } else if ($difference < 0) {
                                    bankReduceItem($acc, $difference, $item['alias']);

                                    $removedItems[] = number_format(abs($difference)) . ' ' . $item['name'] . ' => ' . number_format($newItemCount);
                                }
                            }

                            $addedItemsDescription = '';
                            $removedItemsDescription = '';

                            if (count($addedItems) > 0) {
                                $addedItemsDescription = ' Added ' . joinListOfItems($addedItems) . '.';
                            }

                            if (count($removedItems) > 0) {
                                $removedItemsDescription = ' Removed ' . joinListOfItems($removedItems) . '.';
                            }

                            if ($addedItemsDescription || $removedItemsDescription) {
                                WebLog(
                                    $_SESSION["username"],
                                    "ManageWebBank",
                                    "Account " . $acc . "." . $addedItemsDescription . $removedItemsDescription
                                );
                            }

                            $overrideCountry = secure(trim($_POST["overrideCountry"]));
                            mssql_query("update memb_info set overrideCountry='$overrideCountry' where memb___id='$acc'");
                        }

                        echo "<font color='#56910f'>Account was successfully updated.</font>";
                    }
                }
            }
        } elseif ($_POST["submit"] == "block") {
            ?>
            <script type="text/javascript">
                $(function () {

                    $("form[name=ban_acc_form]").submit(function () {

                        var str = $(this).serialize();
                        $.ajax({
                            url: "mods/admin/accounts.php",
                            type: "POST",
                            data: "submit=block_save&" + str,
                            success: function (data) {
                                $("#block_info").hide().html(data).fadeIn("fast");
                            }
                        });
                        return false;

                    });

                });
            </script>
            <?php
            $acc = secure($_POST["banacc"]);
            ?>
            <br />
            <form action="" method="post" name="ban_acc_form" class="card">
                <div class="card-header">
                    <h6 class="mb-0 text-uppercase fw-bold">Block Account</h6>
                </div>
                <div class="card-body">
                    <input type="hidden" name="acc" value="<?= $acc ?>" />
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Name</label>
                                <input type="text" value="<?= $acc ?>" disabled="disabled" class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Reason</label>
                                <input type="text" name="reason" value="<?= secure($_POST["reason"]) ?>"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 120px;">Days</label>
                                <input type="text" name="days" value="<?= secure($_POST["days"]) ?>"
                                    class="form-control flex-fill" />
                            </div>
                        </div>
                    </div>
                    <div id="block_info" class="mt-3" style="height:20px;line-height:20px;"></div>
                    <div class="d-flex gap-2 justify-content-center mt-3">
                        <button type="submit" class="btn btn-danger">Block Account</button>
                    </div>
                </div>
            </form>
            <?php
        } elseif ($_POST["submit"] == "block_save") {
            $acc = secure($_POST["acc"]);
            $exist = mssql_query("select bloc_code from memb_info where memb___id='$acc'");
            $bloc_code = mssql_fetch_row($exist);
            if (mssql_num_rows($exist) < 1) {
                echo "<font color='#b81e1e'>Account does not exist.</font>";
            } elseif ($bloc_code[0] == "1") {
                echo "<font color='#b81e1e'>Account is already blocked.</font>";
            } elseif (!hasRightsToManageAccount($acc)) {
                echo "<font color='#b81e1e'>You don't have rights to block this account.</font>";
            } elseif ($acc == $_SESSION['username']) {
                echo "<font color='#b81e1e'>You can't block your own account.</font>";
            } else {
                $who = mssql_fetch_row(mssql_query("SELECT TOP 1 name FROM character WHERE accountid='" . secure($_SESSION["username"]) . "' AND ctlcode >='8' ORDER BY adminlevel DESC"));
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
                    mssql_query("insert into banacc (account,bantime,unbantime,vbantime,vunbantime,reason,bdays,who) VALUES ('$acc','$time1','$time2','$date1','$date2','$reason','$days','$who[0]')");
                    mssql_query("update memb_info set bloc_code='1' where memb___id='$acc'");

                    WebLog(
                        $_SESSION["username"],
                        "BlockAccount",
                        "Block account $acc for $days days with reason $reason."
                    );

                    echo "<font color='#56910f'>Account was successfully blocked.</font>";
                }
            }
        } else {
            $account = preg_replace('/\s+/', ' ', str_replace("%", "", secure($_POST["account"])));
            $searchby = (int) $_POST["searchby"];

            if (strlen($account) < 3) {
                echo "<font color='#b81e1e'>Search word can't contain less than 3 symbols.</font>";
            } else {

                switch ($searchby) {
                    case 1:
                        $table = "memb_info";
                        $searchby = "memb___id collate Chinese_PRC_CI_AS";
                        break;
                    case 2:
                        $table = "memb_stat";
                        $searchby = "ip";
                        $addiotionalClause = "or exists (select ip from memb_ip where memb___id = $table.memb___id and ip like '%$account%')";
                        break;
                    case 3:
                        $table = "memb_info";
                        $searchby = "memb__pwd";
                        break;
                    case 4:
                        $table = "memb_info";
                        $searchby = "mail_addr";
                        break;
                    case 5:
                        $table = "memb_info";
                        $searchby = "fpas_ques";
                        break;
                    case 6:
                        $table = "memb_info";
                        $searchby = "fpas_answ";
                        break;
                    case 7:
                        $table = "memb_info";
                        $searchby = "notes";
                        $account = str_replace(" ", "%", $account);
                        break;
                }

                $query = mssql_query("select memb___id from $table where $searchby like '%$account%' $addiotionalClause and memb___id collate Chinese_PRC_CI_AS not in (select accountid from character where ctlcode >= 8 and adminlevel >= " . floatval(admin_code()) . " and accountid != '" . secure($_SESSION['username']) . "') order by memb___id asc");

                $results = mssql_num_rows($query);
                if ($results > 0) {
                    ?>
                    <script type="text/javascript">

                        $(function () {

                            $("form[name=edit],form[name=block]").submit(function () {
                                var str = $(this).serialize();
                                $.ajax({
                                    url: "mods/admin/accounts.php",
                                    type: "POST",
                                    data: "submit=" + this.name + "&" + str,
                                    success: function (data) {
                                        $("#manage").hide().html(data).fadeIn("fast");
                                    }
                                });
                                return false;

                            });

                            $(".show-ip-details").click(function () {
                                var account = $(this).data('account');
                                $(".ip-log").toggle();
                                if ($(".ip-log").is(":visible")) {
                                    $(this).text("Hide");
                                } else {
                                    $(this).text("Show IP Log");
                                }
                            });
                        });
                    </script>
                    <div id="manage"></div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold">Search Results (<?= $results ?>)</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-dark table-striped">
                                <thead>
                                    <tr>
                                        <td>#</td>
                                        <td>Account</td>
                                        <td>Password</td>
                                        <td>Email</td>
                                        <td>Last IP</td>
                                        <td>On</td>
                                        <td>Status</td>
                                        <td>Edit</td>
                                        <td>Block</td>
                                        <!-- <td>IP Log</td> -->
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php

                                    for ($i = 0; $i < $results; ++$i) {
                                        $rank = $i + 1;
                                        $acc = mssql_fetch_row($query);

                                        if (!hasRightsToManageAccount($acc[0])) {
                                            continue;
                                        }

                                        if ($blackmu['md5'] == 0) {
                                            $row = mssql_fetch_row(mssql_query("select memb___id,memb__pwd,sno__numb,mail_addr,fpas_ques,fpas_answ,exception,bloc_code from memb_info where memb___id ='$acc[0]'"));
                                        } else {
                                            if ($blackmu['md5'] == 1) {
                                                $row = mssql_fetch_row(mssql_query("select memb___id,memb__pwd2,sno__numb,mail_addr,fpas_ques,fpas_answ,exception,bloc_code from memb_info where memb___id ='$acc[0]'"));
                                            }
                                        }

                                        $ip = mssql_fetch_row(mssql_query("select ip from memb_stat where memb___id='$acc[0]'"));

                                        $ipLog = mssql_query("select IP,ConnectTM,DisconnectTM from memb_ip where memb___id='$acc[0]' order by ConnectTM desc");

                                        if (!acc_online($row[0])) {
                                            $on[0] = '<i class="fas fa-circle text-danger"></i> Offline';
                                        }
                                        if (acc_online($row[0])) {
                                            $on[0] = '<i class="fas fa-circle text-success"></i> Online';
                                        }

                                        if ($row[7] > 0) {
                                            // $status = "<div style='margin:0 auto;width:55px;height:20px;line-height:20px;background-color:yellow;color:black;'><b>Blocked</b></div>";
                                            $status = "<span style='color:red;'>Blocked</span>";
                                        } else {
                                            $status = "<span style='color:green;'>Normal</span>";
                                        }

                                        ?>
                                        <tr>
                                            <td><?= $rank ?></td>
                                            <td><?= $row[0] ?></td>
                                            <td><?= (admin_code() >= 1 ? $row[1] : "*hidden*") ?></td>
                                            <td>
                                                <div class="text-wrap"><?= $row[3] ?></div>
                                            </td>
                                            <td><?= $ip[0] ?></td>
                                            <td><?= $on[0] ?></td>
                                            <td><?= $status ?></td>
                                            <td>
                                                <form method='POST' name='edit' action='' class="d-inline">
                                                    <input name='editacc' type='hidden' value="<?= $row[0] ?>" />
                                                    <input type='submit' class='btn btn-primary btn-sm' value='Edit' />
                                                </form>
                                            </td>
                                            <td>
                                                <form method='POST' name='block' action='' class="d-inline">
                                                    <input name='banacc' type='hidden' value="<?= $row[0] ?>" />
                                                    <input type='submit' class='btn btn-danger btn-sm' value='Block' />
                                                </form>
                                            </td>
                                                <!-- <td>
                                                    <input type='button' class='btn btn-primary btn-sm show-ip-details'
                                                        data-account="<?= $row[0] ?>" value='Show' />
                                                </td> -->
                                        </tr>
                                        <tr class="alt1 ip-log" style="display:none">
                                            <td colspan="3">IP Address</td>
                                            <td colspan="3">Country</td>
                                            <td colspan="2">Connect Time</td>
                                            <td colspan="2">Disconnect Time</td>
                                        </tr>
                                        <?php
                                        while ($array = mssql_fetch_array($ipLog)) {
                                            ?>
                                            <tr class="alt1 ip-log" style="display:none">
                                                <td colspan="3"><?= $array['IP'] ?></td>
                                                <td colspan="3"><?= $GeoIP2->getCountry($array['IP']) ?></td>
                                                <td colspan="2"><?= $array['ConnectTM'] ?></td>
                                                <td colspan="2"><?= $array['DisconnectTM'] ?></td>
                                            </tr>
                                            <?php
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php
                } else {
                    ?>
                    <div class="card mt-3">
                        <div class="card-body">
                            <div class="alert alert-danger">Sorry we can't find anything like <b><?= $account ?></b>.</div>
                        </div>
                    </div>
                    <?php
                }
            }
        }
    }
}
?>