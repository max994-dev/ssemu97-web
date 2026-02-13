<?php

require(__DIR__ . "/../../config.php");

include_once(BASE_PATH . "/app/core/functions.php");

include_once(BASE_PATH . "/app/core/functions.webBank.php");

include_once(BASE_PATH . "/app/core/functions.items.php");

language();



if (admin_code() >= 2) {

    if (!isset($_POST["submit"])) {

        ?>

        <script type="text/javascript">

            function showLogs(page) {

                page = page || 1;



                var formData = {

                    submit: 'weblogs',

                    page: page,

                    search: $("input[name='search']").val() || '',

                    searchby: $("select[name='searchby']").val() || '1',

                    category: $("select[name='category']").val() || 'admin',

                    script: $("select[name='script']").val() || 'All'

                };



                $("#info").empty().html('<img src="assets/images/loading.gif" alt="" />');



                $.ajax({

                    url: "mods/admin/weblogs.php",

                    type: "POST",

                    data: formData,

                    dataType: 'json',

                    success: function (data) {

                        console.log("AJAX Response received");
                        console.log("Content length:", data.content ? data.content.length : 0);
                        
                        if (data.content) {
                            $("#info").html(data.content).show();
                            console.log("#info element updated, visible:", $("#info").is(":visible"));
                        } else {
                            $("#info").html('<div class="alert alert-danger">No content received</div>').show();
                        }



                        // Re-bind pagination click handlers

                        $("#info a[data-page]").on('click', function (e) {

                            e.preventDefault();

                            var pageNum = $(this).data('page');

                            showLogs(pageNum);

                        });

                    },

                    error: function (xhr, status, error) {

                        $("#info").html('<div class="alert alert-danger">Error loading logs: ' + error + '</div>');

                    }

                });

            }



            function getScriptSelect(initialLoad) {

                $.post('mods/admin/weblogs.php', {

                    submit: 'getScriptSelect'

                }, function (data) {

                    $("select[name='script']").html(data.scriptSelect);



                    if (!initialLoad) {

                        $("select[name='script']").trigger("change");

                    }

                }, 'json');

            }



            $(function () {

                // Initialize session variables if not set

                if (!$("select[name='searchby']").val()) {

                    $("select[name='searchby']").val('1');

                }

                if (!$("select[name='category']").val()) {

                    $("select[name='category']").val('admin');

                }



                getScriptSelect(true);

                showLogs(1);



                $("select[name='category']").change(function () {

                    var category = $(this).val();

                    $.post("mods/admin/weblogs.php", {

                        submit: "session_category",

                        category: category

                    }, function (data) {

                        getScriptSelect(false);

                    });

                });



                $("select[name='script']").change(function () {

                    var script = $(this).val();

                    $.post("mods/admin/weblogs.php", {

                        submit: "session_script",

                        script: script

                    }, function (data) {

                        showLogs(1);

                    });

                });



                $("input[name='search']").bind("input", function () {

                    var search = $(this).val();

                    $.post("mods/admin/weblogs.php", {

                        submit: "session_search",

                        search: search

                    }, function (data) {

                        showLogs();

                    });

                });



                $("select[name='searchby']").change(function () {

                    var searchby = $(this).val();

                    $.post("mods/admin/weblogs.php", {

                        submit: "session_searchby",

                        searchby: searchby

                    }, function (data) {

                        showLogs();

                    });

                });

            });

        </script>

        <div class="card">

            <div class="card-header">

                <h6 class="mb-0 text-uppercase fw-bold">Log Viewer</h6>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-12">

                        <div class="d-flex align-items-center gap-3">

                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Search Word</label>

                            <input name="search" type="text" maxlength="50" value="<?= $_SESSION['search'] ?>"

                                class="form-control flex-fill">

                        </div>

                    </div>

                    <div class="col-12">

                        <div class="d-flex align-items-center gap-3">

                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Search By</label>

                            <select name="searchby" class="form-select flex-fill">

                                <option value="1" <?= (isset($_SESSION['searchby']) && $_SESSION['searchby'] == 1) ? 'selected' : '' ?>>Account</option>

                                <option value="2" <?= (isset($_SESSION['searchby']) && $_SESSION['searchby'] == 2) ? 'selected' : '' ?>>Description</option>

                                <option value="3" <?= (isset($_SESSION['searchby']) && $_SESSION['searchby'] == 3) ? 'selected' : '' ?>>IP</option>

                            </select>

                        </div>

                    </div>

                    <div class="col-12">

                        <div class="d-flex align-items-center gap-3">

                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Category</label>

                            <select name="category" class="form-select flex-fill">

                                <option value="admin" <?= (isset($_SESSION['category']) && $_SESSION['category'] == 'admin') ? 'selected' : '' ?>>Admin</option>

                                <option value="webshop" <?= (isset($_SESSION['category']) && $_SESSION['category'] == 'webshop') ? 'selected' : '' ?>>WebShop</option>

                                <option value="user" <?= (isset($_SESSION['category']) && $_SESSION['category'] == 'user') ? 'selected' : '' ?>>User</option>

                            </select>

                        </div>

                    </div>

                    <div class="col-12">

                        <div class="d-flex align-items-center gap-3">

                            <label class="form-label mb-0 text-end" style="min-width: 120px;">Script</label>

                            <select name="script" class="form-select flex-fill" id="scriptSelect">

                                <option value="All">All</option>

                            </select>

                        </div>

                    </div>

                    <div class="col-12">

                        <button type="button" class="btn btn-primary w-100" onclick="showLogs(1)">Search</button>

                    </div>

                </div>

            </div>



        </div>



        <div id="info" class="mt-3"></div>



    <?php } else {

        if ($_POST["submit"] == "weblogs") {

            $resultsPerPage = 15;

            $page = isset($_POST["page"]) ? (int) $_POST["page"] : 1;



            // Update session from POST data if provided

            if (isset($_POST["search"])) {

                $_SESSION["search"] = $_POST["search"];

            }

            if (isset($_POST["searchby"])) {

                $_SESSION["searchby"] = $_POST["searchby"];

            }

            if (isset($_POST["script"])) {

                $_SESSION["script"] = $_POST["script"];

            }

            if (isset($_POST["category"])) {

                $_SESSION["category"] = $_POST["category"];

            }



            $search = isset($_SESSION["search"]) ? secure($_SESSION["search"]) : '';

            $searchby = isset($_SESSION["searchby"]) ? (int) $_SESSION["searchby"] : 1;

            $script = isset($_SESSION["script"]) ? secure($_SESSION["script"]) : 'All';

            $category = isset($_SESSION["category"]) ? secure($_SESSION["category"]) : 'admin';



            $rule = '';

            switch ($script) {

                case "ManageCredits":

                    $rule .= "where script='ManageCredits'";

                    break;

                case "ManageWebBank":

                    $rule .= "where script='ManageWebBank'";

                    break;

                case "AdminManage":

                    $rule .= "where script='AdminManage'";

                    break;

                case "EditCharacter":

                    $rule .= "where script='EditCharacter'";

                    break;

                case "WarnCharacter":

                    $rule .= "where script='WarnCharacter'";

                    break;

                case "BanCharacter":

                    $rule .= "where script='BanCharacter'";

                    break;

                case "BannedCharacters":

                    $rule .= "where script='BannedCharacters'";

                    break;

                case "EditAccount":

                    $rule .= "where script='EditAccount'";

                    break;

                case "BlockAccount":

                    $rule .= "where script='BlockAccount'";

                    break;

                case "BlockedAccounts":

                    $rule .= "where script='BlockedAccounts'";

                    break;

                case "VIPManagement":

                    $rule .= "where script='VIPManagement'";

                    break;

                case "EditorAddItem":

                    $rule .= "where script='EditorAddItem'";

                    break;

                case "EditorDeleteItem":

                    $rule .= "where script='EditorDeleteItem'";

                    break;

                case "AddRena":

                    $rule .= "where script='AddRena'";

                    break;

                case "AddStone":

                    $rule .= "where script='AddStone'";

                    break;

                case "WebshopBuyItems":

                    $rule .= "where script='WebshopBuyItems'";

                    break;

                case "WebshopBuyResets":

                    $rule .= "where script='WebshopBuyResets'";

                    break;

                case "WebshopBuyJewels":

                    $rule .= "where script='WebshopBuyJewels'";

                    break;

                case "WebshopChangeClass":

                    $rule .= "where script='WebshopChangeClass'";

                    break;

                case "WebshopChangeName":

                    $rule .= "where script='WebshopChangeName'";

                    break;

                case "WebshopResetStats":

                    $rule .= "where script='WebshopResetStats'";

                    break;

                case "WebshopBuyDoubleStats":

                    $rule .= "where script='WebshopBuyDoubleStats'";

                    break;

                case "UserGrandReset":

                    $rule .= "where script='UserGrandReset'";

                    break;

                default:

                    if ($category == 'webshop') {

                        $rule .= "where script like 'Webshop%'";

                    } else if ($category == 'user') {

                        $rule .= "where script like 'User%'";

                    } else {

                        $rule .= "where script not like 'User%' and script not like 'Webshop%'";

                    }

            }



            switch ($searchby) {

                case 2:

                    $rule .= " and action like '%$search%'";

                    break;

                case 3:

                    $rule .= " and IP like '%$search%'";

                    break;

                default:

                    $rule .= " and account like '%$search%'";

                    break;

            }



            $logsCount = mssql_fetch_row(mssql_query("select count(*) from weblogs $rule"));



            try {

                if ($logsCount[0] <= 0) {

                    throw new Exception("There are no logs found by this search.");

                }



                $totalPages = ceil($logsCount[0] / $resultsPerPage);



                if ($totalPages < 1) {

                    $totalPages = 1;

                }



                if ($page > $totalPages) {

                    $page = $totalPages;

                }



                if ($page < 1) {

                    $page = 1;

                }



                $resultsFrom = ($page - 1) * $resultsPerPage + 1;

                $resultsTo = $page * $resultsPerPage;



                $query = mssql_query("SELECT TOP " . $resultsPerPage . " time, account, script, action, IP, additional

				FROM (

				    SELECT *, ROW_NUMBER() OVER (ORDER BY time desc) AS RowNum

				    FROM weblogs " . $rule . "

				) AS MyDerivedTable

				WHERE MyDerivedTable.RowNum BETWEEN " . $resultsFrom . " AND " . $resultsTo);



                $content = "<div class='card'> 

                <div class='card-header'>

                    <h6 class='mb-0 text-uppercase fw-bold'>Logs (" . $logsCount[0] . ")</h6>

                </div>

                <div class='card-body'>

                    <table class='table table-dark table-striped'>

                        <thead>

                            <tr>

                                <td>#</td>

                                <td>Date</td>

                                <td>Account</td>

                                <td>Script</td>

                                <td>Description</td>

                                <td>IP</td>

                            </tr>

                        </thead>

                        <tbody>";



                $i = $resultsFrom;

                while ($row = mssql_fetch_row($query)) {

                    $time = $row[0];

                    $account = $row[1];

                    $script = $row[2];

                    $action = $row[3];

                    $ip = $row[4];

                    $additional = $row[5];

                    // For VIPManagement, show which account was affected
                    $displayAction = $action;
                    if ($script == 'VIPManagement' && !empty($additional)) {
                        $displayAction .= " (" . htmlspecialchars($additional) . ")";
                    }

                    $content .= "<tr>

                            <td>" . ($i++) . ".</td>

                            <td>" . gmdate("H:i:s", $time + 7200) . " <br/>" . gmdate("Y-m-d", $time + 7200) . "</td>

                        <td>" . htmlspecialchars($account) . "</td>

                        <td>" . htmlspecialchars($script) . "</td>

                        <td>" . $displayAction . "</td>

                        <td>" . htmlspecialchars($ip) . "</td>

                    </tr>";

                }



                $content .= "</tbody></table>";



                $content .= '<div class="mt-3">';

                if ($page > 1) {

                    if ($page - 6 < 1) {

                        $content .= "<a href='#' data-page='1' class='btn btn-sm btn-outline-primary me-1'>[1]</a> ";

                    } else {

                        $content .= "<a href='#' data-page='1' class='btn btn-sm btn-outline-primary me-1'>[First]</a> ";

                    }



                    for ($i = $page - 5; $i < $page; $i++) {

                        if ($i > 1) {

                            $content .= "<a href='#' data-page='" . $i . "' class='btn btn-sm btn-outline-primary me-1'>[" . $i . "]</a> ";

                        }

                    }

                }



                $content .= '<span class="btn btn-sm btn-primary me-1">[' . $resultsFrom . '-' . $resultsTo . ']</span> ';



                for ($i = $page + 1; $i <= $page + 5; $i++) {

                    if ($i <= $totalPages) {

                        $content .= "<a href='#' data-page='" . $i . "' class='btn btn-sm btn-outline-primary me-1'>[" . $i . "]</a> ";

                    }

                }



                if ($page + 6 < $totalPages) {

                    $content .= "<a href='#' data-page='" . $totalPages . "' class='btn btn-sm btn-outline-primary me-1'>[Last]</a> ";

                } else {

                    if ($page != $totalPages) {

                        $content .= "<a href='#' data-page='" . $totalPages . "' class='btn btn-sm btn-outline-primary me-1'>[" . $totalPages . "]</a> ";

                    }

                }

                $content .= '</div></div></div>';

            } catch (Exception $e) {

                $content = '<div class="message-container no-margin">

                            <div class="message error">' . $e->getMessage() . '</div>

                        </div>';

            }



            echo json_encode(array('content' => $content));

        } else if ($_POST["submit"] == "session_category") {

            $_SESSION["category"] = $_POST["category"];

        } else if ($_POST["submit"] == "session_script") {

            $_SESSION["script"] = $_POST["script"];

        } else if ($_POST["submit"] == "session_search") {

            $_SESSION["search"] = $_POST["search"];

        } else if ($_POST["submit"] == "session_searchby") {

            $_SESSION["searchby"] = $_POST["searchby"];

        } else if ($_POST["submit"] == "getScriptSelect") {

            $content = '<option value="All">All</option>';



            switch ($_SESSION["category"]) {

                case 'webshop':

                    $content .= '<option value="WebshopBuyItems" ' . ($_SESSION['script'] == 'WebshopBuyItems' ? 'selected="selected"' : '') . '>Webshop Buy Items</option>

                            <option value="WebshopBuyResets" ' . ($_SESSION['script'] == 'WebshopBuyResets' ? 'selected="selected"' : '') . '>Webshop Buy Resets</option>

                            <option value="WebshopBuyJewels" ' . ($_SESSION['script'] == 'WebshopBuyJewels' ? 'selected="selected"' : '') . '>Webshop Buy Jewels</option>

                            <option value="WebshopChangeClass" ' . ($_SESSION['script'] == 'WebshopChangeClass' ? 'selected="selected"' : '') . '>Webshop Change Class</option>

                            <option value="WebshopChangeName" ' . ($_SESSION['script'] == 'WebshopChangeName' ? 'selected="selected"' : '') . '>Webshop Change Name</option>

                            <option value="WebshopResetStats" ' . ($_SESSION['script'] == 'WebshopResetStats' ? 'selected="selected"' : '') . '>Webshop Reset Stats</option>

                            <option value="WebshopBuyDoubleStats" ' . ($_SESSION['script'] == 'WebshopBuyDoubleStats' ? 'selected="selected"' : '') . '>Webshop Buy Double Stats</option>';

                    break;



                case 'user':

                    $content .= '<option value="UserGrandReset" ' . ($_SESSION['script'] == 'UserGrandReset' ? 'selected="selected"' : '') . '>User Grand Reset</option>';

                    break;



                default:

                    $content .= '<option value="EditorAddItem" ' . ($_SESSION['script'] == 'EditorAddItem' ? 'selected="selected"' : '') . '>Editor Add Item</option>

                            <option value="EditorDeleteItem" ' . ($_SESSION['script'] == 'EditorDeleteItem' ? 'selected="selected"' : '') . '>Editor Delete Item</option>

                            <option value="ManageCredits" ' . ($_SESSION['script'] == 'ManageCredits' ? 'selected="selected"' : '') . '>Manage Credits</option>

                            <option value="ManageWebBank" ' . ($_SESSION['script'] == 'ManageWebBank' ? 'selected="selected"' : '') . '>Manage Web Bank</option>

                            <option value="AdminManage" ' . ($_SESSION['script'] == 'AdminManage' ? 'selected="selected"' : '') . '>Admin Manage</option>

                            <option value="EditCharacter" ' . ($_SESSION['script'] == 'EditCharacter' ? 'selected="selected"' : '') . '>Edit Character</option>

                            <option value="WarnCharacter" ' . ($_SESSION['script'] == 'WarnCharacter' ? 'selected="selected"' : '') . '>Warn Character</option>

                            <option value="BanCharacter" ' . ($_SESSION['script'] == 'BanCharacter' ? 'selected="selected"' : '') . '>Ban Character</option>

                            <option value="BannedCharacters" ' . ($_SESSION['script'] == 'BannedCharacters' ? 'selected="selected"' : '') . '>Banned Characters</option>

                            <option value="EditAccount" ' . ($_SESSION['script'] == 'EditAccount' ? 'selected="selected"' : '') . '>Edit Account</option>

                            <option value="BlockAccount" ' . ($_SESSION['script'] == 'BlockAccount' ? 'selected="selected"' : '') . '>Block Account</option>

                            <option value="BlockedAccounts" ' . ($_SESSION['script'] == 'BlockedAccounts' ? 'selected="selected"' : '') . '>Blocked Accounts</option>

                            <option value="VIPManagement" ' . ($_SESSION['script'] == 'VIPManagement' ? 'selected="selected"' : '') . '>VIP Management</option>

                            <option value="AddRena" ' . ($_SESSION['script'] == 'AddRena' ? 'selected="selected"' : '') . '>Add Rena</option>

                            <option value="AddStone" ' . ($_SESSION['script'] == 'AddStone' ? 'selected="selected"' : '') . '>Add Stone</option>';

            }



            echo json_encode(array('scriptSelect' => $content));

        }

    }

}

