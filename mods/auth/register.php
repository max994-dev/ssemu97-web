<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
global $blackmu;

// Handle registration submission
if (isset($_POST["submit"]) && $_POST["submit"] == "register_account") {
    try {
        if (empty($_POST["username"]) || empty($_POST["password"]) || empty($_POST["repassword"]) || empty($_POST["email"]) || empty($_POST["squestion"]) || empty($_POST["sanswer"])) {
            throw new Exception('Some fields were left blank.');
        }

        if (
            !preg_match('/^([a-zA-Z0-9\-\_])+$/', $_POST["username"])
            || !preg_match(
                '/^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/',
                $_POST["password"]
            )
            || !preg_match(
                '/^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/',
                $_POST["email"]
            )
            || !preg_match(
                '/^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/',
                $_POST["squestion"]
            )
            || !preg_match(
                '/^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/',
                $_POST["sanswer"]
            )
        ) {
            throw new Exception('Some fields contain forbidden characters.');
        }

        if (
            (strlen($_POST["username"]) < 3 || strlen($_POST["username"]) > 10) ||
            (strlen($_POST["password"]) < 6 || strlen($_POST["password"]) > 10) ||
            (strlen($_POST["email"]) < 5 || strlen($_POST["email"]) > 50) ||
            (strlen($_POST["squestion"]) < 3 || strlen($_POST["squestion"]) > 20) ||
            (strlen($_POST["sanswer"]) < 3 || strlen($_POST["sanswer"]) > 20)
        ) {
            throw new Exception('Some fields does not match the specifed length.');
        }

        if ($_POST["password"] != $_POST["repassword"]) {
            throw new Exception('Passwords did not match.');
        }

        if (
            mssql_num_rows(mssql_query("select mail_addr FROM MEMB_INFO WHERE mail_addr='$_POST[email]'")) > 0 ||
            mssql_num_rows(mssql_query("select memb___id FROM MEMB_INFO WHERE memb___id collate Chinese_PRC_CI_AS = '$_POST[username]'")) > 0
        ) {
            throw new Exception('Username or Email is already used by another user.');
        }

        $date = date('m/d/Y');

        if ($blackmu['md5'] == 0) {
            mssql_query("INSERT INTO MEMB_INFO (memb___id,memb__pwd,memb_name,sno__numb,mail_addr,appl_days,modi_days,out__days,true_days,mail_chek,bloc_code,ctl1_code,fpas_ques,fpas_answ) VALUES ('$_POST[username]','$_POST[password]','DeviL Mu','1','$_POST[email]',$date,$date,'2005-01-03','2005-01-03','1','0','0','$_POST[squestion]','$_POST[sanswer]')");

            if ($blackmu['register']['insertChargeInfo']) {
                mssql_query("INSERT INTO VI_CURR_INFO 
                (ends_days,chek_code,used_time,memb___id,memb_name,memb_guid,sno__numb,Bill_Section,Bill_value,Bill_Hour,Surplus_Point,Surplus_Minute,Increase_Days) 
                select '2005','1',1234,memb___id,memb___id,memb_guid,sno__numb,'6','3','6','6','2003-11-23 10:36:00','0' from MEMB_INFO where memb___id='$_POST[username]'");
            }
        }
        elseif ($blackmu['md5'] == 1) {
            mssql_query("INSERT INTO MEMB_INFO (memb___id,memb__pwd,memb_name,sno__numb,mail_addr,appl_days,modi_days,out__days,true_days,mail_chek,bloc_code,ctl1_code,memb__pwd2,fpas_ques,fpas_answ) VALUES ('$_POST[username]',[dbo].[fn_md5]('$_POST[password]','$_POST[username]'),'DeviL Mu','1','$_POST[email]',$date,$date,'2005-01-03','2005-01-03','1','0','0','$_POST[password]','$_POST[squestion]','$_POST[sanswer]')");
        }

        // AJAX submission - return JSON response
        $result = array(
            'code' => 'ok',
            'message' => 'Your account has been successfully created.'
        );
    } catch (Exception $e) {
        $result = array(
            'code' => 'error',
            'message' => $e->getMessage()
        );
    }

    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

// Handle validation checks
if (isset($_POST["submit"])) {
    if ($_POST["submit"] == "check_email") {
        if (preg_match('/^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/', $_POST["email"])) {
            if (mssql_num_rows(mssql_query("select mail_addr FROM MEMB_INFO WHERE mail_addr='$_POST[email]'")) > 0) {
                echo "1";
            }
            else {
                echo "0";
            }
        }
        exit;
    }
    elseif ($_POST["submit"] == "check_username") {
        if (preg_match('/^([a-zA-Z0-9\-\_])+$/', $_POST["username"])) {
            if (mssql_num_rows(mssql_query("select memb___id FROM MEMB_INFO WHERE memb___id collate Chinese_PRC_CI_AS = '$_POST[username]'")) > 0) {
                echo "1";
            }
            else {
                echo "0";
            }
        }
        exit;
    }
    elseif ($_POST["submit"] == "check_secode") {
        $secode = (int) $_POST["secode"];
        if ($_SESSION['image_random_value'] != md5($secode)) {
            echo "1";
        }
        else {
            echo "0";
        }
        exit;
    }
}

// Display registration form
?>
<script type="text/javascript">
    $(function () {
        // AJAX form submission handler
        $('#register_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var formData = form.serializeArray();
            formData.push({
                name: 'submit',
                value: 'register_account'
            });

            $.post('mods/auth/register.php', $.param(formData), function(data) {
                if (typeof data === 'string') {
                    try {
                        data = JSON.parse(data);
                    } catch(e) {
                        showMessage('registerMessage', 'error', 'An error occurred. Please try again.');
                        return;
                    }
                }
                
                showMessage('registerMessage', data.code, data.message);

                if (data.code === 'ok') {
                    form.find('input').attr('disabled', 'disabled');
                    form.find('input[type="submit"]').hide();
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                }
            }, 'json').fail(function(xhr) {
                var msg = 'An error occurred. Please try again.';
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.message) msg = response.message;
                } catch(e) {}
                showMessage('registerMessage', 'error', msg);
            });
        });

        $('#username').keyup(function () {
            if ($(this).val().length > 0) {
                var filter = /^([a-zA-Z0-9\-\_])+$/;
                if ($('#username').val().length < 3) $('#username_info').html("<font color='#b81e1e'>This field cannot contain less than 3 symbols.</font>");
                else if (!filter.test($('#username').val())) $('#username_info').html("<font color='#b81e1e'>This field contains invalid symbols.</font>");
                else {
                    $.post('mods/auth/register.php', {
                        submit: 'check_username',
                        username: $(this).val()
                    }, function (data) {
                        if (data == "1") $('#username_info').html("<font color='#b81e1e'>This username is already used by another user.</font>");
                        else $('#username_info').html("<font color='#56910f'>Username OK.</font>");
                    });
                }
            }
        });

        $('#password').keyup(function () {
            if ($(this).val().length > 0) {
                var filter = /^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/;
                if ($('#password').val().length < 6) $('#password_info').html("<font color='#b81e1e'>This field cannot contain less than 6 symbols.</font>");
                else if (!filter.test($('#password').val())) $('#password_info').html("<font color='#b81e1e'>This field contains invalid symbols.</font>");
                else $('#password_info').html("<font color='#56910f'>Password OK.</font>");

                if ($('#repassword').val().length >= 1) {
                    if ($('#password').val() != $('#repassword').val()) $('#repassword_info').html("<font color='#b81e1e'>Passwords does not match.</font>");
                    else $('#repassword_info').html("<font color='#56910f'>Passwords match.</font>");
                }
            }
        });

        $('#repassword').keyup(function () {
            if ($(this).val().length > 0) {
                if ($('#password').val() != $('#repassword').val()) $('#repassword_info').html("<font color='#b81e1e'>Passwords does not match.</font>");
                else $('#repassword_info').html("<font color='#56910f'>Passwords match.</font>");
            }
        });

        $('#email').keyup(function () {
            if ($(this).val().length > 0) {
                var filter = /^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
                if (!filter.test($('#email').val())) $('#email_info').html("<font color='#b81e1e'>Email is invalid.</font>");
                else
                    $.post('mods/auth/register.php', {
                        submit: 'check_email',
                        email: $(this).val()
                    }, function (data) {
                        if (data == "1") $('#email_info').html("<font color='#b81e1e'>This email is already used by another user.</font>");
                        else $('#email_info').html("<font color='#56910f'>Email OK.</font>");
                    });
            }
        });

        $('#squestion').keyup(function () {
            if ($(this).val().length > 0) {
                var filter = /^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/;
                if ($('#squestion').val().length < 3) $('#squestion_info').html("<font color='#b81e1e'>This field cannot contain less than 3 symbols.</font>");
                else if (!filter.test($('#squestion').val())) $('#squestion_info').html("<font color='#b81e1e'>This field contains invalid symbols.</font>");
                else $('#squestion_info').html("<font color='#56910f'>Secret Question OK.</font>");
            }
        });

        $('#sanswer').keyup(function () {
            if ($(this).val().length > 0) {
                var filter = /^([a-zA-Z0-9\-\_\!\@\#\$\%\^\&\*\(\)\{\}\~\[\]])+$/;
                if ($('#sanswer').val().length < 3) $('#sanswer_info').html("<font color='#b81e1e'>This field cannot contain less than 3 symbols.</font>");
                else if (!filter.test($('#sanswer').val())) $('#sanswer_info').html("<font color='#b81e1e'>This field contains invalid symbols.</font>");
                else $('#sanswer_info').html("<font color='#56910f'>Secret Answer OK.</font>");
            }
        });

        $('#secode').keyup(function () {
            if ($(this).val().length > 0) {
                var filter = /^([0-9])+$/;
                if ($('#secode').val().length < 5) $('#secode_info').html("<font color='#b81e1e'>This field cannot contain less than 5 symbols.</font>");
                else if (!filter.test($('#secode').val())) $('#secode_info').html("<font color='#b81e1e'>Security code can be only numbers.</font>");
                else
                    $.post('mods/auth/register.php', {
                        submit: 'check_secode',
                        secode: $(this).val()
                    }, function (data) {
                        if (data == "1") $('#secode_info').html("<font color='#b81e1e'>Wrong Code.</font>");
                        else $('#secode_info').html("<font color='#56910f'>Security code OK.</font>");
                    });
            }
        });
    });
</script>

<div class="alert alert-info">
    <div>Information</div>
    <p>Please fill in all fields to create your account.</p>
</div>
<br />
<form id="register_form" method="post">
    <table align="center" width="505" cellspacing="1" cellpadding="1">
        <tr>
            <td align="right">Username</td>
            <td align="left"><input name="username" id="username" type="text" maxlength="10" class="form-control"></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <p id="username_info"></p>
                <p style="width:400px;">Can be consisted of english letters (A-Z,a-z), numbers (0-9) and special
                    characters "-" and "_". Minimum length: 3 characters, maximum length: 10 characters.</p>
            </td>
        </tr>
        <tr>
            <td align="right">Password</td>
            <td align="left"><input name="password" id="password" type="password" maxlength="10" class="form-control"></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <p id="password_info"></p>
                <p style="width:400px">Can be consisted of all english letters (A-Z,a-z), numbers (0-9) and most
                    special characters "!@#$%^&*()-_{}~[ ]". Minimum length: 6 characters, maximum length: 10
                    characters</p>
            </td>
        </tr>
        <tr>
            <td align="right">Re Password</td>
            <td align="left"><input name="repassword" id="repassword" type="password" maxlength="10" class="form-control"></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <p id="repassword_info"></p>
                <p style="width:400px">Rewrite your password to see if they match.</p>
            </td>
        </tr>
        <tr>
            <td align="right">Email</td>
            <td align="left"><input name="email" id="email" type="text" maxlength="50" class="form-control"></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <p id="email_info"></p>
                <p style="width:400px">We will not send spam to the given email and we won't give it to any
                    institution. This is for systematic and customer service use only.</p>
            </td>
        </tr>
        <tr>
            <td align="right">Secret Question</td>
            <td align="left"><input name="squestion" id="squestion" type="text" maxlength="20" class="form-control"></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <p id="squestion_info"></p>
                <p style="width:400px">May contain letters from the english alphabet,numbers and most special
                    characters. In most cases you'll never need this, but in some, this may be your last chance of
                    shedding some light upon your account.</p>
            </td>
        </tr>
        <tr>
            <td align="right">Secret Answer</td>
            <td align="left"><input name="sanswer" id="sanswer" type="text" maxlength="20" class="form-control"></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <p id="sanswer_info"></p>
                <p style="width:400px">May contain letters from the english alphabet,numbers and most special
                    characters. Remember your secret answer, because it will be in major role if there's
                    trouble/confusion about your account.</p>
            </td>
        </tr>
        <tr>
            <td align="center" colspan="2">
                <div class="message-container mt-3">
                    <div class="message" id="registerMessage"></div>
                </div>
                <div><button type="submit" class="btn btn-primary">REGISTER</button></div>
            </td>
        </tr>
    </table>
</form>
