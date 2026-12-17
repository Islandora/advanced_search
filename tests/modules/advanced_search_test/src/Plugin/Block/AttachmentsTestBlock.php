<?php

namespace Drupal\advanced_search_test\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Block that attaches a library and drupalSettings, like a facet widget.
 */
#[Block(
  id: 'advanced_search_test_attachments',
  admin_label: new TranslatableMarkup('Advanced Search attachments test block'),
)]
class AttachmentsTestBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    return [
      '#markup' => '<span data-advanced-search-test>Attachments test block</span>',
      '#attached' => [
        'library' => ['advanced_search_test/attachments_test'],
        'drupalSettings' => [
          'advancedSearchTest' => ['rendered' => TRUE],
        ],
      ],
      '#cache' => ['max-age' => 0],
    ];
  }

}
