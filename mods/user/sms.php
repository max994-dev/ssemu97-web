<?
require(__DIR__ . "/../config.php"); 
include_once(BASE_PATH . "/app/core/functions.php");
language();

if (logged()) {
    if (!isset($_POST["submit"])) {
        $countriesQuery = mssql_query("SELECT country FROM Mobio_SMS_Services GROUP BY country ORDER BY country ASC");
        $accountDetails = mssql_fetch_assoc(mssql_query("SELECT memb_guid FROM memb_info WHERE memb___id='" . secure($_SESSION['username']) . "'"));
        ?>
        <script type="text/javascript">
            function loadServices() {
                var country = $("#country").val();
                $.ajax({
                    url: "mods/user/sms.php",
                    type: "POST",
                    data: "submit=loadServices&country=" + country,
                    success: function (services) {
                        $('#service').empty();
                        $.each(services, function (i, service) {
                            $('#service').append($('<option>', {
                                value: service.servId,
                                text: service.amount + ' ' + service.currency
                            }));
                        });
                        loadServiceData();
                    },
                    dataType: "json"
                });
            }

            function loadServiceData() {
                var str = $('#getCredits').serialize();
                $.ajax({
                    url: "mods/user/sms.php",
                    type: "POST",
                    data: "submit=loadServiceData&" + str,
                    success: function (data) {
                        $("#sms_number").html(data.number);
                        $("#sms_prefix").html(data.prefix);
                        $("#sms_keyword").html(data.keyword);
                        $("#sms_credits").html(data.credits);
                        $("#sms_description").html(data.description);
                    },
                    dataType: "json"
                });
            }

            $(function () {
                loadServices();

                $("#country").change(function () {
                    loadServices();
                });

                $("#service").change(function () {
                    loadServiceData();
                });
            });
        </script>
        <form name="getCredits" id="getCredits" action="">
            <div align="center">
                <table width="380" border="0" cellspacing="0" cellpadding="2" class="table table-dark" style="font-size:12px">
                    <tr class="head">
                        <td colspan="2">Как да получите кредити</td>
                    </tr>
                    <tr class="alt1">
                        <td align="right">
                            Изберете държава:
                        </td>
                        <td align="left">
                            <select name="country" id="country" style="width: 120px;">
                                <?
                                while ($row = mssql_fetch_assoc($countriesQuery)) {
                                    echo "<option value='" . $row['country'] . "'>" . $row['country'] . "</option>";
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                    <tr class="alt2">
                        <td align="right">
                            Изберете цена:
                        </td>
                        <td align="left">
                            <select style="width: 120px;" id="service" name="service"></select>
                        </td>
                    </tr>
                </table>
                <br/>
                <div style="width:370px; border: 1px dashed #808080;padding:5px;font-size: 14px;line-height:18px; background-color: #1D1D1D;">
                    <div style="clear:both">
                        <div style="float:left;text-align:right;width:180px">
                            Изпратете смс на номер:
                        </div>
                        <div style="float:right;text-align:left;width:180px">
                            <b><span id="sms_number" style="color:#4499DD"></span></b>
                        </div>
                    </div>
                    <div style="clear:both">
                        <div style="float:left;text-align:right;width:180px">
                            С текст:
                        </div>
                        <div style="float:right;text-align:left;width:180px">
                            <b><span id="sms_prefix" style="color:#4499DD"></span>
                                <span id="sms_keyword" style="color:#4499DD"></span>
                                <span style="color:#4499DD"><? echo $accountDetails['memb_guid']; ?></span></b>
                        </div>
                    </div>
                    <br/><br/> Ще получите <b><span id="sms_credits" style="color:#4499DD"></span></b> кредита. <span
                            id="sms_description"></span>
                </div>
            </div>
        </form>
    <? } else {
        if ($_POST['submit'] == 'loadServices') {
            $country = secure($_POST['country']);
            $query = mssql_query("SELECT servId, amount, currency FROM Mobio_SMS_Services WHERE country='" . $country . "' ORDER BY amount ASC");
            while ($service = mssql_fetch_assoc($query)) {
                $service['amount'] = number_format($service['amount'], 2, '.', '');
                $services[] = $service;
            }

            echo json_encode($services);
        } else {
            if ($_POST['submit'] == 'loadServiceData') {
                $servId = intval($_POST['service']);
                $query = mssql_query("SELECT * FROM Mobio_SMS_Services WHERE servId = " . $servId);
                $data = mssql_fetch_assoc($query);

                echo json_encode($data);
            }
        }
    }
}
?>
