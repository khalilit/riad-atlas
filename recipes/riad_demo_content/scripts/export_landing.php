<?php

/**
 * @file
 * Exports the demo landing page(s) and hero blocks, with their paragraphs,
 * into content/ (default content format).
 *
 * Usage: drush php:script recipes/riad_demo_content/scripts/export_landing.php
 *
 * Why not simply `drush content:export`: the core exporter only turns
 * entity_reference, file and image fields into portable references (UUIDs).
 * Paragraph fields (entity_reference_revisions) would be exported as numeric
 * IDs of this site, useless on another one. This script exports each
 * paragraph with its dependencies (media, files), exports the host, then
 * rewrites the host's paragraph fields as UUID references and drops the
 * numeric parent_id of the paragraphs (Drupal sets it again on import).
 */

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\DefaultContent\Exporter;

$exporter = \Drupal::service(Exporter::class);
$dir = dirname(__DIR__) . '/content';
$etm = \Drupal::entityTypeManager();

$hosts = array_merge(
  $etm->getStorage('node')->loadByProperties(['type' => 'landing_page']),
  $etm->getStorage('block_content')->loadByProperties(['type' => 'hero_block']),
);

$read = fn(string $type, string $uuid) => Yaml::decode(file_get_contents("$dir/$type/$uuid.yml"));
$write = fn(string $type, string $uuid, array $data) => file_put_contents("$dir/$type/$uuid.yml", Yaml::encode($data));

foreach ($hosts as $host) {
  $depends = [];
  $replacements = [];
  foreach ($host->getFieldDefinitions() as $name => $definition) {
    if ($definition->getType() !== 'entity_reference_revisions') {
      continue;
    }
    foreach ($host->get($name)->referencedEntities() as $delta => $paragraph) {
      $exporter->exportWithDependencies($paragraph, $dir);
      $data = $read('paragraph', $paragraph->uuid());
      unset($data['default']['parent_id']);
      $write('paragraph', $paragraph->uuid(), $data);
      $replacements[$name][$delta] = ['entity' => $paragraph->uuid()];
      $depends[$paragraph->uuid()] = 'paragraph';
    }
  }
  $exporter->exportToFile($host, $dir);
  $type = $host->getEntityTypeId();
  $data = $read($type, $host->uuid());
  foreach ($replacements as $name => $items) {
    $data['default'][$name] = array_values($items);
  }
  $data['_meta']['depends'] = ($data['_meta']['depends'] ?? []) + $depends;
  $write($type, $host->uuid(), $data);
  echo "Exported $type {$host->label()} with " . count($depends) . " paragraph(s)\n";
}
