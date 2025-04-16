# laravel-security-checkup
**Laravel Security Checkup** - A security auditing package that scans file permissions, verifies sensitive files/directories (`.env`, `storage`, `vendor`) aren't exposed, and checks for common misconfigurations. Includes auto-fix (`--fix` flag) for permission issues. Run `php artisan security:checkup` to harden your Laravel app.
