<?php

/**
 * @file
 * Deletes the demo content shipped by the riad_demo_content recipe, and only it.
 *
 * Usage (see `make demo-reset`):
 *   drush php:script recipes/riad_demo_content/scripts/reset.php [-- --dry-run]
 *
 * Each entity is identified by the UUID found in content/<type>/<uuid>.yml.
 * Anything else (real content, other terms, the service categories that belong
 * to the riad_service_categories recipe) is never listed, so never deleted.
 *
 * The deletions are planned first, then executed (or only printed with
 * --dry-run), so the preview is exactly what a real run does:
 * - a demo room cited by a service that stays is kept;
 * - a media or term still used by a node that stays (real content, or a demo
 *   room kept for the reason above) is kept;
 * - a file still used by a media that stays is kept;
 * - the Hero blocks of the internal pages (block_content) and their paragraphs
 *   are site structure, not demo content: they are KEPT, with their pictures
 *   (a block placement is configuration that depends on its block: deleting
 *   the block would also delete the placement).
 * "Stays" means: every node and paragraph that is not planned for deletion.
 */

use Drupal\Component\Serialization\Yaml;

$dry_run = in_array('--dry-run', $extra ?? [], TRUE);
$content_dir = dirname(__DIR__) . '/content';
$repository = \Drupal::service('entity.repository');
$file_usage = \Drupal::service('file.usage');

// 1. Read the demo UUIDs from the recipe files, load what exists on the site.
$demo = ['node' => [], 'block_content' => [], 'paragraph' => [], 'media' => [], 'file' => [], 'taxonomy_term' => []];
foreach (glob($content_dir . '/*/*.yml') as $path) {
  $meta = Yaml::decode(file_get_contents($path))['_meta'] ?? [];
  if (isset($meta['uuid'], $meta['entity_type'], $demo[$meta['entity_type']])) {
    $demo[$meta['entity_type']][$meta['uuid']] = $meta['bundle'] ?? NULL;
  }
}
$existing = [];
foreach ($demo as $type => $items) {
  foreach ($items as $uuid => $bundle) {
    $entity = $repository->loadEntityByUuid($type, $uuid);
    if (!$entity) {
      continue;
    }
    if ($bundle !== NULL && $entity->bundle() !== $bundle) {
      echo "SKIP $type $uuid: unexpected bundle {$entity->bundle()}\n";
      continue;
    }
    $existing[$type][(int) $entity->id()] = $entity;
  }
}

// Queries "which nodes outside this set point at this entity?".
$node_fields = [
  'taxonomy_term' => ['room_types' => ['field_room_type'], 'amenities' => ['field_amenities']],
  'media' => ['*' => ['field_main_image', 'field_gallery']],
  'node' => ['room' => ['field_rooms']],
];
$referenced_by_other_nodes = function ($entity, array $deleted_nids) use ($node_fields): bool {
  $type = $entity->getEntityTypeId();
  $fields = $node_fields[$type][$entity->bundle()] ?? $node_fields[$type]['*'] ?? [];
  foreach ($fields as $field) {
    $query = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition($field, $entity->id());
    if ($deleted_nids) {
      $query->condition('nid', $deleted_nids, 'NOT IN');
    }
    if ($query->count()->execute() > 0) {
      return TRUE;
    }
  }
  return FALSE;
};

// 2. Plan. Nodes first: start from all demo nodes and protect, until nothing
// changes, those cited by a node that stays.
$plan = ['node' => [], 'paragraph' => [], 'media' => [], 'file' => [], 'taxonomy_term' => []];
$kept = [];
$deleted_nids = array_keys($existing['node'] ?? []);
do {
  $changed = FALSE;
  foreach ($deleted_nids as $i => $nid) {
    if ($referenced_by_other_nodes($existing['node'][$nid], $deleted_nids)) {
      $kept[] = "node {$existing['node'][$nid]->label()}: cited by content that stays";
      unset($deleted_nids[$i]);
      $changed = TRUE;
    }
  }
  $deleted_nids = array_values($deleted_nids);
} while ($changed);
foreach ($deleted_nids as $nid) {
  $plan['node'][$nid] = $existing['node'][$nid];
}
// Paragraphs are composite: Entity Reference Revisions only queues them for
// deletion when their host goes (the queue runs on cron), so delete the ones
// hosted by the demo nodes explicitly, right after the nodes, to leave no
// orphan behind. Those hosted by the Hero blocks stay with their block.
foreach ($existing['paragraph'] ?? [] as $pid => $paragraph) {
  if ($paragraph->get('parent_type')->value === 'node') {
    $plan['paragraph'][$pid] = $paragraph;
  }
  else {
    $kept[] = "paragraph {$paragraph->bundle()} #$pid: belongs to a Hero block (site structure)";
  }
}
foreach ($existing['block_content'] ?? [] as $block) {
  $kept[] = "block_content {$block->label()}: site structure";
}
$planned_pids = array_keys($plan['paragraph']);

// Is this media used by a paragraph that stays?
$used_by_kept_paragraph = function ($entity) use ($planned_pids): bool {
  $query = \Drupal::entityQuery('paragraph')->accessCheck(FALSE)->condition('field_image', $entity->id());
  if ($planned_pids) {
    $query->condition('id', $planned_pids, 'NOT IN');
  }
  return $query->count()->execute() > 0;
};

// Media and terms: kept while a node or a paragraph that stays points at them.
foreach (['media', 'taxonomy_term'] as $type) {
  foreach ($existing[$type] ?? [] as $id => $entity) {
    if ($referenced_by_other_nodes($entity, $deleted_nids) || ($type === 'media' && $used_by_kept_paragraph($entity))) {
      $kept[] = "$type {$entity->label()}: used by content that stays";
    }
    else {
      $plan[$type][$id] = $entity;
    }
  }
}

// Files: kept while any entity other than a media planned for deletion uses them.
foreach ($existing['file'] ?? [] as $id => $file) {
  $used_elsewhere = FALSE;
  foreach ($file_usage->listUsage($file) as $by_type) {
    foreach ($by_type as $user_type => $by_id) {
      foreach (array_keys($by_id) as $user_id) {
        if (!($user_type === 'media' && isset($plan['media'][(int) $user_id]))) {
          $used_elsewhere = TRUE;
        }
      }
    }
  }
  if ($used_elsewhere) {
    $kept[] = "file {$file->label()}: used by content that stays";
  }
  else {
    $plan['file'][$id] = $file;
  }
}

// 3. Execute (or print), in dependency order.
$counts = [];
foreach ($plan as $type => $entities) {
  foreach ($entities as $entity) {
    echo ($dry_run ? 'WOULD DELETE ' : 'DELETE ') . "$type {$entity->label()}\n";
    if (!$dry_run) {
      $entity->delete();
    }
    $counts[$type] = ($counts[$type] ?? 0) + 1;
  }
}
foreach ($kept as $message) {
  echo "KEEP $message\n";
}
echo ($dry_run ? 'Dry run. ' : '') . 'Entities ' . ($dry_run ? 'concerned' : 'deleted') . ': ' . json_encode($counts) . '; kept: ' . count($kept) . "\n";
