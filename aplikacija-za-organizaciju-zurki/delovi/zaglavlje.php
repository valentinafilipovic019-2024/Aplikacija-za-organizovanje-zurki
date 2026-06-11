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
 * CSS klasa za čip u navigaciji (označava aktivnu stranicu).
 */
function meni(string $strana, string $stranica): string
{
    return $strana === $stranica ? 'cip aktivna' : 'cip';
}

/**
 * Formatira datum iz baze u d.m.Y. format.
 */
function datumLepo($vrednost): string
{
    return $vrednost ? date('d.m.Y.', strtotime($vrednost)) : '-';
}

/**
 * Dan u mesecu (za datum-blok na karticama događaja).
 */
function datumDan($vrednost): string
{
    return $vrednost ? date('j', strtotime($vrednost)) : '-';
}

/**
 * Skraćeni srpski naziv meseca (za datum-blok na karticama događaja).
 */
function datumMesec($vrednost): string
{
    $meseci = [1 => 'jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec'];
    return $vrednost ? $meseci[(int) date('n', strtotime($vrednost))] : '';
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
 * Inicijali za avatar gosta.
 */
function inicijali($imePrezime): string
{
    $delovi    = preg_split('/\s+/', trim((string) $imePrezime));
    $inicijali = mb_substr($delovi[0], 0, 1);
    if (count($delovi) > 1) {
        $inicijali .= mb_substr($delovi[count($delovi) - 1], 0, 1);
    }
    return mb_strtoupper($inicijali);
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
<div class="okvir">
  <header class="vrh">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <a class="brend" href="index.php">&#129705; Planer žurki</a>
      <span class="d-flex align-items-center flex-wrap gap-2">
        <span class="korisnik-cip">&#128100; <?php echo esc($ulogovani->korisnicko_ime); ?>
          <small>&middot; <?php echo esc(ulogaNaziv($ulogovani->uloga)); ?></small></span>
        <a href="odjava.php" class="btn btn-sm btn-light rounded-pill fw-semibold">Odjava</a>
      </span>
    </div>
    <nav class="d-flex flex-wrap gap-2">
      <a class="<?php echo meni('pocetna', $stranica); ?>" href="index.php">Početna</a>
      <a class="<?php echo meni('rezervacije', $stranica); ?>" href="rezervacije.php">Rezervacije</a>
      <a class="<?php echo meni('prostori', $stranica); ?>" href="prostori.php">Prostori</a>
      <a class="<?php echo meni('teme', $stranica); ?>" href="teme.php">Teme</a>
      <a class="<?php echo meni('gosti', $stranica); ?>" href="gosti.php">Gosti</a>
      <a class="<?php echo meni('usluge', $stranica); ?>" href="usluge.php">Cenovnik</a>
    </nav>
  </header>
  <main>
