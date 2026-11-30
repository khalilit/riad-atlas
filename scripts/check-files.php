<?php

/**
 * @file
 * Checks that every file entity points to a file that exists on disk.
 *
 * A database dump holds the file records, not the files: after a restore, a
 * missing public files archive shows up here, not only as broken images.
 *
 * Usage (see `make files-check`):
 *   drush php:script scripts/check-files.php
 * Exit code 1 when at least one file is missing.
 */

$file_system = \Drupal::service('file_system');
$missing = [];
$total = 0;
foreach (\Drupal::entityTypeManager()->getStorage('file')->loadMultiple() as $file) {
  $total++;
  $path = $file_system->realpath($file->getFileUri());
  if (!$path || !is_file($path)) {
    $missing[] = $file->getFileUri();
  }
}
echo "Files checked: $total, missing: " . count($missing) . "\n";
foreach ($missing as $uri) {
  echo "  MISSING $uri\n";
}
if ($missing) {
  exit(1);
}
