<?php
session_start();
require __DIR__ . '/../../config.php';
include_once(BASE_PATH . '/app/core/functions.php');
// secure() function is already defined in app/core/functions.php
include_once(TOOLS_PATH . "/item-editor/includes/functions.php");
include_once(TOOLS_PATH . "/item-editor/includes/function.login.php");
language();
ob_start();

// Handle login and logout
logout();
login();

// Check if user is logged in and has valid admin code for item editor
$logged = false;
if (logged()) {
    $account = secure($_SESSION['username']);
    $adminCode = isset($_SESSION['admin_code']) ? secure($_SESSION['admin_code']) : '';
    
    if (!empty($adminCode)) {
        $adminCodeInfo = mssql_fetch_row(mssql_query("select top 1 admincode from character where accountid='$account' and CtlCode >=8 and adminlevel >=2 order by adminlevel desc"));
        if (isset($adminCodeInfo[0]) && $adminCodeInfo[0] == $adminCode && strlen($adminCode) == 10) {
            $logged = true;
        }
    }
}

if ($logged) {
}

?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html>

<head>
    <title>MuOnline Inventory Editor</title>
    <meta http-equiv="Content-Type" content="text/html; charset=windows-1251">
    <script type="text/javascript" src="images/overlib.js"></script>
    <link href="images/style.css" rel="stylesheet" type="text/css">
