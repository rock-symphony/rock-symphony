Upgrade guide 14.0 to 15.0
==========================

1. Replace any direct use of `sfFinder`, `sfGlobToRegex`, and `sfNumberCompare`
   with `Symfony\Component\Finder\Finder` / `Symfony\Component\Finder\Glob`
   (or the `RockSymphony\Util\Finder` adapter).
   Version 15.0 removes `lib/util/sfFinder.class.php` and adds `symfony/finder`
   (`^6.0|^7.0|^8.0`).

   If migrating to `RockSymphony\Util\Finder`, note the renamed and removed methods:
   - `sfFinder::type('file'|'dir'|'any')` → `Finder::files()`, `Finder::dirs()`, `Finder::any()`
   - `not_name()` → `notName()`
   - `mindepth()` / `maxdepth()` → `minDepth()` / `maxDepth()`
   - `ignore_version_control()` → `ignoreVersionControl()`
   - `follow_link()` → `followLinks()`
   - `sort_by_name()` → `sortByName()`
   - Dropped: `exec()`, `sort_by_type()`

2. Update any calls to `sfFilesystem::mirror()` or `sfBaseTask::installDir()`
   to pass a `RockSymphony\Util\Finder` instance instead of `sfFinder`.

3. If you subclass `sfValidation`, note that the protected helper methods
   `sfValidation::getFinder()` and `sfValidation::getApplications()` have been
   removed. Use `RockSymphony\Util\Finder` or `Symfony\Component\Finder\Finder`
   directly instead.

4. Upgrade the Rock Symphony dependency:

   ```bash
   composer require rock-symphony/rock-symphony:^15.0
   ```
