<?php

//Credit Promotion Settings
$blackmu['promotion'] = array(
    'enabled' => false,
    'multiplier' => 1.3 // 30% bonus
);

$blackmu['payments'] = [
    'epay' => [
        'prefixes' => ['D', 'Д'],
        'pricing' => [
            5 => ['credits' => 3500, 'fee' => 0.11],
            10 => ['credits' => 8000, 'fee' => 0.17],
            15 => ['credits' => 12000, 'fee' => 0.22],
            20 => ['credits' => 18000, 'fee' => 0.28],
            30 => ['credits' => 27000, 'fee' => 0.39],
            50 => ['credits' => 50000, 'fee' => 0.61],
            100 => ['credits' => 110000, 'fee' => 1.10],
        ],
        'credentials' => [
            'mailbox' => '{mail.devilmu.org:993/ssl}INBOX',
            'username' => 'admin@devilmu.org',
            'password' => 'Q&23dv#iDm!Q'
        ]
    ],
    'revolut' => [
        'url' => 'https://revolut.me/damyan7cfq',
        'accountId' => '@damyan7cfq',
        'currency' => 'EUR',
        'pricing' => [
            10 => 15600,
            // 10 EUR + 30% = 10x1200 + 30% = 12000 + 3600 = 15600
            20 => 32400,
            // 20 EUR + 35% = 20x1200 + 35% = 24000 + 8400 = 32400
            30 => 50400,
            // 30 EUR + 40% = 30x1200 + 40% = 36000 + 14400 = 50400
            50 => 87000,
            // 50 EUR + 45% = 50x1200 + 45% = 60000 + 27000 = 87000
            70 => 126000,
            // 70 EUR + 50% = 70x1200 + 50% = 84000 + 42000 = 126000
            100 => 186000 // 100 EUR + 55% = 100x1200 + 55% = 120000 + 66000 = 186000
        ]
    ],
];


//Database Settings
$blackmu['dbhost'] = 'localhost';
$blackmu['database'] = 'MuOnline';
$blackmu['dbuser'] = 'sa';
$blackmu['dbpassword'] = 'ruse861322/*-';
// $blackmu['dbhost'] = '85.10.199.100,1433';
// $blackmu['database'] = 'MuOnline';
// $blackmu['dbuser'] = 'website_user';
// $blackmu['dbpassword'] = 'MySiteSQL2025@@!';

$blackmu['site'] = [
    'title' => 'Mu Online - Black Mu Hard',
    'description' => 'Mu Online server'
];

$blackmu['characters'] = [
    'availableColumns' => ['AccountID', 'Name', 'cLevel', 'LevelUpPoint', 'Class', 'Experience', 'Strength', 'Dexterity', 'Vitality', 'Energy', 'Leadership', 'Inventory', 'MagicList', 'Money', 'Life', 'MaxLife', 'Mana', 'MaxMana', 'MapNumber', 'MapPosX', 'MapPosY', 'MapDir', 'PkCount', 'PkLevel', 'PkTime', 'MDate', 'LDate', 'CtlCode', 'DbVersion', 'Quest', 'Resets', 'stones', 'adminlevel', 'color', 'customcolor', 'rank', 'admincode', 'priority', 'customTitle', 'hidden', 'serialResets', 'firstResetTime', 'IsMarried', 'MarryName', 'QuestInProgress', 'QuestNumber', 'QuestMonsters', 'dateOf150Reset', 'GrandResets', 'StatsId', 'StatsExpiry']
];

//Server Statistics
$blackmu['name'] = 'BlackMuHard';
$blackmu['experience'] = '80x';
$blackmu['drops'] = '60%';
$blackmu['gsport'] = '55901';
$blackmu['ip'] = '127.0.0.1';
$blackmu['version'] = '97d+99i';
$blackmu['fakeonline'] = '1'; //Default 2 = real users online * 2

//MD5
$blackmu['md5'] = '0';

//Ranking Config
$blackmu['ranking'] = array(
    'hideCharacterStats' => false
);

//Registration Config
$blackmu['register'] = array(
    'maxAccountsPerProfile' => 5,
    'insertChargeInfo' => false
);

