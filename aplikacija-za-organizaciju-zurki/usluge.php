<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/UslugaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo   = new UslugaRepozitorijum();
$greske = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: usluge.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
        $naziv = trim(isset($_POST['naziv']) ? $_POST['naziv'] : '');
        $cena  = (float) (isset($_POST['cena']) ? $_POST['cena'] : 0);

        if ($naziv === '') {
            $greske[] = 'Naziv usluge je obavezan.';
        }
        if ($cena < 0) {
            $greske[] = 'Cena ne može biti negativna.';
        }

        if (empty($greske)) {
            $opis = trim(isset($_POST['opis']) ? $_POST['opis'] : '');
            $repo->create([
                'naziv' => $naziv,
                'opis'  => $opis !== '' ? $opis : null,
                'cena'  => $cena,
            ]);
            header('Location: usluge.php');
            exit;
        }
    }
}

$lista        = $repo->listaj();
$prikaziFormu = !empty($greske);

$naslov   = 'Cenovnik usluga';
$stranica = 'usluge';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Cenovnik usluga</h1>
    <p class="text-secondary mb-0">Dodatne usluge koje se mogu zakupiti uz rezervaciju (DJ, ketering, fotograf...).</p>
  </div>
  <button class="btn btn-zurka" type="button" data-bs-toggle="offcanvas" data-bs-target="#formaNova">
    &#10133; Nova usluga
  </button>
</div>

<div class="panel">
  <?php if (empty($lista)): ?>
    <p class="text-secondary mb-0">Još uvek nema usluga u cenovniku.</p>
  <?php else: ?>
    <?php foreach ($lista as $u): ?>
      <div class="stavka-cenovnika">
        <span>
          <span class="naziv d-block"><?php echo esc($u['naziv']); ?></span>
          <?php if (!empty($u['opis'])): ?>
            <small class="text-secondary"><?php echo esc($u['opis']); ?></small>
          <?php endif; ?>
        </span>
        <span class="tackice"></span>
        <span class="cena-iznos"><?php echo dinari($u['cena']); ?></span>
        <span class="d-flex gap-2 ms-2">
          <a href="usluga_uredi.php?id=<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
          <form method="post" class="d-inline" onsubmit="return confirm('Obrisati uslugu iz cenovnika?');">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <button type="submit" name="obrisi" value="<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
          </form>
        </span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="formaNova" <?php echo $prikaziFormu ? 'data-auto-otvori="1"' : ''; ?>>
  <div class="offcanvas-header">
    <h2 class="h5 mb-0">Nova usluga</h2>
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
        <label class="form-label" for="cena">Cena (din) <span class="text-danger">*</span></label>
        <input type="number" id="cena" name="cena" class="form-control" min="0" step="0.01"
               value="<?php echo esc(isset($_POST['cena']) ? $_POST['cena'] : ''); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="opis">Opis</label>
        <textarea id="opis" name="opis" class="form-control" rows="3"><?php echo esc(isset($_POST['opis']) ? $_POST['opis'] : ''); ?></textarea>
      </div>
      <button type="submit" name="dodaj" value="1" class="btn btn-zurka w-100">Sačuvaj uslugu</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
