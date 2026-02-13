<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

$accountName = isset($_GET['account']) ? secure($_GET['account']) : '';

if (empty($accountName)) {
    echo '<div class="alert alert-warning">Account name not provided.</div>';
    exit;
}

// Get account details
$accountDetails = getAccountDetails($accountName);

if (!$accountDetails) {
    echo '<div class="alert alert-danger">Account not found.</div>';
    exit;
}

// Get all characters for this account
$charactersQuery = mssql_query("SELECT Name, cLevel, Resets, Class, MapNumber, MapPosX, MapPosY FROM Character WHERE AccountID='" . secure($accountName) . "' ORDER BY Resets DESC, cLevel DESC");
$characters = [];
while ($row = mssql_fetch_assoc($charactersQuery)) {
    $characters[] = $row;
}

// Get account statistics
$totalCharacters = count($characters);
$totalResets = 0;
$maxLevel = 0;
foreach ($characters as $char) {
    $totalResets += $char['Resets'];
    if ($char['cLevel'] > $maxLevel) {
        $maxLevel = $char['cLevel'];
    }
}

// Get credits and rena
$credits = getCredits($accountName);
$rena = getRena($accountName);
?>

<div class="card mb-3">
    <div class="card-header">
        <h5 class="mb-0">Account Information</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="mb-2">
                    <strong>Account Name:</strong> <?= htmlspecialchars($accountDetails['memb___id']) ?>
                </div>
                <?php if (!empty($accountDetails['mail_addr'])): ?>
                    <div class="mb-2">
                        <strong>Email:</strong> <?= htmlspecialchars($accountDetails['mail_addr']) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($accountDetails['appl_days'])): ?>
                    <div class="mb-2">
                        <strong>Registration Date:</strong> <?= date('Y-m-d', strtotime($accountDetails['appl_days'])) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="mb-2">
                    <strong>Credits:</strong> <?= number_format($credits) ?>
                </div>
                <?php if ($rena > 0): ?>
                    <div class="mb-2">
                        <strong>Rena:</strong> <?= number_format($rena) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($accountDetails['fbName'])): ?>
                    <div class="mb-2">
                        <strong>Facebook:</strong> <?= htmlspecialchars($accountDetails['fbName']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h5 class="mb-0">Account Statistics</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-center">
                    <div class="h4 mb-0"><?= $totalCharacters ?></div>
                    <div class="small text-secondary">Total Characters</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center">
                    <div class="h4 mb-0"><?= $totalResets ?></div>
                    <div class="small text-secondary">Total Resets</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center">
                    <div class="h4 mb-0"><?= $maxLevel ?></div>
                    <div class="small text-secondary">Max Level</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (count($characters) > 0): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Characters</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-dark table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Level</th>
                            <th>Resets</th>
                            <th>Class</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($characters as $index => $char): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <i class="<?= getHofBadge($char['Name']) ?> me-1"></i>
                                    <a href="?page=character/character&name=<?= urlencode($char['Name']) ?>" class="<?= getHoFColor($char['Name']) ?> text-decoration-none">
                                        <?= htmlspecialchars($char['Name']) ?>
                                    </a>
                                </td>
                                <td><?= $char['cLevel'] ?></td>
                                <td><?= $char['Resets'] ?></td>
                                <td><?= decode_class($char['Class']) ?></td>
                                <td>
                                    <?php if (char_online($char['Name'])): ?>
                                        <span class="badge bg-success">Online</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Offline</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">No characters found for this account.</div>
<?php endif; ?>
