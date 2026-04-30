<?php

/**
 * @file
 * One-shot Drupal setup script for the Naar het bos verbeteringen.
 *
 * Run with:
 *   drush -l default php:script scripts/setup_naarhetbos_improvements.php
 *
 * Idempotent: safe to re-run; existing config is updated where needed.
 *
 * Performs:
 *  - Enables drupal/color_field module.
 *  - Creates field_signup_url (link) on node.article.
 *  - Creates field_color (color_field) on taxonomy_term.tags.
 *  - Creates image style 'event_card_image'.
 *  - Updates webform 'contact':
 *      * adds hidden workshop_id, workshop_date elements (token defaults)
 *      * adds required terms_accepted checkbox (linking to terms PDF token)
 *      * sets confirmation type to inline + updates confirmation message
 *      * extends the email handler subject + HTML body
 *  - Seeds initial colours for tags Bosbaden, Bostintelingen if present.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\image\Entity\ImageStyle;
use Drupal\taxonomy\Entity\Term;
use Drupal\webform\Entity\Webform;

$io = function (string $msg): void {
  print "[setup] $msg\n";
};

// ---------------------------------------------------------------------------
// 1. Enable color_field.
// ---------------------------------------------------------------------------
$installer = \Drupal::service('module_installer');
if (!\Drupal::moduleHandler()->moduleExists('color_field')) {
  $installer->install(['color_field']);
  $io('Enabled color_field.');
}

// ---------------------------------------------------------------------------
// 2. field_signup_url on node.article.
// ---------------------------------------------------------------------------
$storage = FieldStorageConfig::loadByName('node', 'field_signup_url');
if (!$storage) {
  FieldStorageConfig::create([
    'field_name'  => 'field_signup_url',
    'entity_type' => 'node',
    'type'        => 'link',
    'cardinality' => 1,
    'settings'    => [],
  ])->save();
  $io('Created field storage node.field_signup_url.');
}
$instance = FieldConfig::loadByName('node', 'article', 'field_signup_url');
if (!$instance) {
  FieldConfig::create([
    'field_name'  => 'field_signup_url',
    'entity_type' => 'node',
    'bundle'      => 'article',
    'label'       => 'Aanmeld URL (extern)',
    'description' => 'Optioneel. Vul een externe URL in (bv. Hipsy) om de Aanmelden-knop daarheen te laten linken. Laat leeg voor het interne aanmeldformulier in een lightbox.',
    'required'    => FALSE,
    'settings'    => [
      'link_type' => 16, // LinkItemInterface::LINK_GENERIC
      'title'     => 0,  // DISABLED
    ],
  ])->save();
  $io('Created field instance node.article.field_signup_url.');
}

// Form display: show the field in the default form.
$form_display = EntityFormDisplay::load('node.article.default');
if ($form_display && !$form_display->getComponent('field_signup_url')) {
  $form_display->setComponent('field_signup_url', [
    'type'   => 'link_default',
    'weight' => 5,
    'region' => 'content',
  ])->save();
  $io('Added field_signup_url to article default form display.');
}

// View display: do not display the field directly (rendered via paragraph
// preprocess into the event-card).
$view_display = EntityViewDisplay::load('node.article.default');
if ($view_display && $view_display->getComponent('field_signup_url')) {
  $view_display->removeComponent('field_signup_url')->save();
}

// ---------------------------------------------------------------------------
// 3. field_color on taxonomy_term.tags.
// ---------------------------------------------------------------------------
$storage = FieldStorageConfig::loadByName('taxonomy_term', 'field_color');
if (!$storage) {
  FieldStorageConfig::create([
    'field_name'  => 'field_color',
    'entity_type' => 'taxonomy_term',
    'type'        => 'color_field_type',
    'cardinality' => 1,
    'settings'    => [
      'format' => '#HEXHEX',
    ],
  ])->save();
  $io('Created field storage taxonomy_term.field_color.');
}
$instance = FieldConfig::loadByName('taxonomy_term', 'tags', 'field_color');
if (!$instance) {
  FieldConfig::create([
    'field_name'  => 'field_color',
    'entity_type' => 'taxonomy_term',
    'bundle'      => 'tags',
    'label'       => 'Kleur',
    'description' => 'Kleur waarmee deze tag als pill getoond wordt.',
    'required'    => FALSE,
    'settings'    => [
      'opacity' => 0,
    ],
  ])->save();
  $io('Created field instance taxonomy_term.tags.field_color.');
}

$form_display = EntityFormDisplay::load('taxonomy_term.tags.default');
if (!$form_display) {
  $form_display = EntityFormDisplay::create([
    'targetEntityType' => 'taxonomy_term',
    'bundle' => 'tags',
    'mode' => 'default',
    'status' => TRUE,
  ]);
  $form_display->setComponent('name', ['type' => 'string_textfield', 'weight' => 0]);
  $form_display->setComponent('description', ['type' => 'text_textarea', 'weight' => 1]);
}
if (!$form_display->getComponent('field_color')) {
  $form_display->setComponent('field_color', [
    'type'   => 'color_field_widget_default',
    'weight' => 5,
    'region' => 'content',
    'settings' => ['default_colors' => ''],
  ]);
}
$form_display->save();
$io('Ensured field_color on tags default form display.');

// ---------------------------------------------------------------------------
// 3b. Datelist paragraph: add image, tags, signup_url, type fields.
// ---------------------------------------------------------------------------
$datelist_fields = [
  'field_image' => [
    'type'      => 'image',
    'label'     => 'Afbeelding',
    'required'  => FALSE,
    'cardinality' => 1,
    'instance_settings' => [
      'file_directory'  => 'datelist/[date:custom:Y]-[date:custom:m]',
      'file_extensions' => 'png gif jpg jpeg webp',
      'alt_field'       => TRUE,
      'alt_field_required' => FALSE,
      'title_field'     => FALSE,
      'max_resolution'  => '',
      'min_resolution'  => '',
      'max_filesize'    => '',
      'default_image'   => ['uuid' => NULL, 'alt' => '', 'title' => '', 'width' => NULL, 'height' => NULL],
      'handler'         => 'default:file',
      'handler_settings' => [],
    ],
    'widget'   => ['type' => 'image_image', 'weight' => 1],
  ],
  'field_tags' => [
    'type'      => 'entity_reference',
    'label'     => 'Labels',
    'required'  => FALSE,
    'cardinality' => -1,
    'storage_settings' => [
      'target_type' => 'taxonomy_term',
    ],
    'instance_settings' => [
      'handler'          => 'default:taxonomy_term',
      'handler_settings' => [
        'target_bundles' => ['tags' => 'tags'],
        'sort'           => ['field' => '_none'],
        'auto_create'    => FALSE,
      ],
    ],
    'widget' => ['type' => 'options_select', 'weight' => 4],
  ],
  'field_signup_url' => [
    // Re-use the link storage we created on node above (storage is shared
    // across entity types only when the same field_name + entity_type matches;
    // for paragraphs we need a distinct storage with the same field name).
    'type'      => 'link',
    'label'     => 'Aanmeld URL (extern)',
    'required'  => FALSE,
    'cardinality' => 1,
    'storage_settings' => [],
    'instance_settings' => [
      'link_type' => 16,
      'title'     => 0,
    ],
    'widget' => ['type' => 'link_default', 'weight' => 5],
    'description' => 'Optioneel. Vul een externe URL in (bv. Hipsy) om de Aanmelden-knop daarheen te laten linken. Laat leeg voor het interne aanmeldformulier in een lightbox.',
  ],
];

foreach ($datelist_fields as $field_name => $def) {
  // Storage (per entity type).
  $storage = FieldStorageConfig::loadByName('paragraph', $field_name);
  if (!$storage) {
    FieldStorageConfig::create([
      'field_name'  => $field_name,
      'entity_type' => 'paragraph',
      'type'        => $def['type'],
      'cardinality' => $def['cardinality'] ?? 1,
      'settings'    => $def['storage_settings'] ?? [],
    ])->save();
    $io("Created field storage paragraph.$field_name.");
  }
  $instance = FieldConfig::loadByName('paragraph', 'datelist', $field_name);
  if (!$instance) {
    FieldConfig::create([
      'field_name'  => $field_name,
      'entity_type' => 'paragraph',
      'bundle'      => 'datelist',
      'label'       => $def['label'],
      'description' => $def['description'] ?? '',
      'required'    => $def['required'] ?? FALSE,
      'settings'    => $def['instance_settings'] ?? [],
    ])->save();
    $io("Created field instance paragraph.datelist.$field_name.");
  }
}

// Datelist form display.
$dl_form = EntityFormDisplay::load('paragraph.datelist.default');
if (!$dl_form) {
  $dl_form = EntityFormDisplay::create([
    'targetEntityType' => 'paragraph',
    'bundle' => 'datelist',
    'mode' => 'default',
    'status' => TRUE,
  ]);
}
foreach ($datelist_fields as $field_name => $def) {
  if (!$dl_form->getComponent($field_name)) {
    $widget = $def['widget'] + ['region' => 'content'];
    $dl_form->setComponent($field_name, $widget);
  }
}
$dl_form->save();
$io('Ensured datelist form display has new fields.');

// Datelist view display: hide our extra fields (rendered by template).
$dl_view = EntityViewDisplay::load('paragraph.datelist.default');
if ($dl_view) {
  foreach (array_keys($datelist_fields) as $field_name) {
    if ($dl_view->getComponent($field_name)) {
      $dl_view->removeComponent($field_name);
    }
  }
  $dl_view->save();
}

// ---------------------------------------------------------------------------
// 4. Image style 'event_card_image'.
// ---------------------------------------------------------------------------
$style = ImageStyle::load('event_card_image');
if (!$style) {
  $style = ImageStyle::create([
    'name'  => 'event_card_image',
    'label' => 'Event card (600x400)',
  ]);
  $style->addImageEffect([
    'id'     => 'image_scale_and_crop',
    'weight' => 1,
    'data'   => [
      'width'  => 600,
      'height' => 400,
      'anchor' => 'center-center',
    ],
  ]);
  $style->save();
  $io('Created image style event_card_image.');
}

// ---------------------------------------------------------------------------
// 5. Webform contact updates.
// ---------------------------------------------------------------------------
$webform = Webform::load('contact');
if ($webform) {
  $elements = $webform->getElementsDecoded() ?: [];

  $changed = FALSE;
  if (!isset($elements['workshop'])) {
    // Webform prefills from ?workshop=Title query string via #prepopulate.
    $elements = ['workshop' => [
      '#type'        => 'hidden',
      '#title'       => 'Workshop',
      '#prepopulate' => TRUE,
    ]] + $elements;
    $changed = TRUE;
  }
  if (!isset($elements['workshop_id'])) {
    $elements = ['workshop_id' => [
      '#type'        => 'hidden',
      '#title'       => 'Workshop ID',
      '#prepopulate' => TRUE,
    ]] + $elements;
    $changed = TRUE;
  }
  if (!isset($elements['workshop_date'])) {
    $elements = ['workshop_date' => [
      '#type'        => 'hidden',
      '#title'       => 'Workshop datum',
      '#prepopulate' => TRUE,
    ]] + $elements;
    $changed = TRUE;
  }
  if (!isset($elements['workshop_date_label'])) {
    $elements = ['workshop_date_label' => [
      '#type'        => 'hidden',
      '#title'       => 'Workshop datum (leesbaar)',
    ]] + $elements;
    $changed = TRUE;
  }
  if (!isset($elements['terms_accepted'])) {
    $elements['terms_accepted'] = [
      '#type'        => 'checkbox',
      '#title'       => 'Ik ga akkoord met de algemene voorwaarden',
      '#description' => '<a href="[naarhetbos:terms-pdf-url]" target="_blank" rel="noopener">Bekijk de algemene voorwaarden (PDF)</a>',
      '#description_display' => 'after',
      '#required'    => TRUE,
      '#required_error' => 'Akkoord met de algemene voorwaarden is verplicht.',
    ];
    $changed = TRUE;
  }
  if ($changed) {
    $webform->setElements($elements);
  }

  // Confirmation: inline (works inside modal). AJAX submit so the page does
  // not navigate away from the one-pager.
  $settings = $webform->getSettings();
  $settings['confirmation_type']    = 'inline';
  $settings['confirmation_title']   = 'Bedankt voor je aanmelding!';
  $settings['confirmation_message'] = '<p>We hebben je aanmelding ontvangen. Je krijgt zo direct een bevestiging per e-mail. Tot snel in het bos!</p>';
  $settings['ajax']                 = TRUE;
  $settings['form_novalidate']      = FALSE;
  $webform->setSettings($settings);

  // Email handler: extend subject and body.
  foreach ($webform->getHandlers() as $handler) {
    if ($handler->getPluginId() !== 'email') {
      continue;
    }
    $configuration = $handler->getConfiguration();
    $settings_h = $configuration['settings'] ?? [];
    // Only adjust the confirmation-style handler (sent to the submitter):
    // its to_mail references a webform submission value (the email field).
    $to_mail = (string) ($settings_h['to_mail'] ?? '');
    if (!str_starts_with($to_mail, '[webform_submission:values:')) {
      continue;
    }
    $settings_h['subject'] = 'Bevestiging aanmelding [webform_submission:values:workshop] op [webform_submission:values:workshop_date_label] – Naar het bos';
    $settings_h['body']    = <<<'HTML'
<p>Hallo [webform_submission:values:name],</p>

<p>Bedankt voor je aanmelding! Hieronder vind je de bevestiging van jouw plek.</p>

<ul>
  <li><strong>Workshop:</strong> [webform_submission:values:workshop]</li>
  <li><strong>Datum:</strong> [webform_submission:values:workshop_date_label]</li>
</ul>

<p>We sturen je kort van tevoren nog een herinnering met praktische info over locatie, tijd en parkeren. Mocht je onverhoopt verhinderd zijn, laat het ons dan zo snel mogelijk weten.</p>

<p>Je hebt aangegeven akkoord te gaan met de <a href="[naarhetbos:terms-pdf-url]">algemene voorwaarden</a>.</p>

<p>Heb je tussentijds vragen? Antwoord gerust op deze mail.</p>

<p>Tot snel in het bos!<br/>
Team Naar het bos</p>
HTML;
    $settings_h['html'] = TRUE;
    $configuration['settings'] = $settings_h;
    $handler->setConfiguration($configuration);
  }

  $webform->save();
  $io('Updated webform "contact": hidden fields, terms checkbox, mail body, inline confirmation.');
}
else {
  $io('WARNING: webform "contact" not found — skipped webform updates.');
}

// ---------------------------------------------------------------------------
// 6. Seed initial tag colours.
// ---------------------------------------------------------------------------
$initial_colors = [
  'Bosbaden'      => '#5E7C5A',
  'Bostintelingen' => '#A85B3A',
];
$term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
foreach ($initial_colors as $name => $hex) {
  $found = $term_storage->loadByProperties(['name' => $name, 'vid' => 'tags']);
  if (!$found) {
    continue;
  }
  /** @var \Drupal\taxonomy\TermInterface $term */
  $term = reset($found);
  if ($term->hasField('field_color') && $term->get('field_color')->isEmpty()) {
    $term->set('field_color', ['color' => $hex]);
    $term->save();
    $io("Set color $hex on tag '$name'.");
  }
}

