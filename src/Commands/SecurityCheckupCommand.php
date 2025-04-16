<?php

namespace SecurityCheckup\Commands;

use Illuminate\Console\Command;
use SecurityCheckup\Services\PermissionChecker;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class SecurityCheckupCommand extends Command
{
    protected $signature = 'security:checkup {--fix : Attempt to fix permissions}';
    protected $description = 'Perform security checks for file permissions and accessibility';

    public function handle(PermissionChecker $checker)
    {
        $this->info('Starting Laravel Security Checkup...');

        // Check file permissions
        $this->checkPermissions($checker);

        // Check public accessibility
        $this->checkPublicAccess($checker);

        $this->checkVendorPermissions();

        $this->info('Security checkup completed!');
    }

    protected function checkPermissions(PermissionChecker $checker)
    {
        $this->info("\nChecking file permissions...");

        $results = $checker->checkFilePermissions();
        $hasIssues = false;

        // Check read-only files
        $this->line("\nRead-only files check:");
        foreach ($results['read_only_files'] ?? [] as $file => $data) {
            if (!$data['secure']) {
                $hasIssues = true;
                $this->error("File {$file} is writable (Permission: {$data['permission']})");
                if ($this->option('fix')) {
                    chmod($file, 0444);
                    $this->info("Fixed: Set {$file} to read-only (0444)");
                }
            } else {
                $this->info("File {$file} is secure (Permission: {$data['permission']})");
            }
        }

        // Check protected directories
        $this->line("\nProtected directories check:");
        foreach ($results['protected_directories'] ?? [] as $dir => $data) {
            if (!$data['secure']) {
                $hasIssues = true;
                $this->error("Directory {$dir} has insecure permissions (Permission: {$data['permission']})");
                if ($this->option('fix')) {
                    chmod(base_path($dir), 0755);
                    $this->info("Fixed: Set {$dir} to secure permissions (0755)");
                }
            } else {
                $this->info("Directory {$dir} is secure (Permission: {$data['permission']})");
            }
        }

        // Check writable directories
        $this->line("\nWritable directories check:");
        foreach ($results['writable_directories'] ?? [] as $dir => $data) {
            if (!$data['secure']) {
                $hasIssues = true;
                $this->error("Directory {$dir} is not writable (Permission: {$data['permission']})");
                if ($this->option('fix')) {
                    chmod(base_path($dir), 0775);
                    $this->info("Fixed: Set {$dir} to writable permissions (0775)");
                }
            } else {
                $this->info("Directory {$dir} has correct writable permissions (Permission: {$data['permission']})");
            }
        }

        if (!$hasIssues) {
            $this->info("\nAll file permissions are properly configured!");
        }
    }

    protected function checkPublicAccess(PermissionChecker $checker)
    {
        $this->info("\nChecking public accessibility of protected directories...");

        $results = $checker->checkPublicAccessibility();
        $hasIssues = false;

        foreach ($results['public_access'] ?? [] as $dir => $data) {
            if ($data['accessible']) {
                $hasIssues = true;
                $this->error("Directory {$dir} is publicly accessible (Status: {$data['status_code']})");
                $this->warn("Action required: Add deny rule for {$dir} in your web server configuration");
            } else {
                $this->info("Directory {$dir} is not publicly accessible");
            }
        }

        if (!$hasIssues) {
            $this->info("\nAll protected directories are properly secured from public access!");
        }
    }

    public function checkVendorPermissions()
    {
        $vendorPath = base_path('vendor');

        if (!is_dir($vendorPath)) {
            $this->error("Vendor folder does not exist. Run 'composer install' first.");
            return 1;
        }

        $this->info("Checking permissions in: $vendorPath\n");

        $errors = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($vendorPath)
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();

            if ($item->isDir()) {
                $perms = substr(sprintf('%o', fileperms($path)), -3);
                if ($perms != '755') {
                    if ($this->option('fix')) {
                        chmod($path, 0775);
                    }
                    else
                    {
                        $errors[] = "Directory: $path has permission $perms (expected 755)";
                    }
                }
            } elseif ($item->isFile()) {
                $perms = substr(sprintf('%o', fileperms($path)), -3);
                if ($perms != '644') {
                    if ($this->option('fix')) {
                        chmod($path, 0644);
                    }else
                    {
                        $errors[] = "File: $path has permission $perms (expected 644)";
                    }
                }
            }
        }

        if (count($errors)) {
            $this->warn("Permission mismatches found:\n");
            foreach ($errors as $error) {
                $this->line($error);
            }
        } else {
            $this->info("✅ All vendor files and folders have correct permissions.");
        }

        return 0;
    }
}
