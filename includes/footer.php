    </main>
  </div>
</div>

<!-- Dialog konfirmasi keluar (FR-03) -->
<dialog id="dialogKeluar">
  <form method="post" action="<?= e(url('logout.php')) ?>">
    <?= csrf_field() ?>
    <h3>Keluar dari akun?</h3>
    <p>Sesi Anda akan diakhiri dan Anda kembali ke halaman login.</p>
    <div class="dialog-aksi">
      <button type="button" class="btn btn-garis" id="btnBatalKeluar">Batal</button>
<<<<<<< HEAD
      <button type="submit" class="btn btn-bahaya">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">logout</span>
        <span>Keluar</span>
      </button>
=======
      <button type="submit" class="btn btn-bahaya">Keluar</button>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
    </div>
  </form>
</dialog>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
