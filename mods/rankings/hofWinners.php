<?
require(__DIR__ . "/../../config.php");
// include_once(BASE_PATH . "/app/core/functions.php");

$hofDate = mssql_fetch_assoc(mssql_query("select max(date) as date from EventWins where event='hof'"))['date'];

$query = mssql_query("
    select top 5 c.name, c.class, (select count(*) from EventWins where name=ew.name and event='hof') as totalWins 
    from EventWins as ew, Character as c 
    where c.name = ew.name and ew.date >='" . $hofDate . "' and ew.event='hof'
    order by totalWins desc
");

if (mssql_num_rows($query) > 0) : ?>
    <div class="hof-winners">
        <h4 class="hof-winners__title">Hall of Fame - <?= date('jS M Y', strtotime($hofDate)) ?></h4>
        <ul class="hof-winners__list">
            <? while ($winner = mssql_fetch_assoc($query)) : ?>
                <?
                $class = getCharacterBaseClass($winner['class']);
                $rank = min($winner['totalWins'], 5);
                $name = $winner['name'];
                ?>
                <li class="hof-winners__list-item">
                    <div class="hof-winners__avatar-container">
                        <img src="assets/images/hof/avatars/<?= $class ?>.jpg" alt="<?= $class ?>" class="hof-winners__avatar" />
                    </div>
                    <div class="hof-winners__rank-container">
                        <img class="hof-winners__rank" src="images/hof/ranks/<?= $rank ?>.png" alt="Private" />
                    </div>
                    <div class="hof-winners__link-container">
                        <a class="hof-winners__link" href="#!characters#character#<?= $name ?>" title="<?= $name ?>"><?= $name ?></a>
                    </div>
                </li>
            <? endwhile ?>
        </ul>
    </div>
<? endif ?>
