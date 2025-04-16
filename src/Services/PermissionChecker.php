<?php

namespace SecurityCheckup\Services;

class PermissionChecker
{
    public function checkFilePermissions()
    {
        $config = config('security-checkup');
        $results = [];

        // Check read-only files
        foreach ($config['read_only_files'] as $file) {
            if (file_exists($file)) {
                $permission = substr(sprintf('%o', fileperms($file)), -4);
                $isWritable = is_writable($file);
                $results['read_only_files'][$file] = [
                    'permission' => $permission,
                    'is_writable' => $isWritable,
                    'secure' => !$isWritable,
                ];
            }
        }

        // Check protected directories
        foreach ($config['protected_directories'] as $dir) {
            $path = base_path($dir);
            if (file_exists($path)) {
                $permission = substr(sprintf('%o', fileperms($path)), -4);
                $results['protected_directories'][$dir] = [
                    'permission' => $permission,
                    'secure' => $this->isDirectorySecure($path),
                ];
            }
        }

        // Check protected files
        foreach ($config['protected_files'] as $file) {
            $path = base_path($file);
            if (file_exists($path)) {
                $permission = substr(sprintf('%o', fileperms($path)), -4);
                $results['protected_files'][$file] = [
                    'permission' => $permission,
                    'secure' => $this->isFileSecure($path),
                ];
            }
        }

        // Check writable directories
        foreach ($config['writable_directories'] as $dir) {
            $path = base_path($dir);
            if (file_exists($path)) {
                $permission = substr(sprintf('%o', fileperms($path)), -4);
                $isWritable = is_writable($path);
                $results['writable_directories'][$dir] = [
                    'permission' => $permission,
                    'is_writable' => $isWritable,
                    'secure' => $isWritable,
                ];
            }
        }

        return $results;
    }

    protected function isDirectorySecure($path)
    {
        $permission = fileperms($path) & 0777;
        return $permission <= 0755; // More restrictive than 0755 is considered secure
    }

    protected function isFileSecure($path)
    {
        $permission = fileperms($path) & 0777;
        return $permission <= 0644; // More restrictive than 0644 is considered secure
    }

    public function checkPublicAccessibility()
    {
        $config = config('security-checkup');
        $results = [];

        // Check if protected directories are accessible via HTTP
        foreach ($config['protected_directories'] as $dir) {
            $url = rtrim(url('/'), '/') . '/' . ltrim($dir, '/');
            $results['public_access'][$dir] = $this->checkUrlAccessibility($url);
        }

        return $results;
    }

    protected function checkUrlAccessibility($url)
    {
        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->get($url, ['http_errors' => false]);
            return [
                'accessible' => $response->getStatusCode() == 200,
                'status_code' => $response->getStatusCode(),
            ];
        } catch (\Exception $e) {
            return [
                'accessible' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
