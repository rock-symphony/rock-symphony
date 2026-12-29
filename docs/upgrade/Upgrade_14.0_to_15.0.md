Upgrade guide 14.0 to 15.0
==========================

1. Replace any direct use of `sfFinder`, `sfGlobToRegex`, and `sfNumberCompare`
   with `Symfony\Component\Finder\Finder` / `Symfony\Component\Finder\Glob`
   (or the `RockSymphony\Util\Finder` adapter).
   Version 15.0 removes `lib/util/sfFinder.class.php` and adds `symfony/finder`
   (`^6.0|^7.0|^8.0`).

2. Update any calls to `sfFilesystem::mirror()` or `sfBaseTask::installDir()`
   to pass a `RockSymphony\Util\Finder` instance instead of `sfFinder`.

3. Upgrade the Rock Symphony dependency:

   ```bash
   composer require rock-symphony/rock-symphony:^15.0
   ```
