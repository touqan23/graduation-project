<?php

namespace App\Actions\Admin;

use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupDatabaseAction
{
    public function execute(): string
    {
        $fileName = 'db-backup-' . now()->format('Y-m-d_H-i-s') . '.sql';
        $tempPath = storage_path("app/temp/{$fileName}");

        try {
            if (! file_exists(dirname($tempPath))) {
                mkdir(dirname($tempPath), 0755, true);
            }

            $dbConnection = config('database.default');
            $dbHost       = config("database.connections.{$dbConnection}.host");
            $dbPort       = config("database.connections.{$dbConnection}.port");
            $dbName       = config("database.connections.{$dbConnection}.database");
            $dbUser       = config("database.connections.{$dbConnection}.username");
            $dbPass       = config("database.connections.{$dbConnection}.password");

            $command = "PGPASSWORD=\"{$dbPass}\" pg_dump -h {$dbHost} -p {$dbPort} -U {$dbUser} -d {$dbName} -F p > \"{$tempPath}\"";

            exec($command, $output, $returnVar);

            if ($returnVar !== 0 || ! file_exists($tempPath) || filesize($tempPath) === 0) {
                throw new \Exception("Database dump command failed with exit code {$returnVar}");
            }

            // 4. رفع الملف إلى AWS S3
            $s3Path      = "backups/" . $fileName;
            $fileContent = file_get_contents($tempPath);

            $uploaded = Storage::disk('s3')->put($s3Path, $fileContent, 'private');

            if (! $uploaded) {
                throw new \Exception("Failed to upload the backup file to AWS S3 bucket.");
            }

            // 5. حذف الملف المؤقت المحلي بعد النجاح
            @unlink($tempPath);

            // 6. تسجيل العملية بنجاح للأدمن في activity_log
            activity('admin_action')
                ->causedBy(auth()->user())
                ->withProperties([
                    's3_path'   => $s3Path,
                    'disk'      => 's3',
                    'file_size' => strlen($fileContent),
                    'ip'        => request()->ip(),
                ])
                ->log("تم إنشاء نسخة احتياطية لقاعدة البيانات بنجاح ورفعها إلى S3 ({$s3Path})");

            return $s3Path;

        } catch (Throwable $e) {
            // ضمان حذف الملف المؤقت في حال حدوث أي خطأ
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }

            // تسجيل خطأ النظام في activity_log
            activity('system_error')
                ->causedBy(auth()->user())
                ->withProperties([
                    'action' => self::class,
                    'error'  => $e->getMessage(),
                    'trace'  => $e->getTraceAsString(),
                ])
                ->log("فشل عملية إنشاء النسخة الاحتياطية لقاعدة البيانات ورفعها إلى S3: {$e->getMessage()}");

            throw $e;
        }
    }
}
