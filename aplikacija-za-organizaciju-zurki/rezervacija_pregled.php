<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/RezervacijaRepozitorijum.php';
require_once __DIR__ . '/klase/GostRepozitorijum.php';
require_once __DIR__ . '/klase/UslugaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo     = new RezervacijaRepozitorijum();
$gostRepo = new GostRepozitorijum();
$id       = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$r        = $repo->pregled($id);

if (!$r) {
    header('Location: rezervacije.php');
    exit;
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['dodaj_gosta'])) {
        $ime = trim(isset($_POST['ime_prezime']) ? $_POST['ime_prezime'] : '');
        if ($ime === '') {
            $greske[] = 'Ime i prezime gosta je obavezno.';
        } else {
            $kontakt = trim(isset($_POST['kontakt']) ? $_POST['kontakt'] : '');
            $status  = isset($_POST['status_gosta']) ? $_POST['status_gosta'] : 'pozvan';
            $gostRepo->create([
                'rezervacija_id' => $id,
                'ime_prezime'    => $ime,
                'kontakt'        => $kontakt !== '' ? $kontakt : null,
                'status'         => in_array($status, ['pozvan', 'dolazi', 'ne_dolazi'], true) ? $status : 'pozvan',
                'napomena'       => null,
            ]);
            header('Location: rezervacija_pregled.php?id=' . $id);
            exit;
        }
    } elseif (isset($_POST['obrisi_gosta'])) {
        $gostRepo->delete((int) $_POST['obrisi_gosta']);
        header('Location: rezervacija_pregled.php?id=' . $id);
        exit;
    } elseif (isset($_POST['dodaj_uslugu'])) {
        $uslugaId = (int) (isset($_POST['usluga_id']) ? $_POST['usluga_id'] : 0);
        $kolicina = (int) (isset($_POST['kolicina']) ? $_POST['kolicina'] : 1);
        if ($uslugaId <= 0) {
            $greske[] = 'Izaberite uslugu iz cenovnika.';
        } elseif ($kolicina < 1) {
            $greske[] = 'Količina mora biti najmanje 1.';
        } else {
            $repo->dodajUslugu($id, $uslugaId, $kolicina);
            header('Location: rezervacija_pregled.php?id=' . $id);
            exit;
        }
    } elseif (isset($_POST['obrisi_uslugu'])) {
        $repo->ukloniUslugu((int) $_POST['obrisi_uslugu']);
        header('Location: rezervacija_pregled.php?id=' . $id);
        exit;
    }
}

$gosti    = $gostRepo->zaRezervaciju($id);
$stavke   = $repo->usluge($id);
$cenovnik = (new UslugaRepozitorijum())->listaj();

// Obračun cene: zakup prostora + doplata za temu + dodatne usluge
$sati         = (strtotime($r['vreme_do']) - strtotime($r['vreme_od'])) / 3600;
$zakup        = $sati * (float) $r['cena_po_satu'];
$doplata      = !empty($r['doplata']) ? (float) $r['doplata'] : 0.0;
$uslugeUkupno = 0.0;
foreach ($stavke as $s) {
    $uslugeUkupno += (float) $s['cena'] * (int) $s['kolicina'];
}
$ukupno = $zakup + $doplata + $uslugeUkupno;

$naslov   = 'Pregled rezervacije';
$stranica = 'rezervacije';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<p class="mb-3"><a href="rezervacije.php" class="text-decoration-none">&larr; Nazad na rezervacije</a></p>

<?php if ($greske): ?>
  <div class="alert alert-danger">
    <?php echo implode('<br>', array_map('esc', $greske)); ?>
  </div>
<?php endif; ?>

