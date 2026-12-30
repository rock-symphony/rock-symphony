<?php

/*
 * This file is part of the symfony package.
 * (c) Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

require_once(__DIR__.'/../../bootstrap/unit.php');

$t = new lime_test(11);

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

  // First optional miss in prod: checks paths once and remembers the miss in memory
  $t->is($configCache->checkConfig('modules/demo/config/generator.yml', true), null, '->checkConfig() returns null for missing optional config');
  $t->is($appCfg->getConfigPathsCalls, 1, '->checkConfig() calls getConfigPaths() on first optional miss');

  // Second optional miss on same instance: hits in-memory negative cache (0 extra lookups)
  $t->is($configCache->checkConfig('modules/demo/config/generator.yml', true), null, '->checkConfig() returns null on repeated optional check');
  $t->is($appCfg->getConfigPathsCalls, 1, '->checkConfig() skips getConfigPaths() on repeated optional check in same request');

  $t->is(glob($cacheDir.'/*'), array(), '->checkConfig() does not write files for missing optional configs');

  // Non-optional call for the same path must still throw sfConfigurationException
  try
  {
    $configCache->checkConfig('modules/demo/config/generator.yml', false);
    $t->fail('->checkConfig() with $optional=false still throws for a remembered missing config');
  }
  catch (sfConfigurationException $e)
  {
    $t->pass('->checkConfig() with $optional=false still throws for a remembered missing config');
  }

  // Fresh sfConfigCache instance (next request): looks again, so newly added files are found
  $appCfg->getConfigPathsCalls = 0;
  $configCache2 = new sfConfigCache($appCfg);
  $configCache2->checkConfig('modules/demo/config/generator.yml', true);
  $t->is($appCfg->getConfigPathsCalls, 1, 'fresh sfConfigCache looks for missing optional configs again');

  $configCache2->clear();
  $configCache2->checkConfig('modules/demo/config/generator.yml', true);
  $t->is($appCfg->getConfigPathsCalls, 2, '->clear() resets remembered missing configs');

  // Cache files removed by another process must not be returned
  $cacheFile = $configCache2->getCacheName('config/demo.yml');
  file_put_contents($cacheFile, '<?php ');
  $t->is($configCache2->checkConfig('config/demo.yml', true), $cacheFile, '->checkConfig() returns an existing cache file');
  unlink($cacheFile);
  $t->is($configCache2->checkConfig('config/demo.yml', true), null, '->checkConfig() does not return a cache file deleted by another process');

  // A cache file written after a remembered miss is used
  file_put_contents($cacheFile, '<?php ');
  $t->is($configCache2->checkConfig('config/demo.yml', true), $cacheFile, '->checkConfig() returns a cache file created after a remembered miss');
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
