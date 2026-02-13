<?
require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();
if (admin_code()) {
    if (!isset($_POST["submit"])) {
        ?>
        <script type="text/javascript">
            function showDeletedCharacters(submit, $form) {
                submit = submit || 'lastDeletedCharacters';
                var str = '';
                if ($form) {
                    str = '&' + $form.serialize();
                }

                $("#info").empty().html('<img src="assets/images/loading.gif" alt="" />');

                $.ajax({
                    url: "mods/admin/deletedCharacters.php",
                    type: "POST",
                    data: "submit=" + submit + str,
                    success: function(data) {
                        $("#info").hide().html(data).fadeIn("fast");
                    }
                });
            }

            $(function() {
                var $charName = $('.character-name');
                var $last20Button = $('#last20');
                var $searchDeletedCharacterForm = $('#searchDeletedCharacter');

                showDeletedCharacters();
                $last20Button.click(function() {
                    showDeletedCharacters();
                    $searchDeletedCharacterForm.trigger('reset');
                });
                $searchDeletedCharacterForm.submit(function() {
                    showDeletedCharacters('deletedCharacters', $(this));
                    return false;
                });

                $('#info').on('submit', 'form[name="restore_character"]', function() {
                    var data = $(this).serializeArray();
                    data.push({
                        name: 'submit',
                        value: 'restore_character'
                    });

                    $.ajax({
                        url: $(this).attr("action"),
                        type: "POST",
                        data: data,
                        success: function(data) {
                            showMessage('restoreCharacterMessage', data.code, data.message);

                            if (data.code === 'ok') {
                                if ($charName.val().length > 0) {
                                    $searchDeletedCharacterForm.trigger('submit');
                                } else {
                                    $last20Button.trigger('click');
                                }
                            }
                        },
                        dataType: 'json'
                    });

                    return false;
                });
            });
        </script>

        <form method="POST" action="" id="searchDeletedCharacter">
            <table class="table table-dark" cellspacing="0" cellpadding="0" border="0" width="250">
                <tr class="head">
                    <td colspan="2">Deleted Characters</td>
                </tr>
                <tr class="alt1">
                    <td>Search text</td>
                    <td><input name="charname" type="text" maxlength="10" class="input character-name" style="width:100px"></td>
                </tr>
                <tr class="alt2">
                    <td>Search By</td>
                    <td><select name="searchby">
                            <option value="1" selected>Name</option>
                            <option value="2">Account</option>
                            <option value="3">IP</option>
                        </select>
                    </td>
                </tr>
            </table>
            <br />
            <div>
                <button type="button" class="btn btn-primary" id="last20">Show Last 20 Deleted</button>
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
        </form>
        <div class="message-container mt-3">
            <div class="message" id="restoreCharacterMessage"></div>
        </div>
        <div id="info"></div>
<? } elseif ($_POST["submit"] == "restore_character") {
        $deletedCharID = intval($_POST['deletedCharID']);

        $deletedChar = mssql_fetch_assoc(mssql_query("SELECT accountId, name, restoreAvailable FROM CharactersDeletedLog WHERE deletedCharID = '" . $deletedCharID . "'"));

        try {
            if (!$deletedChar || !$deletedChar['restoreAvailable']) {
                throw new Exception('Invalid character to restore.');
            }

            if (characterExists($deletedChar['name'])) {
                throw new Exception('Character with that name already exists. Try renaming the existing character.');
            }

            if (acc_online($deletedChar['accountId'])) {
                throw new Exception('Character\'s account must be offline.');
            }

            $slot = getAccountCharacterFreeSlot($deletedChar['accountId']);

            if (empty($slot)) {
                throw new Exception('There is no free slot in character\'s account.');
            }

            mssql_query("
            insert into Character([AccountID], [Name], [cLevel], [Class],[resets],[LevelUpPoint],[Experience],
            [Strength],[Dexterity],[Vitality],[Energy],[Inventory],[MagicList],[Money],[MapNumber],[MapPosX],[MapPosY],
            [MapDir],[PkCount],[PkLevel],[PkTime],[MDate],[LDate],[CtlCode],[DbVersion],[Quest],[stones],[serialResets],
            [firstResetTime],[IsMarried],[MarryName],[QuestInProgress],[QuestNumber],[QuestMonsters],[dateOf150Reset],
            [hofWins],[eventPoints],[QuestInCurse],[SkyEventWins],[IsVip],[VipExpirationTime],[resetTime])
            
            select [accountId],[name],[cLevel],[class],[resets],[LevelUpPoint],[Experience],[Strength],[Dexterity],[Vitality],
            [Energy],[Inventory],[MagicList],[Money],[MapNumber],[MapPosX],[MapPosY],[MapDir],[PkCount],[PkLevel],
            [PkTime],[MDate],[LDate],[CtlCode],[DbVersion],[Quest],[stones],[serialResets],[firstResetTime],[IsMarried],
            [MarryName],[QuestInProgress],[QuestNumber],[QuestMonsters],[dateOf150Reset],[hofWins],[eventPoints],
            [QuestInCurse],[SkyEventWins],[IsVip],[VipExpirationTime],[resetTime] from CharactersDeletedLog where deletedCharID = '$deletedCharID';
            
            update AccountCharacter set " . $slot . " = '" . $deletedChar['name'] . "' where Id = '" . $deletedChar['accountId'] . "';
            delete from CharactersDeletedLog where deletedCharID = '" . $deletedCharID . "'
            ");

            $result = array(
                'code' => 'ok',
                'message' => 'Character successfully restored.'
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else {
        $name = str_replace(" ", "", str_replace("%", "", secure($_POST["charname"])));
        $searchby = (int) $_POST['searchby'];

        if ((strlen($name) < 2 || strlen($name) > 10) && $_POST['submit'] != 'lastDeletedCharacters') {
            echo '<font color="#b81e1e">Search word can\'t contain less than 2 symbols.</font>';
        } else {
            if ($_POST['submit'] == 'lastDeletedCharacters') {
                $query = mssql_query("SELECT TOP 20 deletedCharID, accountId, name,class,Resets,ip,date, restoreAvailable FROM CharactersDeletedLog ORDER BY date DESC");
            } elseif ($searchby == '1') {
                $query = mssql_query("select deletedCharID, accountId, name,class,Resets,ip,date, restoreAvailable from CharactersDeletedLog where name like '%$name%' order by name asc");
            } elseif ($searchby == '2') {
                $query = mssql_query("select deletedCharID, accountId, name,class,Resets,ip,date, restoreAvailable from CharactersDeletedLog where accountid like '%$name%' order by accountid asc");
            } elseif ($searchby == '3') {
                $query = mssql_query("select deletedCharID, accountId, name,class,Resets,ip,date, restoreAvailable from CharactersDeletedLog where ip like '%$name%' order by ip asc");
            }
            $results = mssql_num_rows($query);
            if ($results > 0) {
                echo '<br/><font size="2"><b>Search Results (' . $results . ')</b></font>
                    <table class="table table-dark" border="0" cellpadding="2" cellspacing="2">       
                    
                    <tr class="head">
                        <td>#</td>
                        <td>Account</td>
                        <td>' . text_name . '</td>
                        <td>' . text_class . '</td>
                        <td>' . text_resets . '</td>
                        <td>IP</td>
                        <td>' . text_date . '</td>
                        <td>Restore</td>
                    </tr>';

                for ($i = 0; $i < $results; ++$i) {
                    $rank = $i + 1;
                    $row = mssql_fetch_assoc($query);

                    if ($i % 2 == 0) {
                        $class = 'alt1';
                    } else {
                        $class = 'alt2';
                    }

                    $restoreForm = 'n/a';
                    if ($row['restoreAvailable']) {
                        $restoreForm = '<form method="POST" name="restore_character" action="mods/admin/deletedCharacters.php">
                                            <input name="deletedCharID" type="hidden" value="' . $row['deletedCharID'] . '" />
                                            <button type="submit" class="btn btn-primary">Restore</button>
                                        </form>';
                    }

                    echo '<tr class="' . $class . '">
                            <td>' . $rank . '</td>
                            <td>' . $row['accountId'] . '</td>
                            <td>' . $row['name'] . '</td>
                            <td>' . decode_class($row['class']) . '</td>
                            <td>[' . $row['Resets'] . ']</td>
                            <td>' . $row['ip'] . '</td>
                            <td>' . $row['date'] . '</td>
                            <td>' . $restoreForm . '</td>
                        </tr>';
                }
                echo '</table>';
            } else {
                echo '<font color="#b81e1e">Sorry we can\'t find any character with name like <b>$name</b>.</font>';
            }
        }
    }
}
?>
