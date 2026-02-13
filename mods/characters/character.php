<?php
if (!defined('BASE_PATH')) {
    require(__DIR__ . "/../../config.php");
    include_once(BASE_PATH . "/app/core/functions.php");
    language();
}

// Temporary VIP badge function (until functions.php is updated on server)
if (!function_exists('get_vip_badge')) {
    function get_vip_badge($accountID) {
        $vipQuery = mssql_query("SELECT ISNULL(AccountLevel, 0) as VipLevel FROM MEMB_INFO WHERE memb___id = '$accountID'");
        
        if ($vipQuery && mssql_num_rows($vipQuery) > 0) {
            $vipRow = mssql_fetch_assoc($vipQuery);
            $vipLevel = intval($vipRow['VipLevel']);
            
            if ($vipLevel > 0) {
                $vipColors = ['', '#FFB366', '#E8E8E8', '#FFE566'];
                $vipBgColors = ['', 'rgba(255, 179, 102, 0.2)', 'rgba(232, 232, 232, 0.2)', 'rgba(255, 229, 102, 0.2)'];
                
                $vipColor = $vipColors[$vipLevel];
                $vipBgColor = $vipBgColors[$vipLevel];
                
                return '<span class="vip-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; margin-left: 15px; border-radius: 12px; background: ' . $vipBgColor . '; border: 1px solid ' . $vipColor . '; font-size: 11px; font-weight: bold; color: ' . $vipColor . ';">
                    <i class="fas fa-crown" style="font-size: 10px;"></i>
                    VIP
                </span>';
            }
        }
        
        return '';
    }
}

