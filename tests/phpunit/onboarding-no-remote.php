<?php
namespace tests\framework;

use tangible\hub;
use tangible\onboarding;

/**
 * register_wizard($plugin, ['remote' => false]): a plugin that promises never
 * to contact tangible.one (a wordpress.org plugin with a "no outbound HTTP"
 * guarantee). Its setup offers nothing that would, and delivers nothing.
 */
class Onboarding_No_Remote_TestCase extends \WP_UnitTestCase {

  private $plugin;
  private $requests = [];
  private $plugins;

  function setUp(): void {
    parent::setUp();
    $this->plugins = \tangible\framework::$state->plugins ?? [];
    \tangible\framework::$state->plugins = [];
    $this->plugin = \tangible\framework\register_plugin([
      'name' => 'offlinetest', 'title' => 'Offline Test', 'setting_prefix' => 'offlinetest',
    ]);
    onboarding\register_wizard($this->plugin, [ 'remote' => false ]);
    // Free, as a wordpress.org build is (the updater stub in connect.php reads this).
    update_option('offlinetest_distribution', 'free', false);
    add_filter('pre_http_request', function ($pre, $args, $url) {
      $this->requests[] = $url;
      return new \WP_Error('offline', 'no network in tests');
    }, 10, 3);
  }

  function tearDown(): void {
    \tangible\framework::$state->plugins = $this->plugins;
    foreach (['offlinetest_distribution', 'tangible_onboarding_state__offlinetest',
              'tangible_onboarding_state__site', onboarding\CONSENT_OUTBOX, onboarding\STEWARD_OPTION,
              onboarding\ONBOARDED_OPTION, onboarding\SITE_RELATIONSHIP_REPORT] as $o) delete_option($o);
    onboarding\wizard_args('offlinetest', [ 'remote' => false ]);
    remove_all_filters('pre_http_request');
    remove_all_filters('tangible_onboarding_done');
    $_POST = [];
    $this->requests = [];
    parent::tearDown();
  }

  private function plan() {
    return onboarding\resolve_plan('offlinetest', onboarding\build_facts('offlinetest'));
  }

  function test_remote_defaults_to_true() {
    $this->assertFalse(onboarding\wizard_is_remote('offlinetest'));
    $this->assertTrue(onboarding\wizard_is_remote('never-registered'));
    $other = \tangible\framework\register_plugin([ 'name' => 'onlinetest', 'title' => 'Online Test' ]);
    onboarding\register_wizard($other);
    $this->assertTrue(onboarding\wizard_is_remote('onlinetest'));
  }

  function test_welcome_has_no_connect_card_and_no_steward_question() {
    ob_start(); onboarding\render_welcome($this->plugin); $html = ob_get_clean();
    $this->assertStringNotContainsString('answer:connect', $html);
    $this->assertStringNotContainsString('tangible.one', $html);
    // The steward question is off for every wizard until something acts on it (ASK_STEWARD).
    $this->assertStringNotContainsString('steward_client', $html);

    // A Connect answer posted anyway (a stale form) does nothing.
    wp_set_current_user(self::factory()->user->create([ 'role' => 'administrator' ]));
    $before = onboarding\pending_redirect();   // a static: earlier tests may have set it
    $this->assertNull(onboarding\handle_step_submission('offlinetest', [ 'step' => 'welcome', 'do' => 'answer:connect' ]));
    $this->assertSame($before, onboarding\pending_redirect(), 'no grant started');
  }

  function test_never_asks_about_usage_data_or_release_notes() {
    // The facts default to asking both; a remote=false plugin asks neither.
    $facts = onboarding\build_facts('offlinetest');
    $this->assertSame('ask', $facts->ask['telemetry_extended']);
    $this->assertSame('ask', $facts->ask['marketing']);
    $this->assertSame(['welcome', 'done'], array_column($this->plan()['steps'], 'id'));
    $this->assertNotContains('usage', array_column($this->plan()['rail'], 'id'));

    onboarding\mark('offlinetest', 'welcome', 'done');
    $done = $this->plan()['steps'][0];
    $this->assertFalse($done['submit_in_body']);
    ob_start(); ($done['render'])($this->plugin); $html = ob_get_clean();
    $this->assertStringNotContainsString('marketing_email', $html);
    $this->assertStringNotContainsString('tgbl-optin', $html);
  }

  function test_no_consent_delivery_goes_through_it() {
    // Another plugin's unsynced, deliverable answers sit in the site-wide outbox.
    onboarding\record_consent_answer('telemetry_extended', 'granted', 'wording v1');
    onboarding\set_steward('client');
    onboarding\attempt_consent_sync($this->plugin);
    onboarding\deliver_site_answers();
    $this->assertSame([], $this->requests);
    $this->assertFalse(get_option(onboarding\CONSENT_OUTBOX)['telemetry_extended']['synced']);
  }

  function test_it_gives_the_site_no_hub_of_its_own() {
    $this->assertFalse(hub\is_enabled());
    $online = \tangible\framework\register_plugin([ 'name' => 'onlinehub', 'title' => 'Online Hub' ]);
    onboarding\register_wizard($online);
    $this->assertTrue(hub\is_enabled(), 'another plugin\'s wizard still brings it');
    delete_option('tangible_onboarding_state__onlinehub');
  }

  function test_exit_url_leads_out_of_setup() {
    // No Hub on this site: the dashboard, never a Hub page that is not there.
    $this->assertSame(admin_url(), onboarding\exit_url($this->plugin));
    $this->assertFalse(onboarding\exits_to_hub($this->plugin));

    onboarding\wizard_args('offlinetest', [ 'remote' => false, 'exit_url' => admin_url('admin.php?page=offlinetest') ]);
    $this->assertSame(admin_url('admin.php?page=offlinetest'), onboarding\exit_url($this->plugin));
    onboarding\mark('offlinetest', 'welcome', 'done');
    $done = $this->plan()['steps'][0];
    $this->assertSame(admin_url('admin.php?page=offlinetest'), $done['redirect_to']);

    wp_set_current_user(self::factory()->user->create([ 'role' => 'administrator' ]));
    ob_start(); onboarding\render_wizard($this->plugin); $html = ob_get_clean();
    $this->assertStringContainsString('href="' . esc_url(admin_url('admin.php?page=offlinetest')) . '">Exit setup', $html);
    $this->assertStringNotContainsString(hub\PAGE, $html);
  }

  function test_the_whole_wizard_makes_no_http_request() {
    wp_set_current_user(self::factory()->user->create([ 'role' => 'administrator' ]));
    onboarding\record_consent_answer('marketing', 'granted', 'another plugin\'s wording');
    $seen = [];
    for ($i = 0; $i < 10; $i++) {
      ob_start(); onboarding\render_wizard($this->plugin); ob_end_clean();
      $current = $this->plan()['current'];
      if ($current === null) break;
      $seen[] = $current;
      $_POST = $current === 'welcome' ? [ 'steward_client' => '1' ] : [];
      $this->assertSame($current, onboarding\handle_step_submission('offlinetest', [ 'step' => $current, 'do' => 'continue' ]));
      $_POST = [];
    }
    $this->assertSame(['welcome', 'done'], $seen);
    $this->assertNull($this->plan()['current']);
    // A posted steward answer is not recorded while the question is off (ASK_STEWARD).
    $this->assertNull(onboarding\get_steward());
    $this->assertSame([], $this->requests, 'no pre_http_request during the wizard');
  }
}