</head>
<?php if ($logged) { ?>

    <body onLoad="show_items('<? echo $_SESSION["charname"] ?>'); wsic(0); item_options('item?1');"
        oncontextmenu='return false;' style="background-image: url(images/background.JPG);">

        <table cellpadding="0" cellspacing="0" border="0" align="center" width="840">
            <tr>

                <th valign="top">
                    <table cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td colspan="2"><img src="assets/images/table-1-header.png" alt=""></td>
                        </tr>

                        <tr style="background-image: url(images/table-bg1.png);">
                            <th valign="top">
                                <div style="border-right:1px dashed #000000;">
                                    <table width=192 cellpadding="1" cellspacing="0" border="0">
                                        <tr onClick="wsic(0);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(0);">Swords</a></td>
                                        </tr>
                                        <tr onClick="wsic(1);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(1);">Axes</a></td>
                                        </tr>
                                        <tr onClick="wsic(2);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(2);">Maces</a></td>
                                        </tr>
                                        <tr onClick="wsic(3);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(3);">Spears</a></td>
                                        </tr>
                                        <tr onClick="wsic(4);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(4);">Bows/X-Bows</a></td>
                                        </tr>
                                        <tr onClick="wsic(5);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(5);">Staffs</a></td>
                                        </tr>
                                        <tr onClick="wsic(7);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(6);">Helmets</a></td>
                                        </tr>
                                        <tr onClick="wsic(8);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(7);">Armors</a></td>
                                        </tr>
                                        <tr onClick="wsic(10);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(8);">Gloves</a></td>
                                        </tr>
                                        <tr onClick="wsic(9);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(9);">Pants</a></td>
                                        </tr>
                                        <tr onClick="wsic(11);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(10);">Boots</a></td>
                                        </tr>
                                        <tr onClick="wsic(6);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(11);">Shields</a></td>
                                        </tr>
                                        <tr onClick="wsic(12);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(12);">Rings, Pendants, Other</a></td>
                                        </tr>
                                        <tr onClick="wsic(13);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(13);">Jewels, Quest</a></td>
                                        </tr>
                                        <tr onClick="wsic(14);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(14);">Wings, Capes</a></td>
                                        </tr>
                                        <tr onClick="wsic(15);" style="cursor: pointer;"
                                            onmouseover="this.style.backgroundColor='#CCCCCC';"
                                            onmouseout="this.style.backgroundColor=''">
                                            <td><a onClick="wsic(15);">Scrolls, Orbs, Consumables</a></td>
                                        </tr>
                                    </table>
                                </div>
                            </th>

                            <th valign="top">
                                <div style="width: 220px; height: 338px; overflow: scroll; overflow-x:hidden;"
                                    id="item_content">
                                </div>
                            </th>

                        </tr>
                        <tr>
                            <td colspan="2"><img src="assets/images/table-1-footer.png" alt=""></td>
                        </tr>

                    </table>
                    <br>
                    <table cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td><img src="assets/images/table-2-header.png" alt=""></td>
                        </tr>
                        <tr>

                            <td style="background-image: url(images/table-bg2.png);">
                                <div align="center" id="item_options"></div>
                            </td>

                        </tr>
                        <tr>
                            <td><img src="assets/images/table-2-footer.png" alt=""></td>
                        </tr>
                    </table>
                </th>

                <th valign="top">
                    <table cellpadding="0" cellspacing="0" border="0" width="360">
                        <tr>
                            <td>
                                <input type="text" id="charname" value="Character Name" size="15" onclick="this.value=''">
                            </td>
                            <td>
                                <div onClick="show_items(document.getElementById('charname').value);"
                                    style="cursor:pointer; width: 100px; height: 20px; background-image: url(images/button1.png); background-position: center;"
                                    onmouseover="this.style.backgroundImage='url(images/button2.png)'"
                                    onmouseout="this.style.backgroundImage='url(images/button1.png)';"></div>
                            </td>
                            <td><a href="<?php 
                                // Calculate root website URL (2 levels up from tools/item-editor/)
                                $protocol = httpsOn() ? 'https' : 'http';
                                $scriptPath = $_SERVER['SCRIPT_NAME'];
                                // Remove tools/item-editor/index.php from path
                                $rootPath = dirname(dirname(dirname($scriptPath)));
                                $rootPath = ($rootPath === '/' || $rootPath === '.' || $rootPath === '\\') ? '' : $rootPath;
                                echo $protocol . '://' . $_SERVER['SERVER_NAME'] . $rootPath . '/';
                            ?>" class="logout">Return to Website</a></td>
                        </tr>
                    </table>
                    <br>
                    <table cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td colspan="3"><img src="assets/images/table-3-header.png" alt=""></td>
                        </tr>
                        <tr>
                            <td width="10" style="background-image: url(images/bar1.png);"></td>
                            <td>
                                <div id="equipted_items"></div>
                            </td>
                            <td width="10" style="background-image: url(images/bar1.png);"></td>
                        </tr>
                        <tr>
                            <td colspan="3"><img src="assets/images/table-3-footer.png" alt=""></td>
                        </tr>
                    </table>
                </th>
            </tr>
        </table>
    </body>
<?php } else { ?>

    <body style="background-image: url(images/bg1.gif);color:#292929;">
        <form method="post" name="login" id="login" action="index.php">
            <table align="center" width="250" cellpadding="1" cellspacing="0">
                <tr>
                    <td height="20" class="text_login" align="left">
                        <font size="1" color="white"><b>Account:</b></font>
                    </td>
                    <td width="100"><input type="text" size="20" maxlength="20"  name="account"></td>
                </tr>

                <tr>
                    <td height="20" class="text_login" align="left">
                        <font size="1" color="white"><b>Password:</b></font>
                    </td>
                    <td width="100"><input type="password" size="20" maxlength="20"  name="password"></td>
                </tr>
                <tr>
                    <td height="20" class="text_login" align="left">
                        <font size="1" color="white"><b>Admin Code:</b></font>
                    </td>
                    <td width="100"><input type="password" size="20" maxlength="10"  name="adminCode"></td>
                </tr>

            </table>
            <table align="center" width="100%" cellpadding="0" cellspacing="0" class="text">
                <tr>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td align="center"><input name="submit"  type="submit" value="Go To Inventory Editor">
                    </td>
                </tr>
            </table>
        </form>
    </body>
<?php } ?>

</html>