//WebBank Config
$blackmu['webBank'] = [
    'items' => [
        ['isInGame' => true, 'type' => 14, 'id' => 18, 'level' => 11, 'alias' => 'devilsKey11', 'durability' => 1],
        ['isInGame' => true, 'type' => 14, 'id' => 18, 'level' => 12, 'alias' => 'devilsKey12', 'durability' => 1],
        ['isInGame' => true, 'type' => 14, 'id' => 18, 'level' => 13, 'alias' => 'devilsKey13', 'durability' => 1],
        ['isInGame' => true, 'type' => 14, 'id' => 15, 'level' => 0, 'alias' => 'zen', 'dbColumn' => 'Money', 'limit' => 2000000000],
        ['isInGame' => true, 'type' => 14, 'id' => 21, 'level' => 0, 'alias' => 'rena'],
        ['isInGame' => true, 'type' => 14, 'id' => 21, 'level' => 1, 'alias' => 'stone'],
        ['isInGame' => true, 'type' => 12, 'id' => 15, 'level' => 0, 'alias' => 'chaos'],
        ['isInGame' => true, 'type' => 14, 'id' => 13, 'level' => 0, 'alias' => 'bless'],
        ['isInGame' => true, 'type' => 14, 'id' => 14, 'level' => 0, 'alias' => 'soul'],
        ['isInGame' => true, 'type' => 14, 'id' => 16, 'level' => 0, 'alias' => 'life'],
        ['isInGame' => true, 'type' => 14, 'id' => 22, 'level' => 0, 'alias' => 'creation'],
        ['isInGame' => true, 'type' => 14, 'id' => 11, 'level' => 0, 'alias' => 'boxOfLuck'],
        ['isInGame' => true, 'type' => 14, 'id' => 11, 'level' => 8, 'alias' => 'boxOfKundun1'],
        ['isInGame' => true, 'type' => 14, 'id' => 11, 'level' => 9, 'alias' => 'boxOfKundun2'],
        ['isInGame' => true, 'type' => 14, 'id' => 11, 'level' => 10, 'alias' => 'boxOfKundun3'],
        ['isInGame' => true, 'type' => 14, 'id' => 11, 'level' => 11, 'alias' => 'boxOfKundun4'],
        ['isInGame' => true, 'type' => 14, 'id' => 11, 'level' => 12, 'alias' => 'boxOfKundun5'],
        ['isInGame' => true, 'type' => 13, 'id' => 2, 'level' => 0, 'alias' => 'hornOfUniria', 'durability' => 255],
        ['isInGame' => true, 'type' => 13, 'id' => 3, 'level' => 0, 'alias' => 'dinorant', 'durability' => 255],
        ['isInGame' => false, 'alias' => 'scrap', 'name' => 'Scrap'],
        ['isInGame' => true, 'type' => 14, 'id' => 51, 'level' => 0, 'alias' => 'CustomJewel1', 'durability' => 255, 'name' => 'Custom Jewel1']
    ]
];

//Events Config
$blackmu['events'] = [
    'hof' => 'Hall of Fame'
];

$blackmu['eventTimers'] = [
    'br' => [
        'name' => 'Battle Royale',
        'start' => '01:00',
        'interval' => 2
    ],
    'bc' => [
        'name' => 'Blood Castle',
        'start' => '00:30',
        'interval' => 1
    ],
     'ds' => [
         'name' => 'Devil Square',
         'start' => '01:00',
         'interval' => 2
     ],
    // 'ga' => [
    //     'name' => 'Golden Archer',
    //     'start' => '01:00',
    //     'interval' => 2
    // ],
    // 'cc' => [
    //     'name' => 'Chaos Castle',
    //     'start' => '00:00',
    //     'interval' => 2
    // ],
    // 'sky' => [
    //     'name' => 'Sky Event',
    //     'start' => '01:30',
    //     'interval' => 2
    // ],
    'invasions' => [
        'name' => 'Golden Invasion',
        'start' => '00:30',
        'interval' => 1
    ],
    // 'survivor' => [
    //     'name' => 'Survivor Event',
    //     'start' => '19:30',
    //     'interval' => 24
    // ],
    //'pk' => [
    //    'name' => 'PK Event',
    //    'start' => '20:30',
    //    'interval' => 24
    //]
];

