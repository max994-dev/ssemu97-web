<?

function secure($var)
{
    return str_replace(";", "", str_replace("'", "", stripslashes($var)));
}

?>