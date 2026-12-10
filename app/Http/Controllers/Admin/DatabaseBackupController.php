<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DatabaseBackupController extends Controller
{
    private function backupDir(): string
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public function index()
    {
        $dir = $this->backupDir();
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));

        $backups = array_map(function ($path) {
            return [
                'name' => basename($path),
                'size_kb' => round(filesize($path) / 1024, 1),
                'date' => date('d M Y, H:i', filemtime($path)),
            ];
        }, $files);

        $dbName = (string) config('database.connections.mysql.database');
        $tables = DB::select('SHOW TABLES');
        $tableCount = count($tables);

        return view('admin.backup', compact('backups', 'dbName', 'tableCount'));
    }

    public function generateSqlDump(): string
    {
        $pdo = DB::connection()->getPdo();
        $dbName = (string) config('database.connections.mysql.database');

        $out = [];
        $out[] = "-- Ninja Heroes Private Server SQL Backup";
        $out[] = "-- Database: `{$dbName}`";
        $out[] = "-- Generated: " . date('Y-m-d H:i:s');
        $out[] = "SET NAMES utf8mb4;";
        $out[] = "SET FOREIGN_KEY_CHECKS = 0;\n";

        $tablesRaw = DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        foreach ($tablesRaw as $rowObj) {
            $arr = array_values((array) $rowObj);
            $table = (string) ($arr[0] ?? '');
            if ($table === '') {
                continue;
            }

            $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $createVals = array_values($createRow);
            $createSql = $createVals[1] ?? '';

            $out[] = "-- --------------------------------------------------------";
            $out[] = "-- Table structure for `{$table}`";
            $out[] = "-- --------------------------------------------------------";
            $out[] = "DROP TABLE IF EXISTS `{$table}`;";
            $out[] = $createSql . ";\n";

            // Skip noisy ephemeral packet logs row data so backup stays fast & compact
            if (in_array($table, ['apk_incoming_logs', 'sessions', 'cache'], true)) {
                continue;
            }

            $rows = DB::table($table)->get();
            if ($rows->isEmpty()) {
                continue;
            }

            $first = (array) $rows->first();
            $colList = '`' . implode('`, `', array_keys($first)) . '`';

            foreach ($rows->chunk(150) as $chunk) {
                $tuples = [];
                foreach ($chunk as $r) {
                    $vals = [];
                    foreach ((array) $r as $v) {
                        if ($v === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($v) || is_float($v)) {
                            $vals[] = (string) $v;
                        } else {
                            $vals[] = $pdo->quote((string) $v);
                        }
                    }
                    $tuples[] = '(' . implode(', ', $vals) . ')';
                }
                $out[] = "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $tuples) . ";";
            }
            $out[] = "";
        }

        $out[] = "SET FOREIGN_KEY_CHECKS = 1;\n";
        return implode("\n", $out);
    }

    public function create(Request $request)
    {
        @set_time_limit(300);
        try {
            $sql = $this->generateSqlDump();
            $filename = 'nh_backup_' . date('Y-m-d_His') . '.sql';

            if ($request->boolean('download_direct')) {
                return response($sql, 200, [
                    'Content-Type' => 'application/sql; charset=utf-8',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                ]);
            }

            $fullPath = $this->backupDir() . DIRECTORY_SEPARATOR . $filename;
            file_put_contents($fullPath, $sql);

            return back()->with('success', "Backup database '{$filename}' berhasil disimpan!");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat backup: ' . $e->getMessage());
        }
    }

    public function download(string $filename)
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        if (!is_file($path) || !str_ends_with($safe, '.sql')) {
            abort(404);
        }
        return response()->download($path, $safe, ['Content-Type' => 'application/sql']);
    }

    public function destroy(string $filename)
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        if (is_file($path) && str_ends_with($safe, '.sql')) {
            @unlink($path);
            return back()->with('success', "File backup '{$safe}' berhasil dihapus.");
        }
        return back()->with('error', 'File backup tidak ditemukan.');
    }

    public function restore(Request $request)
    {
        @set_time_limit(300);

        $sqlContent = '';
        $sourceLabel = '';

        if ($request->hasFile('sql_file')) {
            $file = $request->file('sql_file');
            if (!$file->isValid()) {
                return back()->with('error', 'File upload tidak valid.');
            }
            $sqlContent = (string) file_get_contents($file->getRealPath());
            $sourceLabel = $file->getClientOriginalName();
        } elseif ($request->filled('saved_file')) {
            $safe = basename((string) $request->input('saved_file'));
            $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
            if (!is_file($path)) {
                return back()->with('error', 'File snapshot backup tidak ditemukan.');
            }
            $sqlContent = (string) file_get_contents($path);
            $sourceLabel = $safe;
        } else {
            return back()->with('error', 'Pilih file .sql terlebih dahulu.');
        }

        if (trim($sqlContent) === '') {
            return back()->with('error', 'Isi file SQL kosong.');
        }

        try {
            // Optional auto-backup right before restoring
            if ($request->boolean('auto_backup_first', true)) {
                $preName = 'pre_restore_' . date('Y-m-d_His') . '.sql';
                @file_put_contents($this->backupDir() . DIRECTORY_SEPARATOR . $preName, $this->generateSqlDump());
            }

            $statements = $this->splitSqlStatements($sqlContent);
            $pdo = DB::connection()->getPdo();
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');

            $executed = 0;
            foreach ($statements as $stmt) {
                $trimmed = trim($stmt);
                if ($trimmed === '') {
                    continue;
                }
                $pdo->exec($trimmed);
                $executed++;
            }

            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');

            return back()->with('success', "Database berhasil di-restore dari '{$sourceLabel}' ({$executed} query dijalankan)!");
        } catch (\Throwable $e) {
            try {
                DB::connection()->getPdo()->exec('SET FOREIGN_KEY_CHECKS = 1;');
            } catch (\Throwable $e2) {
            }
            return back()->with('error', 'Gagal restore SQL: ' . $e->getMessage());
        }
    }

    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buf = '';
        $len = strlen($sql);
        $inQuote = null; // "'", '"', '`'

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($inQuote !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buf .= $sql[++$i];
                    continue;
                }
                if ($ch === $inQuote) {
                    if ($i + 1 < $len && $sql[$i + 1] === $inQuote) {
                        $buf .= $sql[++$i];
                        continue;
                    }
                    $inQuote = null;
                }
                continue;
            }

            // Line comments (-- or #)
            if (($ch === '-' && $next === '-') || $ch === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            // Block comments /* ... */ (skip MySQL conditional comments /*! ... */ too cleanly)
            if ($ch === '/' && $next === '*') {
                $i += 2;
                while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++; // skip '/'
                continue;
            }

            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $inQuote = $ch;
                $buf .= $ch;
                continue;
            }

            if ($ch === ';') {
                $trimmed = trim($buf);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        if (trim($buf) !== '') {
            $statements[] = trim($buf);
        }

        return $statements;
    }
}

