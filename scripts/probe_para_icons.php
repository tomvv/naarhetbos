<?php
use Drupal\paragraphs\Entity\ParagraphsType;
foreach (['datelist','image','layout_paragraphs','text','divider'] as $id) {
  $t = ParagraphsType::load($id);
  if (!$t) { echo "$id: missing\n"; continue; }
  $uuid = $t->get('icon_uuid');
  echo "$id: icon_uuid=" . ($uuid ?: '(none)') . "\n";
  if ($uuid) {
    $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uuid' => $uuid]);
    foreach ($files as $f) {
      echo "    -> " . $f->getFileUri() . " (" . $f->getFilename() . ")\n";
    }
  }
}
