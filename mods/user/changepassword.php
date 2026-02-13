<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $('#changepassword').submit(function () {
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/user/changepassword.php",
                        type: "POST",
                        data: "submit=changepassword&" + str,
                        success: function (data) {
                            if (data && data.message) {
                                showAlert('success', data.message);
                            } else {
                                showAlert('error', data.message);
                            }
                        }
                    });
                    return false;

                });
            });
        </script>

        <form method="POST" action="" id="changepassword">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Change Password</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 200px;">New Password</label>
                                <input type="password" name="newpassword" maxlength="10" class="form-control flex-fill">
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <label class="form-label mb-0 text-end" style="min-width: 200px;">Confirm Password</label>
                                <input type="password" name="renewpassword" maxlength="10" class="form-control flex-fill">
                            </div>
                            <div class="d-flex gap-2 justify-content-center">
                                <button type="submit" class="btn btn-primary">Change Password</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <? } else {

        if (empty($_POST["newpassword"]) || empty($_POST["renewpassword"])) {
            echo "<p class='text-danger'>Some fields were left blank.</p>";
        } else {
            if ($_POST["newpassword"] != $_POST["renewpassword"]) {
                echo "<p class='text-danger'>Passwords did not match.</p>";
            } else {
                $acc = secure($_SESSION["username"]);
                $newpass = secure($_POST["newpassword"]);
                $query = mssql_query("select memb___id,memb__pwd from memb_info where memb___id='$acc'");


                if ($blackmu['md5'] == 0) {
                    mssql_query("update memb_info set memb__pwd='$newpass' where memb___id='$acc'");
                } elseif ($blackmu['md5'] == 1) {
                    mssql_query("update memb_info set memb__pwd=[dbo].[fn_md5]('$newpass','$acc'),memb__pwd2='$newpass' where memb___id='$acc'");
                }

                $_SESSION["password"] = $newpass;

                echo "<p class='text-success'>Your password has been successfully changed.</p>";
            }
        }
    }
}
?>