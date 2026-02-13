<?
// die("<font color=red style='font-size: 10pt'><b>This option is disabled.</b></font>");

require(__DIR__ . "/../config.php");
include(BASE_PATH . "/app/core/functions.php");
language();
//Configuration
$credits = '5';           //Credits per vote
$votehours = '24';        // 1= 1 hour, 2= 2 hours ......, 24= 24 hours

if (!isset($_POST["submit"])) {
    ?>
    <script type="text/javascript">
        var page = location.href.split("#!");
        page = page[1].split("#");
        $.post('mods/vote/vote.php', { submit: 'vote', vote: page[1] }, function (data) {
            $("#info").html(data);
        });
    </script>
    <div id="info"></div>
<? } else {
    if ($_POST["submit"] == "security") {
        $secode = (int) $_POST["secode"];
        $account = secure($_POST["acc"]);
        if ($_SESSION['image_random_value'] != md5($secode)) {
            echo "<font color='#b81e1e'>Wrong security code.</font>";
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
            if ($_COOKIE["votetime"] > time()) {
                $voted = true;
            }
            $voted_ip = mssql_fetch_array(mssql_query("SELECT * FROM Vote WHERE ip='$ip'"));
            if (!$voted and !$voted_ip) {

                $votetime = $votehours * 3600;
                setcookie("votetime", time() + $votetime, time() + $votetime, "/");
                // Add credits: ensure record exists, then update (matches XCredits stored procedure logic)
                mssql_query("IF ((SELECT COUNT(*) FROM MEMB_CREDITS WHERE memb___id='" . $account . "') != 1) INSERT INTO MEMB_CREDITS (memb___id, credits) VALUES ('" . $account . "', 0); UPDATE MEMB_CREDITS SET credits = credits + " . $credits . " WHERE memb___id = '" . $account . "'");
                $query = mssql_fetch_array(mssql_query("SELECT credits FROM MEMB_CREDITS WHERE memb___id='" . $account . "'"));
                $query = mssql_query("update memb_info set votes=votes+1 where memb___id='$account'");
                $sql = mssql_query("INSERT INTO Vote VALUES('$account'," . (time() + $votetime) . ",'$ip')");
                echo "<center><font color=green style='font-size: 10pt'><b>You successfully voted for $account and he won $credits credits for the WebShop.<br> You can vote again after $votehours hours.</b></font></center>";
            }
        }
    } else {

        //Start voting code
        $vote = secure($_POST['vote']);
        $exist = mssql_fetch_array(mssql_query("SELECT * FROM memb_info WHERE memb___id='$vote'"));
        if (!$exist) {
            echo "<center><font color=red style='font-size: 10pt'><b>User $vote does not exist!</b></font></center>";
        } else {
            $account = $exist['memb___id'];
            $ip = $_SERVER['REMOTE_ADDR'];

            $del = mssql_query("DELETE FROM Vote WHERE VoteEnd < " . time() . "");
            if ($_COOKIE["votetime"] > time()) {
                $voted = true;
            }
            $voted_ip = mssql_fetch_array(mssql_query("SELECT * FROM Vote WHERE ip='$ip'"));
            if (!$voted and !$voted_ip) {
                ?>

                <script type="text/javascript">
                $('#voteform').submit(function() {
                $.post('mods/vote/vote.php',{ submit: 'security', acc: '$account',secode: $('#secode').val()}, function(data){
                $('#voteresult').html(data);
                });
                return false;
                });
                </script>

                <form id="voteform" method="POST">
                    <table class="table table-dark" width='250'>
                        <tr class="head">
                            <td colspan='2'>Anti spam system</td>
                        </tr>
                        <tr class="alt1">
                            <td>Security Code</td>
                            <td> <img src='mods/auth/image_verify.php' alt='' /></td>
                        </tr>
                        <tr class="alt2">
                            <td>Enter Code</td>
                            <td> <input name="secode" id="secode" type="text" maxlength="5" size="6"></td>
                        </tr>
                    </table>
                    <br />
                    <button type="submit" class="btn btn-primary">Vote for $account</button>
                </form>
                <div id='voteresult'></div>

                <?php
            } else {
                $voteip = mssql_fetch_array(mssql_query("SELECT * FROM Vote WHERE ip='$ip'"));
                if (!$voteip) {
                    $voteip = array('VoteEnd' => $_COOKIE["votetime"]);
                }
                if ($voteip['VoteEnd'] > time()) {
                    $voteend = $voteip['VoteEnd'] - time();
                    echo "<center><font color=red style='font-size: 10pt'><b>You have already voted try again after <br><script src=\"js/clock.js\" type=\"text/javascript\"></script><div id=\"bxx\"></div><script src=\"js/clock.js\" type=\"text/javascript\"></script><div id=\"bxx\"></div><SCRIPT language=\"JavaScript\">pp='$voteend'; pk='1'; pl='$account'; ps=''; t(); </script></b></font></center>";
                }
            }
        }
    }
}

?>