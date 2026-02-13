<?
include "../../../app/core/functions.php";
language();
?>
<script type="text/javascript">
    function change_price() {
        if (document.getElementById("country").value == "Bulgaria") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>2.40 BGN</option><option value='2'>4.80 BGN</option><option value='3'>6.00 BGN</option></select>";
        }
        if (document.getElementById("country").value == "Cyprus") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>3.94 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Norway") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>30.00 NOK</option></select>";
        }
        if (document.getElementById("country").value == "UK") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>3.00 GBP</option></select>";
        }
        if (document.getElementById("country").value == "Greece") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.23 Euro</option><option value='2'>3.62 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Poland") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>11.07 PLN</option><option value='2'>30.75 PLN</option></select>";
        }
        if (document.getElementById("country").value == "Russia") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>118 RUB</option><option value='2'>295 RUB</option></select>";
        }
        if (document.getElementById("country").value == "Macedonia") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.50 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Romania") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>2.48 Euro</option><option value='2'>3.72 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Czech Republic") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>50 CZK</option><option value='2'>99 CZK</option></select>";
        }
        if (document.getElementById("country").value == "Slovakia") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.59 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Belgium") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>2 Euro</option><option value='2'>4 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Germany") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.99 Euro</option></select>";
        }
        if (document.getElementById("country").value == "France") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.5 Euro</option><option value='2'>3 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Spain") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.45 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Luxembourg") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>1.5 Euro</option><option value='2'>3 Euro</option></select>";
        }
        if (document.getElementById("country").value == "Switzerland") {
            var select = "<select name='price' id='price' onchange=get_credits();><option value='1'>2 CHF</option><option value='2'>5 CHF</option></select>";
        }
        document.getElementById("options").innerHTML = select;
    }

    function get_credits() {
        if (document.getElementById("country").value == "Bulgaria") {
            var sms_text = "";
            var number1 = "1092";
            var number2 = "1094";
            var number3 = "1096";
            var credits1 = 1300;
            var credits2 = 2700;
            var credits3 = 3600;
        }
        if (document.getElementById("country").value == "Greece") {
            if (document.getElementById("price").value == "1") {
                var sms_text = "get";
            }
            if (document.getElementById("price").value == "2") {
                var sms_text = "pay";
            }
            var number1 = 54999;
            var number2 = 54540;
            var credits1 = 1000;
            var credits2 = 3300;
        }
        if (document.getElementById("country").value == "Poland") {
            var sms_text = "get";
            var number1 = 7968;
            var number2 = 92568;
            var credits1 = 1000;
            var credits2 = 3300;
        }
        if (document.getElementById("country").value == "Russia") {
            var sms_text = "dat";
            var number1 = 5777;
            var number2 = 8110;
            var credits1 = 1200;
            var credits2 = 3000;
        }
        if (document.getElementById("country").value == "Macedonia") {
            var sms_text = "get";
            var number1 = 141985;
            var credits1 = 1300;
        }
        if (document.getElementById("country").value == "Romania") {
            var sms_text = "plati";
            var number1 = 1314;
            var number2 = 1263;
            var credits1 = 1300;
            var credits2 = 1800;
        }
        if (document.getElementById("country").value == "Czech Republic") {
            var sms_text = "get";
            var number1 = 9033350;
            var number2 = 9033399;
            var credits1 = 1000;
            var credits2 = 2200;
        }
        if (document.getElementById("country").value == "Slovakia") {
            var sms_text = "get";
            var number1 = 6674;
            var credits1 = 1300;
        }
        if (document.getElementById("country").value == "Belgium") {
            var sms_text = "get";
            var number1 = 3364;
            var number2 = 3070;
            var credits1 = 1000;
            var credits2 = 2200;
        }
        if (document.getElementById("country").value == "Germany") {
            var sms_text = "tad";
            var number1 = 89000;
            var credits1 = 1000;
        }
        if (document.getElementById("country").value == "France") {
            var sms_text = "get";
            var number1 = 81027;
            var number2 = 81015;
            var credits1 = 1000;
            var credits2 = 2200;
        }
        if (document.getElementById("country").value == "Spain") {
            var sms_text = "get";
            var number1 = 27992;
            var credits1 = 1000;
            var text = " <br/><br/>(Coste del mensaje 1,45€ IVA Incluido. Electronic Corporate Solutions, S.L. para MOBIO EOOD. n.? atn clte. 902599327.sms@ecorporatesol.es, Apdo. correos 61010 CP. 28036 Madrid. Servicio de ocio y entretenimiento disponible en Espana para abonados de Movistar, Vodafone y Orange) ";
        }
        if (document.getElementById("country").value == "Cyprus") {
            var sms_text = "get";
            var number1 = 7500;
            var credits1 = 4000;
            var text = "";
        }
        if (document.getElementById("country").value == "Norway") {
            var sms_text = "txt";
            var number1 = 2201;
            var credits1 = 4000;
            var text = " <br/><br/>Price: 30.00 NOK Support: +35988656289 | devilmu@abv.bg Mobile Payment by fortumo.com";
        }

        if (document.getElementById("country").value == "UK") {
            var sms_text = "for";
            var number1 = 79050;
            var credits1 = 4400;
            var text = " <br/><br/>Price: 3.00 GBP plus standard network rate message Support: +35988656289 | devilmu@abv.bg Mobile Payment by fortumo.com. Payments helpline: +44 2081 236 727";
        }

        if (document.getElementById("country").value == "Luxembourg") {
            var sms_text = "get";
            var number1 = 64747;
            var number2 = 64800;
            var credits1 = 1000;
            var credits2 = 2200;
        }
        if (document.getElementById("country").value == "Switzerland") {
            if (document.getElementById("price").value == "1") {
                var sms_text = "get";
            }
            if (document.getElementById("price").value == "2") {
                var sms_text = "tad";
            }
            var number1 = 543;
            var number2 = 543;
            var credits1 = 1000;
            var credits2 = 2700;
        }
        document.getElementById("sms_username").innerHTML = document.getElementById("username").value;
        document.getElementById("sms_text").innerHTML = sms_text;
        if (document.getElementById("country").value == "Spain" || document.getElementById("country").value == "Cyprus" || document.getElementById("country").value == "Norway" || document.getElementById("country").value == "UK") document.getElementById("text").innerHTML = text;
        else document.getElementById("text").innerHTML = "";
        if (document.getElementById("price").value == "1") {
            document.getElementById("sms_number").innerHTML = number1;
            document.getElementById("sms_credits").innerHTML = credits1;
        }
        if (document.getElementById("price").value == "2") {
            document.getElementById("sms_number").innerHTML = number2;
            document.getElementById("sms_credits").innerHTML = credits2;
        }
        if (document.getElementById("price").value == "3") {
            document.getElementById("sms_number").innerHTML = number3;
            document.getElementById("sms_credits").innerHTML = credits3;
        }
        if (document.getElementById("price").value == "4") {
            document.getElementById("sms_number").innerHTML = number4;
            document.getElementById("sms_credits").innerHTML = credits4;
        }

    }