<div class="panel mb-4">
  <div class="d-flex align-items-center flex-wrap gap-3">
    <div class="datum-blok">
      <div class="dan"><?php echo datumDan($r['datum_odrzavanja']); ?></div>
      <div class="mesec"><?php echo datumMesec($r['datum_odrzavanja']); ?></div>
    </div>
    <div class="flex-grow-1">
      <h1 class="h4 fw-bold mb-1"><?php echo esc($r['naziv_dogadjaja']); ?> <?php echo bedzRezervacije($r['status']); ?></h1>
      <div class="text-secondary">
        &#128205; <?php echo esc($r['prostor']); ?>, <?php echo esc($r['adresa']); ?>, <?php echo esc($r['grad']); ?>
        &middot; &#128336; <?php echo vremeLepo($r['vreme_od']); ?>&ndash;<?php echo vremeLepo($r['vreme_do']); ?>
        &middot; &#128101; <?php echo (int) $r['broj_gostiju']; ?> gostiju (prostor prima do <?php echo (int) $r['kapacitet']; ?>)
      </div>
      <div class="text-secondary">
        tema: <?php echo esc(isset($r['tema']) && $r['tema'] !== null ? $r['tema'] : '— bez teme —'); ?>
        &middot; vlasnik prostora: <?php echo esc(isset($r['vlasnik']) && $r['vlasnik'] !== null ? $r['vlasnik'] : '-'); ?>
        &middot; organizuje: <?php echo esc(isset($r['organizator']) && $r['organizator'] !== null ? $r['organizator'] : '-'); ?>
      </div>
      <?php if (!empty($r['napomena'])): ?>
        <div class="text-secondary">&#128221; <?php echo esc($r['napomena']); ?></div>
      <?php endif; ?>
    </div>
    <a href="rezervacija_uredi.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-naslov">Gosti (<?php echo count($gosti); ?>)</div>

      <form method="post" class="row g-2 mb-3" novalidate>
        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
        <div class="col-md-4">
          <input type="text" name="ime_prezime" class="form-control" placeholder="Ime i prezime *" required>
        </div>
        <div class="col-md-3">
          <input type="text" name="kontakt" class="form-control" placeholder="Kontakt">
        </div>
        <div class="col-md-3">
          <select name="status_gosta" class="form-select">
            <option value="pozvan">Pozvan</option>
            <option value="dolazi">Dolazi</option>
            <option value="ne_dolazi">Ne dolazi</option>
          </select>
        </div>
        <div class="col-md-2 d-grid">
          <button type="submit" name="dodaj_gosta" value="1" class="btn btn-zurka">Dodaj</button>
        </div>
      </form>

      <?php if (empty($gosti)): ?>
        <p class="text-secondary mb-0">Još uvek nema pozvanih gostiju.</p>
      <?php else: ?>
        <?php foreach ($gosti as $g): ?>
          <div class="red-gosta">
            <div class="avatar"><?php echo esc(inicijali($g['ime_prezime'])); ?></div>
            <div class="flex-grow-1">
              <div class="fw-semibold"><?php echo esc($g['ime_prezime']); ?></div>
              <div class="text-secondary small"><?php echo esc(!empty($g['kontakt']) ? $g['kontakt'] : 'bez kontakta'); ?></div>
            </div>
            <?php echo bedzGosta($g['status']); ?>
            <a href="gost_uredi.php?id=<?php echo (int) $g['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Ukloniti gosta sa spiska?');">
              <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
              <button type="submit" name="obrisi_gosta" value="<?php echo (int) $g['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Ukloni</button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="panel mb-4">
      <div class="panel-naslov">Dodatne usluge</div>

      <form method="post" class="row g-2 mb-3" novalidate>
        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
        <div class="col-7">
          <select name="usluga_id" class="form-select" required>
            <option value="">— izaberite uslugu —</option>
            <?php foreach ($cenovnik as $u): ?>
              <option value="<?php echo (int) $u['id']; ?>">
                <?php echo esc($u['naziv'] . ' (' . number_format((float) $u['cena'], 0, ',', '.') . ' din)'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-3">
          <input type="number" name="kolicina" class="form-control" min="1" value="1">
        </div>
        <div class="col-2 d-grid">
          <button type="submit" name="dodaj_uslugu" value="1" class="btn btn-zurka px-0">+</button>
        </div>
      </form>

      <?php if (empty($stavke)): ?>
        <p class="text-secondary mb-0">Nema zakupljenih dodatnih usluga.</p>
      <?php else: ?>
        <?php foreach ($stavke as $s): ?>
          <div class="stavka-cenovnika">
            <span class="naziv"><?php echo esc($s['naziv']); ?>
              <?php if ((int) $s['kolicina'] > 1): ?><small class="text-secondary">&times;<?php echo (int) $s['kolicina']; ?></small><?php endif; ?>
            </span>
            <span class="tackice"></span>
            <span class="cena-iznos"><?php echo dinari((float) $s['cena'] * (int) $s['kolicina']); ?></span>
            <form method="post" class="d-inline ms-1" onsubmit="return confirm('Ukloniti uslugu sa rezervacije?');">
              <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
              <button type="submit" name="obrisi_uslugu" value="<?php echo (int) $s['stavka_id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">&times;</button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel-naslov">Račun</div>
      <div class="racun-red">
        <span>Zakup prostora (<?php echo number_format($sati, 1, ',', '.'); ?> h &times; <?php echo dinari($r['cena_po_satu']); ?>)</span>
        <span><?php echo dinari($zakup); ?></span>
      </div>
      <div class="racun-red">
        <span>Doplata za temu</span>
        <span><?php echo dinari($doplata); ?></span>
      </div>
      <div class="racun-red">
        <span>Dodatne usluge</span>
        <span><?php echo dinari($uslugeUkupno); ?></span>
      </div>
      <div class="racun-ukupno">
        <span>UKUPNO</span>
        <span class="iznos"><?php echo dinari($ukupno); ?></span>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
