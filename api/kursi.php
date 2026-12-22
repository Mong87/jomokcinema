<?php
require __DIR__ . '/../app/bootstrap.php';

json_keluar(['terisi' => kursi_terisi((int)($_GET['id'] ?? 0))]);
