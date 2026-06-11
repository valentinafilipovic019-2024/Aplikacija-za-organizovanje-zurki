<?php
require_once __DIR__ . '/klase/Autentikacija.php';

$auth = new Autentikacija();
if ($auth->jeUlogovan()) {
    header('Location: index.php');
    exit;
}

$greska = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korisnik = trim(isset($_POST['korisnik']) ? $_POST['korisnik'] : '');
    $lozinka  = isset($_POST['lozinka']) ? $_POST['lozinka'] : '';

    if ($auth->uloguj($korisnik, $lozinka)) {
        header('Location: index.php');
        exit;
    }
    $greska = 'Pogrešno korisničko ime/email ili lozinka.';
}
?>
<!doctype html>
<html lang="sr" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Prijava &mdash; Planer žurki</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/stil.css" rel="stylesheet">
</head>
<body>
<div class="auth-deljeno">
  <div class="auth-levo">
    <div class="mb-3" style="font-size: 3rem;">&#129705;</div>
    <div class="slogan mb-3">Planer žurki</div>
    <p class="podslogan">Platforma za organizaciju žurki i privatnih okupljanja &mdash;
      prostori, teme, gosti i cene na jednom mestu.</p>
  </div>
  <div class="auth-desno">
    <div class="auth-forma">
      <div class="auth-brend mb-1">&#129705; Planer žurki</div>
      <h1 class="h4 fw-bold mb-1">Prijava</h1>
      <p class="text-secondary mb-4">Prijavite se da biste nastavili.</p>

      <?php if (isset($_GET['registrovan'])): ?>
        <div class="alert alert-success">Registracija je uspešna! Sada se možete prijaviti.</div>
      <?php endif; ?>

      <?php if ($greska): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($greska); ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="mb-3">
          <label class="form-label" for="korisnik">Korisničko ime ili email</label>
          <input type="text" id="korisnik" name="korisnik" class="form-control"
                 value="<?php echo htmlspecialchars(isset($_POST['korisnik']) ? $_POST['korisnik'] : ''); ?>" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label" for="lozinka">Lozinka</label>
          <input type="password" id="lozinka" name="lozinka" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-zurka w-100">Prijavi se</button>
      </form>

      <p class="mt-4 text-secondary">Nemate nalog? <a href="registracija.php">Registrujte se</a></p>
    </div>
  </div>
</div>
</body>
</html>
