<?

require(__DIR__ . "/../../config.php");

include_once(BASE_PATH . "/app/core/functions.php");

language();

// Temporary VIP badge function (until functions.php is updated on server)
if (!function_exists('get_vip_badge')) {
    function get_vip_badge($accountID) {
        $vipQuery = mssql_query("SELECT ISNULL(AccountLevel, 0) as VipLevel FROM MEMB_INFO WHERE memb___id = '$accountID'");
        
        if ($vipQuery && mssql_num_rows($vipQuery) > 0) {
            $vipRow = mssql_fetch_assoc($vipQuery);
            $vipLevel = intval($vipRow['VipLevel']);
            
            if ($vipLevel > 0) {
                $vipColors = ['', '#FFB366', '#E8E8E8', '#FFE566'];
                $vipBgColors = ['', 'rgba(255, 179, 102, 0.2)', 'rgba(232, 232, 232, 0.2)', 'rgba(255, 229, 102, 0.2)'];
                
                $vipColor = $vipColors[$vipLevel];
                $vipBgColor = $vipBgColors[$vipLevel];
                
                return '<span class="vip-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 12px; background: ' . $vipBgColor . '; border: 1px solid ' . $vipColor . '; font-size: 11px; font-weight: bold; color: ' . $vipColor . ';">
                    <i class="fas fa-crown" style="font-size: 10px;"></i>
                    VIP
                </span>';
            }
        }
        
        return '';
    }
}

