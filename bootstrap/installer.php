<?php

declare(strict_types=1);

function ssp_install_parse_env(string $contents): array
{
    $allowed = [
        'APP_NAME','APP_ENV','APP_DEBUG','APP_URL','APP_TIMEZONE','APP_CURRENCY','DB_PATH','STORAGE_PATH','DB_WAL',
        'SESSION_IDLE_MINUTES','SESSION_ABSOLUTE_HOURS','TRUSTED_PROXY','SOCIAL_X','SOCIAL_FACEBOOK','SOCIAL_INSTAGRAM','SOCIAL_LINKEDIN',
        'ADMIN_EMAIL','DEVELOPER_EMAILS','MAIL_DRIVER','MAIL_FROM','MAIL_FROM_NAME','MAIL_HOST','MAIL_PORT','MAIL_USERNAME','MAIL_PASSWORD','MAIL_ENCRYPTION','MAIL_TIMEOUT',
        'DEMO_PAYMENTS_ALLOWED',
        'DPO_MODE','DPO_COMPANY_TOKEN','DPO_SERVICE_TYPE','DPO_CURRENCIES','CERTIFICATE_SIGNING_KEY_ID','CERTIFICATE_SIGNING_SECRET_KEY','CERTIFICATE_SIGNING_PUBLIC_KEYS',
        'GROQ_API_KEY','GROQ_MODEL','AI_DAILY_TOKEN_LIMIT','AI_REQUESTS_PER_MINUTE','ZOOM_ACCOUNT_ID','ZOOM_CLIENT_ID','ZOOM_CLIENT_SECRET',
        'GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','GOOGLE_REFRESH_TOKEN',
    ];
    $values = [];
    foreach (preg_split('/\\r\\n|\\n|\\r/', $contents) ?: [] as $number => $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            throw new InvalidArgumentException('Invalid environment entry on line ' . ($number + 1) . '. Use KEY=value.');
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/D', $key) || !in_array($key, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported environment key on line ' . ($number + 1) . '. Use keys from the supplied configuration template.');
        }
        if (array_key_exists($key, $values)) {
            throw new InvalidArgumentException('Duplicate environment key: ' . $key . '.');
        }
        if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
            try {
                $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw new InvalidArgumentException('Invalid quoted value for environment key ' . $key . '.');
            }
            if (!is_string($decoded)) {
                throw new InvalidArgumentException('Invalid quoted value for environment key ' . $key . '.');
            }
            $value = $decoded;
        } elseif (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'") {
            $value = substr($value, 1, -1);
        } elseif (preg_match('/\\s+#/', $value, $match, PREG_OFFSET_CAPTURE)) {
            $value = rtrim(substr($value, 0, $match[0][1]));
        }
        if (strlen($value) > 8192 || preg_match('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F\\x7F]/', $value)) {
            throw new InvalidArgumentException('Invalid value for environment key ' . $key . '.');
        }
        $values[$key] = $value;
    }
    return $values;
}

