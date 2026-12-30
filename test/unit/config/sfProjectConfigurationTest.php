<?php

/*
 * This file is part of the symfony package.
 * (c) Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

require_once(__DIR__.'/../../bootstrap/unit.php');

$t = new lime_test(13);

class ProjectConfiguration extends sfProjectConfiguration
{
  public function setup(): void
  {
    $this->enablePlugins(['sfConfigPlugin']);
    $this->setPluginPath('sfConfigPlugin', $this->rootDir.'/lib/plugins/sfConfigPlugin');
  }
}

$configuration = new ProjectConfiguration(__DIR__.'/../../functional/fixtures');

// ->setPlugins() ->disablePlugins() ->enablePlugins() ->enableAllPluginsExcept()
$t->diag('->setPlugins() ->disablePlugins() ->enablePlugins() ->enableAllPluginsExcept()');

foreach (array('setPlugins', 'disablePlugins', 'enablePlugins', 'enableAllPluginsExcept') as $method)
{
  try
  {
    $configuration->$method(array());
    $t->fail('->'.$method.'() throws an exception if called too late');
  }
  catch (Exception $e)
  {
    $t->pass('->'.$method.'() throws an exception if called too late');
  }
}

class ProjectConfiguration2 extends sfProjectConfiguration
{
  public function setup(): void
  {
    $this->enablePlugins(['sfI18NPlugin', 'sfConfigPlugin']);
  }
}

$configuration = new ProjectConfiguration2(__DIR__.'/../../functional/fixtures');
$t->is_deeply($configuration->getPlugins(), array('sfI18NPlugin', 'sfConfigPlugin'), '->enablePlugins() can enable plugins passed as arguments instead of array');

// ->__construct()
$t->diag('->__construct()');

class ProjectConfiguration3 extends sfProjectConfiguration
{
  public function setup(): void
  {
    $this->enablePlugins(['NonExistantPlugin']);
  }
}

try
{
  $configuration = new ProjectConfiguration3(__DIR__ . '/../../functional/fixtures');
  $t->fail('->__construct() throws an exception if a non-existant plugin is enabled');
}
catch (Exception $e)
{
  $t->pass('->__construct() throws an exception if a non-existant plugin is enabled');
}

// ->getAllPluginPaths() fast scandir & symlink/dotfile/invalidation semantics
$t->diag('->getAllPluginPaths()');
$tmpProj = sys_get_temp_dir().'/sf_proj_cfg_test_'.uniqid('', true);
mkdir($tmpProj.'/plugins/fooPlugin', 0755, true);
mkdir($tmpProj.'/plugins/.hiddenPlugin', 0755, true);
mkdir($tmpProj.'/plugins/notAPlug', 0755, true);
file_put_contents($tmpProj.'/plugins/filePlugin', 'not a dir');
mkdir($tmpProj.'/ext_target', 0755, true);
symlink($tmpProj.'/ext_target', $tmpProj.'/plugins/linkedPlugin');
mkdir($tmpProj.'/override_dir', 0755, true);

try
{
  $projCfg = new class($tmpProj) extends sfProjectConfiguration {};
  $paths = $projCfg->getAllPluginPaths();
  $resolvedPlugins = realpath($tmpProj.'/plugins');
  $t->is($paths['fooPlugin'] ?? null, $resolvedPlugins.DIRECTORY_SEPARATOR.'fooPlugin', '->getAllPluginPaths() discovers *Plugin directories');
  $t->is($paths['linkedPlugin'] ?? null, $resolvedPlugins.DIRECTORY_SEPARATOR.'linkedPlugin', '->getAllPluginPaths() follows symlinked *Plugin directories keeping symlink basename');
  $t->ok(!isset($paths['.hiddenPlugin']) && !isset($paths['notAPlug']) && !isset($paths['filePlugin']), '->getAllPluginPaths() skips dotfiles, non-*Plugin dirs, and files');

  $projCfg->setPluginPath('fooPlugin', $tmpProj.'/override_dir');
  $pathsAfterOverride = $projCfg->getAllPluginPaths();
  $t->is($pathsAfterOverride['fooPlugin'] ?? null, realpath($tmpProj.'/override_dir'), '->setPluginPath() invalidates cached getAllPluginPaths()');

  // sfApplicationConfiguration loads configuration.php BEFORE loadPlugins()
  $t->diag('sfApplicationConfiguration configuration.php load order');
  $cacheCfgDir = $tmpProj.'/cache/benchapp/prod/config';
  mkdir($cacheCfgDir, 0755, true);
  file_put_contents(
    $cacheCfgDir.'/configuration.php',
    '<?php return '.var_export(array('getPluginPaths' => array($resolvedPlugins.DIRECTORY_SEPARATOR.'fooPlugin')), true).';'
  );
  file_put_contents($cacheCfgDir.'/config_settings.yml.php', '<?php ');
  file_put_contents($cacheCfgDir.'/config_app.yml.php', '<?php ');

  $appCfg = new class('prod', false, $tmpProj) extends sfApplicationConfiguration {
    public int $scanCalls = 0;
    public function getApplication(): string { return 'benchapp'; }
    public function setup(): void { $this->enablePlugins(['fooPlugin']); }
    public function getAllPluginPaths(): array { $this->scanCalls++; return parent::getAllPluginPaths(); }
  };
  $t->is($appCfg->scanCalls, 0, 'sfApplicationConfiguration loads configuration.php before loadPlugins() and skips disk plugin scan');
  $t->is($appCfg->getPluginPaths(), array($resolvedPlugins.DIRECTORY_SEPARATOR.'fooPlugin'), 'sfApplicationConfiguration uses cached plugin paths from configuration.php');

  mkdir($tmpProj.'/alt_cache/altapp/prod/config', 0755, true);
  file_put_contents(
    $tmpProj.'/alt_cache/altapp/prod/config/configuration.php',
    '<?php return '.var_export(array('getPluginPaths' => array(), 'getControllerDirs' => array('demo' => array('/optimized' => false))), true).';'
  );
  $altCfg = new class('prod', false, $tmpProj) extends sfApplicationConfiguration {
    public function getApplication(): string { return 'altapp'; }
    public function configure(): void { $this->setCacheDir($this->getRootDir().'/alt_cache'); }
    public function initConfiguration(): void {}
  };
  $t->is($altCfg->getControllerDirs('demo'), array('/optimized' => false), 'sfApplicationConfiguration loads configuration.php from a cache dir set in configure()');
}
finally
{
  @unlink($tmpProj.'/plugins/linkedPlugin');
  @unlink($tmpProj.'/plugins/filePlugin');
  @rmdir($tmpProj.'/plugins/fooPlugin');
  @rmdir($tmpProj.'/plugins/.hiddenPlugin');
  @rmdir($tmpProj.'/plugins/notAPlug');
  @rmdir($tmpProj.'/plugins');
  @rmdir($tmpProj.'/ext_target');
  @rmdir($tmpProj.'/override_dir');
  @unlink($tmpProj.'/cache/benchapp/prod/config/configuration.php');
  @unlink($tmpProj.'/cache/benchapp/prod/config/config_settings.yml.php');
  @unlink($tmpProj.'/cache/benchapp/prod/config/config_app.yml.php');
  @rmdir($tmpProj.'/cache/benchapp/prod/config');
  @rmdir($tmpProj.'/cache/benchapp/prod');
  @rmdir($tmpProj.'/cache/benchapp');
  @rmdir($tmpProj.'/cache');
  sfToolkit::clearDirectory($tmpProj.'/alt_cache');
  @rmdir($tmpProj.'/alt_cache');
  @rmdir($tmpProj);
}
