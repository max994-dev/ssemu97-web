<?

require(__DIR__ . "/../../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");

/**
 * Update the Buy Jewels configuration in config/season1.php.
 *
 * This function only updates the $blackmu['webshop']['buyJewels']['jewels'] array,
 * keeping the rest of the file intact.
 *
 * @param array $newJewels ['alias' => price, ...]
 * @throws Exception on failure
 */
function updateBuyJewelsConfig(array $newJewels)
{
    $configPath = BASE_PATH . '/config/season1.php';

    if (!file_exists($configPath) || !is_writable($configPath)) {
        throw new Exception('Config file not found or not writable: config/season1.php');
    }

    $configContent = file_get_contents($configPath);
    if ($configContent === false) {
        throw new Exception('Unable to read config file.');
    }

    // Find the existing jewels block inside buyJewels config
    $pattern = "/('jewels'\\s*=>\\s*\\[.*?\\n\\s*        ],)/s";
    if (!preg_match($pattern, $configContent, $matches)) {
        throw new Exception('Could not locate buyJewels.jewels block in config.');
    }

    $oldBlock = $matches[1];

    // Build new jewels block
    $lines = [];
    foreach ($newJewels as $alias => $price) {
        $alias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias);
        $price = (int)$price;
        if ($alias === '' || $price < 1) {
            continue;
        }
        $lines[] = "            '" . $alias . "' => " . $price . ",";
    }

    if (empty($lines)) {
        // Allow empty array for buyJewels
        $newBlock = "        'jewels' => [\n        ],";
    } else {
        $newBlock = "        'jewels' => [\n" . implode("\n", $lines) . "\n        ],";
    }

    $newContent = preg_replace($pattern, $newBlock, $configContent, 1);
    if ($newContent === null) {
        throw new Exception('Failed to update config content.');
    }

    if (file_put_contents($configPath, $newContent) === false) {
        throw new Exception('Failed to write updated config file.');
    }
}

/**
 * Update or insert item in AllItems table
 *
 * @param int $type Item type
 * @param int $id Item ID
 * @param int $level Item level (stickLevel)
 * @param string $name Item name
 * @param int $x Item width (default 1)
 * @param int $y Item height (default 1)
 * @throws Exception on failure
 */
function upsertAllItems($type, $id, $level, $name, $x = 1, $y = 1)
{
    $type = (int)$type;
    $id = (int)$id;
    $level = (int)$level;
    $name = secure($name);
    $x = (int)$x;
    $y = (int)$y;

    // Check if item exists
    $checkQuery = mssql_query("SELECT TOP 1 uid FROM AllItems WHERE type='" . $type . "' AND id='" . $id . "' AND stickLevel='" . $level . "'");
    $exists = mssql_fetch_assoc($checkQuery);

    if ($exists) {
        // Update existing item
        $updateSql = "UPDATE AllItems SET name='" . $name . "', X=" . $x . ", Y=" . $y . " WHERE type='" . $type . "' AND id='" . $id . "' AND stickLevel='" . $level . "'";
        if (!mssql_query($updateSql)) {
            throw new Exception('Failed to update AllItems table.');
        }
    } else {
        // Insert new item
        $insertSql = "INSERT INTO AllItems (id, type, name, category, X, Y, stickLevel, skill, hasOption, class) VALUES ("
            . $id . ", "
            . $type . ", "
            . "'" . $name . "', "
            . "0, "
            . $x . ", "
            . $y . ", "
            . $level . ", "
            . "0, "
            . "0, "
            . "0"
            . ")";
        if (!mssql_query($insertSql)) {
            throw new Exception('Failed to insert into AllItems table.');
        }
    }
}

/**
 * Update webBank items configuration in config/season1.php
 *
 * @param array $items Array of item configs
 * @throws Exception on failure
 */
