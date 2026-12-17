<?php

namespace Drupal\Tests\advanced_search\Functional;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\RoleInterface;

/**
 * Tests the controller that renders blocks via AJAX.
 *
 * @group advanced_search
 */
class AjaxBlocksControllerTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'advanced_search',
    'advanced_search_test',
    'block',
    'views',
    'search_api',
    'search_api_solr',
    'facets',
    'facets_summary',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests that inaccessible blocks are not returned to anonymous users.
   */
  public function testBlockAccessIsEnforced(): void {
    $public_block = $this->drupalPlaceBlock('system_powered_by_block', [
      'id' => 'public_block',
      'label' => 'Public block content',
      'label_display' => TRUE,
    ]);
    $restricted_block = $this->drupalPlaceBlock('system_powered_by_block', [
      'id' => 'restricted_block',
      'label' => 'Restricted block content',
      'label_display' => TRUE,
    ]);
    $restricted_block->setVisibilityConfig('user_role', [
      'id' => 'user_role',
      'roles' => [
        RoleInterface::AUTHENTICATED_ID => RoleInterface::AUTHENTICATED_ID,
      ],
      'negate' => FALSE,
      'context_mapping' => [
        'user' => '@user.current_user_context:current_user',
      ],
    ])->save();

    $response = $this->getHttpClient()->post($this->buildUrl(
      Url::fromRoute('advanced_search.ajax.blocks')
    ), [
      'form_params' => [
        'link' => '/',
        'blocks' => [
          $public_block->id() => '.public-block',
          $restricted_block->id() => '.restricted-block',
        ],
      ],
      'http_errors' => FALSE,
    ]);

    $this->assertSame(200, $response->getStatusCode());
    $body = (string) $response->getBody();
    $this->assertStringContainsString('Public block content', $body);
    $this->assertStringNotContainsString('Restricted block content', $body);
    $this->assertStringNotContainsString('.restricted-block', $body);
  }

  /**
   * Tests that refreshed blocks keep their attachments.
   *
   * The response must include the block's drupalSettings and must not resend
   * libraries that the page reports as already loaded. Resending core
   * libraries such as jQuery and core/drupal resets the page's JavaScript
   * and leaves AJAX throbbers on screen.
   */
  public function testAttachmentsRespectAjaxPageState(): void {
    $block = $this->drupalPlaceBlock('advanced_search_test_attachments', [
      'id' => 'attachments_test',
    ]);

    $response = $this->getHttpClient()->post($this->buildUrl(
      Url::fromRoute('advanced_search.ajax.blocks')
    ), [
      'form_params' => [
        'link' => '/',
        'blocks' => [
          $block->id() => '#block-attachments-test',
        ],
        'ajax_page_state' => [
          'libraries' => UrlHelper::compressQueryParameter('core/drupal.ajax'),
        ],
      ],
      'http_errors' => FALSE,
    ]);

    $this->assertSame(200, $response->getStatusCode());
    $commands = json_decode((string) $response->getBody(), TRUE);
    $this->assertIsArray($commands);

    $settings = [];
    $scripts = [];
    foreach ($commands as $command) {
      if ($command['command'] === 'settings') {
        $settings = array_replace_recursive($settings, $command['settings']);
      }
      if ($command['command'] === 'add_js') {
        foreach ($command['data'] as $script) {
          $scripts[] = $script['src'];
        }
      }
    }

    // The block's drupalSettings are included in the response.
    $this->assertTrue($settings['advancedSearchTest']['rendered'] ?? FALSE, 'The block drupalSettings were sent.');

    // The block's own library is sent because the page doesn't have it yet.
    $this->assertNotEmpty(array_filter($scripts, fn ($src) => str_contains($src, 'advanced_search_test.js')), 'The block library was sent.');

    // Libraries the page already has are not sent again.
    foreach (['/jquery/jquery', '/core/misc/drupal.js', '/core/misc/ajax.js', '/once/once'] as $loaded) {
      $this->assertEmpty(array_filter($scripts, fn ($src) => str_contains($src, $loaded)), "Already loaded script $loaded was not sent again.");
    }
  }

}
