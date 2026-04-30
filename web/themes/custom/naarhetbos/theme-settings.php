<?php

/**
 * @file
 * Theme settings for the Naar het bos theme.
 */

use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Implements hook_form_system_theme_settings_alter().
 */
function naarhetbos_form_system_theme_settings_alter(array &$form, FormStateInterface $form_state): void {
  $form['naarhetbos_hero'] = [
    '#type' => 'details',
    '#title' => t('Hero (hoofdbeeld)'),
    '#open' => TRUE,
    '#weight' => -50,
  ];

  $form['naarhetbos_hero']['hero_image'] = [
    '#type' => 'managed_file',
    '#title' => t('Hero afbeelding'),
    '#description' => t('Vervang het hoofdbeeld dat bovenaan de site getoond wordt. Laat leeg om de standaard afbeelding (berken.jpg) te gebruiken.'),
    '#default_value' => theme_get_setting('hero_image') ?: NULL,
    '#upload_location' => 'public://hero/',
    '#upload_validators' => [
      'FileExtension' => ['extensions' => 'png jpg jpeg webp'],
      'FileSizeLimit' => ['fileLimit' => 8 * 1024 * 1024],
    ],
  ];

  $form['naarhetbos_terms'] = [
    '#type' => 'details',
    '#title' => t('Algemene voorwaarden'),
    '#open' => TRUE,
    '#weight' => -45,
  ];

  $form['naarhetbos_terms']['terms_pdf'] = [
    '#type' => 'managed_file',
    '#title' => t('Algemene voorwaarden (PDF)'),
    '#description' => t('Upload de PDF met algemene voorwaarden. Naar deze PDF wordt gelinkt vanuit het aanmeldformulier.'),
    '#default_value' => theme_get_setting('terms_pdf') ?: NULL,
    '#upload_location' => 'public://terms/',
    '#upload_validators' => [
      'FileExtension' => ['extensions' => 'pdf'],
      'FileSizeLimit' => ['fileLimit' => 8 * 1024 * 1024],
    ],
  ];

  // Make sure uploaded files become permanent on submit.
  $form['#submit'][] = 'naarhetbos_theme_settings_submit';
}

/**
 * Submit handler: marks uploaded theme files as permanent.
 */
function naarhetbos_theme_settings_submit(array &$form, FormStateInterface $form_state): void {
  foreach (['hero_image', 'terms_pdf'] as $key) {
    $fid = $form_state->getValue([$key, 0]);
    if ($fid && ($file = File::load($fid))) {
      if (!$file->isPermanent()) {
        $file->setPermanent();
        $file->save();
      }
      \Drupal::service('file.usage')->add($file, 'naarhetbos', 'theme', $file->id());
    }
  }
}
