<?php

use app\services\Flash;

$icones = ['succes' => '✔', 'erreur' => '✖', 'info' => 'ℹ'];
$libelles = ['succes' => 'Succès', 'erreur' => 'Erreur', 'info' => 'Information'];

foreach (Flash::recuperer() as $flash): ?>
    <div class="flash flash-<?= $flash['type'] ?>" role="<?= $flash['type'] === 'erreur' ? 'alert' : 'status' ?>">
        <span class="flash-icone" aria-hidden="true"><?= $icones[$flash['type']] ?></span>
        <strong class="flash-libelle"><?= $libelles[$flash['type']] ?> :</strong>
        <span class="flash-texte"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></span>
        <button type="button" class="flash-fermer" aria-label="Fermer ce message" onclick="this.parentElement.remove()">×</button>
    </div>
<?php endforeach; ?>
