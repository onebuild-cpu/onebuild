<#
.SYNOPSIS
    Patch keamanan & reliabilitas untuk onebuild-cpu/onebuild @ HEAD 354c92a.
    Mencakup SEMUA temuan High yang terkonfirmasi (H1-H5) + M7 (batas memori
    gambar) + M8 (kompatibilitas PHP 8.3).

.DESCRIPTION
    Setiap patch DIVERIFIKASI langsung terhadap kode sumber repo (bukan
    disalin mentah dari laporan audit lama), dengan `php -l` dijalankan
    setelah tiap perubahan untuk memastikan tidak ada syntax error.

    H1 - Semua token API ditolak 401 (ApiTokenAuth.php: token_hash hilang di SELECT)
    H2 - bin/install.php gagal di database kosong (splitSqlStatements tidak quote-aware)
    H3 - entity_relations dibuat dua kali dengan skema berbeda (013 vs 014)
    H4 - Admin (bukan hanya root) bisa menyimpan query custom -> stored XSS
    H5 - Upload Media Library gagal di instalasi baru (kolom updated_at tak ada)
    M7 - Gambar kecil beresolusi raksasa menghabiskan memori GD
    M8 - \Pdo\Mysql::ATTR_INIT_COMMAND fatal error di PHP < 8.4

.NOTES
    - Semua blok kode PHP di bawah memakai here-string SINGLE-QUOTE (@' ... '@),
      bukan double-quote. Ini disengaja: PowerShell tidak melakukan ekspansi
      variabel ATAU escape backtick sama sekali di dalam single-quote here-string,
      sehingga $sql, $i, \n, \x, dll di kode PHP selalu lolos apa adanya tanpa
      risiko tercampur dengan sintaks escape PowerShell.
    - Jalankan -DryRun dulu untuk melihat apa yang AKAN diubah tanpa menulis apa pun.
    - Script idempotent: aman dijalankan berkali-kali; patch yang sudah
      terpasang akan dilewati (bukan di-double-apply).
    - Backup otomatis dibuat di .patch-backup-<timestamp>/ sebelum menulis.
    - Jika php.exe tersedia di PATH, setiap file akan di-lint (php -l) setelah
      diubah; jika lint gagal, file tersebut dikembalikan dari backup dan
      script berhenti.
    - TIDAK membuat branch git baru, commit, atau push. Modifikasi langsung di
      working directory tempat script dijalankan (jalankan dari root repo).

.PARAMETER DryRun
    Tampilkan apa yang akan diubah tanpa benar-benar menulis file.

.PARAMETER RepoRoot
    Path ke root repo onebuild. Default: direktori tempat script ini dijalankan.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\onebuild-critical-patch-v2.ps1 -DryRun
    powershell -ExecutionPolicy Bypass -File .\onebuild-critical-patch-v2.ps1
#>

