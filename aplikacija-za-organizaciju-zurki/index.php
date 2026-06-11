<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/RezervacijaRepozitorijum.php';
require_once __DIR__ . '/klase/ProstorRepozitorijum.php';
require_once __DIR__ . '/klase/TemaRepozitorijum.php';
require_once __DIR__ . '/klase/GostRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}

$rezervacijaRepo = new RezervacijaRepozitorijum();
$prostorRepo     = new ProstorRepozitorijum();
$gostRepo        = new GostRepozitorijum();

$brojRezervacija = $rezervacijaRepo->ukupno();
$brojProstora    = $prostorRepo->ukupno();
$brojTema        = (new TemaRepozitorijum())->ukupno();
$brojGostiju     = $gostRepo->ukupno();
$potvrdjene      = $rezervacijaRepo->brojPotvrdjenih();
$gostiDolaze     = $gostRepo->brojDolazi();
$prosecnaCena    = $prostorRepo->prosecnaCenaSata();
$predstojece     = $rezervacijaRepo->predstojece();

$naslov   = 'Početna';
$stranica = 'pocetna';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<section class="mb-4">
  <h1 class="display-6 fw-bold mb-1">Zdravo, <?php echo esc($ulogovani->korisnicko_ime); ?>! &#127881;</h1>
  <p class="text-secondary mb-0">Sve tvoje žurke, prostori i gosti na jednom mestu.</p>
</section>

<div class="statistika mb-3">
  <a href="rezervacije.php" class="stat">
    <div class="broj"><?php echo $brojRezervacija; ?></div>
    <div class="opis">Rezervacija</div>
  </a>
  <a href="prostori.php" class="stat">
    <div class="broj"><?php echo $brojProstora; ?></div>
    <div class="opis">Prostora</div>
  </a>
  <a href="teme.php" class="stat">
    <div class="broj"><?php echo $brojTema; ?></div>
    <div class="opis">Tema</div>
  </a>
  <a href="gosti.php" class="stat">
    <div class="broj"><?php echo $brojGostiju; ?></div>
    <div class="opis">Gostiju</div>
  </a>
</div>

<p class="d-flex flex-wrap gap-2 mb-5">
  <span class="istaknuto">&#9989; <strong><?php echo $potvrdjene; ?></strong> potvrđenih rezervacija</span>
  <span class="istaknuto">&#128587; <strong><?php echo $gostiDolaze; ?></strong> gostiju je potvrdilo dolazak</span>
  <span class="istaknuto">&#128181; prosečna cena prostora <strong><?php echo dinari($prosecnaCena); ?></strong> po satu</span>
</p>

<h2 class="h4 fw-bold mb-3">Predstojeće žurke</h2>

<?php if (empty($predstojece)): ?>
  <div class="panel">
    <p class="text-secondary mb-0">Trenutno nema zakazanih žurki.
      <a href="rezervacije.php">Napravite prvu rezervaciju</a>.</p>
  </div>
<?php else: ?>
  <?php foreach ($predstojece as $r): ?>
    <article class="dogadjaj">
      <div class="datum-blok">
        <div class="dan"><?php echo datumDan($r['datum_odrzavanja']); ?></div>
        <div class="mesec"><?php echo datumMesec($r['datum_odrzavanja']); ?></div>
      </div>
      <div class="dogadjaj-info">
        <div class="naziv"><?php echo esc($r['naziv_dogadjaja']); ?></div>
        <div class="meta">
          <?php echo esc($r['prostor']); ?>, <?php echo esc($r['grad']); ?>
          &middot; <?php echo vremeLepo($r['vreme_od']); ?>&ndash;<?php echo vremeLepo($r['vreme_do']); ?>
          <?php if (!empty($r['tema'])): ?>&middot; tema: <?php echo esc($r['tema']); ?><?php endif; ?>
        </div>
      </div>
      <div class="dogadjaj-akcije">
        <?php echo bedzRezervacije($r['status']); ?>
        <a href="rezervacija_pregled.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-light rounded-pill">Pregled</a>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
