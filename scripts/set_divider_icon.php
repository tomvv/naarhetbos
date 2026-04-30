<?php
/**
 * @file
 * Generates a small SVG icon for the 'divider' paragraph type and assigns it
 * via icon_uuid, matching how the other paragraph types (image/text/etc) are
 * iconified.
 */

use Drupal\file\Entity\File;
use Drupal\paragraphs\Entity\ParagraphsType;

// Simple monochrome icon: short line — leaf — short line.
$svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none" stroke="#3B3B3B" stroke-width="3" stroke-linecap="round">
  <line x1="6" y1="32" x2="22" y2="32"/>
  <line x1="42" y1="32" x2="58" y2="32"/>
  <path fill="#3B3B3B" stroke="none" d="M32 14 C26 22 22 28 24 36 C26 44 30 48 32 52 C34 48 38 44 40 36 C42 28 38 22 32 14 Z"/>
</svg>
SVG;

$dir = 'public://paragraphs_type_icon';
\Drupal::service('file_system')->prepareDirectory($dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);
$uri = $dir . '/divider.svg';
file_put_contents(\Drupal::service('file_system')->realpath($dir) . '/divider.svg', $svg);
// Actually use the stream wrapper to write so URI is canonical.
$real = \Drupal::service('file_system')->saveData($svg, $uri, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);
echo "Wrote $real\n";

// Find or create a managed file entity.
$existing = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
$file = $existing ? reset($existing) : NULL;
if (!$file) {
  $file = File::create([
    'uri' => $uri,
    'filename' => 'divider.svg',
    'status' => 1,
  ]);
  $file->save();
  echo "Created file entity {$file->id()} with uuid {$file->uuid()}\n";
} else {
  $file->setPermanent();
  $file->save();
  echo "Reused file entity {$file->id()} with uuid {$file->uuid()}\n";
}

// Assign to the paragraphs type.
$type = ParagraphsType::load('divider');
if (!$type) {
  echo "ERROR: divider paragraph type not found\n";
  return;
}
$type->set('icon_uuid', $file->uuid());
$type->save();
echo "Set icon_uuid on divider: {$file->uuid()}\n";

drupal_flush_all_caches();
echo "Done.\n";
