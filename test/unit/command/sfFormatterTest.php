<?php

/*
 * This file is part of the symfony package.
 * (c) Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

require_once(__DIR__.'/../../bootstrap/unit.php');

$t = new lime_test(4);

// Explicit max line size
$formatter = new sfFormatter(40);
$t->is($formatter->excerpt(str_repeat('a', 50)), str_repeat('a', 18).'...'.str_repeat('a', 18), '__construct() respects an explicit max line size');

// Default size when TERM is unset (avoids invoking tput)
$previousTerm = getenv('TERM');
putenv('TERM');
$formatter = new sfFormatter();
$t->is($formatter->excerpt(str_repeat('a', 77)), str_repeat('a', 77), '__construct() defaults to 78 when TERM is unset');
$t->is($formatter->excerpt(str_repeat('a', 80)), str_repeat('a', 37).'...'.str_repeat('a', 37), '__construct() truncates at 78 when TERM is unset');

// Default size when TERM is empty string
putenv('TERM=');
$formatter = new sfFormatter();
$t->is($formatter->excerpt(str_repeat('a', 80)), str_repeat('a', 37).'...'.str_repeat('a', 37), '__construct() defaults to 78 when TERM is empty');

if (false !== $previousTerm)
{
  putenv('TERM='.$previousTerm);
}
else
{
  putenv('TERM');
}
