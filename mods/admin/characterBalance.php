<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
include_once(BASE_PATH . "/app/vendor/Config_Lite/vendor/autoload.php");
include_once(BASE_PATH . "/app/core/functions.config.php");

language();

const CALC_CHARACTER = [
    'CalCharacter' => [
        'AttackDamageMin_Bow_StrAgiDiv_Elf',
        'AttackDamageMax_Bow_StrAgiDiv_Elf',
        'AttackDamageMin_NoBow_AgiDiv_Elf',
        'AttackDamageMin_NoBow_StrDiv_Elf',
        'AttackDamageMax_NoBow_AgiDiv_Elf',
        'AttackDamageMax_NoBow_StrDiv_Elf',
        'AttackDamageMin_AgiStrDiv_Elf',
        'AttackDamageMax_AgiStrDiv_Elf',
        'AttackDamageMin_StrDiv_DK',
        'AttackDamageMax_StrDiv_DK',
        'AttackDamageMin_StrDiv_MG',
        'AttackDamageMax_StrDiv_MG',
        'AttackDamageMin_EneDiv_MG',
        'AttackDamageMax_EneDiv_MG',
        'AttackDamageMin_StrDiv_DL',
        'AttackDamageMin_EneDiv_DL',
        'AttackDamageMax_StrDiv_DL',
        'AttackDamageMax_EneDiv_DL',
        'AttackDamageMin_StrDiv_DW',
        'AttackDamageMax_StrDiv_DW',
        'AttackSpeed_Elf',
        'AttackSpeed_DK_MG1',
        'AttackSpeed_DK_MG2',
        'AttackSpeed_DL',
        'AttackSpeed_DW1',
        'AttackSpeed_DW2',
        'SuccessfulBlocking_Elf',
        'SuccessfulBlocking_DL',
        'SuccessfulBlocking_DW_DK_MG',
        'Defense_Elf',
        'Defense_DK',
        'Defense_DL',
        'Defense_DW_MG'
    ]
];


if (admin_code() >= 2) {

    $filename = 'D:/MuServer/DTData/CalCharacter.ini';
    $lastChange = filemtime($filename);
    $calCharacter = new Config_Lite($filename);

    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            $(function () {
                $("form[name='characterBalance']").submit(function () {
                    var form = $(this);
                    $.post('mods/admin/characterBalance.php', 'submit=characterBalance&' + form.serialize(), function (data) {
                        data = $.parseJSON(data);

                        if (data.code == 'ok') {
                            $("input[name='lastChange']").val(data.lastChange);
                        }

                        showMessage('message', data.code, data.message);
                    });

                    return false;
                });
            });
        </script>

        <div class="alert alert-info mb-3">
            <div>Information</div>
            <p>Here you can edit character balance.</p>
            <p>When you are ready with editing you should execute in-game command /reload in order to apply the new
                balance.</p>
        </div>

        <form method="POST" action="" name="characterBalance">
            <input type="hidden" name="lastChange" value="<?= $lastChange ?>">
            <table class="table table-dark" border="0" width="350">
                <tr class="head">
                    <td colspan="2">Calc Character</td>
                </tr>
                <?php foreach (CALC_CHARACTER['CalCharacter'] as $param) {
                    echo '<tr class="alt1">
						<td>' . str_replace('_', ' ', $param) . '</td>
						<td>
							<input type="text" name="' . $param . '" maxlength="3" class="form-control" style="width:50px;" value="' . intval($calCharacter->get(
                            'CalCharacter',
                            $param
                        )) . '">
						</td>
					</tr>';
                } ?>
            </table>
            <div class="message-container">
                <div class="message" id="message"></div>
            </div>
            <div class="d-flex gap-2 mt-3"><button type="submit" class="btn btn-primary">UPDATE</button></div>
        </form>
    <?php } else {
        if ($_POST["submit"] == "characterBalance") {
            try {
                if ($lastChange != $_POST["lastChange"]) {
                    throw new Exception('File has been changed from another person. Reload the page and try again.');
                }

                foreach (CALC_CHARACTER['CalCharacter'] as $param) {
                    $value = intval($_POST[$param]);

                    if ($value < 1 || $value > 999) {
                        throw new Exception(str_replace('_', ' ', $param) . ' value is wrong.');
                    }

                    $calCharacter->set('CalCharacter', $param, $value);
                }

                $calCharacter->save();

                $result = array(
                    'code' => 'ok',
                    'message' => 'Character balance successfully updated.',
                    'lastChange' => time()
                );
            } catch (Exception $e) {
                $result = array('code' => 'error', 'message' => $e->getMessage());
            }

            echo json_encode($result);
        }
    }
}


?>