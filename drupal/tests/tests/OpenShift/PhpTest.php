<?php

declare(strict_types=1);

namespace Tests\OpenShift;

class PhpTest extends \Tests\Shared\PhpTestBase {

  public function testXdebugDisabled() : void {
    // Xdebug slows down every request. It's only installed in the
    // drupal-web image.
    $this->assertFalse(extension_loaded('xdebug'));
  }

  public static function phpFpmPoolSettings() : array {
    return [
      ['pm', 'dynamic'],
      ['pm.max_children', '60'],
      ['pm.start_servers', '15'],
      ['pm.min_spare_servers', '15'],
      ['pm.max_spare_servers', '45'],
      ['pm.max_requests', '500'],
    ];
  }

}
