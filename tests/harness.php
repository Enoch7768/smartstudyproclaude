<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';
require_once dirname(__DIR__) . '/database/seeds/BaseSeeder.php';

use App\Core\Application;
use App\Core\Config;
use App\Core\Env;
use App\Core\Kernel;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Services\SettingsService;
use App\Support\Clock;
use App\Support\Str;

final class T
{
    public static int $pass = 0;
    public static int $fail = 0;
    public static array $failures = [];
    public static string $group = '';
    public static string $tmp = '';
    public static int $seq = 0;

    public static function group(string $name): void
    {
        self::$group = $name;
        echo "\n== {$name}\n";
    }

    public static function ok(bool $cond, string $label): void
    {
        if ($cond) {
            self::$pass++;
            echo "  ok   {$label}\n";
        } else {
            self::$fail++;
            self::$failures[] = self::$group . ': ' . $label;
            echo "  FAIL {$label}\n";
        }
    }

    public static function eq(mixed $actual, mixed $expected, string $label): void
    {
        $ok = $actual === $expected;
        self::ok($ok, $label . ($ok ? '' : '  (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'));
    }

    public static function contains(string $haystack, string $needle, string $label): void
    {
        self::ok(str_contains($haystack, $needle), $label);
    }

    public static function lacks(string $haystack, string $needle, string $label): void
    {
        self::ok(!str_contains($haystack, $needle), $label);
    }

    public static function cleanup(?string $tmp = null): void
    {
        $target = $tmp ?? self::$tmp;

        // Release the SQLite handle first so the file can be deleted on Windows.
        try {
            db()->close();
        } catch (Throwable) {
        }

        Application::reset();
        gc_collect_cycles();

        if ($target === '' || !file_exists($target)) {
            return;
        }

        // Retry while the directory still exists: SQLite may hold the file open on
        // Windows, so a single pass can leave leftovers. Warnings are suppressed
        // (the pass below is the real check) so locked files never pollute output.
        $retries = 0;
        $maxRetries = 6;
        while ($retries < $maxRetries && file_exists($target)) {
            try {
                $items = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($items as $item) {
                    if ($item->isLink() || $item->isFile()) {
                        @unlink($item->getPathname());
                    } else {
                        @rmdir($item->getPathname());
                    }
                }
                @rmdir($target);
            } catch (Throwable) {
                // A directory snapshot can shift mid-iteration; the next pass retries it.
            }
            if (file_exists($target)) {
                $retries++;
                usleep(60000);
            }
        }
    }

    public static function fresh(array $env = []): void
    {
        // Each test group gets its own temp directory so tests never share state.
        // The previous group's directory is released (SQLite handle closed, files
        // deleted) before switching, which also clears the Windows file lock.
        $previous = self::$tmp;
        self::$seq++;
        self::$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ssp-test-' . getmypid() . '-' . self::$seq . '-' . bin2hex(random_bytes(4));

        self::cleanup($previous);

        $sessions = self::$tmp . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($sessions) && !mkdir($sessions, 0777, true) && !is_dir($sessions)) {
            throw new RuntimeException('Unable to create the test storage directory.');
        }
        Env::reset();
        $keypair = sodium_crypto_sign_keypair();
        $keyId = 'ssp-test-ed25519';
        $defaults = [
            'CERTIFICATE_SIGNING_KEY_ID' => $keyId,
            'CERTIFICATE_SIGNING_SECRET_KEY' => base64_encode(sodium_crypto_sign_secretkey($keypair)),
            'CERTIFICATE_SIGNING_PUBLIC_KEYS' => json_encode([$keyId => base64_encode(sodium_crypto_sign_publickey($keypair))]),
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://localhost:3000', 'DB_PATH' => self::$tmp . '/test.sqlite', 'STORAGE_PATH' => self::$tmp . '/storage',
            'MAIL_DRIVER' => 'log', 'DEMO_PAYMENTS_ALLOWED' => 'true', 'GROQ_API_KEY' => '', 'DPO_COMPANY_TOKEN' => '', 'DEVELOPER_EMAILS' => 'dev@example.com',
            'APP_CURRENCY' => 'UGX', 'SESSION_IDLE_MINUTES' => '120',
            // Isolate tests from a developer's real credentials in the OS environment:
            // these integrations are expected to be unconfigured unless a case opts in.
            'GOOGLE_CLIENT_ID' => '', 'GOOGLE_CLIENT_SECRET' => '', 'GOOGLE_REFRESH_TOKEN' => '',
            'ZOOM_ACCOUNT_ID' => '', 'ZOOM_CLIENT_ID' => '', 'ZOOM_CLIENT_SECRET' => '',
        ];
        foreach ($env + $defaults as $k => $v) {
            Env::set($k, $v);
        }
        Clock::$fixed = null;
        Kernel::build(['session' => ['driver' => 'array']]);
        SettingsService::flush();
        $m = new Migrator(db(), BASE_PATH . '/database/migrations');
        $m->run();
        \Database\Seeds\BaseSeeder::run();
    }
}

