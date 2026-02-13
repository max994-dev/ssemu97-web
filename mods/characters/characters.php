<?
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (logged()) {

    // echo "
// <table class="table table-dark" width='450'>
// <tr class='head'><td colspan='2'>".text_vote_trough_link." </td></tr>
// <tr class='alt1'><td><div align='right' class='normal_text_white'>".text_vote_link.":</div></td>
// <td><form action='' id='linkform' name='linkform'>
// <input id='link1' name='link1' style='width: 250px;' value='http://devilmu.org/#!vote#".secure($_SESSION['username'])."' onclick='javascript:document.linkform.link1.focus();document.linkform.link1.select();' readonly='readonly' type='text'>
// </form></td></tr>

    // <tr class='alt2'><td colspan='2'><b>".text_instructions."</b></td></tr>
// <tr ><td colspan='2'>
// <div align='left' class='normal_text_white'>
// ".text_vote_guide."
// </div>
// </td></tr></table><br/>
// " ;

    $query = mssql_query("SELECT Name,Class,cLevel,Resets,Strength,Dexterity,Vitality,Energy,MapNumber,AccountID FROM Character WHERE accountid='" . secure($_SESSION['username']) . "' ORDER BY Resets DESC, cLevel DESC ");
    ?>
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0 text-uppercase fw-bold">Characters</h6>
        </div>
        <div class="card-body">
            <table class="table table-dark table-striped">
                <thead>
                    <tr>
                        <td>#</td>
                        <td>
                            <?php echo text_name; ?>
                        </td>
                        <td>
                            <?php echo text_class; ?>
                        </td>
                        <td>
                            <?php echo text_level; ?>
                        </td>
                        <td>Strength</td>
                        <td>Agility</td>
                        <td>Vitality</td>
                        <td>Energy</td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    for ($i = 0; $i < mssql_num_rows($query); ++$i) {
                        $row = mssql_fetch_row($query);

                        if (!char_online($row[0])) {
                            $status = 'Offline';
                        }
                        if (char_online($row[0])) {
                            $status = 'Online';
                        }
                        ?>

                        <tr>
                            <td>
                                <?php echo ($i + 1); ?>
                            </td>
                            <td>
                                <a href='?page=characters/character&name=<?php echo urlencode($row[0]); ?>' class="text-decoration-none">
                                    <?php echo $row[0]; ?>
                                </a>
                            </td>
                            <td>
                                <?php echo decode_class($row[1]); ?>
                            </td>
                            <td>
                                <?php echo $row[2]; ?><small class="text-success">[
                                    <?php echo $row[3]; ?>]
                                </small>
                            </td>
                            <td>
                                <?php echo $row[4]; ?>
                            </td>
                            <td>
                                <?php echo $row[5]; ?>
                            </td>
                            <td>
                                <?php echo $row[6]; ?>
                            </td>
                            <td>
                                <?php echo $row[7]; ?>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php
}
?>