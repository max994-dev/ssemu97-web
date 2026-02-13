<?php

require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");

if (logged()) {
    global $blackmu;

    function vote_banner($id)
    {
        global $blackmu;
        $banner = $blackmu['vote_system']['banners'][$id];

        $ip = secure($_SERVER['REMOTE_ADDR']);
        $voted = mssql_fetch_array(mssql_query("SELECT * FROM Votehere WHERE ip='$ip' and bannerid='$id'"));

        if ($voted['VoteEnd'] > time()) {
            $voteend = $voted['VoteEnd'] - time();
            $hours = (int) ($voteend / 3600);
            $minutes = (int) ($voteend % 3600 / 60);
            $seconds = (int) ($voteend % 3600 % 60);
            if ($hours > 0) {
                $hours = $hours . " hours<br/>";
            } else {
                $hours = "";
            }
            if ($minutes > 0) {
                $minutes = $minutes . " minutes<br/>";
            } else {
                $minutes = "";
            }
            if ($seconds > 0) {
                $seconds = $seconds . " seconds<br/>";
            } else {
                $seconds = "";
            }

            ?>
            <div id="vote<?= $id ?>" class="voted"><?= $hours ?> <?= $minutes ?> <?= $seconds ?></div>
            <?php
        } else {
            if ($banner['banner'] == null && $banner['credits'] >= 4 && $banner['credits'] <= 30) {
                $banner['banner'] = "images/credits/" . $banner['credits'] . ".png";
            }

            if ($id == 'xtremetop100') {
                $banner['url'] .= "&postback=" . $_SESSION['userId'];
            }

            if ($banner['banner'] == null && $banner['credits'] > 30) {
                ?>
                <div class="d-flex justify-content-center">
                    <div id="vote<?= $id ?>" class="vote" data-url="<?= $banner['url'] ?>">
                        Vote for <?= $banner['credits'] ?> credits
                    </div>
                </div>
                <?php
            } else {
                ?>
                <div class="d-flex justify-content-center">
                    <div id="vote<?= $id ?>" class="vote" data-url="<?= $banner['url'] ?>">
                        <img src="<?= $banner['banner'] ?>" alt="Vote for <?= $banner['name'] ?>!">
                    </div>
                </div>
                <?php
            }
        }
    }

    ?>

    <div class="alert alert-info">
        <div class="alert-heading mb-2">Information</div>
        <p class="mb-1">Here you can vote for us every 12 hours.</p>
        <p class="mb-1">You will receive your credits only if you have voted successfully.</p>
        <p class="mb-0">After voting refresh the page to see if you have received your credits.</p>
    </div>
    <br />
    <?
    foreach ($blackmu['vote_system']['banners'] as $id => $banner) {
        vote_banner($id);
    }
    ?>
    <script type="text/javascript">
        $(function () {
            $('.vote').click(function () {
                window.open($(this).data('url'));
            });
        });
    </script>
<?
}