// ---------------------------------------------------------------------------
// 7a. Extend field_bgcolor allowed values so editors have more control over
// the look of layout paragraphs.
// ---------------------------------------------------------------------------
$bgcolor_storage = \Drupal::entityTypeManager()
  ->getStorage('field_storage_config')
  ->load('paragraph.field_bgcolor');
if ($bgcolor_storage) {
  $current = $bgcolor_storage->getSetting('allowed_values') ?: [];
  $additions = [
    'cream'  => 'Creme',
    'sand'   => 'Zand',
    'forest' => 'Bosgroen',
  ];
  $changed_bg = FALSE;
  foreach ($additions as $value => $label) {
    if (!array_key_exists($value, $current)) {
      $current[$value] = $label;
      $changed_bg = TRUE;
    }
  }
  if ($changed_bg) {
    $bgcolor_storage->setSetting('allowed_values', $current);
    $bgcolor_storage->save();
    $io('Extended field_bgcolor allowed values: cream, sand, forest.');
  }
}

// ---------------------------------------------------------------------------
// 7. Hide the inline contact webform field on page nodes (replaced by modal).
// ---------------------------------------------------------------------------
$display = \Drupal::entityTypeManager()
  ->getStorage('entity_view_display')
  ->load('node.page.default');
if ($display && $display->getComponent('field_webform') !== NULL) {
  $display->removeComponent('field_webform');
  $display->save();
  $io('Hidden field_webform on node.page.default view display.');
}

