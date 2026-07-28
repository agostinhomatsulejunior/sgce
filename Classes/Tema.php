<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
class Tema
{
    private static $cores = array(
        // tons neutros do documento
        'texto'      => '#212121',
        'suave'      => '#6e6e6e',
        'linha'      => '#3c3c3c',
        'linha_leve' => '#c8c8c8',
        'fundo'      => '#eeeeee',
        'zebra'      => '#f8f8f8',
        'barra'      => '#5f5f5f',

        // estados do pedido 
        'submetido'  => '#8a6608',
        'emitido'    => '#0f6043',
        'rejeitado'  => '#9f403d',
    );

    public static function hex($nome)
    {
        return isset(self::$cores[$nome]) ? self::$cores[$nome] : '#000000';
    }

    // converte uma cor para RGB [r, g, b], formato que o FPDF usa
    public static function rgb($nome)
    {
        $hex = ltrim(self::hex($nome), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return array(
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        );
    }
}
