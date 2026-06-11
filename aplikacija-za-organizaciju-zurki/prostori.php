<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/ProstorRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija    = $auth->sesija();
$jeVlasnik = $sesija->procitaj('uloga') === 'vlasnik';

$repo   = new ProstorRepozitorijum();
$greske = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (!$jeVlasnik) {
        $greske[] = 'Samo vlasnici prostora mogu da dodaju i menjaju prostore.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: prostori.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
        $naziv     = trim(isset($_POST['naziv']) ? $_POST['naziv'] : '');
        $adresa    = trim(isset($_POST['adresa']) ? $_POST['adresa'] : '');
        $grad      = trim(isset($_POST['grad']) ? $_POST['grad'] : '');
        $kapacitet = (int) (isset($_POST['kapacitet']) ? $_POST['kapacitet'] : 0);
        $cena      = (float) (isset($_POST['cena_po_satu']) ? $_POST['cena_po_satu'] : 0);

        if ($naziv === '') {
            $greske[] = 'Naziv prostora je obavezan.';
        }
        if ($adresa === '' || $grad === '') {
            $greske[] = 'Adresa i grad su obavezni.';
        }
        if ($kapacitet <= 0) {
            $greske[] = 'Kapacitet mora biti veći od nule.';
        }
        if ($cena < 0) {
            $greske[] = 'Cena po satu ne može biti negativna.';
        }

        if (empty($greske)) {
            $opis = trim(isset($_POST['opis']) ? $_POST['opis'] : '');
            $repo->create([
                'naziv'        => $naziv,
                'adresa'       => $adresa,
                'grad'         => $grad,
                'kapacitet'    => $kapacitet,
                'cena_po_satu' => $cena,
                'opis'         => $opis !== '' ? $opis : null,
                'vlasnik_id'   => $sesija->procitaj('korisnik_id'),
            ]);
            header('Location: prostori.php');
            exit;
        }
    }
}

$lista        = $repo->listaj();
$prikaziFormu = !empty($greske) && $jeVlasnik;

$naslov   = 'Prostori';
$stranica = 'prostori';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Prostori</h1>
    <p class="text-secondary mb-0">Prostori dostupni za žurke i privatna okupljanja.</p>
  </div>
  <?php if ($jeVlasnik): ?>
    <button class="btn btn-zurka" type="button" data-bs-toggle="offcanvas" data-bs-target="#formaNovi">
      &#10133; Dodaj prostor
    </button>
  <?php endif; ?>
</div>

<?php if ($greske && !$jeVlasnik): ?>
  <div class="alert alert-danger">
    <?php echo implode('<br>', array_map('esc', $greske)); ?>
  </div>
<?php endif; ?>

<?php if (empty($lista)): ?>
  <div class="panel">
    <p class="text-secondary mb-0">Još uvek nema unetih prostora.</p>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($lista as $p): ?>
      <div class="col-md-6 col-xl-4">
        <div class="plocica">
          <div class="traka-gradijent"></div>
          <div class="plocica-telo">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <h2 class="h5 fw-bold mb-0"><?php echo esc($p['naziv']); ?></h2>
              <span class="cena-iznos"><?php echo dinari($p['cena_po_satu']); ?>/h</span>
            </div>
            <p class="meta mb-1">&#128205; <?php echo esc($p['adresa']); ?>, <?php echo esc($p['grad']); ?></p>
            <p class="meta mb-2">&#128101; do <?php echo (int) $p['kapacitet']; ?> osoba
              &middot; vlasnik: <?php echo esc(isset($p['vlasnik']) && $p['vlasnik'] !== null ? $p['vlasnik'] : '-'); ?></p>
            <?php if (!empty($p['opis'])): ?>
              <p class="mb-3"><?php echo esc($p['opis']); ?></p>
            <?php endif; ?>
            <?php if ($jeVlasnik): ?>
              <div class="mt-auto d-flex gap-2">
                <a href="prostor_uredi.php?id=<?php echo (int) $p['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
                <form method="post" class="d-inline"
                      onsubmit="return confirm('Obrisati prostor i sve njegove rezervacije?');">
                  <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                  <button type="submit" name="obrisi" value="<?php echo (int) $p['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($jeVlasnik): ?>
  <div class="offcanvas offcanvas-end" tabindex="-1" id="formaNovi" <?php echo $prikaziFormu ? 'data-auto-otvori="1"' : ''; ?>>
    <div class="offcanvas-header">
      <h2 class="h5 mb-0">Novi prostor</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Zatvori"></button>
    </div>
    <div class="offcanvas-body">
      <?php if ($greske): ?>
        <div class="alert alert-danger">
          <?php echo implode('<br>', array_map('esc', $greske)); ?>
        </div>
      <?php endif; ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
        <div class="mb-3">
          <label class="form-label" for="naziv">Naziv <span class="text-danger">*</span></label>
          <input type="text" id="naziv" name="naziv" class="form-control"
                 value="<?php echo esc(isset($_POST['naziv']) ? $_POST['naziv'] : ''); ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="adresa">Adresa <span class="text-danger">*</span></label>
          <input type="text" id="adresa" name="adresa" class="form-control"
                 value="<?php echo esc(isset($_POST['adresa']) ? $_POST['adresa'] : ''); ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="grad">Grad <span class="text-danger">*</span></label>
          <input type="text" id="grad" name="grad" class="form-control"
                 value="<?php echo esc(isset($_POST['grad']) ? $_POST['grad'] : ''); ?>" required>
        </div>
        <div class="row">
          <div class="col-6 mb-3">
            <label class="form-label" for="kapacitet">Kapacitet <span class="text-danger">*</span></label>
            <input type="number" id="kapacitet" name="kapacitet" class="form-control" min="1"
                   value="<?php echo esc(isset($_POST['kapacitet']) ? $_POST['kapacitet'] : ''); ?>" required>
          </div>
          <div class="col-6 mb-3">
            <label class="form-label" for="cena_po_satu">Cena po satu (din) <span class="text-danger">*</span></label>
            <input type="number" id="cena_po_satu" name="cena_po_satu" class="form-control" min="0" step="0.01"
                   value="<?php echo esc(isset($_POST['cena_po_satu']) ? $_POST['cena_po_satu'] : ''); ?>" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="opis">Opis</label>
          <textarea id="opis" name="opis" class="form-control" rows="3"><?php echo esc(isset($_POST['opis']) ? $_POST['opis'] : ''); ?></textarea>
        </div>
        <button type="submit" name="dodaj" value="1" class="btn btn-zurka w-100">Sačuvaj prostor</button>
      </form>
    </div>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