if (logged()) {
    if (!isset($_POST["submit"])) {
        $characterName = isset($_GET['name']) ? secure($_GET['name']) : '';
        if (empty($characterName)) {
            echo '<div class="alert alert-warning">Character name not provided.</div>';
        } else {
            ?>
            <script type="text/javascript">
                $.post('mods/characters/character.php', {
                    submit: 'check_username',
                    character: <?= json_encode($characterName) ?>
                }, function (data) {
                    $("#character_info").html(data);
                });
            </script>
            <div id="character_info"></div>
            <?php
        }
    } else {

        $character = secure(urldecode($_POST['character']));
        // Keep the original column order (numeric indexes below depend on it).
        // Append leveluppoint at the end for AllStats calculation.
        $query = mssql_query("SELECT Name,class,strength,dexterity,vitality,energy,money,accountid,mapnumber, clevel,resets,MapPosX,MapPosY,pklevel,life,mana, eventPoints, Experience,ctlcode,pkcount,hidden,(select count(*) from EventWins where event='hof' and name=c.name) as hofWins, leveluppoint FROM Character as c WHERE Name='$character'");
        $name_check = mssql_num_rows($query);

        if ($name_check > 0) {

            $info = mssql_fetch_row($query);
            // Zen is stored in WebBank table under item='zen' (per your setup)
            $webZenRow = mssql_fetch_row(mssql_query("SELECT amount FROM WebBank WHERE memb___id='" . secure($info[7]) . "' AND item='zen'"));
            $webZen = ($webZenRow !== false && $webZenRow !== null && isset($webZenRow[0])) ? (int) $webZenRow[0] : 0;
            $guild = mssql_fetch_row(mssql_query("Select G_name from GuildMember where name='$info[0]'"));

            if (char_online($info[0])) {
                $status = '<span class="text-success">Online</span>';
            } else {
                $status = '<span class="text-danger">Offline</span>';
            }

            if ($info[18] == 0 || ($info[18] == 8 || $info[18] == 32) && $info[20]) {
                $info[18] = '<span class="text-success">Normal</span>';
            } else {
                if ($info[18] == 8 || $info[18] == 32) {
                    $info[18] = '<span class="text-primary"><b>Game Master</b></span>';
                } else {
                    if ($info[18] == 24) {
                        $info[18] = '<span class="text-danger"><b>Admin</b></span>';
                    } else {
                        if ($info[18] == 1) {
                            $info[18] = '<span class="text-danger">Banned</span>';
                        }
                    }
                }
            }

            if ($info[13] == 1) {
                $info[13] = '<span class="text-primary">Hero</span>';
            } else {
                if ($info[13] == 2) {
                    $info[13] = '<span class="text-primary"><b>Commoner</b></span>';
                } else {
                    if ($info[13] == 3) {
                        $info[13] = '<span class="text-success"><b>Normal</b></span>';
                    } else {
                        if ($info[13] == 4) {
                            $info[13] = '<span class="text-warning">Against Murderer</span>';
                        } else {
                            if ($info[13] == 5) {
                                $info[13] = '<span class="text-danger">Murderer</span>';
                            } else {
                                if ($info[13] == 6) {
                                    $info[13] = '<span class="text-danger">Phonomania</span>';
                                }
                            }
                        }
                    }
                }
            }

            if ($info[1] == 0) {
                $pic = 'assets/images/characters/sm1.png';
            } elseif ($info[1] == 1) {
                $pic = 'assets/images/characters/sm2.png';
            } elseif ($info[1] == 2) {
                $pic = 'assets/images/characters/sm3.png';
            } elseif ($info[1] == 3) {
                $pic = 'assets/images/characters/sm3.png';
            } elseif ($info[1] == 16) {
                $pic = 'assets/images/characters/bk1.png';
            } elseif ($info[1] == 17) {
                $pic = 'assets/images/characters/bk2.png';
            } elseif ($info[1] == 18) {
                $pic = 'assets/images/characters/bk3.png';
            } elseif ($info[1] == 19) {
                $pic = 'assets/images/characters/bk3.png';
            } elseif ($info[1] == 32) {
                $pic = 'assets/images/characters/elf1.png';
            } elseif ($info[1] == 33) {
                $pic = 'assets/images/characters/elf2.png';
            } elseif ($info[1] == 34) {
                $pic = 'assets/images/characters/elf3.png';
            } elseif ($info[1] == 35) {
                $pic = 'assets/images/characters/elf3.png';
            } elseif ($info[1] == 48) {
                $pic = 'assets/images/characters/mg1.png';
            } elseif ($info[1] == 49) {
                $pic = 'assets/images/characters/mg2.png';
            } elseif ($info[1] == 50) {
                $pic = 'assets/images/characters/mg2.png';
            } elseif ($info[1] == 64) {
                $pic = 'assets/images/characters/dl1.png';
            } elseif ($info[1] == 65) {
                $pic = 'assets/images/characters/dl2.png';
            } elseif ($info[1] == 66) {
                $pic = 'assets/images/characters/dl2.png';
            } elseif ($info[1] == 80) {
                $pic = 'assets/images/characters/sum1.png';
            } elseif ($info[1] == 81) {
                $pic = 'assets/images/characters/sum2.png';
            } elseif ($info[1] == 82) {
                $pic = 'assets/images/characters/sum3.png';
            } elseif ($info[1] == 83) {
                $pic = 'assets/images/characters/sum3.png';
            } elseif ($info[1] == 96) {
                $pic = 'assets/images/characters/rf1.png';
            } elseif ($info[1] == 97) {
                $pic = 'assets/images/characters/rf2.png';
            } elseif ($info[1] == 98) {
                $pic = 'assets/images/characters/rf2.png';
            } elseif ($info[1] == 99) {
                $pic = 'assets/images/characters/rf2.png';
            }


            if ($info[13] == null) {
                $info[13] = 'No Kills';
            }
            if ($guild[0] == null) {
                $guild[0] = 'No Guild';
            } else {
                $guild[0] = "<span class=link_menu><a href=#!game#guild#$guild[0]>$guild[0]</a></span>";
            }

            $online = char_online($info[0]);
            if ($online) {
                $online = '<i class="fas fa-circle text-success"></i> Online';
            } else {
                $online = '<i class="fas fa-circle text-danger"></i> Offline';
            }
            
            // Get VIP badge and status
            $vipBadge = get_vip_badge($info[7]);
            
            // Get VIP detailed information
            $vipInfoQuery = mssql_query("SELECT ISNULL(AccountLevel, 0) as VipLevel, AccountExpireDate FROM MEMB_INFO WHERE memb___id = '{$info[7]}'");
            $vipData = mssql_fetch_assoc($vipInfoQuery);
            $vipLevel = intval($vipData['VipLevel']);
            
            if ($vipLevel > 0) {
                $vipLevelNames = ['No VIP', 'Bronze VIP', 'Silver VIP', 'Gold VIP'];
                $vipColors = ['', '#FFB366', '#E8E8E8', '#FFE566'];
                $vipLevelText = '<span style="color: ' . $vipColors[$vipLevel] . '; font-weight: bold; font-size: 14px;">' . $vipLevelNames[$vipLevel] . '</span>';
                
                // Check if VIP is expired
                if (!empty($vipData['AccountExpireDate']) && $vipData['AccountExpireDate'] != '1900-01-01 00:00:00') {
                    $expireTime = strtotime($vipData['AccountExpireDate']);
                    if ($expireTime > time()) {
                        $vipExpire = date('d.m.Y H:i', $expireTime);
                        $vipStatus = $vipLevelText . ' <span style="color: #888; font-size: 13px;">(expires: ' . $vipExpire . ')</span>';
                    } else {
                        $vipStatus = '<span class="text-danger fw-bold">Expired</span>';
                    }
                } else {
                    $vipStatus = $vipLevelText;
                }
            } else {
                $vipStatus = '<span style="color: #666; font-weight: normal;">No VIP</span>';
            }

            //		$info[2] = $info[3] = $info[4] = $info[5] = '*hidden*';
            ?>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 text-uppercase fw-bold text-center">Character Info</h5>
                </div>
                <div class="card-body">
                    <div class="row">

                        <div class="col-3 d-flex justify-content-center">
                            <div style="max-width: 250px; overflow: hidden;">
                                <img src="<?php echo $pic; ?>" alt="Character Image" class="img-fluid w-100">
                            </div>
                        </div>
                        <div class="col-9">
                            <ul class="list-group">
                                <li class="list-group-item">
                                    Character Name:
                                    <i class="<?= getHofBadge($info[0]) ?>"></i> <span class="fw-bold <?= getHoFColor($info[0]) ?>"> <?= $info[0]; ?></span><span style="margin-left: 5px;"><?= $vipBadge; ?></span>
                                </li>
                                <li class="list-group-item">
                                    Class:
                                    <span class="fw-bold"><?= decode_class($info[1]); ?></span>
                                </li>
                                <li class="list-group-item">
                                    Guild:
                                    <span class="fw-bold"><?= $guild[0]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    HOF Wins:
                                    <span class="fw-bold"><?= $info[21]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    Level:
                                    <span class="fw-bold"><?= $info[9]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    Resets:
                                    <span class="fw-bold"><?= $info[10]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    Points:
                                    <span class="fw-bold"><?= (int) $info[16]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    Zen:
                                    <span class="fw-bold"><?= number_format($webZen); ?></span>
                                </li>
                                <li class="list-group-item">
                                    Event Points:
                                    <span class="fw-bold"><?= (int) $info[16]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    AllStats:
                                    <span class="fw-bold"><?= (int) $info[2] + (int) $info[3] + (int) $info[4] + (int) $info[5] + (int) $info[22]; ?></span>
                                </li>
                                <li class="list-group-item">
                                    Status:
                                    <span class="fw-bold"><?= $online; ?></span>
                                </li>
                                <li class="list-group-item">
                                    VIP Status:
                                    <?= $vipStatus; ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        } else {
            echo '<div class="character-not-found"></div>';
        }
    }
}
?>