function updateWebBankItemsConfig(array $items)
{
    $configPath = BASE_PATH . '/config/season1.php';

    if (!file_exists($configPath) || !is_writable($configPath)) {
        throw new Exception('Config file not found or not writable: config/season1.php');
    }

    $configContent = file_get_contents($configPath);
    if ($configContent === false) {
        throw new Exception('Unable to read config file.');
    }

    // Find the webBank items block - match from $blackmu['webBank'] = [ to ];
    $pattern = "/(\\\$blackmu\\['webBank'\\]\\s*=\\s*\\[\\s*'items'\\s*=>\\s*\\[.*?\\n\\s*\\]\\s*\\]\\s*;)/s";
    if (!preg_match($pattern, $configContent, $matches)) {
        throw new Exception('Could not locate webBank.items block in config.');
    }

    // Build new items array - preserve field order: isInGame, type, id, level, alias, durability, name, dbColumn, limit
    $lines = [];
    foreach ($items as $item) {
        $parts = [];
        
        // Always include isInGame first if present
        if (isset($item['isInGame'])) {
            $parts[] = "'isInGame' => " . ($item['isInGame'] ? 'true' : 'false');
        }
        // Then type, id, level
        if (isset($item['type'])) {
            $parts[] = "'type' => " . (int)$item['type'];
        }
        if (isset($item['id'])) {
            $parts[] = "'id' => " . (int)$item['id'];
        }
        if (isset($item['level'])) {
            $parts[] = "'level' => " . (int)$item['level'];
        }
        // Then alias
        if (isset($item['alias'])) {
            $parts[] = "'alias' => '" . addslashes($item['alias']) . "'";
        }
        // Then optional fields
        if (isset($item['durability'])) {
            $parts[] = "'durability' => " . (int)$item['durability'];
        }
        if (isset($item['name'])) {
            $parts[] = "'name' => '" . addslashes($item['name']) . "'";
        }
        if (isset($item['dbColumn'])) {
            $parts[] = "'dbColumn' => '" . addslashes($item['dbColumn']) . "'";
        }
        if (isset($item['limit'])) {
            $parts[] = "'limit' => " . (int)$item['limit'];
        }
        
        if (!empty($parts)) {
            $lines[] = "        [" . implode(', ', $parts) . "]";
        }
    }

    $newBlock = "\$blackmu['webBank'] = [\n    'items' => [\n" . implode(",\n", $lines) . "\n    ]\n];";

    $newContent = preg_replace($pattern, $newBlock, $configContent, 1);
    if ($newContent === null) {
        throw new Exception('Failed to update config content.');
    }

    if (file_put_contents($configPath, $newContent) === false) {
        throw new Exception('Failed to write updated config file.');
    }
}

