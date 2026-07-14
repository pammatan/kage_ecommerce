<?php

class DatabaseManager
{
    private static ?mysqli $connection = null;
    private static ?string $activeProfileId = null;
    private static ?array $config = null;

    public static function getConfig(): array
    {
        if (self::$config === null) {
            $path = __DIR__ . '/../config/database_profiles.php';
            if (!file_exists($path)) {
                throw new RuntimeException('ไม่พบไฟล์ config/database_profiles.php');
            }
            self::$config = require $path;
            self::applyHostingProfile();
        }

        return self::$config;
    }

    private static function applyHostingProfile(): void
    {
        $hostingFile = __DIR__ . '/../config/hosting.php';
        if (!file_exists($hostingFile)) {
            return;
        }

        $hosting = require $hostingFile;
        if (empty($hosting['db_host']) || empty($hosting['db_name'])) {
            return;
        }

        self::$config['profiles']['hosting'] = [
            'label' => 'Hosting (Production)',
            'description' => 'ฐานข้อมูลบน Hosting ฟรี',
            'host' => $hosting['db_host'],
            'port' => (int) ($hosting['db_port'] ?? 3306),
            'user' => $hosting['db_user'] ?? '',
            'pass' => $hosting['db_pass'] ?? '',
            'name' => $hosting['db_name'],
        ];

        array_unshift(self::$config['fallback_order'], 'hosting');
        self::$config['fallback_order'] = array_values(array_unique(self::$config['fallback_order']));
    }

    public static function getProfiles(): array
    {
        return self::getConfig()['profiles'] ?? [];
    }

    public static function getActiveProfileId(): ?string
    {
        if (self::$activeProfileId !== null) {
            return self::$activeProfileId;
        }

        $saved = self::loadSavedProfile();
        if ($saved && isset(self::getProfiles()[$saved])) {
            self::$activeProfileId = $saved;
            return $saved;
        }

        return null;
    }

    public static function getActiveProfile(): ?array
    {
        $id = self::getActiveProfileId();
        if (!$id) {
            return null;
        }

        $profile = self::getProfiles()[$id];
        $profile['id'] = $id;

        return $profile;
    }

    public static function saveActiveProfile(string $profileId): bool
    {
        $profiles = self::getProfiles();
        if (!isset($profiles[$profileId])) {
            return false;
        }

        $data = [
            'profile_id' => $profileId,
            'updated_at' => date('c'),
            'updated_by' => $_SESSION['admin_id'] ?? null,
        ];

        $path = self::getActiveProfilePath();
        $written = file_put_contents(
            $path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        if ($written !== false) {
            self::$activeProfileId = $profileId;
            self::resetConnection();
        }

        return $written !== false;
    }

    public static function connect(): mysqli
    {
        if (self::$connection instanceof mysqli && self::$connection->ping()) {
            return self::$connection;
        }

        $config = self::getConfig();
        $profiles = $config['profiles'] ?? [];
        $order = self::buildConnectionOrder($config);

        $errors = [];

        foreach ($order as $profileId) {
            if (!isset($profiles[$profileId])) {
                continue;
            }

            $result = self::tryConnect($profiles[$profileId], $profileId);
            if ($result['success']) {
                self::$connection = $result['connection'];
                self::$activeProfileId = $profileId;
                return self::$connection;
            }

            $errors[] = $result['message'];
        }

        self::showConnectionError($errors);
    }

    public static function testProfile(string $profileId): array
    {
        $profiles = self::getProfiles();
        if (!isset($profiles[$profileId])) {
            return ['success' => false, 'message' => 'ไม่พบโปรไฟล์นี้'];
        }

        $result = self::tryConnect($profiles[$profileId], $profileId);

        if ($result['success']) {
            $conn = $result['connection'];
            $version = $conn->query('SELECT VERSION() as v')->fetch_assoc()['v'] ?? 'unknown';
            $tables = $conn->query("SHOW TABLES LIKE 'products'")->num_rows > 0;
            $conn->close();

            return [
                'success' => true,
                'message' => 'เชื่อมต่อสำเร็จ',
                'mysql_version' => $version,
                'database_ready' => $tables,
                'profile_id' => $profileId,
                'host' => $profiles[$profileId]['host'],
            ];
        }

        return $result;
    }

    public static function testAllProfiles(): array
    {
        $results = [];
        foreach (self::getProfiles() as $id => $profile) {
            $results[$id] = self::testProfile($id);
            $results[$id]['label'] = $profile['label'];
        }

        return $results;
    }

    public static function getConnectionInfo(): array
    {
        $profile = self::getActiveProfile();
        $conn = self::$connection;

        return [
            'profile_id' => self::$activeProfileId,
            'profile_label' => $profile['label'] ?? 'ไม่ทราบ',
            'host' => $profile['host'] ?? '-',
            'database' => $profile['name'] ?? '-',
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname()),
            'client_ip' => $_SERVER['REMOTE_ADDR'] ?? '-',
            'connected' => $conn instanceof mysqli && $conn->ping(),
            'charset' => $conn ? $conn->character_set_name() : null,
        ];
    }

