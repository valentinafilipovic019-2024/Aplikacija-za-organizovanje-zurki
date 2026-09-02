<?php
require_once __DIR__ . '/../klase/Autentikacija.php';

// Stranice po pravilu same prave $auth pre obrade formi;
// ovo je rezervna provera za one koje to ne rade.
$auth = isset($auth) ? $auth : new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}

$sesija    = isset($sesija) ? $sesija : $auth->sesija();
$csrf      = $sesija->token();
$ulogovani = $auth->aktivanKorisnik();

$naslov   = isset($naslov) ? $naslov : 'Planer žurki';
$stranica = isset($stranica) ? $stranica : '';

/**
 * Skraćeno HTML eskejpovanje.
 */
function esc($tekst): string
{
    return htmlspecialchars((string) $tekst, ENT_QUOTES, 'UTF-8');
}

/**
 * CSS klasa za stavku bočnog menija (označava aktivnu stranicu).
 */
function meni(string $strana, string $stranica): string
{
    return $strana === $stranica ? 'nav-link aktivna' : 'nav-link';
}

/**
 * Formatira datum iz baze u d.m.Y. format.
 */
function datumLepo($vrednost): string
{
    return $vrednost ? date('d.m.Y.', strtotime($vrednost)) : '-';
}

/**
 * Formatira vreme iz baze u HH:MM format.
 */
function vremeLepo($vrednost): string
{
    return $vrednost ? substr($vrednost, 0, 5) : '-';
}

/**
 * Formatira novčani iznos u dinarima.
 */
function dinari($iznos): string
{
    return number_format((float) $iznos, 0, ',', '.') . ' din';
}

/**
 * Čitljiv naziv uloge korisnika.
 */
function ulogaNaziv(string $uloga): string
{
    return $uloga === 'vlasnik' ? 'Vlasnik prostora' : 'Organizator';
}

/**
 * Bedž za status rezervacije.
 */
function bedzRezervacije(string $status): string
{
    $mapa = [
        'na_cekanju' => ['Na čekanju', 'bedz-cekanje'],
        'potvrdjena' => ['Potvrđena', 'bedz-ok'],
        'otkazana'   => ['Otkazana', 'bedz-otkaz'],
    ];
    $bedz = isset($mapa[$status]) ? $mapa[$status] : [$status, 'bedz-neutral'];
    return '<span class="badge rounded-pill ' . $bedz[1] . '">' . esc($bedz[0]) . '</span>';
}

/**
 * Bedž za status gosta.
 */
function bedzGosta(string $status): string
{
    $mapa = [
        'pozvan'    => ['Pozvan', 'bedz-neutral'],
        'dolazi'    => ['Dolazi', 'bedz-ok'],
        'ne_dolazi' => ['Ne dolazi', 'bedz-otkaz'],
    ];
    $bedz = isset($mapa[$status]) ? $mapa[$status] : [$status, 'bedz-neutral'];
    return '<span class="badge rounded-pill ' . $bedz[1] . '">' . esc($bedz[0]) . '</span>';
}
?>
<!doctype html>
<html lang="sr" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo esc($naslov); ?> &mdash; Planer žurki</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/stil.css" rel="stylesheet">
</head>
<body>
<div class="d-flex raspored">
  <aside class="bocna-traka">
    <a class="brend d-block mb-4" href="index.php">&#129707; Planer žurki</a>
    <ul class="nav flex-column">
      <li class="nav-item"><a class="<?php echo meni('pocetna', $stranica); ?>" href="index.php">&#127968; Početna</a></li>
      <li class="nav-item"><a class="<?php echo meni('rezervacije', $stranica); ?>" href="rezervacije.php">&#128197; Rezervacije</a></li>
      <li class="nav-item"><a class="<?php echo meni('prostori', $stranica); ?>" href="prostori.php">&#127963;&#65039; Prostori</a></li>
      <li class="nav-item"><a class="<?php echo meni('teme', $stranica); ?>" href="teme.php">&#127917; Teme</a></li>
      <li class="nav-item"><a class="<?php echo meni('gosti', $stranica); ?>" href="gosti.php">&#129333; Gosti</a></li>
      <li class="nav-item"><a class="<?php echo meni('usluge', $stranica); ?>" href="usluge.php">&#128176; Cenovnik usluga</a></li>
    </ul>
  </aside>
  <div class="flex-grow-1 d-flex flex-column min-vh-100">
    <header class="gornja-traka">
      <span class="naslov-strane"><?php echo esc($naslov); ?></span>
      <span class="d-flex align-items-center gap-3">
        <span class="korisnik-info">&#128100; <?php echo esc($ulogovani->korisnicko_ime); ?>
          <small>&middot; <?php echo esc(ulogaNaziv($ulogovani->uloga)); ?></small></span>
        <a href="odjava.php" class="btn btn-sm btn-outline-light rounded-pill">Odjava</a>
      </span>
    </header>
    <main class="p-4 flex-grow-1">