language();
if (admin_code() >= 2) {
    if (!isset($_POST['submit'])) {
?>
<script type="text/javascript">
    $(function() {
        $("form[name='siteConfigurations']").submit(function() {
            var formData = $(this).serializeArray();
            formData.push({
                name: 'submit',
                value: 'siteConfigurations'
            });

            $.post('mods/admin/siteManagement.php', formData, function(data) {
                data = $.parseJSON(data);

                showMessage('message', data.code, data.message);
            });

            return false;
        });

        $("form[name='resetRankings']").submit(function() {
            var $form = $(this);
            if (confirm('Are you sure?')) {
                var formData = $form.serializeArray();
                formData.push({
                    name: 'submit',
                    value: 'resetRankings'
                });

                $.post('mods/admin/siteManagement.php', formData, function(data) {
                    data = $.parseJSON(data);

                    if (data.code === 'ok') {
                        $form.trigger('reset');
                    }

                    showMessage('message', data.code, data.message);
                });
            }

            return false;
        });

        // Update Items DB from Item.txt (file upload)
        $("form[name='updateItems']").submit(function(e) {
            e.preventDefault();
            if (!confirm('Update item database from Item.txt?')) {
                return false;
            }

            var formEl = this;
            var fd = new FormData(formEl);
            fd.append('submit', 'updateItems');

            $.ajax({
                url: 'mods/admin/siteManagement.php',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function(data) {
                    try {
                        if (typeof data === 'string') {
                            data = $.parseJSON(data);
                        }
                    } catch (e) {}
                    showMessage('message', data.code || 'error', data.message || 'Invalid response.');
                    if (data && data.itemsUpdateHtml) {
                        $("#itemsUpdateTable").hide().html(data.itemsUpdateHtml).fadeIn("fast");
                    }
                },
                error: function() {
                    showMessage('message', 'error', 'Upload failed.');
                }
            });

            return false;
        });
    });
</script>

<div class="alert alert-info mb-3">
    <h6 class="alert-heading mb-2">Information</h6>
    <p class="mb-0">Here you can change max resets and reset event rankings.</p>
</div>

<div class="message-container mb-3">
    <div class="message" id="message"></div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <form method="POST" action="" name="siteConfigurations" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Site Configurations</h6>
            </div>
            <div class="card-body">
                <div class="mb-3 d-flex align-items-center gap-3">
                    <label class="form-label mb-0 text-end" style="min-width: 120px;">Max Resets</label>
                    <input type="text" name="maxResets" maxlength="3" class="form-control flex-fill" value="<?= getMaxResets() ?>">
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-primary">UPDATE</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-md-6">
        <form method="POST" action="" name="resetRankings" class="card">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Rankings Reset</h6>
            </div>
            <div class="card-body">
                <div class="mb-3 d-flex align-items-center gap-3">
                    <label class="form-label mb-0 text-end" style="min-width: 120px;">Event Rankings</label>
                    <div class="flex-fill">
                        <input type="checkbox" name="eventRankings" value="1" class="form-check-input">
                    </div>
                </div>
                <div class="mb-3 d-flex align-items-center gap-3">
                    <label class="form-label mb-0 text-end" style="min-width: 120px;">Event Points</label>
                    <div class="flex-fill">
                        <input type="checkbox" name="eventPoints" value="1" class="form-check-input">
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-secondary">RESET</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-12">
        <form method="POST" action="" name="updateItems" class="card" enctype="multipart/form-data">
            <div class="card-header">
                <h6 class="mb-0 text-uppercase fw-bold">Items Database</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="alert alert-warning mb-3">
                        This will update the items data in <b>AllItems</b> based on the uploaded <b>Item.txt</b> file.
                    </div>
                    <label class="form-label">Select Item.txt</label>
                    <input type="file" name="itemsFile" class="form-control" accept=".txt" required>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-warning">UPDATE ITEMS</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="itemsUpdateTable" class="mt-3"></div>
<? } else if ($_POST['submit'] == 'siteConfigurations') {
        $maxResets = intval($_POST['maxResets']);

        try {
            if ($maxResets < 1 || $maxResets > 999) {
                throw new Exception('Max resets value is wrong.');
            }

            mssql_query("UPDATE SiteConfigurations SET maxResets ='" . $maxResets . "'");

            $result = array(
                'code' => 'ok',
                'message' => 'Site configurations successfully updated.',
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'resetRankings') {
        $eventRankings = intval($_POST['eventRankings']);
        $eventPoints = intval($_POST['eventPoints']);

        try {
            if (!$eventRankings && !$eventPoints) {
                throw new Exception('No ranking selected.');
            }

            if ($eventRankings) {
                mssql_query("DELETE FROM EVENT_INFO;
                DELETE FROM EVENT_INFO_BC;
                DELETE FROM BloodCastle_Ranking;
                UPDATE Character SET SkyEventWins = 0 WHERE SkyEventWins > 0;");
            }

            if ($eventPoints) {
                mssql_query("UPDATE Character SET EventPoints = 0 where EventPoints > 0");
            }

            $result = array(
                'code' => 'ok',
                'message' => 'Rankings successfully reset.',
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    } else if ($_POST['submit'] == 'updateItems') {
        header('Content-Type: application/json');
        try {
            if (!isset($_FILES['itemsFile']) || !isset($_FILES['itemsFile']['tmp_name']) || !is_uploaded_file($_FILES['itemsFile']['tmp_name'])) {
                throw new Exception('No file uploaded.');
            }

            // Basic validation
            $name = $_FILES['itemsFile']['name'] ?? '';
            if ($name && !preg_match('/\.txt$/i', $name)) {
                throw new Exception('Please upload a .txt file (Item.txt).');
            }

            // Capture a small before/after sample for UI (kept small for shared hosting)
            $diffLimit = 50;
            $stats = updateItemData($_FILES['itemsFile']['tmp_name'], $diffLimit);

            // Build HTML table showing what was really updated (before vs after)
            $escape = function ($v) {
                return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
            };

            $renderSnapshot = function ($row) use ($escape) {
                if (!$row) {
                    return '<span class="text-muted">—</span>';
                }
                $name = $escape($row['name'] ?? '');
                $x = $escape($row['X'] ?? '');
                $y = $escape($row['Y'] ?? '');
                $skill = $escape($row['skill'] ?? '');
                $hasOption = $escape($row['hasOption'] ?? '');
                $class = $escape($row['class'] ?? '');
                $str = $escape($row['str'] ?? '');
                $agi = $escape($row['agi'] ?? '');
                $nrg = $escape($row['nrg'] ?? '');

                return
                    '<div class="small">' .
                    '<div><b>Name:</b> ' . $name . '</div>' .
                    '<div><b>Size:</b> ' . $x . 'x' . $y . '</div>' .
                    '<div><b>Skill:</b> ' . $skill . ' <span class="text-muted">|</span> <b>Option:</b> ' . $hasOption . '</div>' .
                    '<div><b>Class:</b> ' . $class . '</div>' .
                    '<div><b>Req:</b> STR ' . $str . ' / AGI ' . $agi . ' / ENE ' . $nrg . '</div>' .
                    '</div>';
            };

            $itemsUpdateHtml = '';
            $diff = isset($stats['diff']) && is_array($stats['diff']) ? $stats['diff'] : [];
            $shown = count($diff);

            $itemsUpdateHtml .= '<div class="card border-0">';
            $itemsUpdateHtml .= '<div class="card-header">';
            $itemsUpdateHtml .= '<h6 class="mb-0 text-uppercase fw-bold">Items Update Details</h6>';
            $itemsUpdateHtml .= '</div>';
            $itemsUpdateHtml .= '<div class="card-body">';

            // Show which DB/server the website is writing to (helps when checking externally)
            $dbInfo = mssql_fetch_assoc(mssql_query("SELECT DB_NAME() as dbName, @@SERVERNAME as serverName, SYSTEM_USER as dbUser"));
            if ($dbInfo) {
                $itemsUpdateHtml .= '<div class="alert alert-primary mb-3">';
                $itemsUpdateHtml .= '<b>DB Target:</b> ' . $escape($dbInfo['serverName'] ?? '') . ' / ' . $escape($dbInfo['dbName'] ?? '') . ' <span class="text-muted">(' . $escape($dbInfo['dbUser'] ?? '') . ')</span>';
                $itemsUpdateHtml .= '</div>';
            }

            $itemsUpdateHtml .= '<div class="alert alert-info mb-3">';
            $itemsUpdateHtml .= 'Showing <b>' . (int)$shown . '</b> changed items (sample limit: <b>' . (int)$diffLimit . '</b>).';
            $itemsUpdateHtml .= '</div>';

            // Explain skipped lines (why "Skipped: N")
            $skippedCount = (int)($stats['skipped'] ?? 0);
            $skippedSamples = isset($stats['skippedSamples']) && is_array($stats['skippedSamples']) ? $stats['skippedSamples'] : [];
            if ($skippedCount > 0) {
                $itemsUpdateHtml .= '<div class="alert alert-warning mb-3">';
                $itemsUpdateHtml .= '<b>Skipped lines:</b> ' . $skippedCount . '. ';
                if (!empty($skippedSamples)) {
                    $itemsUpdateHtml .= 'Examples (first ' . count($skippedSamples) . '):';
                    $itemsUpdateHtml .= '<ul class="mb-0 mt-2">';
                    foreach ($skippedSamples as $s) {
                        $itemsUpdateHtml .= '<li><b>' . $escape($s['reason'] ?? '') . '</b><br><code>' . $escape($s['line'] ?? '') . '</code></li>';
                    }
                    $itemsUpdateHtml .= '</ul>';
                }
                $itemsUpdateHtml .= '</div>';
            }

            if ($shown === 0) {
                $itemsUpdateHtml .= '<div class="text-muted">No differences captured (either no changes were needed, or changes exceeded the sample limit).</div>';
            } else {
                $itemsUpdateHtml .= '<div class="table-responsive">';
                $itemsUpdateHtml .= '<table class="table table-dark table-striped table-sm align-middle">';
                $itemsUpdateHtml .= '<thead><tr>';
                $itemsUpdateHtml .= '<th>#</th><th>Type</th><th>ID</th><th>Lvl</th><th>Action</th><th>Before</th><th>After</th>';
                $itemsUpdateHtml .= '</tr></thead><tbody>';

                $i = 1;
                foreach ($diff as $d) {
                    $itemsUpdateHtml .= '<tr>';
                    $itemsUpdateHtml .= '<td>' . $i++ . '</td>';
                    $itemsUpdateHtml .= '<td>' . (int)($d['type'] ?? 0) . '</td>';
                    $itemsUpdateHtml .= '<td>' . (int)($d['id'] ?? 0) . '</td>';
                    $itemsUpdateHtml .= '<td>' . (int)($d['stickLevel'] ?? 0) . '</td>';
                    $itemsUpdateHtml .= '<td><span class="badge bg-' . (($d['action'] ?? '') === 'inserted' ? 'success' : 'warning') . '">' . $escape($d['action'] ?? '') . '</span></td>';
                    $itemsUpdateHtml .= '<td>' . $renderSnapshot($d['before'] ?? null) . '</td>';
                    $itemsUpdateHtml .= '<td>' . $renderSnapshot($d['after'] ?? null) . '</td>';
                    $itemsUpdateHtml .= '</tr>';
                }

                $itemsUpdateHtml .= '</tbody></table></div>';
            }

            $itemsUpdateHtml .= '</div></div>';

            $result = array(
                'code' => 'ok',
                'message' => 'Items updated. Updated: ' . (int)$stats['updated'] . ', Inserted: ' . (int)$stats['inserted'] . ', Skipped: ' . (int)$stats['skipped'],
                'itemsUpdateHtml' => $itemsUpdateHtml,
            );
        } catch (Exception $e) {
            $result = array('code' => 'error', 'message' => $e->getMessage());
        }

        echo json_encode($result);
    }
}
