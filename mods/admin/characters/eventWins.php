<?

require(__DIR__ . "/../../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

language();
if (admin_code() >= 1) {
    if (!isset($_POST['submit']) || $_POST['submit'] == 'eventWins') {
        ?>
        <script type="text/javascript">
            $(function () {
                function loadEventWins(name) {
                    $.post('mods/admin/characters/eventWins.php', {
                        submit: 'loadEventWins',
                        name: name
                    }, function (html) {
                        $('#eventWins').html(html);
                    });
                }

                var $addEventWin = $('form[name="addEventWin"]');
                $addEventWin.submit(function () {
                    var form = $(this);
                    $.post('mods/admin/characters/eventWins.php', 'submit=addEventWin&' + form.serialize(), function (data) {
                        data = $.parseJSON(data);

                        showAlert(data.code, data.message);

                        if (data.code === 'ok') {
                            loadEventWins(data.name);
                        }
                    });

                    return false;
                });

                var characterName = $addEventWin.find('input[name="name"]').val();
                loadEventWins(characterName);

                $(document).on('click', '.delete-event-win', function (e) {
                    e.preventDefault();
                    var eventWinID = $(this).data('id');
                    var name = $(this).data('name');
                    
                    $.post('mods/admin/characters/eventWins.php', {
                        submit: 'deleteEventWin',
                        eventWinID: eventWinID,
                        name: name
                    }, function (data) {
                        data = $.parseJSON(data);

                        showAlert(data.code, data.message);

                        if (data.code === 'ok') {
                            loadEventWins(data.name);
                        }
                    });
                });
            });
        </script>

        <div class="alert alert-info">
            <div>Information</div>
            <p>Here you add event wins and specify date so that more complex rankings can be generated.</p>
        </div>

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Add Event Win</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="" name="addEventWin">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="form-label text-end" style="min-width: 120px;">Character</label>
                        <input type="text" name="name" class="form-control flex-fill" value="<?= $_POST['name'] ?>" readonly>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="form-label text-end" style="min-width: 120px;">Type</label>
                        <select name="event" class="form-select flex-fill">
                            <? foreach ($blackmu['events'] as $eventKey => $eventName): ?>
                                <option value="<?= $eventKey ?>"><?= $eventName ?></option>
                            <? endforeach ?>
                        </select>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="form-label text-end" style="min-width: 120px;">Date</label>
                        <input type="date" name="date" class="form-control flex-fill" value="<?= date('Y-m-d') ?>" />
                    </div>
                    <div class="d-flex justify-content-center">
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
        <br />
        <div id="eventWins"></div>
    <? } else if ($_POST['submit'] == 'addEventWin') {
        $name = secure($_POST['name']);
        $event = $_POST['event'];
        $date = $_POST['date'];

        try {
            if (!characterExists($name)) {
                throw new Exception('Invalid character.');
            }

            if (!isset($blackmu['events'][$event])) {
                throw new Exception('Invalid event.');
            }

            if (!validateDate($date)) {
                throw new Exception('Invalid date.');
            }

            // Special handling for HoF event: ensure only one winner per class
            if ($event == 'hof') {
                // Get character's class
                $characterQuery = mssql_query("SELECT class FROM Character WHERE Name='" . $name . "'");
                if (!$characterQuery || mssql_num_rows($characterQuery) == 0) {
                    throw new Exception('Character not found.');
                }
                $character = mssql_fetch_assoc($characterQuery);
                $characterClass = (int) $character['class'];
                $baseClass = getCharacterBaseClass($characterClass);
                
                if (!$baseClass) {
                    throw new Exception('Invalid character class.');
                }

                // Define base class ranges for grouping characters
                $baseClassRanges = array(
                    'SM' => array(0, 2),      // 0-2
                    'BK' => array(16, 18),    // 16-18
                    'ELF' => array(32, 34),   // 32-34
                    'MG' => array(48, 50),    // 48-50
                    'DL' => array(64, 66)     // 64-66
                );

                if (!isset($baseClassRanges[$baseClass])) {
                    throw new Exception('Unknown base class.');
                }

                $classRange = $baseClassRanges[$baseClass];
                $classFilter = "c.class >= " . $classRange[0] . " AND c.class <= " . $classRange[1];

                // Get current HoF date (max date for hof events) to determine HoF period
                $hofDateQuery = mssql_query("SELECT MAX(date) as date FROM EventWins WHERE event='hof'");
                $currentHofDate = null;
                if ($hofDateQuery && mssql_num_rows($hofDateQuery) > 0) {
                    $hofDateRow = mssql_fetch_assoc($hofDateQuery);
                    if ($hofDateRow && isset($hofDateRow['date']) && $hofDateRow['date'] !== null) {
                        $currentHofDate = $hofDateRow['date'];
                        if (is_object($currentHofDate) && method_exists($currentHofDate, 'format')) {
                            $currentHofDate = $currentHofDate->format('Y-m-d H:i:s');
                        } elseif (is_string($currentHofDate)) {
                            $currentHofDate = date('Y-m-d H:i:s', strtotime($currentHofDate));
                        }
                    }
                }

                // Determine the HoF period cutoff date
                // If the date being added is >= current MAX date, it's part of the current HoF period
                // We need to remove any existing winners for the same base class in this period
                $periodCutoffDate = $date;
                if ($currentHofDate) {
                    $dateTimestamp = strtotime($date);
                    $currentTimestamp = strtotime($currentHofDate);
                    if ($dateTimestamp !== false && $currentTimestamp !== false && $dateTimestamp >= $currentTimestamp) {
                        // Date is >= current MAX, so it's part of current period
                        // Remove winners with same base class where date >= current MAX date
                        $periodCutoffDate = $currentHofDate;
                    } else {
                        // Date is older than current MAX, but we still want to ensure no duplicate
                        // Remove winners with same base class where date >= the date being added
                        $periodCutoffDate = $date;
                    }
                }

                // Find all existing HoF winners with the same base class for dates >= period cutoff
                $periodCutoffDateEscaped = str_replace("'", "''", $periodCutoffDate);
                $existingWinnersQuery = mssql_query("
                    SELECT DISTINCT ew.name 
                    FROM EventWins ew
                    INNER JOIN Character c ON ew.name = c.Name
                    WHERE ew.event = 'hof' 
                    AND ew.date >= '" . $periodCutoffDateEscaped . "'
                    AND " . $classFilter . "
                    AND ew.name != '" . $name . "'
                ");

                // Remove existing winners for the same base class to ensure only one winner per class
                if ($existingWinnersQuery && mssql_num_rows($existingWinnersQuery) > 0) {
                    while ($existingWinner = mssql_fetch_assoc($existingWinnersQuery)) {
                        $existingWinnerName = secure($existingWinner['name']);
                        // Delete all HoF entries for this character that are >= period cutoff date
                        mssql_query("
                            DELETE FROM EventWins 
                            WHERE event = 'hof' 
                            AND name = '" . $existingWinnerName . "' 
                            AND date >= '" . $periodCutoffDate . "'
                        ");
                    }
                }
            }

            // Insert the new event win
            mssql_query("INSERT INTO EventWins (name, event, date) VALUES ('" . $name . "','" . $event . "','" . $date . "')");

            $result = array(
                'code' => 'ok',
                'message' => 'Event win has been successfully added.' . ($event == 'hof' ? ' Previous HoF winner(s) for the same class in this period have been removed.' : ''),
                'name' => $name
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'deleteEventWin') {
        try {
            $name = secure($_POST['name']);
            $eventWinID = intval($_POST['eventWinID']);

            if (empty($name)) {
                throw new Exception('Character name is required.');
            }

            if ($eventWinID <= 0) {
                throw new Exception('Invalid event win ID.');
            }

            mssql_query("DELETE FROM EventWins where name='" . $name . "' and ID=" . $eventWinID);

            $result = array(
                'code' => 'ok',
                'message' => 'Event win has been successfully deleted.',
                'name' => $name
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'loadEventWins') {
        $name = secure($_POST['name']);
        $query = mssql_query("select * from EventWins where name='" . $name . "' order by date asc");
        $i = 0;
        ?>
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 text-uppercase fw-bold">Event Wins (<?= mssql_num_rows($query) ?>)</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-dark table-striped">
                                <thead>
                                    <tr>
                                        <td>#</td>
                                        <td>Event</td>
                                        <td>Date</td>
                                        <td><i class="fas fa-trash"></i></td>
                                    </tr>
                                </thead>
                                <tbody>
                        <?php if (mssql_num_rows($query) === 0): ?>
                                        <tr>
                                            <td colspan="4">No Event Wins</td>
                                        </tr>
                        <?php else: ?>
                            <?php while ($event = mssql_fetch_assoc($query)):
                                $i++; ?>
                                            <tr>
                                                <td><?= $i ?></td>
                                                <td><?= $blackmu['events'][$event['event']] ?></td>
                                                <td><?= $event['date'] ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-danger btn-sm delete-event-win"
                                                        data-id="<?= $event['ID'] ?>" data-name="<?= $name ?>"><i
                                                            class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                            <?php endwhile ?>
                        <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
    <? }
}
?>