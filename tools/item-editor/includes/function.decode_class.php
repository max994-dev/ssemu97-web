<?php

function decode_class($value)
{
    $class = array(
        0 => "Dark Wizard",
        1 => "Soul Master",
        2 => "Grand Master",
        3 => "Grand Master",
        16 => "Dark Knight",
        17 => "Blade Knight",
        18 => "Blade Master",
        19 => "Blade Master",
        32 => "Fairy Elf",
        33 => "Muse Elf",
        34 => "High Elf",
        35 => "High Elf",
        48 => "Magic Gladiator",
        50 => "Duel Master",
        64 => "Dark Lord",
        66 => "Lord Emperor",
        80 => "Summoner",
        81 => "Bloody Summoner",
        82 => "Dimension Master",
        83 => "Dimension Master"
    );
    return isset($class[$value]) ? $class[$value] : "Unknown";
}

?>