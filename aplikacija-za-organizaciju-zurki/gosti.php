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

$repo            = new GostRepozitorijum();
$rezervacijaRepo = new RezervacijaRepozitorijum();
$greske          = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$sesija->proveriToken(isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        $greske[] = 'Nevažeći zahtev, osvežite stranicu i pokušajte ponovo.';
    } elseif (isset($_POST['obrisi'])) {
        $repo->delete((int) $_POST['obrisi']);
        header('Location: gosti.php');
        exit;
    } elseif (isset($_POST['dodaj'])) {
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
            $repo->create([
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

$lista            = $repo->listaj();
$listaRezervacija = $rezervacijaRepo->listaj();
$prikaziFormu     = !empty($greske);

$naslov   = 'Gosti';
$stranica = 'gosti';
require_once __DIR__ . '/delovi/zaglavlje.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Gosti</h1>
    <p class="text-secondary mb-0">Spisak pozvanih gostiju po žurkama.</p>
  </div>
  <button class="btn btn-zurka" type="button" data-bs-toggle="offcanvas" data-bs-target="#formaNovi">
    &#10133; Dodaj gosta
  </button>
</div>

<div class="panel">
  <?php if (empty($lista)): ?>
    <p class="text-secondary mb-0">Još uvek nema pozvanih gostiju.</p>
  <?php else: ?>
    <?php foreach ($lista as $g): ?>
      <div class="red-gosta">
        <div class="avatar"><?php echo esc(inicijali($g['ime_prezime'])); ?></div>
        <div class="flex-grow-1">
          <div class="fw-semibold"><?php echo esc($g['ime_prezime']); ?></div>
          <div class="text-secondary small">
            <a href="rezervacija_pregled.php?id=<?php echo (int) $g['rezervacija_id']; ?>" class="text-decoration-none">
              <?php echo esc($g['zurka']); ?></a>
            (<?php echo datumLepo($g['datum_odrzavanja']); ?>)
            &middot; <?php echo esc(!empty($g['kontakt']) ? $g['kontakt'] : 'bez kontakta'); ?>
            <?php if (!empty($g['napomena'])): ?>&middot; <?php echo esc($g['napomena']); ?><?php endif; ?>
          </div>
        </div>
        <?php echo bedzGosta($g['status']); ?>
        <a href="gost_uredi.php?id=<?php echo (int) $g['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill">Izmeni</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Obrisati gosta sa spiska?');">
          <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
          <button type="submit" name="obrisi" value="<?php echo (int) $g['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill">Obriši</button>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="formaNovi" <?php echo $prikaziFormu ? 'data-auto-otvori="1"' : ''; ?>>
  <div class="offcanvas-header">
    <h2 class="h5 mb-0">Novi gost</h2>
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
        <label class="form-label" for="rezervacija_id">Žurka <span class="text-danger">*</span></label>
        <select id="rezervacija_id" name="rezervacija_id" class="form-select" required>
          <option value="">— izaberite —</option>
          <?php foreach ($listaRezervacija as $r): ?>
            <option value="<?php echo (int) $r['id']; ?>"
              <?php echo (isset($_POST['rezervacija_id']) && (int) $_POST['rezervacija_id'] === (int) $r['id']) ? 'selected' : ''; ?>>
              <?php echo esc($r['naziv_dogadjaja'] . ' (' . datumLepo($r['datum_odrzavanja']) . ')'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label" for="ime_prezime">Ime i prezime <span class="text-danger">*</span></label>
        <input type="text" id="ime_prezime" name="ime_prezime" class="form-control"
               value="<?php echo esc(isset($_POST['ime_prezime']) ? $_POST['ime_prezime'] : ''); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="kontakt">Kontakt (telefon ili email)</label>
        <input type="text" id="kontakt" name="kontakt" class="form-control"
               value="<?php echo esc(isset($_POST['kontakt']) ? $_POST['kontakt'] : ''); ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="status">Status</label>
        <select id="status" name="status" class="form-select">
          <option value="pozvan">Pozvan</option>
          <option value="dolazi">Dolazi</option>
          <option value="ne_dolazi">Ne dolazi</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label" for="napomena">Napomena</label>
        <input type="text" id="napomena" name="napomena" class="form-control"
               value="<?php echo esc(isset($_POST['napomena']) ? $_POST['napomena'] : ''); ?>">
      </div>
      <button type="submit" name="dodaj" value="1" class="btn btn-zurka w-100">Sačuvaj gosta</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/delovi/podnozje.php'; ?>
