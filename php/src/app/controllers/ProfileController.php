<?php
require_once __DIR__ . '/../core/View.php';

class ProfileController {
    public function show() {
        echo View::render('profile', [
            'pageTitle' => 'Profil Saya'
        ]);
    }
}
?>