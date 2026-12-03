<?php
/**
 * @var array $allowed_modules
 */
?>

<?= view('partial/header') ?>

<?= view('home/modules', ['dashboard' => $dashboard]) ?>

<?= view('partial/footer') ?>
