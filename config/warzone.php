<?php

//Credit Promotion Settings
$blackmu['promotion'] = array(
    'enabled' => false,
    'multiplier' => 1.2 // 20% bonus
);

$blackmu['payments'] = [
    'epay' => [
        'prefixes' => 'W',
        'pricing' => [
            5 => ['credits' => 3500, 'fee' => 0.11],
            10 => ['credits' => 8000, 'fee' => 0.17],
            20 => ['credits' => 18000, 'fee' => 0.33],
            50 => ['credits' => 50000, 'fee' => 0.61],
            100 => ['credits' => 110000, 'fee' => 1.10],
        ],
        'credentials' => [
            'mailbox' => '{mail.devilmu.org:993/ssl}INBOX',
            'username' => 'admin@devilmu.org',
            'password' => 'Q&23dv#iDm!Q'
        ]
    ],
    'paypal' => [
        'email' => 'devilmu@abv.bg',
        'ipnUrl' => 'http://ipn-wz.devilmu.org/app/integrations/payments/callbacks/paypal.php',
        'description' => 'Buy Credits for DevilMU Warzone',
        'currency' => 'EUR',
        'pricing' => [
            2 => 2880,      // 2 EUR + 20% = 2x1200 + 20% = 2400 + 480 = 2880
            5 => 7500,      // 5 EUR + 25% = 5x1200 + 25% = 6000 + 1500 = 7500
            10 => 15600,    // 10 EUR + 30% = 10x1200 + 30% = 12000 + 3600 = 15600
            20 => 32400,    // 20 EUR + 35% = 20x1200 + 35% = 24000 + 8400 = 32400
            30 => 50400,    // 30 EUR + 40% = 30x1200 + 40% = 36000 + 14400 = 50400
            50 => 87000,    // 50 EUR + 45% = 50x1200 + 45% = 60000 + 27000 = 87000
            70 => 126000,   // 70 EUR + 50% = 70x1200 + 50% = 84000 + 42000 = 126000
            100 => 186000   // 100 EUR + 55% = 100x1200 + 55% = 120000 + 66000 = 186000
        ]
    ],
    'fortumo' => [
        'serviceId' => 'dcf8aa107fa102383aab7c5b9f2751c5',
        'secret' => 'abdf09aea525e24f6f3d81656e4424b8',
        'testMode' => false
    ]
];

//Database Settings
$blackmu['dbhost'] = '127.0.0.1';
$blackmu['database'] = 'MWarzone';
$blackmu['dbuser'] = 'sa';
$blackmu['dbpassword'] = 'ruse861322/*-';

$blackmu['site'] = [
    'title' => 'Mu Online - DeviL Mu Warzone',
    'description' => 'Mu Online 97d server'
];

$blackmu['characters'] = [
    'availableColumns' => ['AccountID', 'Name', 'cLevel', 'LevelUpPoint', 'Class', 'Experience', 'Strength', 'Dexterity', 'Vitality', 'Energy', 'Inventory', 'MagicList', 'Money', 'Life', 'MaxLife', 'Mana', 'MaxMana', 'MapNumber', 'MapPosX', 'MapPosY', 'MapDir', 'PkCount', 'PkLevel', 'PkTime', 'MDate', 'LDate', 'CtlCode', 'DbVersion', 'Quest', 'Resets', 'stones', 'adminlevel', 'color', 'customcolor', 'rank', 'admincode', 'priority', 'customTitle', 'hidden', 'serialResets', 'firstResetTime', 'IsMarried', 'MarryName', 'QuestInCurse', 'QuestNumber', 'QuestMonsters', 'dateOf150Reset', 'GrandResets']
];

//Server Statistics
$blackmu['name'] = 'DevilMU';
$blackmu['experience'] = '1000x';
$blackmu['drops'] = '60%';
$blackmu['gsport'] = '55901';
$blackmu['ip'] = '127.0.0.1';
$blackmu['version'] = '97d';
$blackmu['fakeonline'] = '1'; //Default 2 = real users online * 2

//MD5
$blackmu['md5'] = '0';

//Ranking Config
$blackmu['ranking'] = array(
    'hideCharacterStats' => true
);

//Registration Config
$blackmu['register'] = array(
    'maxAccountsPerProfile' => 5,
    'insertChargeInfo' => true
);

