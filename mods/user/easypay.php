<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (logged()) {
    $accountDetails = mssql_fetch_assoc(mssql_query("SELECT memb_guid FROM memb_info WHERE memb___id='" . secure($_SESSION['username']) . "'"));
    ?>

    <div class="alert alert-info">
        <div class="alert-heading">Instructions</div>
        <p class="mb-1">Go to the nearest and most convenient EasyPay office and tell the cashier that you want to transfer money to
            Microaccount in ePay.bg via Client Number (KIN):&nbsp;<label
                class="label label-primary"><?= $blackmu['payments']['epay']['prefixes'][0] . secure($accountDetails['memb_guid']); ?></label>
        </p>
        <p class="mb-1">
            As a reason for the transfer, say this code: <label
                class="label label-primary"><?= $blackmu['payments']['epay']['prefixes'][0] . secure($accountDetails['memb_guid']); ?></label>
        </p>
        <p class="mb-1">
            The reason should contain only the code and nothing else! If you fill in the data correctly, you will receive
            the credits within 5 minutes.
        </p>
        <p class="mb-1">If you have a problem with the credits, send your account and the three names through which the transfer was made
            to email: <label class="label label-primary">blackmu@abv.bg</label>,
            so that the credits can be added to you!
        </p>
        <p class="mb-2">
            <? foreach ($blackmu['payments']['epay']['pricing'] as $price => $priceDetails): ?>
                For the <label class="label label-primary"><?= number_format($priceDetails['credits']) ?></label> credit - enter
                <?= number_format($price, 2) ?> lv (transfer fee <?= number_format($priceDetails['fee'], 2) ?> lv)<br />
            <? endforeach ?>
        </p>
        <p class="mb-0"><a href="https://www.easypay.bg/site/?p=offices" target="_blank" class="btn btn-primary">Search for Easypay offices</a>
        </p>
    </div>
<? } ?>