<?php
/*
 * Keeps session files in app/data/sessions instead of the server's /tmp, which the host empties
 * whenever PHP restarts (that signed everyone out). Load this before config.php, which starts the session.
 * Falls back to the server's own location when the folder cannot be used.
 */
(static function (): void {
    $directory = __DIR__ . '/data/sessions';
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        return;
    }
    if (!is_writable($directory)) {
        return;
    }
    ini_set('session.save_path', $directory);
    // The system's own clean-up only covers its default folder: let PHP remove files idle for over 12 hours
    ini_set('session.gc_maxlifetime', (string) (12 * 60 * 60));
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '200');
})();
