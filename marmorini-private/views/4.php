<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=h($p['seo'])?></title>
<meta name="description" content="<?=h($p['description'])?>">
<link rel="canonical" href="https://www.fratellimarmorini.it/contatti/richiedi-un-preventivo/">
<meta name="robots" content="<?=$robots?>">
<link rel="icon" href="../../favicon.ico" sizes="16x16 32x32 48x48">
<link rel="icon" href="../../favicon-96.png" type="image/png" sizes="96x96">
<link rel="icon" href="../../favicon.svg" type="image/svg+xml" sizes="any">
<link rel="apple-touch-icon" href="../../apple-touch-icon.png" sizes="180x180">
<link rel="mask-icon" href="../../icons/pinned.svg" color="#073ff1">
<link rel="manifest" href="../../site.webmanifest">
<meta name="theme-color" content="#073ff1">
<meta name="application-name" content="Marmorini">
<meta name="apple-mobile-web-app-title" content="Marmorini">
<link rel="preload" href="../../assets/700Bold.woff" as="font" type="font/woff" crossorigin>
<meta property="og:locale" content="it_IT">
<meta property="og:site_name" content="Fratelli Marmorini">
<meta property="og:type" content="website">
<meta property="og:title" content="<?=h($p['seo'])?>">
<meta property="og:description" content="<?=h($p['description'])?>">
<meta property="og:url" content="https://www.fratellimarmorini.it/contatti/richiedi-un-preventivo/">
<meta property="og:image" content="https://www.fratellimarmorini.it/social/home.jpg">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Fratelli Marmorini · Impianti civili e industriali ad Arezzo e provincia">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?=h($p['seo'])?>">
<meta name="twitter:description" content="<?=h($p['description'])?>">
<meta name="twitter:image" content="https://www.fratellimarmorini.it/social/home.jpg">
<meta name="twitter:image:alt" content="Fratelli Marmorini · Impianti civili e industriali ad Arezzo e provincia">
<script type="application/ld+json"><?=schemaPage()?></script>
<link rel="stylesheet" href="../../stile.css"></head>
<body id="home" class="page-preventivo"><a class="skip" href="#contenuto">Vai al contenuto</a>
<header><div class="wrap bar"><a class="logo" href="../../"><img src="../../assets/nero.png" alt="F.lli Marmorini" width="344" height="120"></a>
<nav id="menu" aria-label="Menu principale"><a href="../../">Home</a><a href="../../azienda-fratelli-marmorini/">Azienda</a><div class="nav-group"><a href="../../servizi/">Servizi</a><button type="button" class="expand" aria-controls="voci" aria-expanded="false" aria-label="Elenco servizi"><svg viewBox="0 0 16 16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="m3 6 5 5 5-5"/></svg></button><div id="voci" hidden><a href="../../servizi/elettrici-civili-ed-industriali/">Impianti elettrici</a><a href="../../servizi/riscaldamento/">Riscaldamento</a><a href="../../servizi/impianti-di-condizionamento/">Climatizzazione</a><a href="../../servizi/sanitari/">Idraulica e sanitari</a><a href="../../servizi/impianti-metano/">Impianti a metano</a><a href="../../servizi/impianti-fotovoltaici/">Fotovoltaico</a><a href="../../servizi/impianti-solare-termico/">Solare termico</a><a href="../../servizi/impianti-di-irrigazione/">Irrigazione</a><a href="../../servizi/riparazioni/">Riparazioni</a></div></div><a href="../../contatti/">Contatti</a></nav>
<a class="pill top" href="../../contatti/richiedi-un-preventivo/">Preventivo</a><button id="toggle" aria-expanded="false" aria-label="Apri menu" aria-controls="menu"><svg aria-hidden="true" viewBox="0 0 48 48" stroke="currentColor" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 15h38M5 31h38"/></svg><svg aria-hidden="true" viewBox="0 0 48 48" stroke="currentColor" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10l28 28M10 38l28-28"/></svg></button>
</div></header>
<main id="contenuto"><section class="inner-hero"><div class="wrap opening">
 <div class="intro-text"><div class="trail"><a href="../../">Home</a> <span>/</span> <a href="../../contatti/">Contatti</a> <span>/</span> Preventivo</div><h1><?php if($p['title']==='Preventivo gratuito.'):?>Preventivo <em>gratuito.</em><?php else:?><?=nl2br(h($p['title']))?><?php endif;?></h1><p><?php if($txt[0]==='Descrivi il lavoro e indica in quale comune della provincia di Arezzo serve l’intervento. Se necessario, concorderemo un sopralluogo.'):?>Descrivi il lavoro e indica in quale comune della provincia di Arezzo serve l’intervento. Se necessario, concorderemo un sopralluogo.<?php else:?><?=nl2br(h($txt[0]))?><?php endif;?></p></div>
 <div class="scene"><?php if($p["photo"]>=0):?><div class="porthole"><?=picture($id,"photo","topic-photo")?></div><?php else:?><div class="drawing"><svg viewBox="0 0 430 245" aria-hidden="true"><path class="" pathLength="1" d="M122 229V29q0-12 12-12h124l45 44v156q0 12-12 12H122ZM257 17v45h46M147 73h69m-69 27h106m-106 27h86m-86 27h52M147 198h44"/><path class="accent" pathLength="1" d="M212 198l10-31 114-114q7-7 14 0l8 8q6 7 0 14L244 189ZM222 167l22 22m77-120 21 21M249 198h25"/></svg></div><?php endif;?></div></div></section><div class="wrap split touch"><?php require __DIR__."/form.php"; ?><aside class="where"><p class="kicker"><?php if($txt[1]==='Fratelli Marmorini'):?>Fratelli Marmorini<?php else:?><?=nl2br(h($txt[1]))?><?php endif;?></p><h2><?php if($txt[2]==='Preferisci chiamare?'):?>Preferisci chiamare?<?php else:?><?=nl2br(h($txt[2]))?><?php endif;?></h2><address class="recapiti"><a class="phone" href="tel:<?=h($tel)?>"><svg aria-hidden="true" viewBox="0 0 48 48" stroke="currentColor" fill="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 5q2-2 6-1l6 10q1 2-1 4l-4 4q4 8 12 12l4-4q2-2 4-1l10 6q1 4-1 6-4 6-13 3C17 40 8 31 4 18Q1 9 7 5Z"/></svg><?=h($s['tel'])?></a><a href="mailto:<?=h($s['email'])?>"><svg aria-hidden="true" viewBox="0 0 48 48" stroke="currentColor" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 13q0-4 4-4h32q4 0 4 4v22q0 4-4 4H8q-4 0-4-4ZM5 12l19 15 19-15"/></svg><?=h($s['email'])?></a><a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?=rawurlencode($s['addr'])?>"><svg aria-hidden="true" viewBox="0 0 48 48" stroke="currentColor" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M41 19c0 12-17 26-17 26S7 31 7 19a17 17 0 1 1 34 0ZM30 19a6 6 0 1 1-12 0 6 6 0 1 1 12 0"/></svg><span><?=h($s['addr'])?></span></a></address><a class="link" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?=rawurlencode($s['addr'])?>">Apri in Google Maps</a></aside></div></main>
<footer><div class="wrap"><div class="legal"><a class="logo" href="../../"><img src="../../assets/bianco.png" alt="F.lli Marmorini" width="344" height="120"></a><p>F.lli Marmorini di Federico &amp; Stefano s.n.c.<br>Partita IVA 00316300516</p>
<a href="../../contatti/">Contatti</a><a href="../../contatti/privacy-policy/">Privacy</a><a href="../../contatti/privacy-policy/#cookie">Cookie</a><a href="#home">Torna in alto</a></div>
<div class="credits">© <?=h($s['name'])?> <a href="https://www.colorservice.it" target="_blank" rel="noopener">Realizzato da COLORSERVICE.IT</a></div></div></footer>
<?=cookieNotice()?><script src="../../homepage.js"></script></body></html>