if (!isset($_POST["submit"])) {

    ?>

    <script type="text/javascript">

        function loadRankings() {

            $("#info").empty().html('<img src="assets/images/loading.gif" alt="" />');

            // Get form data

            var $form = $('#form');

            var formData = $form.serializeArray();

            // Remove any existing submit field

            formData = formData.filter(function (item) {

                return item.name !== 'submit';

            });

            // Add submit=classes

            formData.push({ name: 'submit', value: 'classes' });



            // Convert to query string

            var dataString = $.param(formData);



            $.ajax({

                url: "mods/rankings/classes.php",

                type: "POST",

                data: dataString,

                success: function (data) {

                    $("#info").hide().html(data).fadeIn("fast");

                },

                error: function (xhr, status, error) {

                    $("#info").html('<div class="message error">Error loading rankings: ' + error + '</div>');

                }

            });

        }



        $(function () {

            // Auto-load rankings on page load

            loadRankings();



            $('#form').submit(function () {

                loadRankings();

                return false;

            });

        });

    </script>

    <div class="row">

        <div class="col-3">

            <div class="card">

                <form method="post" action="" id="form">

                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">

                        <h6 class="mb-0 text-uppercase fw-bold">Filter</h6>

                        <div class="d-flex align-items-center">

                            <label class="me-2 mb-0">

                                <? echo text_top; ?>:

                            </label>

                            <select name="top_rank" class="form-select form-select-sm">

                                <option value="10" selected="selected">10</option>

                                <option value="20">20</option>

                                <option value="50">50</option>

                                <option value="100">100</option>

                                <option value="200">200</option>

                                <option value="500">500</option>

                            </select>

                        </div>

                    </div>



                    <div class="card-body">

                        <div class="row g-2">

                            <?

                            for ($i = 0; $i <= 4; $i++) {

                                $baseClass = $i * 16;

                                if ($baseClass >= 48 && $baseClass <= 64) {

                                    $charactersCount = 1;

                                    $classIncrement = 2;

                                } else {

                                    $charactersCount = 2;

                                    $classIncrement = 1;

                                }



                                for ($k = 0; $k <= ($charactersCount - 1) * $classIncrement; $k += $classIncrement) {

                                    $characterClass = $baseClass + $k;

                                    ?>

                                    <div class="col-12">

                                        <div class="form-check">

                                            <input type="checkbox" name="class_<?php echo $characterClass; ?>" value="1"

                                                checked="checked" id="class_<?php echo $characterClass; ?>"

                                                class="form-check-input">

                                            <label for="class_<?php echo $characterClass; ?>" class="form-check-label">

                                                <?php echo decode_class($characterClass); ?>

                                            </label>

                                        </div>

                                    </div>

                                    <?php

                                }

                            }

                            ?>

                            <div class="text-center mt-3 w-100">

                                <button type="submit" name="submit" class="btn btn-primary">

                                    <?= text_show_ranking; ?>

                                </button>

                            </div>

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



<? } else if (isset($_POST["submit"]) && $_POST["submit"] == "classes") {

    $top_rank = isset($_POST['top_rank']) ? (int) secure($_POST['top_rank']) : 10;



    if ($top_rank < 1) {

        $top_rank = 1;

    } else {

        if ($top_rank > 500) {

            $top_rank = 500;

        }

    }



    $selectedClasses = array();



    for ($i = 0; $i <= 4; $i++) {

        $baseClass = $i * 16;

        if ($baseClass >= 48 && $baseClass <= 64) {

            $charactersCount = 2;

            $classIncrement = 2;

        } else {

            $charactersCount = 3;

            $classIncrement = 1;

        }



        for ($k = 0; $k <= ($charactersCount - 1) * $classIncrement; $k += $classIncrement) {

            $characterClass = $baseClass + $k;



            if (secure($_POST['class_' . $characterClass])) {

                $selectedClasses[] = $characterClass;

            }

        }

    }



    if (count($selectedClasses) > 0) {

        $selectedClassesStr = implode(',', $selectedClasses);

        $classFilter = "class in(" . $selectedClassesStr . ")";

    } else {

        // If no classes selected, show all classes (fallback)

        $classFilter = "1=1";

    }



    $query_allcharacters = "Select TOP $top_rank Name,Class,cLevel,resets,MapNumber,AccountID,strength,dexterity,vitality,energy,(select count(*) from EventWins where event='hof' and name=c.name) as hofWins from Character as c where ctlcode !='32' and ctlcode !='1' and ctlcode !='8' and " . $classFilter . " order by hofWins desc, resets desc ,clevel desc, resetTime asc";



    $result = mssql_query($query_allcharacters);



    ?>

        <table class="table table-dark">

            <thead>

                <tr>

                    <th>#</th>

                    <th><?= text_name; ?></th>

                    <th>VIP</th>

                    <th>HOF</th>

                    <th><?= text_resets; ?></th>

                    <th><?= text_level; ?></th>

                    <th><?= text_location; ?></th>

                    <th><?= text_class; ?></th>

                    <th><?= text_status; ?></th>

                </tr>

            </thead>

            <tbody>

                <?php

                for ($i = 0; $i < mssql_num_rows($result); ++$i) {

                    $row = mssql_fetch_row($result);

                    $rank = $i + 1;

                    
                    // Get VIP badge
                    $vipBadge = get_vip_badge($row[5]);



                    if (!char_online($row[0])) {

                        $status[0] = '<i class="fas fa-circle text-danger"></i>';

                    }

                    if (char_online($row[0])) {

                        $status[0] = '<i class="fas fa-circle text-success"></i>';

                    }



                    if ($i % 2 == 0) {

                        $class = "alt1";

                    } else {

                        $class = "alt2";

                    }

                    ?>

                    <tr class="<?php echo $class; ?>">

                        <td><?= $rank ?></td>

                        <td><i class="<?= getHofBadge($row[0]) ?> me-1"></i>

                            <a href="?page=character/character&name=<?= urlencode($row[0]) ?>" class="<?= getHoFColor($row[0]) ?> character-link">

                            <?= $row[0]; ?>

                            </a>

                        </td>

                        <td><?= $vipBadge; ?></td>

                        <td><?= $row[10]; ?></td>

                        <td><?= $row[3]; ?></td>

                        <td><?= $row[2]; ?></td>

                        <td><?= decode_map($row[4]); ?></td>

                        <td width='140'><?= decode_class($row[1]); ?></td>

                        <td><?= $status[0]; ?></td>

                    </tr>

                <?php

                }

                ?>

            </tbody>

        </table>

    <?php

}

?>