<footer class="mt-auto footer" id="contact">
  <div class="container py-5">
    <div class="row g-4">
      <div class="col-md-6"><a class="navbar-brand text-white" href="<?= e(url('index.php')) ?>">✦ Ocean<span class="brand-light">&</span>River</a><p class="footer-muted mt-3 mb-0">Memorable ocean and river experiences in beautiful Sri Lanka.</p></div>
      <div class="col-md-3"><h6>Explore</h6><a href="<?= e(url('index.php#experiences')) ?>">Our experiences</a><a href="<?= e(url('index.php#booking')) ?>">Online booking</a></div>
      <div class="col-md-3"><h6>Contact</h6><p class="footer-muted mb-1">Sri Lanka</p><p class="footer-muted mb-0">0702540059   oceanAdventures@gmail.com</p></div>
    </div>
    <hr class="footer-line"><div class="d-flex flex-wrap justify-content-between gap-2 footer-muted small"><span>© <?= date('Y') ?> Ocean & River Adventures.</span><a href="<?= e(url('admin/login.php')) ?>">Admin</a></div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