[CmdletBinding()]
param(
    [switch]$DryRun,
    [string]$RepoRoot = (Get-Location).Path
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

# ----------------------------------------------------------------------------
# Util
# ----------------------------------------------------------------------------

$script:ChangedFiles = @()
$script:SkippedFiles = @()
$script:FailedFiles  = @()
$script:BackupDir    = $null

function Write-Section($title) {
    Write-Host ""
    Write-Host "=== $title ===" -ForegroundColor Cyan
}

function Write-Ok($msg)   { Write-Host "  [OK]   $msg" -ForegroundColor Green }
function Write-Skip($msg) { Write-Host "  [SKIP] $msg" -ForegroundColor Yellow }
function Write-Fail($msg) { Write-Host "  [FAIL] $msg" -ForegroundColor Red }
function Write-Info($msg) { Write-Host "  [..]   $msg" -ForegroundColor Gray }

function Get-PhpExe {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    return $null
}
$script:PhpExe = Get-PhpExe
if (-not $script:PhpExe) {
    Write-Host "Peringatan: 'php' tidak ditemukan di PATH. Lint (php -l) akan dilewati." -ForegroundColor Yellow
    Write-Host "Script tetap akan menerapkan patch, tapi tidak ada verifikasi sintaks otomatis." -ForegroundColor Yellow
}

function Test-PhpSyntax($path) {
    if (-not $script:PhpExe) { return $true }
    $result = & $script:PhpExe -l $path 2>&1
    return ($LASTEXITCODE -eq 0)
}

function Backup-File($relPath) {
    $full = Join-Path $RepoRoot $relPath
    if (-not (Test-Path $full)) { return }
    if (-not $script:BackupDir) {
        $ts = Get-Date -Format "yyyyMMdd-HHmmss"
        $script:BackupDir = Join-Path $RepoRoot ".patch-backup-$ts"
        if (-not $DryRun) { New-Item -ItemType Directory -Path $script:BackupDir -Force | Out-Null }
        Write-Info "Backup folder: $($script:BackupDir)"
    }
    $destDir = Join-Path $script:BackupDir (Split-Path $relPath -Parent)
    if (-not $DryRun) {
        if ($destDir -and -not (Test-Path $destDir)) { New-Item -ItemType Directory -Path $destDir -Force | Out-Null }
        Copy-Item -Path $full -Destination (Join-Path $script:BackupDir $relPath) -Force
    }
}

function Restore-FileFromBackup($relPath) {
    if (-not $script:BackupDir) { return }
    $src = Join-Path $script:BackupDir $relPath
    $dst = Join-Path $RepoRoot $relPath
    if (Test-Path $src) {
        Copy-Item -Path $src -Destination $dst -Force
        Write-Info "Dikembalikan dari backup: $relPath"
    }
}

<#
.SYNOPSIS
  Terapkan satu patch teks (cari-ganti persis, harus unik) ke sebuah file.
  Idempotent: jika $OldString sudah tidak ada tapi $NewString sudah ada,
  dianggap sudah terpasang -> skip. Jika keduanya tidak ketemu -> gagal
  (kemungkinan file sudah berubah dari versi yang diharapkan).
#>
function Apply-TextPatch {
    param(
        [string]$RelPath,
        [string]$OldString,
        [string]$NewString,
        [string]$Label
    )

    $full = Join-Path $RepoRoot $RelPath
    if (-not (Test-Path $full)) {
        Write-Fail "$Label -> file tidak ditemukan: $RelPath"
        $script:FailedFiles += $RelPath
        return
    }

    $content = Get-Content -Path $full -Raw -Encoding UTF8

    # Deteksi line ending asli file (CRLF vs LF), lalu normalisasi semuanya ke
    # LF untuk pencocokan, supaya patch tetap berhasil walau $OldString/$NewString
    # di script ini ditulis dengan LF sementara file di disk memakai CRLF (umum
    # terjadi di Windows karena git core.autocrlf atau editor seperti VS Code/Notepad++).
    $usesCrlf = $content.Contains("`r`n")

    $contentLf    = $content.Replace("`r`n", "`n")
    $oldStringLf  = $OldString.Replace("`r`n", "`n")
    $newStringLf  = $NewString.Replace("`r`n", "`n")

    if ($contentLf.Contains($newStringLf)) {
        Write-Skip "$Label -> sudah terpasang sebelumnya, dilewati"
        $script:SkippedFiles += $RelPath
        return
    }

    if (-not $contentLf.Contains($oldStringLf)) {
        Write-Fail "$Label -> pola lama tidak ditemukan di $RelPath (file mungkin sudah berubah dari versi yang diharapkan; lewati patch ini secara manual)"
        $script:FailedFiles += $RelPath
        return
    }

    if ($DryRun) {
        Write-Ok "$Label -> AKAN diterapkan (dry run, tidak menulis apa pun)"
        return
    }

    Backup-File $RelPath

    $newContentLf = $contentLf.Replace($oldStringLf, $newStringLf)
    # Kembalikan ke CRLF jika file aslinya memang CRLF, supaya format file
    # konsisten dan tidak membuat diff git penuh perubahan line-ending.
    if ($usesCrlf) {
        $newContent = $newContentLf.Replace("`n", "`r`n")
    } else {
        $newContent = $newContentLf
    }
    [System.IO.File]::WriteAllText($full, $newContent, (New-Object System.Text.UTF8Encoding($false)))

    if ($full.EndsWith('.php')) {
        if (-not (Test-PhpSyntax $full)) {
            Write-Fail "$Label -> php -l GAGAL setelah patch, mengembalikan file asli"
            Restore-FileFromBackup $RelPath
            $script:FailedFiles += $RelPath
            return
        }
    }

    Write-Ok "$Label"
    $script:ChangedFiles += $RelPath
}

Write-Host "onebuild-cpu/onebuild - Critical Hardening Patch (v2)" -ForegroundColor White
Write-Host "Target: HEAD 354c92a | Repo root: $RepoRoot"
if ($DryRun) { Write-Host "MODE: DRY RUN (tidak ada file yang akan diubah)" -ForegroundColor Yellow }

# ----------------------------------------------------------------------------
# H1 - ApiTokenAuth.php: token_hash hilang dari SELECT -> semua token ditolak
# ----------------------------------------------------------------------------
Write-Section "H1: ApiTokenAuth.php - token_hash hilang dari SELECT"

$h1Old = @'
            'SELECT id, name, scopes_json, allowed_entities_json, rate_limit_per_min, revoked_at,
                    (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
             FROM api_tokens
'@

$h1New = @'
            'SELECT id, name, token_hash, scopes_json, allowed_entities_json, rate_limit_per_min, revoked_at,
                    (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
             FROM api_tokens
'@

Apply-TextPatch -RelPath "app/Services/ApiTokenAuth.php" -Label "Tambahkan token_hash ke kolom SELECT" -OldString $h1Old -NewString $h1New

# ----------------------------------------------------------------------------
# H2 - bin/install.php: splitSqlStatements tidak quote-aware
# ----------------------------------------------------------------------------
Write-Section "H2: bin/install.php - parser SQL tidak quote-aware + tidak strip BOM"

$h2Old = @'
function splitSqlStatements(string $sql): array {
    $delimiter = ';';
    $statements = [];
    $current = '';
    $len = strlen($sql);
    $i = 0;
    while ($i < $len) {
        // Cek DELIMITER di awal baris (abaikan spasi/tab/komentar sebelumnya)
        $rest = substr($sql, $i);
        if (preg_match('/^\s*DELIMITER\s+(\S+)/i', $rest, $m)) {
            // Flush statement yang sedang dikumpulkan
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            $delimiter = $m[1];
            $i += strlen($m[0]);
            continue;
        }
        $dlen = strlen($delimiter);
        if (substr($sql, $i, $dlen) === $delimiter) {
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            $i += $dlen;
            continue;
        }
        $current .= $sql[$i];
        $i++;
    }
    $trimmed = trim($current);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}
'@

$h2New = @'
function splitSqlStatements(string $sql): array {
    // Hapus BOM UTF-8 di awal file, jika ada (migrasi 014 dan berkas lain yang
    // disimpan oleh editor Windows sering membawa BOM ini).
    if (substr($sql, 0, 3) === "\xEF\xBB\xBF") {
        $sql = substr($sql, 3);
    }

    $delimiter = ';';
    $statements = [];
    $current = '';
    $len = strlen($sql);
    $i = 0;

    // State quote: null = di luar string, atau salah satu dari ' " `
    $quoteChar = null;

    while ($i < $len) {
        $ch = $sql[$i];

        // Di dalam string literal: salin apa adanya sampai ketemu penutup,
        // dan jangan proses DELIMITER atau pemisah statement di sini.
        if ($quoteChar !== null) {
            $current .= $ch;
            if ($ch === '\\' && $quoteChar !== '`' && $i + 1 < $len) {
                // escape char (mis. \' atau \") ikut disalin, lalu lompat 2 karakter
                $current .= $sql[$i + 1];
                $i += 2;
                continue;
            }
            if ($ch === $quoteChar) {
                // Quote ganda (''  atau "" atau ``) berarti literal quote, bukan penutup
                if ($i + 1 < $len && $sql[$i + 1] === $quoteChar) {
                    $current .= $sql[$i + 1];
                    $i += 2;
                    continue;
                }
                $quoteChar = null;
            }
            $i++;
            continue;
        }

        // Komentar baris: -- ... atau # ... sampai akhir baris
        if (($ch === '-' && substr($sql, $i, 2) === '--') || $ch === '#') {
            $nl = strpos($sql, "\n", $i);
            if ($nl === false) {
                $i = $len;
            } else {
                $current .= substr($sql, $i, $nl - $i + 1);
                $i = $nl + 1;
            }
            continue;
        }

        // Komentar blok: /* ... */
        if ($ch === '/' && substr($sql, $i, 2) === '/*') {
            $end = strpos($sql, '*/', $i + 2);
            if ($end === false) {
                $i = $len;
            } else {
                $current .= substr($sql, $i, $end - $i + 2);
                $i = $end + 2;
            }
            continue;
        }

        // Masuk ke string literal
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quoteChar = $ch;
            $current .= $ch;
            $i++;
            continue;
        }

        // Cek DELIMITER di awal baris (abaikan spasi/tab/komentar sebelumnya)
        $rest = substr($sql, $i);
        if (preg_match('/^\s*DELIMITER\s+(\S+)/i', $rest, $m)) {
            // Flush statement yang sedang dikumpulkan
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            $delimiter = $m[1];
            $i += strlen($m[0]);
            continue;
        }

        $dlen = strlen($delimiter);
        if (substr($sql, $i, $dlen) === $delimiter) {
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            $i += $dlen;
            continue;
        }

        $current .= $ch;
        $i++;
    }

    $trimmed = trim($current);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}
'@

Apply-TextPatch -RelPath "bin/install.php" -Label "Ganti splitSqlStatements() dengan versi quote-aware + strip BOM" -OldString $h2Old -NewString $h2New

# ----------------------------------------------------------------------------
# H3 - entity_relations dibuat dua kali (013 vs 014) dengan skema berbeda
# ----------------------------------------------------------------------------
Write-Section "H3: migrasi 013 - hapus duplikasi tabel entity_relations"

$h3Old = @'
CREATE TABLE IF NOT EXISTS `entity_relations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_entity_id` BIGINT UNSIGNED NOT NULL,
  `target_entity_id` BIGINT UNSIGNED NOT NULL,
  `relation_type` ENUM('one_to_many', 'many_to_one', 'many_to_many') NOT NULL DEFAULT 'many_to_one',
  `fk_column` VARCHAR(64) NOT NULL,
  `on_delete_rule` ENUM('RESTRICT', 'CASCADE', 'SET_NULL') NOT NULL DEFAULT 'RESTRICT',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rel_source` (`source_entity_id`),
  KEY `idx_rel_target` (`target_entity_id`),
  CONSTRAINT `fk_rel_source` FOREIGN KEY (`source_entity_id`) REFERENCES `entity_schemas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rel_target` FOREIGN KEY (`target_entity_id`) REFERENCES `entity_schemas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_tokens` (
'@

$h3New = @'
-- entity_relations TIDAK dibuat di sini.
-- Tabel ini didefinisikan di 014_entity_relations.sql dengan skema
-- (parent_table/child_table/parent_column/child_column) yang dipakai oleh
-- EntitySchemaRegistry.php, QueryCompiler.php, dan EntityWriter.php.
-- Migrasi ini sebelumnya membuat tabel entity_relations dengan skema lain
-- (source_entity_id/target_entity_id) yang tidak dipakai kode manapun, dan
-- karena CREATE TABLE IF NOT EXISTS, itu membuat 014 menjadi no-op dan
-- seluruh query relasi dinamis gagal dengan "Unknown column".

CREATE TABLE IF NOT EXISTS `api_tokens` (
'@

Apply-TextPatch -RelPath "database/migrations/013_dynamic_entities.sql" -Label "Hapus blok CREATE TABLE entity_relations (skema lama) dari 013" -OldString $h3Old -NewString $h3New

Write-Info "Untuk database yang SUDAH terlanjur di-install dengan skema lama (013 menang),"
Write-Info "jalankan setelah patch ini: php bin/fix_relations_table.php"
Write-Info "(script ini sudah ada di repo dan skemanya sudah benar - tidak diubah oleh patch ini)"

# ----------------------------------------------------------------------------
# H4 - AdminQueryController: admin (bukan hanya root) bisa simpan query custom
# ----------------------------------------------------------------------------
Write-Section "H4: AdminQueryController.php - batasi store()/update() ke root"

$h4StoreOld = @'
    public function store(): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
'@

$h4StoreNew = @'
    public function store(): void
    {
        // Menyimpan query custom bisa menghasilkan <script> yang tampil dengan
        // nonce CSP sah lewat shortcode di Site Page. Dibatasi ke root saja.
        $this->requireRoot();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
'@

Apply-TextPatch -RelPath "app/Controllers/AdminQueryController.php" -Label "store(): requireAdmin() -> requireRoot()" -OldString $h4StoreOld -NewString $h4StoreNew

$h4UpdateOld = @'
    public function update(int $id): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
'@

$h4UpdateNew = @'
    public function update(int $id): void
    {
        // Sama seperti store(): hanya root yang boleh mengubah isi query custom.
        $this->requireRoot();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
'@

Apply-TextPatch -RelPath "app/Controllers/AdminQueryController.php" -Label "update(): requireAdmin() -> requireRoot()" -OldString $h4UpdateOld -NewString $h4UpdateNew

Write-Info "Catatan: jalur navbar/footer (theme_layouts) TETAP bisa diedit admin biasa,"
Write-Info "sesuai accepted risk yang sudah disepakati sebelumnya. Hanya query/shortcode custom yang dibatasi ke root."

# ----------------------------------------------------------------------------
# H5 - MediaModel.php: kolom updated_at tidak ada di tabel media_assets
# ----------------------------------------------------------------------------
Write-Section "H5: MediaModel.php - nonaktifkan auto-timestamps (kolom updated_at tidak ada)"

$h5Old = @'
class MediaModel extends Model
{
    protected string $table = 'media_assets';
'@

$h5New = @'
class MediaModel extends Model
{
    protected string $table = 'media_assets';

    // Tabel media_assets (migrasi 005) hanya punya kolom created_at, tidak
    // ada updated_at. Model::insert()/update() di base class mengisi
    // updated_at secara otomatis saat $timestamps = true (default), sehingga
    // setiap insert/update gagal dengan "Unknown column 'updated_at'".
    protected bool $timestamps = false;
'@

Apply-TextPatch -RelPath "app/Models/MediaModel.php" -Label 'Tambahkan $timestamps = false' -OldString $h5Old -NewString $h5New

# ----------------------------------------------------------------------------
# M7 - Controller.php: gambar kecil beresolusi raksasa menghabiskan memori GD
# ----------------------------------------------------------------------------
Write-Section "M7: Controller.php - batas resolusi piksel sebelum decode GD"

$m7DimOld = @'
        if (!in_array($mime, $allowedMimes, true)) {
            throw new Exception('Invalid file type. Allowed: JPG, PNG, GIF, WebP');
        }

        $source = null;
        if ($mime === 'image/jpeg') {
'@

$m7DimNew = @'
        if (!in_array($mime, $allowedMimes, true)) {
            throw new Exception('Invalid file type. Allowed: JPG, PNG, GIF, WebP');
        }

        // Cek dimensi SEBELUM decode penuh oleh GD. File kecil terkompresi
        // (mis. PNG 27 KB beresolusi 15000x15000 px) bisa meledakkan memori
        // saat GD menyimpannya sebagai bitmap mentah (lebar x tinggi x ~4 byte
        // plus overhead internal GD), jauh melebihi memory_limit PHP.
        //
        // Batas piksel dihitung dari memory_limit aktual di runtime (bukan
        // angka statis), karena tiap hosting shared punya nilai berbeda.
        // 75% dari memory_limit disisakan untuk proses decode gambar, dan
        // dibagi ~4.5 byte/piksel (estimasi realistis GD truecolor+alpha).
        $dimensions = @getimagesize($file['tmp_name']);
        if ($dimensions === false) {
            throw new Exception('Failed to read image dimensions');
        }
        [$imgWidth, $imgHeight] = $dimensions;

        $memoryLimitStr = (string) ini_get('memory_limit');
        $memoryLimitBytes = self::parseMemoryLimit($memoryLimitStr);
        if ($memoryLimitBytes <= 0) {
            // -1 (unlimited) atau gagal parse: pakai asumsi aman 128 MB
            $memoryLimitBytes = 128 * 1024 * 1024;
        }
        $bytesPerPixelEstimate = 4.5;
        $maxPixelsByMemory = (int) floor(($memoryLimitBytes * 0.75) / $bytesPerPixelEstimate);
        // Batas atas tambahan 50 MP agar tidak longgar berlebihan walau
        // memory_limit dikonfigurasi sangat besar.
        $maxPixels = min($maxPixelsByMemory, 50_000_000);

        if ($imgWidth * $imgHeight > $maxPixels) {
            throw new Exception('Image resolution is too large to process.');
        }

        $source = null;
        if ($mime === 'image/jpeg') {
'@

Apply-TextPatch -RelPath "app/Core/Controller.php" -Label "Tambahkan cek dimensi sebelum imagecreatefrom*()" -OldString $m7DimOld -NewString $m7DimNew

$m7HelperOld = @'
        return '/' . $relativeDir . '/' . $filename;
    }
}
'@

$m7HelperNew = @'
        return '/' . $relativeDir . '/' . $filename;
    }

    /**
     * Ubah nilai memory_limit php.ini (mis. "128M", "1G", "512K", "-1") menjadi byte.
     * Mengembalikan -1 jika tidak terbatas, atau 0 jika gagal di-parse.
     */
    private static function parseMemoryLimit(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        if (!preg_match('/^(\d+)([KMG]?)$/i', $value, $m)) {
            return 0;
        }
        $number = (int) $m[1];
        $unit = strtoupper($m[2]);
        return match ($unit) {
            'G' => $number * 1024 * 1024 * 1024,
            'M' => $number * 1024 * 1024,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
'@

Apply-TextPatch -RelPath "app/Core/Controller.php" -Label "Tambahkan helper parseMemoryLimit()" -OldString $m7HelperOld -NewString $m7HelperNew

# ----------------------------------------------------------------------------
# M8 - config/database.php: \Pdo\Mysql fatal error di PHP < 8.4
# ----------------------------------------------------------------------------
Write-Section "M8: config/database.php - kompatibilitas PHP 8.3 (hosting klien)"

$m8Old = @'
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    \Pdo\Mysql::ATTR_INIT_COMMAND => "SET sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'",
];
'@

$m8New = @'
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    // PDO::MYSQL_ATTR_INIT_COMMAND (bukan \Pdo\Mysql::ATTR_INIT_COMMAND):
    // kelas \Pdo\Mysql baru ada sejak PHP 8.4. Memakainya langsung sebagai
    // referensi konstanta di literal array membuat file ini fatal error saat
    // di-load di PHP 8.3 ke bawah, sebelum sempat cek versi apa pun.
    // PDO::MYSQL_ATTR_INIT_COMMAND sudah ada sejak lama dan nilainya identik
    // di semua versi PHP yang memuat extension pdo_mysql.
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'",
];
'@

Apply-TextPatch -RelPath "config/database.php" -Label "Ganti \Pdo\Mysql::ATTR_INIT_COMMAND -> PDO::MYSQL_ATTR_INIT_COMMAND" -OldString $m8Old -NewString $m8New

# ----------------------------------------------------------------------------
# Ringkasan
# ----------------------------------------------------------------------------
Write-Section "RINGKASAN"

Write-Host ""
Write-Host "Diterapkan : $($script:ChangedFiles.Count) perubahan" -ForegroundColor Green
Write-Host "Dilewati   : $($script:SkippedFiles.Count) (sudah terpasang sebelumnya)" -ForegroundColor Yellow
Write-Host "Gagal      : $($script:FailedFiles.Count)" -ForegroundColor $(if ($script:FailedFiles.Count -gt 0) { 'Red' } else { 'Green' })

if ($script:FailedFiles.Count -gt 0) {
    Write-Host ""
    Write-Host "Ada patch yang GAGAL diterapkan. File terkait:" -ForegroundColor Red
    $script:FailedFiles | Sort-Object -Unique | ForEach-Object { Write-Host "  - $_" -ForegroundColor Red }
    Write-Host ""
    Write-Host "Kemungkinan penyebab: kode di repo sudah berbeda dari versi yang" -ForegroundColor Red
    Write-Host "diverifikasi (354c92a). Periksa manual sebelum melanjutkan deploy." -ForegroundColor Red
}

if ($DryRun) {
    Write-Host ""
    Write-Host "Ini adalah DRY RUN. Tidak ada file yang benar-benar diubah." -ForegroundColor Yellow
    Write-Host "Jalankan ulang tanpa -DryRun untuk menerapkan." -ForegroundColor Yellow
} elseif ($script:BackupDir) {
    Write-Host ""
    Write-Host "Backup file asli tersimpan di: $($script:BackupDir)" -ForegroundColor Cyan
}

Write-Host ""
Write-Host "LANGKAH SETELAH PATCH:" -ForegroundColor White
Write-Host "  1. Jika database SUDAH terinstall sebelumnya (bukan fresh install):"
Write-Host "     php bin/fix_relations_table.php"
Write-Host "     (memperbaiki tabel entity_relations yang mungkin terlanjur memakai skema lama dari 013)"
Write-Host "  2. Uji satu panggilan API dengan token yang valid untuk pastikan H1 benar-benar terpasang."
Write-Host "  3. Jika ada admin non-root yang sebelumnya bisa menyimpan query custom, tinjau ulang"
Write-Host "     query yang sudah tersimpan (H4 mencegah yang BARU, bukan membersihkan yang sudah ada)."
Write-Host "  4. Jika instalasi target memakai PHP 8.3, pastikan extension pdo_mysql sudah aktif"
Write-Host "     (php -m | findstr pdo_mysql), karena M8 bergantung pada extension itu, bukan kelas \Pdo\Mysql."
Write-Host ""

if ($script:FailedFiles.Count -gt 0) {
    exit 1
}
exit 0
