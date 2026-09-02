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
<p class="fs-5 mb-4">Zdravo, <strong><?php echo esc($ulogovani->korisnicko_ime); ?></strong>! Vreme je za žurku &#127881;</p>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card text-center h-100 position-relative">
      <div class="card-body">
        <div class="stat-broj"><?php echo $brojRezervacija; ?></div>
        <div class="text-secondary">Rezervacija</div>
        <a href="rezervacije.php" class="stretched-link" aria-label="Rezervacije"></a>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card text-center h-100 position-relative">
      <div class="card-body">
        <div class="stat-broj"><?php echo $brojProstora; ?></div>
        <div class="text-secondary">Prostora</div>
        <a href="prostori.php" class="stretched-link" aria-label="Prostori"></a>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card text-center h-100 position-relative">
      <div class="card-body">
        <div class="stat-broj"><?php echo $brojTema; ?></div>
        <div class="text-secondary">Tema</div>
        <a href="teme.php" class="stretched-link" aria-label="Teme"></a>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card text-center h-100 position-relative">
      <div class="card-body">
        <div class="stat-broj"><?php echo $brojGostiju; ?></div>
        <div class="text-secondary">Gostiju</div>
        <a href="gosti.php" class="stretched-link" aria-label="Gosti"></a>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card text-center h-100">
      <div class="card-body">
        <div class="text-secondary mb-1">Potvrđene rezervacije</div>
        <div class="h4 fw-bold mb-0"><?php echo $potvrdjene; ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center h-100">
      <div class="card-body">
        <div class="text-secondary mb-1">Gosti koji su potvrdili dolazak</div>
        <div class="h4 fw-bold mb-0"><?php echo $gostiDolaze; ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center h-100">
      <div class="card-body">
        <div class="text-secondary mb-1">Prosečna cena prostora po satu</div>
        <div class="h4 fw-bold mb-0"><?php echo dinari($prosecnaCena); ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Predstojeće žurke</div>
  <div class="card-body table-responsive">
    <?php if (empty($predstojece)): ?>
      <p class="text-secondary mb-0">Trenutno nema zakazanih žurki.
        <a href="rezervacije.php">Napravite prvu rezervaciju</a>.</p>
    <?php else: ?>
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>Žurka</th>
            <th>Prostor</th>
            <th>Datum</th>
            <th>Vreme</th>
            <th>Tema</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($predstojece as $r): ?>
            <tr>
              <td><?php echo esc($r['naziv_dogadjaja']); ?></td>
              <td><?php echo esc($r['prostor']); ?>, <?php echo esc($r['grad']); ?></td>
              <td><?php echo datumLepo($r['datum_odrzavanja']); ?></td>
              <td><?php echo vremeLepo($r['vreme_od']); ?> &ndash; <?php echo vremeLepo($r['vreme_do']); ?></td>
              <td><?php echo esc(isset($r['tema']) && $r['tema'] !== null ? $r['tema'] : '-'); ?></td>
              <td><?php echo bedzRezervacije($r['status']); ?></td>
              <td class="text-end">
                <a href="rezervacija_pregled.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-light rounded-pill">Pregled</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
