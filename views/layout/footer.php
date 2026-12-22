</div>
<footer class="no-print">© <?= date('Y') ?> JOMOKCINEMA · Pilih film, pilih kursi, langsung nonton</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($skripLuar ?? [] as $src): ?><script src="<?= e($src) ?>"></script><?php endforeach; ?>
<script src="<?= e(url('assets/js/efek.js')) ?>"></script>
<script src="<?= e(url('assets/js/password.js')) ?>"></script>
<?php foreach ($skrip ?? [] as $js): ?><script src="<?= e(url('assets/js/' . $js)) ?>"></script><?php endforeach; ?>
</body>
</html>
