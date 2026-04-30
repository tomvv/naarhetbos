<?php
/**
 * @file
 * Creates the 'divider' paragraph type with two configurable fields:
 *  - field_leaf:  list_string of leaf shapes (oak, maple, birch, beech, ginkgo)
 *  - field_color: list_string of palette colours (matches field_bgcolor values)
 * Then exposes both as options_select widgets in the form display, hides them
 * from the view display (the template handles rendering) and adds the
 * 'divider' bundle to the allowed target_bundles of node.page.field_paragraaf
 * so editors can drag it into the Layout Paragraphs UI.
 */

use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\field\Entity\FieldConfig;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;

// 1) Paragraph type.
$type = ParagraphsType::load('divider');
if (!$type) {
  ParagraphsType::create([
    'id' => 'divider',
    'label' => 'Divider',
    'description' => 'Decoratieve scheidingslijn met blad-ornament.',
  ])->save();
  echo "Created paragraphs type 'divider'\n";
} else {
  echo "Paragraphs type 'divider' already exists\n";
}

// 2) field_leaf storage + instance.
$leaves = [
  'oak'    => 'Eik',
  'maple'  => 'Esdoorn',
  'birch'  => 'Berk',
  'beech'  => 'Beuk',
  'ginkgo' => 'Ginkgo',
];
if (!FieldStorageConfig::loadByName('paragraph', 'field_leaf')) {
  FieldStorageConfig::create([
    'field_name'  => 'field_leaf',
    'entity_type' => 'paragraph',
    'type'        => 'list_string',
    'cardinality' => 1,
    'settings'    => ['allowed_values' => $leaves],
  ])->save();
  echo "Created storage for field_leaf\n";
}
if (!FieldConfig::loadByName('paragraph', 'divider', 'field_leaf')) {
  FieldConfig::create([
    'field_name'    => 'field_leaf',
    'entity_type'   => 'paragraph',
    'bundle'        => 'divider',
    'label'         => 'Blad',
    'required'      => TRUE,
    'default_value' => [['value' => 'oak']],
  ])->save();
  echo "Attached field_leaf to divider\n";
}

// 3) field_color storage + instance (palette matches field_bgcolor).
$colors = [
  'darkgreen' => 'Donkergroen',
  'red'       => 'Rood',
  'cream'     => 'Crème',
  'sand'      => 'Zand',
  'forest'    => 'Bos',
];
if (!FieldStorageConfig::loadByName('paragraph', 'field_leaf_color')) {
  FieldStorageConfig::create([
    'field_name'  => 'field_leaf_color',
    'entity_type' => 'paragraph',
    'type'        => 'list_string',
    'cardinality' => 1,
    'settings'    => ['allowed_values' => $colors],
  ])->save();
  echo "Created storage for field_leaf_color\n";
}
if (!FieldConfig::loadByName('paragraph', 'divider', 'field_leaf_color')) {
  FieldConfig::create([
    'field_name'    => 'field_leaf_color',
    'entity_type'   => 'paragraph',
    'bundle'        => 'divider',
    'label'         => 'Kleur',
    'required'      => TRUE,
    'default_value' => [['value' => 'darkgreen']],
  ])->save();
  echo "Attached field_leaf_color to divider\n";
}

// 4) Form display: select widgets for both fields.
$form_display = EntityFormDisplay::load('paragraph.divider.default');
if (!$form_display) {
  $form_display = EntityFormDisplay::create([
    'targetEntityType' => 'paragraph',
    'bundle'           => 'divider',
    'mode'             => 'default',
    'status'           => TRUE,
  ]);
}
$form_display
  ->setComponent('field_leaf',       ['type' => 'options_select', 'weight' => 0])
  ->setComponent('field_leaf_color', ['type' => 'options_select', 'weight' => 1])
  ->save();
echo "Configured form display\n";

// 5) View display: hide the field labels — the template renders from values.
$view_display = EntityViewDisplay::load('paragraph.divider.default');
if (!$view_display) {
  $view_display = EntityViewDisplay::create([
    'targetEntityType' => 'paragraph',
    'bundle'           => 'divider',
    'mode'             => 'default',
    'status'           => TRUE,
  ]);
}
$view_display->removeComponent('field_leaf')->removeComponent('field_leaf_color')->save();
echo "Configured view display\n";

// 6) Allow 'divider' on node.page.field_paragraaf.
$host = FieldConfig::loadByName('node', 'page', 'field_paragraaf');
if ($host) {
  $settings = $host->getSettings();
  $hs = $settings['handler_settings'] ?? [];
  $hs['target_bundles']['divider'] = 'divider';
  $hs['target_bundles_drag_drop']['divider'] = ['enabled' => TRUE, 'weight' => 10];
  $host->setSetting('handler_settings', $hs)->save();
  echo "Added 'divider' to allowed bundles on node.page.field_paragraaf\n";
} else {
  echo "WARNING: node.page.field_paragraaf not found\n";
}

drupal_flush_all_caches();
echo "Done.\n";
