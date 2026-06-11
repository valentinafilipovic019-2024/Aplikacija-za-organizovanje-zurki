  </main>
  <footer class="podnozje">
    <small>Platforma za organizaciju žurki i privatnih okupljanja &middot; projektni zadatak &middot; <?php echo date('Y'); ?>.</small>
  </footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Ako je forma u offcanvas panelu vratila greške, panel se sam otvara
document.querySelectorAll('.offcanvas[data-auto-otvori]').forEach(function (panel) {
    bootstrap.Offcanvas.getOrCreateInstance(panel).show();
});
</script>
</body>
</html>
