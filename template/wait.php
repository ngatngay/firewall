<?php

header('HTTP/1.0 403 Forbidden');
require __DIR__ . '/header.php';
?>
            <h1>Truy cập giới hạn</h1>
            <h2>Vui lòng thử lại sau <?= $_SESSION['___firewall_seconds'] ?> giây !</h2>
<?php require __DIR__ . '/footer.php'; ?>