register_shutdown_function([T::class, 'cleanup']);

final class Client
{
    public array $store = [];
    public ?Response $last = null;
    public string $ip = '10.0.0.1';

    public function request(string $method, string $uri, array $post = [], array $headers = [], array $files = []): Response
    {
        Kernel::build(['session' => ['driver' => 'array', 'store' => &$this->store]]);
        SettingsService::flush();
        $req = Request::make($method, $uri, $post, $headers, $files, $this->ip);
        $this->last = Kernel::handle($req);
        return $this->last;
    }

    public function get(string $uri, array $headers = []): Response
    {
        return $this->request('GET', $uri, [], $headers);
    }

    public function post(string $uri, array $data = [], array $headers = []): Response
    {
        if (!array_key_exists('_csrf', $data) && !isset($headers['X-CSRF-Token'])) {
            $data['_csrf'] = $this->csrf();
        }
        return $this->request('POST', $uri, $data, $headers);
    }

    public function csrf(): string
    {
        if (empty($this->store['_csrf'])) {
            $this->get('/login');
        }
        return (string) ($this->store['_csrf'] ?? '');
    }

    public function follow(): Response
    {
        $loc = $this->last->headers['Location'] ?? null;
        return $loc ? $this->get($loc) : $this->last;
    }

    public function loc(): string
    {
        return $this->last->headers['Location'] ?? '';
    }

    public function body(): string
    {
        return $this->last->body;
    }

    public function login(string $email, string $password = 'password123'): Response
    {
        $this->csrf();
        return $this->post('/login', ['email' => $email, 'password' => $password]);
    }

    public function flashText(): string
    {
        return json_encode($this->store['_flash_next'] ?? []);
    }
}

function make_user(string $email, string $name = 'Test User', string $role = 'student', string $status = 'active', string $password = 'password123'): int
{
    $now = Clock::nowUtc();
    $id = db()->insert('users', ['public_id' => Str::publicId(), 'name' => $name, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), 'role' => $role, 'status' => $status, 'email_verified_at' => $status === 'active' ? $now : null, 'created_at' => $now, 'updated_at' => $now]);
    db()->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
    db()->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
    return $id;
}

function make_course(string $title, string $delivery = 'app', int $price = 0, string $currency = 'UGX', string $status = 'published', int $lessons = 2): int
{
    $now = Clock::nowUtc();
    $id = db()->insert('courses', ['public_id' => Str::publicId(), 'title' => $title, 'slug' => Str::slug($title) . '-' . random_int(100, 999), 'short_description' => 'Short ' . $title, 'description' => 'Long description', 'category' => 'General', 'course_level' => 'beginner', 'delivery_type' => $delivery, 'status' => $status, 'published_at' => $status === 'published' ? $now : null, 'created_at' => $now, 'updated_at' => $now]);
    if ($price > 0) {
        (new App\Services\CourseService())->savePricing($id, $price, $currency, null, null, null);
    }
    if ($lessons > 0) {
        $sid = db()->insert('course_sections', ['course_id' => $id, 'title' => 'Section 1', 'position' => 1, 'created_at' => $now, 'updated_at' => $now]);
        for ($i = 1; $i <= $lessons; $i++) {
            db()->insert('lessons', ['section_id' => $sid, 'title' => 'Lesson ' . $i, 'slug' => 'lesson-' . $i, 'content_type' => 'text', 'content' => "Content about photosynthesis and chlorophyll in lesson {$i}.", 'position' => $i, 'status' => 'published', 'created_at' => $now, 'updated_at' => $now]);
        }
    }
    return $id;
}

function make_product(string $name, string $type, array $prices, string $currency = 'UGX', int $stock = 5, int $fee = 0, string $status = 'published'): int
{
    $now = Clock::nowUtc();
    $id = db()->insert('products', ['public_id' => Str::publicId(), 'name' => $name, 'slug' => Str::slug($name) . '-' . random_int(100, 999), 'short_description' => 'Short', 'description' => 'Desc', 'category' => 'Books', 'product_type' => $type, 'delivery_fee_minor' => $fee, 'status' => $status, 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
    $svc = new App\Services\ProductService();
    foreach ($prices as $access => $minor) {
        $svc->savePrice($id, $access, $minor, $currency);
    }
    if ($type === 'physical') {
        (new App\Services\InventoryService())->adjust($id, $stock, 2, 'Initial');
    }
    return $id;
}

function tiny_png(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
}

function pdf_file(string $path): void
{
    file_put_contents($path, "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");
}
