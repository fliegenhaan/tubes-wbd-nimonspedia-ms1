<?php
$pageTitle = 'Logout - Nimonspedia';
require __DIR__ . '/templates/header.php';
?>

<div class="container" style="min-height: 50vh; display:flex; align-items:center; justify-content:center;">
    <div class="card" style="max-width:480px; width:100%; text-align:center; padding:24px; background:#fff; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.08);">
        <h1>Logging out...</h1>
        <p>Please wait while we sign you out.</p>
    </div>
</div>

<?php
$pageScripts = ['/public/js/logout.js'];
require __DIR__ . '/templates/footer.php';
?>