//Webshop Config
$blackmu['webshop'] = [
    'buyItems' => [
        'excOptionPrice' => 100,
        'fixedPriceForFullOptions' => false,
        'maxExcOptions' => 2,
        'minExcOptions' => 1,
        'maxLevel' => 11,
        'maxOption' => 4,
        'maxOption_category13' => 3,
        'maxOption_category14' => 3,
        'powerTaxRatio' => 0.5
    ],
    'changeClass' => [
        'price' => 2300,
        'availableClasses' => [1, 17, 33, 48, 64]
    ],
    'changeName' => [
        'price' => 2000,
        'minLength' => 3,
        'maxLength' => 10,
        'restrictedNames' => ['webzen']
    ],
    'buyResets' => [
        'enabled' => true,
        'price' => 500,
        'availableAmounts' => [1, 2, 5, 10, 20, 50]
    ],
    'resetStats' => [
        'price' => 300
    ],
    'buyJewels' => [
        'enabled' => true,
        'jewels' => [
            'bless' => 20,
            'CustomJewel1' => 30,
        ],
        'availableAmounts' => [10, 20, 50, 100]
    ],
    'buyZen' => [
        'enabled' => true,
        'conversionRate' => 100000, // 100,000 Zen per 1 credit (10,000,000 Zen = 100 credits)
        'availableAmounts' => [100, 500, 1000, 5000, 10000] // Credits amounts
    ],
    'buyDoubleStats' => [
        'price' => 700,
        'validity' => 7
    ]
];

//Upgrade Item Config
$blackmu['upgrateItem'] = array(
    'itemMinOptions' => 1,
    'itemMaxOptions' => 2,
    'requiredRena' => 50,
    'requiredCredits' => 50,
    'successRate' => 60,
    'loseItemOnFail' => false
);

//Market Config
$blackmu['market'] = array(
    'requiredCredits' => 10,
    'requiredResets' => 10,
    'maxPriceCredits' => 10000,
    'maxPriceItems' => 5000,
);

//Grand Reset Config
$blackmu['grandReset'] = array(
    'maxGrandResets' => 0,
    'requiredResets' => 85,
    'requiredLevel' => 400
);

//Add Stats Config
$blackmu['addStats'] = array(
    'maxPoints' => array(
        'SM' => array(
            'str' => 32767,
            'agi' => 32767,
            'vit' => 32767,
            'ene' => 32767
        ),
        'BK' => array(
            'str' => 32767,
            'agi' => 32767,
            'vit' => 32767,
            'ene' => 32767
        ),
        'ELF' => array(
            'str' => 32767,
            'agi' => 32767,
            'vit' => 32767,
            'ene' => 32767
        ),
        'MG' => array(
            'str' => 32767,
            'agi' => 32767,
            'vit' => 32767,
            'ene' => 32767
        ),
        'DL' => array(
            'str' => 32767,
            'agi' => 32767,
            'vit' => 32767,
            'ene' => 32767,
            'cmd' => 32767
        )
    )
);

//Reset Character Config
$blackmu['reset_system']['max_resets'] = 13; // Max Reset
$blackmu['reset_system']['required_level'] = 350; // Level Reset
$blackmu['reset_system']['required_zen'] = 10000000; // Zen required for res
$blackmu['reset_system']['required_zen_formula'] = 2; // 1 - normal resetzen ; 2 - resetzen * (resetnumber + 1)
$blackmu['reset_system']['clear_inventory'] = false; // Delete items from inventory
$blackmu['reset_system']['clear_skills'] = false; // Clear skills
$blackmu['reset_system']['reset_stats'] = true; // Resets stats or keep level up points
$blackmu['reset_system']['points_for_new_char'] = 0; // Bonus points for new character
$blackmu['reset_system']['bonus_points'] = array(
    // Points per reset
    'SM' => 420,
    'BK' => 360,
    'ELF' => 440,
    'MG' => 400,
    'DL' => 360,
);
$blackmu['reset_system']['max_bonus_points'] = array(
    'SM' => 0,
    'BK' => 0,
    'ELF' => 0,
    'MG' => 0,
    'DL' => 0,
);
$blackmu['reset_system']['points_per_level'] = array(
    'SM' => 5,
    'BK' => 5,
    'ELF' => 5,
    'MG' => 7,
    'DL' => 7,
);
$blackmu['reset_system']['defaultStats'] = array(
    'SM' => array(
        'str' => 18,
        'agi' => 18,
        'vit' => 15,
        'ene' => 30,
        'cmd' => 0
    ),
    'BK' => array(
        'str' => 28,
        'agi' => 20,
        'vit' => 25,
        'ene' => 10,
        'cmd' => 0
    ),
    'ELF' => array(
        'str' => 22,
        'agi' => 25,
        'vit' => 20,
        'ene' => 15,
        'cmd' => 0
    ),
    'MG' => array(
        'str' => 26,
        'agi' => 26,
        'vit' => 26,
        'ene' => 26,
        'cmd' => 0
    ),
    'DL' => array(
        'str' => 26,
        'agi' => 20,
        'vit' => 20,
        'ene' => 15,
        'cmd' => 25
    )
);

