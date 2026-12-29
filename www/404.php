<?php http_response_code(404); $b=rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/'; ?>
<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pagina non trovata | F.lli Marmorini</title><meta name="robots" content="noindex">
<link rel="icon" href="<?=$b?>favicon.ico" sizes="16x16 32x32 48x48">
<link rel="icon" href="<?=$b?>favicon-96.png" type="image/png" sizes="96x96">
<link rel="icon" href="<?=$b?>favicon.svg" type="image/svg+xml" sizes="any">
<link rel="apple-touch-icon" href="<?=$b?>apple-touch-icon.png" sizes="180x180">
<link rel="mask-icon" href="<?=$b?>icons/pinned.svg" color="#073ff1">
<link rel="manifest" href="<?=$b?>site.webmanifest">
<meta name="theme-color" content="#073ff1">
<meta name="application-name" content="Marmorini">
<meta name="apple-mobile-web-app-title" content="Marmorini"><link rel="stylesheet" href="<?=$b?>stile.css"></head>
<body><main class="wrap" style="padding-block:12vh"><a href="<?=$b?>"><img src="<?=$b?>assets/nero.png" alt="F.lli Marmorini" width="210" height="73"></a>
<p class="kicker" style="margin-top:4rem">Errore 404</p><h1 style="font-size:clamp(2rem,7vw,5rem)">Pagina non trovata.</h1>
<p>Il link potrebbe essere cambiato. Puoi tornare alla home o cercare un servizio.</p>
<div class="actions" style="margin-top:2rem"><a class="pill" href="<?=$b?>">Torna alla home</a><a class="link" href="<?=$b?>servizi/">Vedi i servizi</a></div></main></body></html>