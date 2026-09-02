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

$gosti     = $gostRepo->zaRezervaciju($id);
$stavke    = $repo->usluge($id);
$cenovnik  = (new UslugaRepozitorijum())->listaj();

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
<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="fs-5 mb-0"><?php echo esc($r['naziv_dogadjaja']); ?> <?php echo bedzRezervacije($r['status']); ?></p>
  <span>
    <a href="rezervacija_uredi.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
    <a href="rezervacije.php" class="btn btn-sm btn-outline-light rounded-pill">Nazad na rezervacije</a>
  </span>
</div>

<?php if ($greske): ?>
  <div class="alert alert-danger">
    <?php echo implode('<br>', array_map('esc', $greske)); ?>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header">Podaci o žurci</div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-5 text-secondary">Prostor</dt>
          <dd class="col-7"><?php echo esc($r['prostor']); ?></dd>
          <dt class="col-5 text-secondary">Adresa</dt>
          <dd class="col-7"><?php echo esc($r['adresa']); ?>, <?php echo esc($r['grad']); ?></dd>
          <dt class="col-5 text-secondary">Vlasnik prostora</dt>
          <dd class="col-7"><?php echo esc(isset($r['vlasnik']) && $r['vlasnik'] !== null ? $r['vlasnik'] : '-'); ?></dd>
          <dt class="col-5 text-secondary">Kapacitet</dt>
          <dd class="col-7">do <?php echo (int) $r['kapacitet']; ?> osoba</dd>
          <dt class="col-5 text-secondary">Tema</dt>
          <dd class="col-7"><?php echo esc(isset($r['tema']) && $r['tema'] !== null ? $r['tema'] : '— bez teme —'); ?></dd>
          <dt class="col-5 text-secondary">Datum</dt>
          <dd class="col-7"><?php echo datumLepo($r['datum_odrzavanja']); ?></dd>
          <dt class="col-5 text-secondary">Vreme</dt>
          <dd class="col-7"><?php echo vremeLepo($r['vreme_od']); ?> &ndash; <?php echo vremeLepo($r['vreme_do']); ?></dd>
          <dt class="col-5 text-secondary">Broj gostiju</dt>
          <dd class="col-7"><?php echo (int) $r['broj_gostiju']; ?></dd>
          <dt class="col-5 text-secondary">Organizator</dt>
          <dd class="col-7"><?php echo esc(isset($r['organizator']) && $r['organizator'] !== null ? $r['organizator'] : '-'); ?></dd>
          <?php if (!empty($r['napomena'])): ?>
            <dt class="col-5 text-secondary">Napomena</dt>
            <dd class="col-7"><?php echo esc($r['napomena']); ?></dd>
          <?php endif; ?>
        </dl>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Obračun cene</div>
      <div class="card-body">
        <table class="table align-middle mb-0">
          <tbody>
            <tr>
              <td>Zakup prostora (<?php echo number_format($sati, 1, ',', '.'); ?> h &times; <?php echo dinari($r['cena_po_satu']); ?>)</td>
              <td class="text-end"><?php echo dinari($zakup); ?></td>
            </tr>
            <tr>
              <td>Doplata za temu</td>
              <td class="text-end"><?php echo dinari($doplata); ?></td>
            </tr>
            <tr>
              <td>Dodatne usluge</td>
              <td class="text-end"><?php echo dinari($uslugeUkupno); ?></td>
            </tr>
            <tr class="fw-bold">
              <td>UKUPNO</td>
              <td class="text-end"><?php echo dinari($ukupno); ?></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header">Gosti (<?php echo count($gosti); ?>)</div>
      <div class="card-body">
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
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Ime i prezime</th>
                  <th>Kontakt</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($gosti as $g): ?>
                  <tr>
                    <td><?php echo esc($g['ime_prezime']); ?></td>
                    <td><?php echo esc(!empty($g['kontakt']) ? $g['kontakt'] : '-'); ?></td>
                    <td><?php echo bedzGosta($g['status']); ?></td>
                    <td class="text-end text-nowrap">
                      <a href="gost_uredi.php?id=<?php echo (int) $g['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
                      <form method="post" class="d-inline" onsubmit="return confirm('Ukloniti gosta sa spiska?');">
                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                        <button type="submit" name="obrisi_gosta" value="<?php echo (int) $g['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Ukloni</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Dodatne usluge</div>
      <div class="card-body">
        <form method="post" class="row g-2 mb-3" novalidate>
          <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
          <div class="col-md-7">
            <select name="usluga_id" class="form-select" required>
              <option value="">— izaberite uslugu —</option>
              <?php foreach ($cenovnik as $u): ?>
                <option value="<?php echo (int) $u['id']; ?>">
                  <?php echo esc($u['naziv'] . ' (' . number_format((float) $u['cena'], 0, ',', '.') . ' din)'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <input type="number" name="kolicina" class="form-control" min="1" value="1" placeholder="Količina">
          </div>
          <div class="col-md-2 d-grid">
            <button type="submit" name="dodaj_uslugu" value="1" class="btn btn-zurka">Dodaj</button>
          </div>
        </form>
        <?php if (empty($stavke)): ?>
          <p class="text-secondary mb-0">Nema zakupljenih dodatnih usluga.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Usluga</th>
                  <th>Cena</th>
                  <th>Količina</th>
                  <th>Ukupno</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($stavke as $s): ?>
                  <tr>
                    <td><?php echo esc($s['naziv']); ?></td>
                    <td><?php echo dinari($s['cena']); ?></td>
                    <td><?php echo (int) $s['kolicina']; ?></td>
                    <td><?php echo dinari((float) $s['cena'] * (int) $s['kolicina']); ?></td>
                    <td class="text-end">
                      <form method="post" class="d-inline" onsubmit="return confirm('Ukloniti uslugu sa rezervacije?');">
                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                        <button type="submit" name="obrisi_uslugu" value="<?php echo (int) $s['stavka_id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Ukloni</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
