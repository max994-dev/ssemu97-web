<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (logged()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $('#form').submit(function () {
                    var str = $(this).serialize();
                    $.ajax({
                        url: "mods/characters/teleport.php",
                        type: "POST",
                        data: "submit=teleport&" + str,
                        dataType: "json",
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

        <div class="alert alert-info mb-3">
            <h6 class="alert-heading mb-2">Information</h6>
            <p class="mb-1">
                <? echo text_unstuckinfo; ?>
            </p>
        </div>

        <form method="POST" action="" id="form" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold"><? echo text_teleportation; ?></h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">
                                <? echo text_character; ?>
                            </label>
                            <select name="character" class="form-select flex-fill">
                                <?
                                $query = mssql_query("SELECT Name FROM Character WHERE AccountID='" . secure($_SESSION["username"]) . "'");
                                echo " <option value='SelectCharacter'>" . text_select_character . "</option>";
                                while ($result = mssql_fetch_array($query)) {
                                    echo "<option value='$result[Name]'>$result[Name]</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3 d-flex align-items-center gap-3">
                            <label class="form-label mb-0 text-end" style="min-width: 120px;">
                                <? echo text_location; ?>
                            </label>
                            <select name="location" class="form-select flex-fill">
                                <option value="1">Lorencia - LVL: 0, cost: 10 MIL</option>
                                <option value="6">Devias - LVL: 50, cost: 10 MIL</option>
                                <option value="9">Noria - LVL: 50, cost: 15 MIL</option>
                                <option value="11">Dungeon - LVL: 50, cost: 15 MIL</option>
                                <option value="8">Arena - LVL: 200, cost: 30 MIL</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="submit" class="btn btn-primary">Teleport</button>
                        </div>
                    </div>

                </div>
            </div>
        </form>

    <? } else {
        $acc = secure($_SESSION["username"]);
        $name = secure($_POST["character"]);

        $query = mssql_query("SELECT name,money,clevel FROM Character WHERE Name='" . $name . "' AND accountid='" . $acc . "'");

        header('Content-Type: application/json');

        if (mssql_num_rows($query) < 1) {
            echo json_encode(['code' => 'error', 'message' => 'Select Character.']);
        } else {
            $row = mssql_fetch_row($query);
            $location = (int) $_POST["location"];

            switch ($location) {
                // case 2: $map_name = 'Davias2'; $map_code = '2'; $map_x = '225'; $map_y = '231'; $cost = '5000000'; break;
                // case 3: $map_name = 'Davias3'; $map_code = '2'; $map_x = '18'; $map_y = '25'; $cost = '5000000'; break;
                // case 4: $map_name = 'Davias4'; $map_code = '2'; $map_x = '68'; $map_y = '181'; $cost = '5000000'; break;
                // case 5: $map_name = 'Davias Warfield1'; $map_code = '2'; $map_x = '222'; $map_y = '73'; $cost = '5000000'; break;
                // case 7: $map_name = 'LostTower'; $map_code = '4'; $map_x = '202'; $map_y = '78'; $cost = '40000000'; break;
                // case 10: $map_name = 'Lorencia Secret Shop'; $map_code = '0'; $map_x = '108'; $map_y = '242'; $cost='15000000'; break;
                // case 12: $map_name = 'Tarkan2'; $map_code = '8'; $map_x = '97'; $map_y = '150'; $cost = '15000000'; break;
                // case 13: $map_name = 'Icarus'; $map_code = '10'; $map_x = '14'; $map_y = '16'; $cost = '15000000'; break;

                case 6:
                    $map_name = 'Davias Warfield2';
                    $map_code = '2';
                    $map_x = '173';
                    $map_y = '42';
                    $cost = '5000000';
                    $lvl = 50;
                    break;
                case 8:
                    $map_name = 'Arena';
                    $map_code = '6';
                    $map_x = '66';
                    $map_y = '111';
                    $cost = '30000000';
                    $lvl = 200;
                    break;
                case 9:
                    $map_name = 'Noria Chaos Machine';
                    $map_code = '3';
                    $map_x = '180';
                    $map_y = '100';
                    $cost = '15000000';
                    $lvl = 50;
                    break;
                case 11:
                    $map_name = 'Dungeon';
                    $map_code = '1';
                    $map_x = '9';
                    $map_y = '143';
                    $cost = '5000000';
                    $lvl = 50;
                    break;
                default:
                    $map_name = 'Lorencia';
                    $map_code = '0';
                    $map_x = '125';
                    $map_y = '125';
                    $cost = '10000000';
                    $lvl = 0;
            }

            if ($row[1] - $cost < 0) {
                echo json_encode(['code' => 'error', 'message' => "You don't have enough money."]);
            } else if ($row[2] < $lvl) {
                echo json_encode(['code' => 'error', 'message' => "You don't have the required level."]);
            } else if (acc_online($acc)) {
                echo json_encode(['code' => 'error', 'message' => "Your account is online. Log Off first."]);
            } else {
                mssql_query("UPDATE character SET MapNumber = '" . $map_code . "', MapPosX= '" . $map_x . "', MapPosY= '" . $map_y . "', money='" . ($row[1] - $cost) . "' WHERE Name='" . $name . "' AND accountid='" . $acc . "'");
                echo json_encode(['code' => 'ok', 'message' => "Character " . $name . " was successfully teleported to " . $map_name . "."]);
            }
        }
    }
}

?>