<?php
require_once __DIR__ . '/klase/Autentikacija.php';
require_once __DIR__ . '/klase/GostRepozitorijum.php';
require_once __DIR__ . '/klase/RezervacijaRepozitorijum.php';

$auth = new Autentikacija();
if (!$auth->jeUlogovan()) {
    header('Location: prijava.php');
    exit;
}
$sesija = $auth->sesija();

$repo = new GostRepozitorijum();
$id   = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$gost = $repo->read($id);

if (!$gost) {
    header('Location: gosti.php');
    exit;
}

$greske = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } else {
        $ime           = trim(isset($_POST['ime_prezime']) ? $_POST['ime_prezime'] : '');
        $rezervacijaId = (int) (isset($_POST['rezervacija_id']) ? $_POST['rezervacija_id'] : 0);
        $status        = isset($_POST['status']) ? $_POST['status'] : 'pozvan';

        if ($ime === '') {
            $greske[] = 'Ime i prezime gosta je obavezno.';
        }
        if ($rezervacijaId <= 0) {
            $greske[] = 'Izaberite žurku na koju je gost pozvan.';
        }
        if (!in_array($status, ['pozvan', 'dolazi', 'ne_dolazi'], true)) {
            $greske[] = 'Nepoznat status gosta.';
        }

        if (empty($greske)) {
            $kontakt  = trim(isset($_POST['kontakt']) ? $_POST['kontakt'] : '');
            $napomena = trim(isset($_POST['napomena']) ? $_POST['napomena'] : '');
            $repo->update($id, [
                'rezervacija_id' => $rezervacijaId,
                'ime_prezime'    => $ime,
                'kontakt'        => $kontakt !== '' ? $kontakt : null,
                'status'         => $status,
                'napomena'       => $napomena !== '' ? $napomena : null,
            ]);
            header('Location: gosti.php');
            exit;
        }
    }
}

$listaRezervacija = (new RezervacijaRepozitorijum())->listaj();

// Vrednosti forme: ako je bilo greške koristi unos, inače podatke iz baze
$vIme         = isset($_POST['ime_prezime']) ? $_POST['ime_prezime'] : $gost->ime_prezime;
$vRezervacija = isset($_POST['rezervacija_id']) ? (int) $_POST['rezervacija_id'] : (int) $gost->rezervacija_id;
$vKontakt     = isset($_POST['kontakt']) ? $_POST['kontakt'] : $gost->kontakt;
$vStatus      = isset($_POST['status']) ? $_POST['status'] : $gost->status;
$vNapomena    = isset($_POST['napomena']) ? $_POST['napomena'] : $gost->napomena;

$naslov   = 'Izmena gosta';
$stranica = 'gosti';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Izmena: <?php echo esc($gost->ime_prezime); ?></div>
      <div class="card-body">
        <?php if ($greske): ?>
          <div class="alert alert-danger">
            <?php echo implode('<br>', array_map('esc', $greske)); ?>
          </div>
        <?php endif; ?>
        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
          <div class="mb-3">
            <label class="form-label" for="ime_prezime">Ime i prezime <span class="text-danger">*</span></label>
            <input type="text" id="ime_prezime" name="ime_prezime" class="form-control" value="<?php echo esc($vIme); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="rezervacija_id">Žurka <span class="text-danger">*</span></label>
            <select id="rezervacija_id" name="rezervacija_id" class="form-select" required>
              <option value="">— izaberite —</option>
              <?php foreach ($listaRezervacija as $r): ?>
                <option value="<?php echo (int) $r['id']; ?>" <?php echo $vRezervacija === (int) $r['id'] ? 'selected' : ''; ?>>
                  <?php echo esc($r['naziv_dogadjaja'] . ' (' . datumLepo($r['datum_odrzavanja']) . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row">
            <div class="col-md-7 mb-3">
              <label class="form-label" for="kontakt">Kontakt (telefon ili email)</label>
              <input type="text" id="kontakt" name="kontakt" class="form-control" value="<?php echo esc($vKontakt); ?>">
            </div>
            <div class="col-md-5 mb-3">
              <label class="form-label" for="status">Status</label>
              <select id="status" name="status" class="form-select">
                <option value="pozvan" <?php echo $vStatus === 'pozvan' ? 'selected' : ''; ?>>Pozvan</option>
                <option value="dolazi" <?php echo $vStatus === 'dolazi' ? 'selected' : ''; ?>>Dolazi</option>
                <option value="ne_dolazi" <?php echo $vStatus === 'ne_dolazi' ? 'selected' : ''; ?>>Ne dolazi</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="napomena">Napomena</label>
            <input type="text" id="napomena" name="napomena" class="form-control" value="<?php echo esc($vNapomena); ?>">
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-zurka">Sačuvaj izmene</button>
            <a href="gosti.php" class="btn btn-outline-light rounded-pill">Otkaži</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
