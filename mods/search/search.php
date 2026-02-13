<?
require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

// Handle search from URL hash via POST (called from JavaScript)
if (isset($_POST["submit"])) {
    $name = str_replace(" ", "", str_replace("%", "", secure($_POST["search"])));
    $type = isset($_POST["searchfor"]) ? (int)$_POST["searchfor"] : 1;

    if (strlen($name) < 3 || strlen($name) > 10) {
        echo "<div style='padding: 16px; background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; border-radius: 8px; color: #ef4444;'>Search word can't contain less than 3 symbols.</div>";
    } elseif ($type == 1) {
        $query = mssql_query("select name,clevel,resets,class from character where name like '%$name%' order by name asc");
        $results = mssql_num_rows($query);
        if ($results > 0) {
            echo '
                <br/><font size="2"><b>Search Results (' . $results . ')</b></font>
                <table class="table table-dark" border="0" cellpadding="2" cellspacing="2">       

                <tr class="head">
                <td>#</td>
                <td>' . text_name . '</td>
                <td>' . text_level . '</td>
                <td>' . text_resets . '</td>
                <td>' . text_class . '</td>
                <td>' . text_status . '</td>
                </tr>';

            for ($i = 0; $i < $results; ++$i) {
                $rank = $i + 1;
                $row = mssql_fetch_row($query);
                if (!char_online($row[0])) {
                    $status[0] = '<img src=./assets/images/Offline.gif width=12 height=12 ></center>';
                }
                if (char_online($row[0])) {
                    $status[0] = '<img src=./assets/images/Online.gif width=12 height=12 ></center>';
                }

                if ($i % 2 == 0) {
                    $class = "alt1";
                } else {
                    $class = "alt2";
                }

                echo "<tr class='$class'>
                    <td>$rank</td>
                    <td><a href='#!characters#character#$row[0]'>$row[0]</a></td>
                    <td>$row[1]</td>
                    <td>[$row[2]]</td>
                    <td width='140'>" . decode_class($row[3]) . "</td>
                    <td>$status[0]</td>
                    </tr>
                    ";

            }
            echo "</table>";

        } else {
            echo "<div style='padding: 16px; background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; border-radius: 8px; color: #ef4444;'>Sorry we can't find any character with name like <b>$name</b>.</div>";
        }

    } elseif ($type == 2) {
        $query = mssql_query("SELECT * from guild where g_name like '%$name%'");
        $results = mssql_num_rows($query);
        if ($results > 0) {
            echo '
                <br/><font size="2"><b>Search Results (' . $results . ')</b></font>
                <table width="350" class="table table-dark" border="0" cellspacing="2" cellpadding="2">
                <tr class="head">
                <td>#</td>
                <td>' . text_guild_name . '</td>
                <td>' . text_score . '</td>
                <td>' . text_gmaster . '</td>
                <td>' . text_members . '</td>
                <td>' . text_symbol . '</td>
                </tr>';


            for ($i = 0; $i < $results; ++$i) {
                $row = mssql_fetch_row($query);
                if ($row[2] == null) {
                    $row[2] = "0";
                }
                $row2 = mssql_fetch_row(mssql_query("Select count(*) from GuildMember where G_name='$row[0]'"));
                $logo = urlencode(bin2hex($row[1]));

                if ($i % 2 == 0) {
                    $class = "alt1";
                } else {
                    $class = "alt2";
                }
                echo "
                    <tr class=\"$class\">
                    <td>" . ($i + 1) . ".</td>
                    <td><a href=\"#!game#guild#$row[0]\">$row[0]</a></td>
                    <td>$row[2]</td>
                    <td><a href=\"#!characters#character#$row[3]\">$row[3]</a></td>
                    <td>$row2[0]</td>
                    <td><img src=\"mods/game/rankings/decode.php?decode=$logo\" height=\"20\" width=\"20\" alt=\"\"></td>
                    </tr>";
            }
            echo "</table>";
        } else {
            echo "<div style='padding: 16px; background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; border-radius: 8px; color: #ef4444;'>Sorry we can't find any guild with name like <b>$name</b>.</div>";
        }

    }
} else {
    // Show JavaScript handler for hash-based search
    ?>
    <script type="text/javascript">
    $(function() {
        var page = location.href.split("#!");
        if (page[1]) {
            var parts = page[1].split("#");
            if (parts[0] === 'search' && parts[1]) {
                var searchName = parts[1];
                var searchType = parts[2] ? parseInt(parts[2]) : 1;
                $.post('mods/search/search.php', {
                    submit: 'search',
                    search: searchName,
                    searchfor: searchType
                }, function(data) {
                    $("#content").html(data);
                });
            }
        }
    });
    </script>
    <?
}
?>