</script>
<div align="center">

    <form method="post" action="index.php?op=register">
        <table width="380" border="0" cellspacing="0" cellpadding="2" class="table table-dark">
            <tr class="head">
                <td colspan="2">How to get credits</td>
            </tr>
            <tr class="alt1">
                <td align="right">Type your Account:</td>
                <td align="left"><input name="username" id="username" type="text"  onkeyup="get_credits();"
                                        onkeydown="get_credits();" value="Account" \></td>
            </tr>
            <tr class="alt2">
                <td align="right">Choose your Country:</td>
                <td align="left"><select name="country" id="country" onchange="change_price();get_credits();">
                        <option value="Bulgaria">Bulgaria</option>
                        <!-- <option value="Cyprus">Cyprus</option>
                        <option value="Norway">Norway</option>
                        <option value="Greece">Greece</option>
                        <option value="Poland">Poland</option>
                        <option value="Russia">Russia</option>
                        <option value="Macedonia">Macedonia</option>
                        <option value="Romania">Romania</option>
                        <option value="Czech Republic">Czech Republic</option>
                        <option value="Slovakia">Slovakia</option>
                        <option value="Belgium">Belgium</option>
                        <option value="Germany">Germany</option>
                        <option value="France">France</option>
                        <option value="Spain">Spain</option>
                        <option value="Luxembourg">Luxembourg</option>
                        <option value="Switzerland">Switzerland</option> -->
                    </select></td>
            </tr>
            <tr class="alt1">
                <td align="right">Choose the price:</td>
                <td align="left" id="options"><select name="price" id="price" onchange="get_credits();">
                        <option value="1">2.40 BGN</option>
                        <option value="2">4.80 BGN</option>
                        <option value="3">6.00 BGN</option>
                    </select></td>
            </tr>

        </table>
        <br/>
        <table width="500" style="border: 1px dashed #808080" cellspacing="0" cellpadding="0" align="center">
            <tr>
                <td height="30" width="480" align="center">
                    <p style="margin:5 auto; width:480px;text-align:left;font-size:12px;">
                        Send SMS on number: <b><span id="sms_number">1092</span></b>&nbsp;with text: <b><span
                                    id="sms_text"></span>&nbsp;devilmu <span id="sms_username">Account</span></b> and
                        you will get <b><span id="sms_credits">1300</span></b> credits.

                        <span id="text"></span>
                    </p>
                </td>
            </tr>
        </table>
    </form>
</div>