    public static function resetConnection(): void
    {
        if (self::$connection instanceof mysqli) {
            self::$connection->close();
        }
        self::$connection = null;
    }

    private static function buildConnectionOrder(array $config): array
    {
        $order = [];
        $saved = self::loadSavedProfile();

        if ($saved) {
            $order[] = $saved;
        }

        if (!empty($config['auto_fallback'])) {
            foreach ($config['fallback_order'] ?? [] as $id) {
                if (!in_array($id, $order, true)) {
                    $order[] = $id;
                }
            }
        }

        foreach (array_keys($config['profiles'] ?? []) as $id) {
            if (!in_array($id, $order, true)) {
                $order[] = $id;
            }
        }

        return $order;
    }

    private static function tryConnect(array $profile, string $profileId): array
    {
        $host = $profile['host'] ?? 'localhost';
        $port = (int) ($profile['port'] ?? 3306);
        $user = $profile['user'] ?? 'root';
        $pass = $profile['pass'] ?? '';
        $name = $profile['name'] ?? 'kage_ecommerce';

        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli($host, $user, $pass, $name, $port);

        if ($conn->connect_error) {
            return [
                'success' => false,
                'message' => "[{$profileId}] {$profile['label']}: {$conn->connect_error}",
                'profile_id' => $profileId,
            ];
        }

        $conn->set_charset('utf8mb4');

        return [
            'success' => true,
            'connection' => $conn,
            'profile_id' => $profileId,
        ];
    }

    private static function loadSavedProfile(): ?string
    {
        $path = self::getActiveProfilePath();
        if (!file_exists($path)) {
            return null;
        }

        $data = json_decode(file_get_contents($path), true);
        $id = $data['profile_id'] ?? null;

        return is_string($id) ? $id : null;
    }

    private static function getActiveProfilePath(): string
    {
        return __DIR__ . '/../config/active_profile.json';
    }

    private static function showConnectionError(array $errors): void
    {
        require_once __DIR__ . '/app_config.php';

        $isAdmin = !empty($_SESSION['admin_logged_in']);
        $settingsUrl = url('admin/settings.php');
        $setupUrl = url('setup.php');

        http_response_code(503);

        echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>ไม่สามารถเชื่อมต่อฐานข้อมูล | Kage Beauty</title>';
        echo '<link rel="stylesheet" href="' . htmlspecialchars(url('assets/css/style.css')) . '">';
        echo '</head><body class="login-page"><div class="login-wrapper" style="min-height:100vh;align-items:center;">';
        echo '<div class="login-box" style="max-width:520px;margin:40px auto;">';
        echo '<h1 style="font-family:var(--font-heading);margin-bottom:12px;">ไม่สามารถเชื่อมต่อฐานข้อมูล</h1>';
        echo '<p style="color:var(--color-muted);margin-bottom:20px;">ระบบลองเชื่อมต่อทุกโปรไฟล์แล้วไม่สำเร็จ กรุณาตรวจสอบว่า MySQL เปิดอยู่และ IP ใน config ถูกต้องสำหรับ WiFi ปัจจุบัน</p>';

        if ($isAdmin) {
            echo '<ul style="font-size:0.9rem;color:var(--color-muted);margin-bottom:20px;padding-left:20px;">';
            foreach ($errors as $err) {
                echo '<li>' . htmlspecialchars($err) . '</li>';
            }
            echo '</ul>';
            echo '<a href="' . $setupUrl . '" class="btn btn-primary">ติดตั้ง Hosting</a> ';
        } else {
            echo '<p style="font-size:0.9rem;color:var(--color-muted);">กรุณาติดต่อผู้ดูแลระบบ หรือลองเปลี่ยนเครือข่าย WiFi</p>';
            echo '<a href="' . $setupUrl . '" class="btn btn-outline" style="margin-top:12px;">ตั้งค่า Hosting</a> ';
        }

        echo '<a href="' . htmlspecialchars(url('index.php')) . '" class="btn btn-outline" style="margin-left:8px;">กลับหน้าแรก</a>';
        echo '</div></div></body></html>';
        exit;
    }
}