$blackmu['reset_system']['questPoints'] = [
    'SM' => [
        '1stQuest' => 10,
        '2ndQuest' => 10,
        'ringOfHonor' => 0
    ],
    'BK' => [
        '1stQuest' => 10,
        '2ndQuest' => 10,
        'ringOfHonor' => 0
    ],
    'ELF' => [
        '1stQuest' => 10,
        '2ndQuest' => 10,
        'ringOfHonor' => 0
    ]
];

//PK Reset Config
$blackmu['pk_reset_cost'] = '100000000';

//Reset Stats Config
$blackmu['reset_stats_min_res'] = '13';

//Admin Ctlcode
$blackmu['admin_ctlcode'] = '8';

//Vote System
$blackmu['vote_system']['banners'] = [
    'xtremetop100' => [
        'interval' => 12,
        'credits' => 80,
        'banner' => null,
        'url' => 'http://www.xtremetop100.com/in.php?site=1132298211'
    ]
];

$blackmu['menu'] = [
    'community' => [
        // [
        //     'url' => 'https://forum.devilmu.org/',
        //     'text' => displayConstant('text_forum')
        // ],
        // [
        //     'url' => 'https://forum.devilmu.org/viewforum.php?f=119',
        //     'text' => 'Weekly Competition'
        // ],
        // [
        //     'url' => 'https://forum.devilmu.org/viewtopic.php?f=107&t=5314',
        //     'text' => 'Castle Siege'
        // ],
        // [
        //     'url' => 'https://forum.devilmu.org/viewforum.php?f=105',
        //     'text' => 'Upcoming Events'
        // ],
        // [
        //     'url' => 'https://forum.devilmu.org/viewforum.php?f=118',
        //     'text' => 'Hall Of Fame Chronology'
        // ]
    ]
];

$blackmu['items'] = [
    'ancient' => false
];

// Get Ancient Item config
$blackmu['getAncientItem'] = [
    'price' => ['alias' => 'devilsKey11', 'count' => 1]
];

// Get Unique Item config
$blackmu['getUniqueItem'] = [
    'enabled' => true,
    'price' => ['alias' => 'devilsKey12', 'count' => 3],
    'excOptionRates' => [100, 40]
];

// Get Prestige Item config
$blackmu['getPrestigeItem'] = [
    'enabled' => true,
    'price' => ['alias' => 'devilsKey13', 'count' => 3],
    'excOptionRates' => [100, 15]
];

// Get Unique Item config
$blackmu['getGodlikeItem'] = [
    'enabled' => true,
    'price' => ['alias' => 'devilsKey13', 'count' => 5],
    'successRate' => 80,
    'excOptionRates' => [70, 40]
];

// Scrap Option config
$blackmu['scrapOption'] = [
    'enabled' => true,
    'itemMinOptions' => 2,
    'reward' => ['alias' => 'scrap', 'count' => 1],
    'exchangePrice' => ['alias' => 'scrap', 'count' => 10],
    'exchangeReward' => ['alias' => 'boxOfKundun4', 'count' => 1]
];

// Get Unique Item config
$blackmu['addLuck'] = [
    'price' => ['alias' => 'boxOfLuck', 'count' => 50],
    'itemMinOptions' => 1
];
