<?php
// Scritto per girare anche su PHP vecchi, così l'errore si capisce.
if(PHP_VERSION_ID<80300){header('Content-Type: text/plain; charset=utf-8');exit('Serve PHP 8.3 o successivo. Questa cartella usa PHP '.PHP_VERSION.'. Cambia versione in cPanel, MultiPHP Manager.');}
require dirname(__DIR__).'/marmorini-private/install.php';
