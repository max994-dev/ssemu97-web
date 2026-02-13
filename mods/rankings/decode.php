<?php
require(__DIR__ . "/../../config.php");
include(BASE_PATH . "/app/core/functions.php");
function decodeGuildMark($code)
{
    $size = 40;
    $pixelSize = $size / 8;

    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $offset = ($y * 8) + $x;
            $Cuadrilla8x8[$y][$x] = substr($code, $offset, 1);
        }
    }

    $SuperCuadrilla = array();

    for ($y = 1; $y <= 8; $y++) {
        for ($x = 1; $x <= 8; $x++) {
            $bit = $Cuadrilla8x8[$y - 1][$x - 1];
            for ($repiteY = 0; $repiteY < $pixelSize; $repiteY++) {
                for ($repite = 0; $repite < $pixelSize; $repite++) {
                    $translatedY = ((($y - 1) * $pixelSize) + $repiteY);
                    $translatedX = ((($x - 1) * $pixelSize) + $repite);
                    $SuperCuadrilla[$translatedY][$translatedX] = $bit;
                }
            }
        }
    }

    $img = imagecreatetruecolor($size, $size);
    imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 100));

    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $bit = $SuperCuadrilla[$y][$x];

            switch (strtolower($bit)) {
                case '0':
                    $color = '#fffff1';
                    break;
                case '1':
                    $color = '#000000';
                    break;
                case '2':
                    $color = '#8c8a8d';
                    break;
                case '3':
                    $color = '#ffffff';
                    break;
                case '4':
                    $color = '#fe0000';
                    break;
                case '5':
                    $color = '#ff8a00';
                    break;
                case '6':
                    $color = '#ffff00';
                    break;
                case '7':
                    $color = '#8cff01';
                    break;
                case '8':
                    $color = '#00ff00';
                    break;
                case '9':
                    $color = '#01ff8d';
                    break;
                case 'a':
                    $color = '#00ffff';
                    break;
                case 'b':
                    $color = '#008aff';
                    break;
                case 'c':
                    $color = '#0000fe';
                    break;
                case 'd':
                    $color = '#8c00ff';
                    break;
                case 'e':
                    $color = '#ff00fe';
                    break;
                case 'f':
                    $color = '#ff008c';
                    break;
            }

            $color = substr($color, 1);

            $r = substr($color, 0, 2);
            $g = substr($color, 2, 2);
            $b = substr($color, 4, 2);

            imagesetpixel($img, $x, $y,
                imagecolorallocatealpha($img, hexdec($r), hexdec($g), hexdec($b), $bit == '0' ? 127 : 0));
        }
    }

    imagerectangle($img, 0, 0, $size - 1, $size - 1, imagecolorallocatealpha($img, 0, 0, 0, 0));

    imagealphablending($img, false);
    imagesavealpha($img, true);

    header("Content-type: image/png");
    imagepng($img);
}

decodeGuildMark($_GET['decode']);

?>
