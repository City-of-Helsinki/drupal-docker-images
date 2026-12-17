<?php

declare(strict_types=1);

namespace Tests\Shared;

use PHPUnit\Framework\Attributes\DataProvider;

abstract class PhpTestBase extends TestBase {

  #[DataProvider(methodName: 'extensionNames')]
  public function testExtension(string $extension) : void {
    $this->assertTrue(extension_loaded($extension));
  }

  public function testIgBinary() : void {
    $file = '/usr/local/etc/php/conf.d/10_igbinary.ini';

    $this->assertTrue(file_exists($file));
    $contents = file_get_contents($file);

    // Make sure igbinary is the default apc serializer.
    $this->assertStringContainsString('apc.serializer=igbinary', $contents);
    $this->assertEquals('igbinary', ini_get('apc.serializer'));
  }

  public function testExtensionsLoadWithoutWarnings() : void {
    // Loading an extension twice, or one that is missing, prints a warning.
    exec('php -v 2>&1', $output, $returnCode);
    $this->assertEquals(0, $returnCode);
    $this->assertStringNotContainsString('Warning', implode("\n", $output));
  }

  public function testPhpFpmDaemonizes() : void {
    // /entrypoints/20-php.sh starts php-fpm in the background.
    $this->assertMatchesRegularExpression('/NOTICE: \tdaemonize = yes$/m', implode("\n", $this->getPhpFpmConfigDump()));
  }

  public static function extensionNames() : array {
    return [
      ['json'],
      ['igbinary'],
      ['apcu'],
      ['curl'],
      ['mbstring'],
      ['openssl'],
      ['pdo'],
      ['redis'],
      ['sodium'],
      ['ctype'],
      ['zend opcache'],
      ['tokenizer'],
      ['xml'],
      ['simplexml'],
      ['imagick'],
      ['gd'],
      ['zip'],
      ['bcmath'],
      ['sockets'],
      ['pdo_mysql'],
      ['dom'],
      ['fileinfo'],
      ['iconv'],
      ['xmlreader'],
      ['xmlwriter'],
    ];
  }

  public function testUploadProgressDisabled() : void {
    $this->assertFalse(filter_var(ini_get('session.upload_progress.enabled'), FILTER_VALIDATE_BOOLEAN));
  }

  public function testExposePhpDisabled() : void {
    $this->assertFalse(filter_var(ini_get('expose_php'), FILTER_VALIDATE_BOOLEAN));
  }

  public function testPhpVersion() {
    $actual = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $this->assertTrue(version_compare(static::$phpVersion, $actual, 'eq'));
  }

  public function testLatestSecurityRelease() : void {
    $branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $json = file_get_contents(
      "https://www.php.net/releases/index.php?json&version=$branch&max=20",
      FALSE,
      stream_context_create(['http' => ['timeout' => 10]]),
    );
    $this->assertNotFalse($json, 'Could not fetch the PHP releases from php.net.');
    $security = [];
    foreach (json_decode($json, TRUE, flags: JSON_THROW_ON_ERROR) as $version => $release) {
      if (in_array('security', $release['tags'] ?? [], TRUE)) {
        $security[] = (string) $version;
      }
    }
    $this->assertNotEmpty($security, "php.net lists no security releases for PHP $branch.");
    usort($security, 'version_compare');
    $latest = end($security);
    $this->assertTrue(
      version_compare(PHP_VERSION, $latest, '>='),
      'PHP ' . PHP_VERSION . " is older than the security release $latest.",
    );
  }

  /**
   * Gets the effective php-fpm www pool settings.
   *
   * @return array
   *   The pool settings, keyed by setting name.
   */
  private function getPhpFpmPoolSettings() : array {
    $settings = [];
    $section = NULL;
    foreach ($this->getPhpFpmConfigDump() as $line) {
      if (preg_match('/NOTICE: \[(\w+)\]$/', $line, $matches)) {
        $section = $matches[1];
      }
      elseif ($section === 'www' && preg_match('/NOTICE: \t(\S+) = (.*)$/', $line, $matches)) {
        $settings[$matches[1]] = $matches[2];
      }
    }
    $this->assertNotEmpty($settings, 'Could not parse php-fpm config dump.');
    return $settings;
  }

  /**
   * Dumps the effective php-fpm config.
   *
   * @return string[]
   *   The output lines of php-fpm -tt.
   */
  private function getPhpFpmConfigDump() : array {
    // Add notice log level to get the config.
    $conf = sys_get_temp_dir() . '/php-fpm-dump.conf';
    file_put_contents($conf, "include=/usr/local/etc/php-fpm.conf\n[global]\nlog_level = notice\n");

    exec(sprintf('php-fpm -tt -y %s 2>&1', escapeshellarg($conf)), $output, $returnCode);
    $this->assertEquals(0, $returnCode, implode("\n", $output));
    return $output;
  }

  #[DataProvider(methodName: 'phpFpmPoolSettings')]
  public function testPhpFpmPoolSetting(string $setting, string $expectedValue) : void {
    $settings = $this->getPhpFpmPoolSettings();
    $this->assertArrayHasKey($setting, $settings);
    $this->assertEquals($expectedValue, $settings[$setting]);
  }

  abstract public static function phpFpmPoolSettings();

}
