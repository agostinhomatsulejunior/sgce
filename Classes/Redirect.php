<?php

class Redirect
{
    // redirecciona para um location/url directo, ou trata um codigo de erro.
    // usado para urls externas ou para o erro 404.
    public static function to($location = null)
    {
        if ($location) {
            if (is_numeric($location)) {
                switch ($location) {
                    case 404:
                        header('HTTP/1.0 404 Not Found');
                        // caminho ancorado a raiz do projecto (Classes/ esta um nivel abaixo),
                        // para funcionar a partir de qualquer pagina, incluindo as de Views/.
                        include dirname(__DIR__) . '/Views/erros/404.php';
                        exit();
                }
            }
            header('Location: ' . $location);
            exit();
        }
    }
}
