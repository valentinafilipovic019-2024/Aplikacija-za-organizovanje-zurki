<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/TemaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo   = new TemaRepozitorijum();
$greske = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: teme.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
        $naziv   = trim(isset($_POST['naziv']) ? $_POST['naziv'] : '');
        $doplata = (float) (isset($_POST['doplata']) ? $_POST['doplata'] : 0);

        if ($naziv === '') {
            $greske[] = 'Naziv teme je obavezan.';
        }
        if ($doplata < 0) {
            $greske[] = 'Doplata ne može biti negativna.';
        }

        if (empty($greske)) {
            $opis = trim(isset($_POST['opis']) ? $_POST['opis'] : '');
            $repo->create([
                'naziv'   => $naziv,
                'opis'    => $opis !== '' ? $opis : null,
                'doplata' => $doplata,
            ]);
            header('Location: teme.php');
            exit;
        }
    }
}

$lista        = $repo->listaj();
$prikaziFormu = !empty($greske);

$naslov   = 'Teme žurki';
$stranica = 'teme';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Teme žurki</h1>
    <p class="text-secondary mb-0">Tematske dekoracije koje se mogu izabrati uz rezervaciju.</p>
  </div>
  <button class="btn btn-zurka" type="button" data-bs-toggle="offcanvas" data-bs-target="#formaNova">
    &#10133; Nova tema
  </button>
</div>

<?php if (empty($lista)): ?>
  <div class="panel">
    <p class="text-secondary mb-0">Još uvek nema unetih tema.</p>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($lista as $t): ?>
      <div class="col-sm-6 col-lg-4">
        <div class="plocica">
          <div class="traka-gradijent"></div>
          <div class="plocica-telo">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <h2 class="h5 fw-bold mb-0">&#127917; <?php echo esc($t['naziv']); ?></h2>
              <span class="cena-iznos">+<?php echo dinari($t['doplata']); ?></span>
            </div>
            <?php if (!empty($t['opis'])): ?>
              <p class="meta mb-3"><?php echo esc($t['opis']); ?></p>
            <?php endif; ?>
            <div class="mt-auto d-flex gap-2">
              <a href="tema_uredi.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
              <form method="post" class="d-inline" onsubmit="return confirm('Obrisati temu?');">
                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                <button type="submit" name="obrisi" value="<?php echo (int) $t['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="offcanvas offcanvas-end" tabindex="-1" id="formaNova" <?php echo $prikaziFormu ? 'data-auto-otvori="1"' : ''; ?>>
  <div class="offcanvas-header">
    <h2 class="h5 mb-0">Nova tema</h2>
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
        <label class="form-label" for="doplata">Doplata (din)</label>
        <input type="number" id="doplata" name="doplata" class="form-control" min="0" step="0.01"
               value="<?php echo esc(isset($_POST['doplata']) ? $_POST['doplata'] : '0'); ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="opis">Opis</label>
        <textarea id="opis" name="opis" class="form-control" rows="3"><?php echo esc(isset($_POST['opis']) ? $_POST['opis'] : ''); ?></textarea>
      </div>
      <button type="submit" name="dodaj" value="1" class="btn btn-zurka w-100">Sačuvaj temu</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
