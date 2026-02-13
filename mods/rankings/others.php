<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (!isset($_POST["submit"])) {
    ?>
    <script type="text/javascript">
        $(function () {
            $('#form').submit(function () {
                $("#info").empty().html('<img src="assets/images/loading.gif" alt="" />');
                var str = $(this).serialize();
                $.ajax({
                    url: "mods/rankings/others.php",
                    type: "POST",
                    data: "submit=others&" + str,
                    success: function (data) {
                        $("#info").hide().html(data).fadeIn("fast");
                    }
                });
                return false;

            });
        });
    </script>
    <div class="row">
        <div class="col-3">
            <div class="card mb-3">
                <form method="post" action="" id="form">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                        <h6 class="mb-0">Filter</h6>
                        <div class="d-flex align-items-center flex-wrap ">
                            <div class="d-flex align-items-center me-2">
                                <label class="me-2 mb-0"><? echo text_top; ?>:</label>
                                <select name="top_rank" class="form-select form-select-sm flex-fill">
                                    <option value="10">10</option>
                                    <option value="20">20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                    <option value="200">200</option>
                                    <option value="500">500</option>
                                </select>
                            </div>

                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <label class="me-2 mb-0 flex-fill"><? echo text_select; ?>:</label>
                            <select name='rank' class="form-select form-select-sm flex-fill">
                                <option value='pk'>PK</option>
                                <option value='ds'>DeviL Square</option>
                                <option value='zen'><?=text_zen;?></option>
                            </select>
                        </div>
                        <div class="text-center w-100">
                            <button type="submit" name="submit"
                                class="btn btn-primary"><? echo text_show_ranking; ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-9">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0 text-uppercase fw-bold">Rankings</h6>
                </div>
                <div class="card-body">
                    <div id="info"></div>
                </div>
            </div>
        </div>
    </div>
<? } else {
    // include "../../../config.php";
    $top_rank = (int) $_POST['top_rank'];
    $ranking = secure($_POST['rank']);

    if ($top_rank < 1) {
        $top_rank = 1;
    } else {
        if ($top_rank > 500) {
            $top_rank = 500;
        }
    }


    if ($ranking == "pk") {
        $query = mssql_query("Select TOP $top_rank Name,Class,MapNumber,pkcount from Character where ctlcode !='32' and ctlcode !='1' and ctlcode !='8'  order by pkcount desc, resets desc");

        ?>

        <h6 class="mb-0 text-uppercase fw-bold"><? echo text_top; ?>         <? echo $top_rank; ?>         <? echo text_killers; ?></h6>
        <table class="table table-dark" border="0" cellpadding="2" cellspacing="2">
            <thead>
                <tr>
                    <th>#</th>
                    <th><? echo text_name; ?></th>
                    <th><? echo text_pk; ?></th>
                    <th><? echo text_location; ?></th>
                    <th><? echo text_class; ?></th>
                    <th><? echo text_status; ?></th>
                </tr>
            </thead>
            <tbody>
            <?php
    } elseif ($ranking == "ds") {
        $query = mssql_query("Select TOP $top_rank charactername,class,point from event_info order by Point desc");
        ?>
            <h6 class="mb-0 text-uppercase fw-bold"><? echo text_top; ?>         <? echo $top_rank; ?> Devil Square</h6>
            <table class="table table-dark" border="0" cellpadding="2" cellspacing="2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><? echo text_name; ?></th>
                        <th>Points</th>
                        <th><? echo text_class; ?></th>
                        <th><? echo text_status; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
    } elseif ($ranking == "zen") {
        $query = mssql_query("Select TOP $top_rank Name,Class,money,resets,clevel from Character where ctlcode !='32' and ctlcode !='1' and ctlcode !='8'  order by money desc, resets desc");

        ?>
            <h6 class="mb-0 text-uppercase fw-bold"><? echo text_top; ?>         <? echo $top_rank; ?>         <? echo text_zen; ?></h6>
            <table class="table table-dark">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><? echo text_name; ?></th>
                        <th><? echo text_zen; ?></th>
                        <th><? echo text_level; ?></th>
                        <th><? echo text_resets; ?></th>
                        <th><? echo text_class; ?></th>
                        <th><? echo text_status; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
    }

    for ($i = 0; $i < mssql_num_rows($query); ++$i) {
        $row = mssql_fetch_row($query);
        $rank = $i + 1;

        if (!char_online($row[0])) {
            $status[0] = '<img src="assets/images/Offline.gif" width=12 height=12 alt=""></center>';
        }
        if (char_online($row[0])) {
            $status[0] = '<img src="assets/images/Online.gif" width=12 height=12 alt=""></center>';
        }

        if ($i % 2 == 0) {
            $class = "alt1";
        } else {
            $class = "alt2";
        }


        if ($ranking == "pk") {
            ?>
                                <tr class="<?php echo $class; ?>">
                                    <td><?php echo $rank; ?></td>
                                    <td><a href='#!characters#character#<?php echo $row[0]; ?>'><?php echo $row[0]; ?></a></td>
                                    <td><?php echo $row[3]; ?></td>
                                    <td><?php echo decode_map($row[2]); ?></td>
                                    <td width='140'><?php echo decode_class($row[1]); ?></td>
                                    <td><?php echo $status[0]; ?></td>
                                </tr>
                                <?php
        } elseif ($ranking == "ds") {
            ?>
                                <tr class="<?php echo $class; ?>">
                                    <td><?php echo $rank; ?>.</td>
                                    <td><a href='#!characters#character#<?php echo $row[0]; ?>'><?php echo $row[0]; ?></a></td>
                                    <td><?php echo number_format($row[2]); ?></td>
                                    <td width='140'><?php echo decode_class($row[1]); ?></td>
                                    <td><?php echo $status[0]; ?></td>
                                </tr>
                                <?php
        } elseif ($ranking == "zen") {
            ?>
                                <tr class="<?php echo $class; ?>">
                                    <td><?php echo $rank; ?>.</td>
                                    <td><a href='#!characters#character#<?php echo $row[0]; ?>'><?php echo $row[0]; ?></a></td>
                                    <td><?php echo number_format($row[2]); ?></td>
                                    <td><?php echo $row[3]; ?></td>
                                    <td><?php echo $row[4]; ?></td>
                                    <td width='140'><?php echo decode_class($row[1]); ?></td>
                                    <td><?php echo $status[0]; ?></td>
                                </tr>
                                <?php
        }

    }

    ?>
                    </tbody>
                </table>
                <?php
}

?>