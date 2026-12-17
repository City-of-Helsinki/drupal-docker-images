<?php

declare(strict_types=1);

namespace Tests\Shared;

use PHPUnit\Framework\Attributes\DataProvider;

class FileExistsTest extends TestBase {

  #[DataProvider(methodName: 'fileData')]
  public function testEntrypoints(string $path, bool $shouldExist) : void {
      $this->assertEquals($shouldExist, file_exists($path));
  }

  public static function fileData() : array {
    return [
      ['/usr/local/bin/drush-deploy-entrypoint', TRUE],
      ['/usr/local/bin/cron-entrypoint', TRUE],
      ['/usr/local/bin/entrypoint', TRUE],
      ['/usr/local/bin/post-db-replace', TRUE],
      ['/usr/local/etc/php-fpm.d/www.conf', TRUE],
      // The official image's pool overrides must be removed.
      ['/usr/local/etc/php-fpm.d/zz-docker.conf', FALSE],
      ['/usr/local/etc/php-fpm.d/docker.conf', FALSE],
      ['/usr/local/etc/php/php.ini', TRUE],
    ];
  }

}