function ssp_install_env_contents(array $values): string
{
    $contents = "# SmartStudyPro production configuration. Keep this file private.\n";
    foreach ($values as $key => $value) {
        $value = (string) $value;
        if (preg_match('/^[A-Za-z0-9_.,:\\/-]*$/D', $value) && !in_array(strtolower($value), ['true', 'false', 'null'], true)) {
            $encoded = $value;
        } else {
            $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        $contents .= $key . '=' . $encoded . "\n";
    }
    return $contents;
}

function ssp_install_request(): bool
{
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $path = rtrim($path, '/') ?: '/';
    $installPath = $path === '/install';
    $base = dirname(__DIR__);
    $envFile = $base . '/.env';
    $storage = $base . '/storage';
    $marker = $storage . '/.installed';
    $installing = $storage . '/.installing';
    $database = $storage . '/database/smartstudypro.sqlite';
    $fresh = !is_file($envFile) && !is_file($database) && !is_file($marker);
    $maintenance = is_file($marker) && is_file($envFile) && is_file($database);
    $resumable = is_file($installing) && !is_file($marker);

    if (!$installPath && !$fresh && !$resumable) {
        return false;
    }
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $requestHost = preg_replace('/:\\d+$/', '', $requestHost);
    $localRequest = in_array($requestHost, ['localhost', '127.0.0.1', '[::1]', '::1'], true);
    $secureRequest = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https' && !empty($_SERVER['REMOTE_ADDR']) && in_array((string) $_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true));
    if (!$secureRequest && !$localRequest) {
        http_response_code(400);
        echo '<!doctype html><meta charset="utf-8"><title>Secure setup required</title><main><h1>Secure setup required</h1><p>Open the installer over HTTPS before entering the one-time setup key or environment secrets.</p></main>';
        return true;
    }
    if (!$installPath && $fresh) {
        header('Location: /install', true, 302);
        return true;
    }
    if (!$maintenance && !$fresh && !$resumable) {
        http_response_code(410);
        echo '<!doctype html><meta charset="utf-8"><title>Already installed</title><main><h1>SmartStudyPro is already installed</h1><p>The installer is permanently locked. Sign in to your administrator account.</p><a href="/login">Go to sign in</a></main>';
        return true;
    }

    $required = [
        'PHP 8.2 or newer' => version_compare(PHP_VERSION, '8.2.0', '>='),
        'PDO' => extension_loaded('pdo'),
        'PDO SQLite' => extension_loaded('pdo_sqlite') && in_array('sqlite', PDO::getAvailableDrivers(), true),
        'Sodium Ed25519 signing' => extension_loaded('sodium') && function_exists('sodium_crypto_sign_keypair'),
        'Fileinfo secure upload inspection' => extension_loaded('fileinfo') && function_exists('finfo_open'),
        'mbstring Unicode handling' => extension_loaded('mbstring') && function_exists('mb_substr'),
        'OpenSSL secure transport' => extension_loaded('openssl'),
    ];
    $missing = array_keys(array_filter($required, static fn (bool $ok): bool => !$ok));
    $optional = [
        'cURL (not required; native HTTPS streams are used)' => extension_loaded('curl'),
        'iconv (improved transliteration)' => extension_loaded('iconv'),
        'SimpleXML (DPO payments)' => extension_loaded('simplexml'),
        'GD (image processing)' => extension_loaded('gd'),
        'Intl (locale formatting)' => extension_loaded('intl'),
        'Zip (optional archive tools)' => extension_loaded('zip'),
        'allow_url_fopen (provider HTTPS requests)' => filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN),
    ];

    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        if ($secureRequest) {
            ini_set('session.cookie_secure', '1');
        }
        session_start();
    }
    if (empty($_SESSION['ssp_install_csrf'])) {
        $_SESSION['ssp_install_csrf'] = bin2hex(random_bytes(32));
    }
    $error = '';
    $complete = false;
    $installKeyPath = $storage . '/.install-key';
    if (!is_dir($storage) && !mkdir($storage, 0700, true) && !is_dir($storage)) {
        $error = 'Private storage could not be created. Check folder permissions.';
    } elseif (is_link($storage) || ($resolvedStorage = realpath($storage)) === false || ($resolvedPublic = realpath($base . '/public')) === false || $resolvedStorage === $resolvedPublic || str_starts_with($resolvedStorage, $resolvedPublic . DIRECTORY_SEPARATOR)) {
        $error = 'Private storage must be a real directory outside the public web root.';
    } elseif (!chmod($storage, 0700)) {
        $error = 'Private storage permissions could not be secured. Set the storage directory to owner-only access.';
    } elseif (is_link($installKeyPath)) {
        $error = 'The private setup key path is unsafe. Remove the symbolic link and retry.';
    } elseif (!is_file($installKeyPath)) {
        $keyHandle = @fopen($installKeyPath, 'x');
        if ($keyHandle) {
            $keyValue = bin2hex(random_bytes(32));
            $written = fwrite($keyHandle, $keyValue);
            fflush($keyHandle);
            fclose($keyHandle);
            if ($written !== strlen($keyValue) || !chmod($installKeyPath, 0600)) {
                @unlink($installKeyPath);
                $error = 'The one-time setup key could not be written securely. Check storage permissions.';
            }
        }
    }
    $installKeyReady = is_file($installKeyPath) && !is_link($installKeyPath) && is_readable($installKeyPath) && trim((string) file_get_contents($installKeyPath)) !== '';
    $expectedInstallKey = $installKeyReady ? trim((string) file_get_contents($installKeyPath)) : '';
    if (!$installKeyReady && $error === '') {
        $error = 'The one-time setup key could not be created. Check private storage permissions.';
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = (string) ($_POST['_csrf'] ?? '');
        if ($error !== '') {
        } elseif (!hash_equals((string) $_SESSION['ssp_install_csrf'], $token)) {
            $error = 'Your setup session expired. Refresh this page and try again.';
        } elseif (!$installKeyReady || !hash_equals($expectedInstallKey, trim((string) ($_POST['install_key'] ?? '')))) {
            $error = 'Enter the one-time setup key from the private storage/.install-key file in your hosting file manager.';
        } elseif ($missing) {
            $error = 'This hosting account is missing required PHP capabilities. Enable the items marked missing, then refresh.';
        } else {
            $name = trim((string) ($_POST['admin_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['admin_email'] ?? '')));
            $password = (string) ($_POST['admin_password'] ?? '');
            $confirm = (string) ($_POST['admin_password_confirm'] ?? '');
            $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? '')), '/');
            $timezone = (string) ($_POST['timezone'] ?? 'Africa/Kampala');
            try {
                $envValues = ssp_install_parse_env((string) ($_POST['env_contents'] ?? ''));
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
                $envValues = [];
            }
            if ($error !== '') {
            } elseif ((!$maintenance && ($name === '' || strlen($name) > 120)) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid administrator name and email address.';
            } elseif (!$maintenance && (strlen($password) < 12 || !hash_equals($password, $confirm))) {
                $error = 'Use a password of at least 12 characters and make both password fields match.';
            } elseif (!filter_var($appUrl, FILTER_VALIDATE_URL) || !parse_url($appUrl, PHP_URL_HOST) || !(strtolower((string) parse_url($appUrl, PHP_URL_SCHEME)) === 'https' || (strtolower((string) parse_url($appUrl, PHP_URL_SCHEME)) === 'http' && in_array(strtolower((string) parse_url($appUrl, PHP_URL_HOST)), ['localhost', '127.0.0.1', '::1', '[::1]'], true)))) {
                $error = 'Use HTTPS for a public website. HTTP is allowed only on localhost.';
            } elseif (!in_array($timezone, timezone_identifiers_list(), true)) {
                $error = 'Choose a valid time zone.';
            } elseif (!$maintenance && ((!$resumable && (is_file($envFile) || is_file($database))) || is_file($marker))) {
                $error = 'An existing installation or database was detected. The installer will not overwrite it.';
            } else {
                $lockPath = $storage . '/.install.lock';
                if (!is_dir($storage) && !mkdir($storage, 0700, true) && !is_dir($storage)) {
                    $error = 'Private storage could not be created. Check folder permissions.';
                } else {
                    $lock = @fopen($lockPath, 'c+');
                    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
                        if (is_resource($lock)) {
                            fclose($lock);
                        }
                        $error = 'Another installation is in progress, or a previous attempt left a setup lock. Check the hosting file manager before retrying.';
                    } else {
                        try {
                            ftruncate($lock, 0);
                            fwrite($lock, (string) getmypid());
                            fflush($lock);
                            if (!chmod($lockPath, 0600)) {
                                throw new RuntimeException('The installation lock permissions could not be secured.');
                            }
                            if (!is_file($installing) && file_put_contents($installing, gmdate(DATE_ATOM), LOCK_EX) === false) {
                                throw new RuntimeException('Could not create the private installation state file.');
                            }
                            if (!chmod($installing, 0600)) {
                                throw new RuntimeException('The installation state file permissions could not be secured.');
                            }
                            foreach (['database', 'uploads', 'logs', 'sessions', 'backups', 'mail', 'published-pages'] as $dir) {
                                $target = $storage . '/' . $dir;
                                if (!is_dir($target) && !mkdir($target, 0750, true) && !is_dir($target)) {
                                    throw new RuntimeException('Could not create private storage folder: ' . $dir);
                                }
                            }
                            if (!is_file($envFile) || $resumable) {
                                require_once $base . '/app/Services/CertificateKeyGenerator.php';
                                $keys = App\Services\CertificateKeyGenerator::generate();
                                $values = array_replace([
                                    'APP_NAME' => 'SmartStudyPro',
                                    'APP_ENV' => 'production',
                                    'APP_DEBUG' => 'false',
                                    'APP_URL' => $appUrl,
                                    'APP_TIMEZONE' => $timezone,
                                    'APP_CURRENCY' => 'UGX',
                                    'DB_PATH' => 'storage/database/smartstudypro.sqlite',
                                    'STORAGE_PATH' => 'storage',
                                    'DB_WAL' => 'false',
                                    'SESSION_IDLE_MINUTES' => '120',
                                    'SESSION_ABSOLUTE_HOURS' => '12',
                                    'TRUSTED_PROXY' => 'false',
                                    'ADMIN_EMAIL' => $email,
                                    'DEVELOPER_EMAILS' => '',
                                    'MAIL_DRIVER' => 'smtp',
                                    'MAIL_FROM' => 'no-reply@' . (string) parse_url($appUrl, PHP_URL_HOST),
                                    'MAIL_FROM_NAME' => 'SmartStudyPro',
                                    'MAIL_HOST' => 'mail.smtp2go.com',
                                    'MAIL_PORT' => '2525',
                                    'MAIL_ENCRYPTION' => 'tls',
                                    'MAIL_TIMEOUT' => '20',
                                    'DEMO_PAYMENTS_ALLOWED' => 'false',
                                    'DPO_MODE' => 'sandbox',
                                    'DPO_CURRENCIES' => 'UGX,USD',
                                    'CERTIFICATE_SIGNING_KEY_ID' => $keys['key_id'],
                                    'CERTIFICATE_SIGNING_SECRET_KEY' => $keys['secret_key'],
                                    'CERTIFICATE_SIGNING_PUBLIC_KEYS' => $keys['public_keys'],
                                    'GROQ_MODEL' => 'openai/gpt-oss-120b',
                                    'AI_DAILY_TOKEN_LIMIT' => '20000',
                                    'AI_REQUESTS_PER_MINUTE' => '6',
                                ], $envValues);
                                $values['APP_NAME'] = 'SmartStudyPro';
                                $values['APP_ENV'] = 'production';
                                $values['APP_DEBUG'] = 'false';
                                $values['APP_URL'] = $appUrl;
                                $values['APP_TIMEZONE'] = $timezone;
                                $values['DB_PATH'] = 'storage/database/smartstudypro.sqlite';
                                $values['STORAGE_PATH'] = 'storage';
                                $values['ADMIN_EMAIL'] = $email;
                                $values['DEMO_PAYMENTS_ALLOWED'] = 'false';
                                $values['CERTIFICATE_SIGNING_KEY_ID'] = $keys['key_id'];
                                $values['CERTIFICATE_SIGNING_SECRET_KEY'] = $keys['secret_key'];
                                $values['CERTIFICATE_SIGNING_PUBLIC_KEYS'] = $keys['public_keys'];
                                if (!in_array($values['MAIL_DRIVER'], ['smtp', 'mail', 'log'], true)
                                    || !in_array($values['MAIL_ENCRYPTION'] ?? 'tls', ['tls', 'ssl', 'none'], true)
                                    || !in_array($values['DPO_MODE'] ?? 'sandbox', ['sandbox', 'live'], true)) {
                                    throw new RuntimeException('The mail or payment provider mode is invalid.');
                                }
                                if (!filter_var((string) $values['MAIL_FROM'], FILTER_VALIDATE_EMAIL)) {
                                    throw new RuntimeException('MAIL_FROM must be a valid sender email address.');
                                }
                                if (strtoupper((string) $values['APP_CURRENCY']) !== (string) $values['APP_CURRENCY'] || !preg_match('/^[A-Z]{3}$/D', (string) $values['APP_CURRENCY'])) {
                                    throw new RuntimeException('APP_CURRENCY must be a three-letter uppercase currency code.');
                                }
                                if ($values['DPO_MODE'] === 'live' && (trim((string) ($values['DPO_COMPANY_TOKEN'] ?? '')) === '' || trim((string) ($values['DPO_SERVICE_TYPE'] ?? '')) === '')) {
                                    throw new RuntimeException('Live DPO mode requires its company token and service type.');
                                }
                                foreach (['MAIL_PORT','MAIL_TIMEOUT','SESSION_IDLE_MINUTES','SESSION_ABSOLUTE_HOURS','AI_DAILY_TOKEN_LIMIT','AI_REQUESTS_PER_MINUTE'] as $integerKey) {
                                    if (isset($values[$integerKey]) && $values[$integerKey] !== '' && (!ctype_digit((string) $values[$integerKey]) || (int) $values[$integerKey] < 1)) {
                                        throw new RuntimeException('The ' . $integerKey . ' environment value must be a positive whole number.');
                                    }
                                }
                                if (isset($values['CERTIFICATE_SIGNING_PUBLIC_KEYS'])) {
                                    json_decode((string) $values['CERTIFICATE_SIGNING_PUBLIC_KEYS'], true);
                                    if (json_last_error() !== JSON_ERROR_NONE) {
                                        throw new RuntimeException('CERTIFICATE_SIGNING_PUBLIC_KEYS must contain valid JSON.');
                                    }
                                }
                                $env = ssp_install_env_contents($values);
                                $tempEnv = $envFile . '.install-' . bin2hex(random_bytes(8));
                                $handle = @fopen($tempEnv, 'x');
                                if (!$handle) {
                                    throw new RuntimeException('The private application configuration could not be staged.');
                                }
                                $written = fwrite($handle, $env);
                                fflush($handle);
                                if (function_exists('fsync')) {
                                    fsync($handle);
                                }
                                fclose($handle);
                                if ($written !== strlen($env) || !chmod($tempEnv, 0600) || !rename($tempEnv, $envFile)) {
                                    @unlink($tempEnv);
                                    throw new RuntimeException('The private application configuration could not be written securely.');
                                }
                            }

                            if (!chmod($envFile, 0600)) {
                                throw new RuntimeException('The private environment file permissions could not be secured.');
                            }
                            require_once $base . '/app/Core/Kernel.php';
                            App\Core\Kernel::boot($base);
                            App\Core\Env::reset();
                            App\Core\Env::load($envFile);
                            App\Core\Kernel::build();
                            spl_autoload_register(static function (string $class) use ($base): void {
                                if (str_starts_with($class, 'Database\\Seeds\\')) {
                                    require_once $base . '/database/seeds/' . substr($class, 15) . '.php';
                                }
                            });
                            require_once $base . '/database/seeds/BaseSeeder.php';
                            $migrator = new App\Core\Migrator(db(), $base . '/database/migrations', $storage . '/backups');
                            $migrator->run();
                            Database\Seeds\BaseSeeder::run();
                            $existingAdmin = db()->one("SELECT id, email FROM users WHERE role = 'admin' LIMIT 1");
                            $now = gmdate('Y-m-d H:i:s');
                            if ($maintenance) {
                                if (!$existingAdmin || strtolower((string) $existingAdmin['email']) !== $email) {
                                    throw new RuntimeException('The existing administrator could not be verified. Repair mode will not create, replace or reset administrator accounts.');
                                }
                                $userId = (int) $existingAdmin['id'];
                            } else {
                                if ($existingAdmin && strtolower((string) $existingAdmin['email']) !== $email) {
                                    throw new RuntimeException('A different administrator already exists. Setup will not replace that account.');
                                }
                                $existingUser = db()->one('SELECT id FROM users WHERE email = ?', [$email]);
                                if ($existingUser) {
                                    $userId = (int) $existingUser['id'];
                                    db()->update('users', [
                                        'name' => $name,
                                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                                        'role' => 'admin',
                                        'status' => 'active',
                                        'email_verified_at' => $now,
                                        'updated_at' => $now,
                                    ], 'id = ?', [$userId]);
                                } else {
                                    $userId = db()->insert('users', [
                                        'public_id' => App\\Support\\Str::publicId(),
                                        'name' => $name,
                                        'email' => $email,
                                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                                        'role' => 'admin',
                                        'status' => 'active',
                                        'email_verified_at' => $now,
                                        'created_at' => $now,
                                        'updated_at' => $now,
                                    ]);
                                }
                            }
                            if (db()->value('SELECT 1 FROM user_profiles WHERE user_id = ?', [$userId]) === null) {
                                db()->insert('user_profiles', ['user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
                            }
                            if (db()->value('SELECT 1 FROM notification_preferences WHERE user_id = ?', [$userId]) === null) {
                                db()->insert('notification_preferences', ['user_id' => $userId, 'updated_at' => $now]);
                            }
                            $backup = (new App\Services\BackupService())->create(14);
                            $markerTemp = $marker . '.tmp';
                            $markerData = json_encode(['installed_at' => gmdate(DATE_ATOM), 'version' => 1, 'backup' => basename($backup['path'])], JSON_THROW_ON_ERROR);
                            if (file_put_contents($markerTemp, $markerData, LOCK_EX) === false || !chmod($markerTemp, 0600) || !rename($markerTemp, $marker)) {
                                @unlink($markerTemp);
                                throw new RuntimeException('The private installation marker could not be finalized securely.');
                            }
                            flock($lock, LOCK_UN);
                            fclose($lock);
                            @unlink($lockPath);
                            @unlink($installing);
                            @unlink($installKeyPath);
                            $_SESSION = [];
                            session_regenerate_id(true);
                            $complete = true;
                        } catch (Throwable $e) {
                            error_log('SmartStudyPro installer: ' . $e->getMessage());
                            $error = 'Setup could not complete. Check the PHP error log, correct the issue and retry. Existing files and database were not automatically deleted.';
                            if (is_resource($lock)) {
                                flock($lock, LOCK_UN);
                                fclose($lock);
                            }
                            @unlink($lockPath);
                        }
                    }
                }
            }
        }
    }

    if ($complete) {
        http_response_code(200);
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SmartStudyPro installed</title><style>body{font:16px system-ui;background:#f5f4ef;color:#20252b;margin:0;display:grid;min-height:100vh;place-items:center}.card{background:white;padding:36px;border-radius:18px;max-width:620px;margin:20px;box-shadow:0 12px 45px #18202a12}a{display:inline-block;background:#20252b;color:white;padding:12px 18px;border-radius:8px;text-decoration:none}code{overflow-wrap:anywhere}</style><main class="card"><h1>SmartStudyPro is ready</h1><p>' . ($maintenance ? 'Pending migrations and provisioning have been applied. Existing administrator credentials and environment secrets were preserved.' : 'Your database, administrator account, certificate signing keys and first verified backup have been created.') . '</p><p><strong>Protect your signing keys:</strong> Keep an encrypted offline copy of your server-side .env file. It contains the certificate signing secret and is intentionally excluded from routine backups.</p><p>' . ($maintenance ? 'Your existing private environment settings were preserved.' : 'Your environment settings were written to the private .env file. Verify provider credentials and sender-domain authentication before relying on email delivery or accepting live payments.') . '</p><p><strong>Schedule backups:</strong> Add a daily cPanel Cron Job to run <code>' . htmlspecialchars('php ' . $base . '/tools/backup.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>.</p><a href="/login">Sign in to SmartStudyPro</a></main></html>';
        return true;
    }

    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $rows = '';
    foreach ($required as $label => $ok) {
        $rows .= '<li><span>' . ($ok ? '✓' : '✕') . '</span> ' . $escape($label) . '</li>';
    }
    $optionalRows = '';
    foreach ($optional as $label => $ok) {
        $optionalRows .= '<li>' . ($ok ? 'Available' : 'Not installed') . ' — ' . $escape($label) . '</li>';
    }
    $errorHtml = $error !== '' ? '<p class="error">' . $escape(html_entity_decode(strip_tags($error), ENT_QUOTES, 'UTF-8')) . '</p>' : '';
    $disabled = ($missing || !$installKeyReady || $error !== '') ? ' disabled' : '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install SmartStudyPro</title><style>*{box-sizing:border-box}body{margin:0;padding:28px 16px;background:#f4f5f7;color:#202733;font:15px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}.wrap{max-width:760px;margin:auto}.card{background:#fff;border:1px solid #e4e7ec;border-radius:18px;padding:28px;margin:16px 0;box-shadow:0 8px 30px #1720330a}h1{font-size:30px;margin:0 0 8px}h2{font-size:19px;margin:0 0 12px}.muted{color:#667085}.checks{padding:0;list-style:none;display:grid;grid-template-columns:1fr 1fr;gap:8px}.checks li{padding:9px;background:#f8fafc;border-radius:8px}.checks span{font-weight:700;color:#16834a}.checks li:has(span:not(:empty)){color:#202733}.optional{color:#667085;padding-left:20px}label{display:block;font-weight:600;margin:14px 0 5px}input,select{width:100%;padding:12px;border:1px solid #cfd5df;border-radius:9px;font:inherit}button{margin-top:20px;background:#202733;color:#fff;border:0;padding:13px 20px;border-radius:9px;font:inherit;font-weight:650;cursor:pointer}button:disabled{opacity:.4;cursor:not-allowed}.error{padding:12px;background:#fff0ee;color:#a12c1f;border-radius:8px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:600px){.checks,.grid{grid-template-columns:1fr}.card{padding:20px}}</style></head><body><main class="wrap"><section class="card"><h1>Welcome to SmartStudyPro</h1><p class="muted">Let’s prepare SmartStudyPro. ' . ($maintenance ? 'Repair mode safely applies pending migrations, refreshes starter provisioning and creates a verified backup. Existing environment secrets and administrator credentials are preserved.' : 'First-time setup creates the private environment, database, migrations, starter content, administrator and certificate verification keys.') . '</p><h2>Hosting compatibility</h2><p>PHP ' . $escape(PHP_VERSION) . '</p><ul class="checks">' . $rows . '</ul><h2>Optional extensions</h2><ul class="optional">' . $optionalRows . '</ul><p class="muted">Missing required extensions must be enabled in your hosting control panel. A PHP application cannot enable server extensions itself.</p></section>' . $errorHtml . '<form method="post" class="card"><h2>Administrator and site details</h2><input type="hidden" name="_csrf" value="' . $escape((string) $_SESSION['ssp_install_csrf']) . '"><label>One-time setup key</label><input name="install_key" required autocomplete="off"><p class="muted">In cPanel File Manager, enable <strong>Show Hidden Files</strong>, open the private <code>storage/.install-key</code> file and paste its contents here. Do not put this file in the public web root.</p><label>Website URL</label><input type="url" name="app_url" required placeholder="https://example.com" value="' . $escape((string) ($_POST['app_url'] ?? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost')))) . '"><label>Time zone</label><select name="timezone"><option value="Africa/Kampala">Africa/Kampala</option><option value="UTC">UTC</option><option value="Africa/Nairobi">Africa/Nairobi</option><option value="Africa/Dar_es_Salaam">Africa/Dar_es_Salaam</option><option value="Europe/London">Europe/London</option><option value="America/New_York">America/New_York</option></select><div class="grid"><div><label>Administrator name</label><input name="admin_name" required maxlength="120" autocomplete="name" value="' . $escape((string) ($_POST['admin_name'] ?? '')) . '"></div><div><label>Administrator email</label><input type="email" name="admin_email" required autocomplete="email" value="' . $escape((string) ($_POST['admin_email'] ?? '')) . '"></div></div><div class="grid"><div><label>Password (12+ characters)</label><input type="password" name="admin_password" ' . ($maintenance ? '' : 'required') . ' minlength="12" autocomplete="new-password"></div><div><label>Confirm password</label><input type="password" name="admin_password_confirm" ' . ($maintenance ? '' : 'required') . ' minlength="12" autocomplete="new-password"></div></div><h2 style="margin-top:24px">Environment configuration</h2><p class="muted">' . ($maintenance ? 'Repair mode preserves the existing private .env file and all provider credentials. The configuration below is not applied.' : 'Paste or edit the complete KEY=value configuration below. It is validated and written only to the private .env file. Secrets are never saved in the database or shown again after submission. Production mode, debug mode, database/storage paths and administrator email are locked to safe setup values. Fresh certificate-signing keys are generated automatically.') . '</p><label for="env_contents">Private .env contents</label><textarea id="env_contents" name="env_contents" rows="24" spellcheck="false" autocomplete="off" autocapitalize="off" style="width:100%;padding:12px;border:1px solid #cfd5df;border-radius:9px;font:13px/1.5 ui-monospace,SFMono-Regular,Consolas,monospace" ' . ($maintenance ? 'disabled' : 'required') . '>' . $escape((string) (str_replace(["APP_ENV=local","APP_DEBUG=true","DEMO_PAYMENTS_ALLOWED=true","MAIL_DRIVER=log","MAIL_FROM=no-reply@your-domain.example"], ["APP_ENV=production","APP_DEBUG=false","DEMO_PAYMENTS_ALLOWED=false","MAIL_DRIVER=mail","MAIL_FROM=no-reply@" . (string) parse_url((string) ($_POST['app_url'] ?? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'))), PHP_URL_HOST)], (string) @file_get_contents($base . '/.env.example')))) . '</textarea><p class="muted">Keep provider credentials blank if you are not enabling that integration yet. For live payments, enter the DPO Pay credentials supplied by your merchant account and verify them before accepting real payments.</p><button type="submit"' . $disabled . '>' . ($maintenance ? 'Repair and provision SmartStudyPro' : 'Install SmartStudyPro') . '</button></form></main></body></html>';
    return true;
}
