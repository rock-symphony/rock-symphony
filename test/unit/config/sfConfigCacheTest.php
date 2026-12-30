<?php

/*
 * This file is part of the symfony package.
 * (c) Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

require_once(__DIR__.'/../../bootstrap/unit.php');

$t = new lime_test(8);

class ProjectConfiguration extends sfProjectConfiguration
{
}

$tmpDir = sys_get_temp_dir().'/sf_config_cache_test_'.uniqid('', true);
$cacheDir = $tmpDir.'/cache/app/prod/config';
mkdir($cacheDir, 0755, true);

try
{
  $appCfg = new class('prod', false, $tmpDir) extends sfApplicationConfiguration {
    public int $getConfigPathsCalls = 0;
    public function getApplication(): string { return 'app'; }
    public function initConfiguration(): void {}
    public function getConfigPaths(string $configPath): array
    {
      $this->getConfigPathsCalls++;
      return array();
    }
  };

  sfConfig::set('sf_debug', false);
  sfConfig::set('sf_test', false);
  sfConfig::set('sf_config_cache_dir', $cacheDir);

  $configCache = new sfConfigCache($appCfg);

  // First optional miss in prod: checks paths once and writes a .missing marker
  $t->is($configCache->checkConfig('modules/demo/config/generator.yml', true), null, '->checkConfig() returns null for missing optional config');
  $t->is($appCfg->getConfigPathsCalls, 1, '->checkConfig() calls getConfigPaths() on first optional miss');

  // Second optional miss on same instance: hits in-memory negative cache (0 extra lookups)
  $t->is($configCache->checkConfig('modules/demo/config/generator.yml', true), null, '->checkConfig() returns null on repeated optional check');
  $t->is($appCfg->getConfigPathsCalls, 1, '->checkConfig() skips getConfigPaths() on repeated optional check in same request');

  // Fresh sfConfigCache instance (next request): hits on-disk .missing marker (0 extra lookups)
  $configCache2 = new sfConfigCache($appCfg);
  $t->is($configCache2->checkConfig('modules/demo/config/generator.yml', true), null, 'fresh sfConfigCache hits on-disk missing marker for optional config');
  $t->is($appCfg->getConfigPathsCalls, 1, 'fresh sfConfigCache skips getConfigPaths() when .missing marker exists');

  // Non-optional call for the same path must still throw sfConfigurationException
  try
  {
    $configCache2->checkConfig('modules/demo/config/generator.yml', false);
    $t->fail('->checkConfig() with $optional=false still throws for cached missing config');
  }
  catch (sfConfigurationException $e)
  {
    $t->pass('->checkConfig() with $optional=false still throws for cached missing config');
  }

  // clear() removes .missing markers and resets in-memory cache
  $configCache2->clear();
  $configCache2->checkConfig('modules/demo/config/generator.yml', true);
  $t->is($appCfg->getConfigPathsCalls, 3, '->clear() removes .missing markers and resets in-memory cache');
}
finally
{
  sfToolkit::clearDirectory($cacheDir);
  @rmdir($cacheDir);
  @rmdir($tmpDir.'/cache/app/prod');
  @rmdir($tmpDir.'/cache/app');
  @rmdir($tmpDir.'/cache');
  @rmdir($tmpDir);
}