//WebBank Config
$blackmu['webBank'] = [
    'items' => [
        ['type' => 14, 'id' => 15, 'level' => 0, 'alias' => 'zen', 'dbColumn' => 'Money', 'limit' => 2000000000],
        ['type' => 14, 'id' => 21, 'level' => 0, 'alias' => 'rena'],
        ['type' => 14, 'id' => 21, 'level' => 1, 'alias' => 'stone'],
        ['type' => 12, 'id' => 15, 'level' => 0, 'alias' => 'chaos'],
        ['type' => 14, 'id' => 13, 'level' => 0, 'alias' => 'bless'],
        ['type' => 14, 'id' => 14, 'level' => 0, 'alias' => 'soul'],
        ['type' => 14, 'id' => 16, 'level' => 0, 'alias' => 'life'],
        ['type' => 14, 'id' => 22, 'level' => 0, 'alias' => 'creation'],
        ['type' => 14, 'id' => 11, 'level' => 0, 'alias' => 'boxOfLuck'],
        ['type' => 14, 'id' => 11, 'level' => 8, 'alias' => 'boxOfKundun1'],
        ['type' => 14, 'id' => 11, 'level' => 9, 'alias' => 'boxOfKundun2'],
        ['type' => 14, 'id' => 11, 'level' => 10, 'alias' => 'boxOfKundun3'],
        ['type' => 14, 'id' => 11, 'level' => 11, 'alias' => 'boxOfKundun4'],
        ['type' => 14, 'id' => 11, 'level' => 12, 'alias' => 'boxOfKundun5'],
        ['type' => 13, 'id' => 2, 'level' => 0, 'alias' => 'hornOfUniria'],
        ['type' => 13, 'id' => 3, 'level' => 0, 'alias' => 'dinorant'],
    ]
];

//Events Config
$blackmu['events'] = [
    'hof' => 'Hall of Fame'
];

//Webshop Config
$blackmu['webshop'] = [
    'buyItems' => [
        'excOptionPrice' => 100,
        'fixedPriceForFullOptions' => false,
        'maxExcOptions' => 1,
        'minExcOptions' => 1,
        'maxLevel' => 11,
        'maxOption' => 4,
        'powerTaxRatio' => 0.5
    ],
    'changeClass' => [
        'price' => 3000,
        'availableClasses' => [1, 17, 33, 48]
    ],
    'changeName' => [
        'price' => 2500,
        'minLength' => 3,
        'maxLength' => 10,
        'restrictedNames' => ['webzen']
    ],
    'buyResets' => [
        'enabled' => false,
        'price' => 700,
        'availableAmounts' => [1, 2, 5, 10, 20, 50]
    ],
    'resetStats' => [
        'price' => 500
    ],
    'buyJewels' => [
        'enabled' => true,
        'jewels' => [
            'chaos' => 20,
            'bless' => 40,
            'soul' => 40,
            'life' => 60
        ],
        'availableAmounts' => [10, 20, 50, 100]
    ]
];

//Upgrade Item Config
$blackmu['upgrateItem'] = array(
    'itemMinOptions' => 1,
    'itemMaxOptions' => 2,
    'requiredRena' => 70,
    'requiredCredits' => 200,
    'successRate' => 50,
    'loseItemOnFail' => true
);

//Market Config
$blackmu['market'] = array(
    'requiredCredits' => 10,
    'requiredResets' => 10,
    'maxPriceCredits' => 10000,
    'maxPriceItems' => 5000,
    'maxPricePerItem' => [
        'zen' => 10000000000
    ]
);

//Grand Reset Config
$blackmu['grandReset'] = array(
    'maxGrandResets' => 5,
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
$blackmu['reset_system']['max_resets'] = 24; // Max Reset
$blackmu['reset_system']['required_level'] = 350; // Level Reset
$blackmu['reset_system']['required_zen'] = 20000000; // Zen required for res
$blackmu['reset_system']['required_zen_formula'] = 2; // 1 - normal resetzen ; 2 - resetzen * (resetnumber + 1)
$blackmu['reset_system']['clear_inventory'] = false; // Delete items from inventory
$blackmu['reset_system']['clear_skills'] = false; // Clear skills
$blackmu['reset_system']['reset_stats'] = true; // Resets stats or keep level up points
$blackmu['reset_system']['points_for_new_char'] = 300; // Bonus points for new character
$blackmu['reset_system']['bonus_points'] = array( // Points per reset
    'SM' => 620,
    'BK' => 420,
    'ELF' => 520,
    'MG' => 600,
    'DL' => 0,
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

//PK Reset Config
$blackmu['pk_reset_cost'] = '100000000';

//Reset Stats Config
$blackmu['reset_stats_min_res'] = '50';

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
        [
            'url' => 'https://forum.warzone.devilmu.org/',
            'text' => displayConstant('text_forum')
        ],
        [
            'url' => 'https://forum.warzone.devilmu.org/viewforum.php?f=12',
            'text' => 'Information'
        ],
        [
            'url' => 'https://forum.warzone.devilmu.org/viewforum.php?f=10',
            'text' => 'Weekly Competition'
        ],
        [
            'url' => 'https://forum.warzone.devilmu.org/viewforum.php?f=5',
            'text' => 'Rules'
        ],
        [
            'url' => 'https://forum.warzone.devilmu.org/viewforum.php?f=6',
            'text' => 'Hall Of Fame Chronology'
        ]
    ]
];

$blackmu['items'] = [
    'ancient' => false
];