// Also remove field_webform field from the "onepager" view, since the view
// renders it directly (independent of the entity view display).
$view = \Drupal::entityTypeManager()
  ->getStorage('view')
  ->load('onepager');
if ($view) {
  $changed_view = FALSE;
  foreach ($view->get('display') as $display_id => $display_data) {
    $fields = $display_data['display_options']['fields'] ?? NULL;
    if (is_array($fields) && isset($fields['field_webform'])) {
      unset($fields['field_webform']);
      $display_data['display_options']['fields'] = $fields;
      $view->getDisplay($display_id)['display_options']['fields'] = $fields;
      // setDisplay style — easier: write back via $view->set('display', ...).
      $changed_view = TRUE;
    }
  }
  if ($changed_view) {
    $all_displays = $view->get('display');
    foreach ($all_displays as $display_id => &$display_data) {
      $fields = $display_data['display_options']['fields'] ?? NULL;
      if (is_array($fields) && isset($fields['field_webform'])) {
        unset($display_data['display_options']['fields']['field_webform']);
      }
    }
    unset($display_data);
    $view->set('display', $all_displays);
    $view->save();
    $io('Removed field_webform from onepager view.');
  }
}

// ---------------------------------------------------------------------------
// 8. Order the one-pager sections so Contact is the last block.
// The view sorts by field_section_id ASC, so we set numeric values per node.
// ---------------------------------------------------------------------------
$desired_order = [
  'Over naar het bos'              => '1',
  'Wat is bosbaden'                => '2',
  'Bosbaden en natuurbelevenis'    => '3',
  'Contact'                        => '9',
];
$node_storage = \Drupal::entityTypeManager()->getStorage('node');
foreach ($desired_order as $title => $section_id) {
  $found = $node_storage->loadByProperties(['type' => 'page', 'title' => $title]);
  if (!$found) {
    continue;
  }
  /** @var \Drupal\node\NodeInterface $node */
  $node = reset($found);
  if ($node->hasField('field_section_id')
      && $node->get('field_section_id')->value !== $section_id) {
    $node->set('field_section_id', $section_id);
    $node->save();
    $io("Set field_section_id={$section_id} on '{$title}'.");
  }
}

// ---------------------------------------------------------------------------
// 9. Expose field_bgcolor in the layout_paragraphs paragraph form display
// so editors can pick the background colour per layout section.
// ---------------------------------------------------------------------------
$fd = EntityFormDisplay::load('paragraph.layout_paragraphs.default');
if ($fd && !$fd->getComponent('field_bgcolor')) {
  $fd->setComponent('field_bgcolor', [
    'type' => 'options_select',
    'weight' => 0,
    'region' => 'content',
    'settings' => [],
    'third_party_settings' => [],
  ]);
  $fd->save();
  $io('Added field_bgcolor to layout_paragraphs form display.');
}

$io('Done.');
