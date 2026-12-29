<?php
require dirname(__DIR__).'/marmorini-private/base.php';
$f=$_GET['f']??'';
if(!is_string($f)||!preg_match('/^up-[a-f0-9]{32}\.webp$/D',$f)||!is_file(imagePath($f)))fail('Immagine non trovata',404);
header('Content-Type: image/webp');header('Cache-Control: public, max-age=2592000, immutable');readfile(imagePath($f));
