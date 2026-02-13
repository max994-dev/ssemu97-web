<?

function login()
{
    if (isset($_POST["account"])) {
        require(__DIR__ . "/../../../config.php");

        $account = secure($_POST['account']);
        $password = secure($_POST['password']);
        $adminCode = secure($_POST['adminCode']);

        $query = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$account' and memb__pwd='$password'");

        if (mssql_num_rows($query) > 0) {

            $adminCodeInfo = mssql_fetch_row(mssql_query("select top 1 admincode from character where accountid='$account' and CtlCode >=8 and adminlevel >=2 order by adminlevel desc"));

            if ($adminCodeInfo[0] == $adminCode && strlen($adminCode) == 10) {
                $_SESSION['username'] = $account;
                $_SESSION['password'] = $password;
                $_SESSION['admin_code'] = $adminCode;
            }
        }
    }
}


// logged() is already defined in app/core/functions.php
// Item editor needs admin code check, so we check it separately
// The core logged() function will be used, and we add admin code validation in index.php

function logout()
{
    if (isset($_GET["logout"])) {
        unset($_SESSION['username']);
        unset($_SESSION['password']);
        unset($_SESSION['admin_code']);
    }
}

?>