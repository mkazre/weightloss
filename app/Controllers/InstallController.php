<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

/**
 * Browser-based installer / updater for hosts without SSH (e.g. DirectAdmin).
 *
 *   1. Put a long random value in .env:   installer.key = 'some-long-secret'
 *   2. Visit https://your-domain/install and enter that key.
 *   3. It runs all pending database migrations and, on a fresh database only,
 *      seeds the catalogue, settings and first admin (StoreSeeder).
 *   4. Blank the key in .env again afterwards — the page then returns 404.
 *
 * Deliberately standalone: it must work before any store table exists.
 */
class InstallController extends Controller
{
    private function key(): string
    {
        return trim((string) env('installer.key', ''));
    }

    private function guard(): void
    {
        if (strlen($this->key()) < 16) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    public function index()
    {
        $this->guard();

        return $this->screen(null, $this->checks());
    }

    public function run()
    {
        $this->guard();

        if (! hash_equals($this->key(), (string) $this->request->getPost('key'))) {
            sleep(2);

            return $this->screen(['ok' => false, 'log' => ['Installer key is incorrect.']], $this->checks());
        }

        $log = [];
        $ok  = true;

        try {
            $db = db_connect();
            $db->initialize();
            $log[] = 'Connected to database "' . $db->getDatabase() . '" (' . $db->DBDriver . ').';

            $migrate = service('migrations');
            $migrate->setNamespace(null)->latest();
            $log[] = 'Database migrations are up to date.';

            // Migrations insert a few default settings, so "fresh" = no accounts and no products yet.
            $isFresh = $db->table('users')->countAllResults() === 0
                && $db->table('products')->countAllResults() === 0;
            if ($isFresh) {
                \Config\Database::seeder()->call('StoreSeeder');
                $log[] = 'Fresh install: catalogue, settings, shipping zones, coupons and first admin created.';
                $log[] = 'Admin login: admin@example.co.za / ' . \App\Database\Seeds\StoreSeeder::$adminPassword . ' — shown only once. Save it now.';
            } else {
                $log[] = 'Existing store data found — seeding skipped (your products, orders and settings are untouched).';
            }

            cache()->clean();
            $log[] = 'Cache cleared.';
        } catch (Throwable $e) {
            $ok    = false;
            $log[] = 'Error: ' . $e->getMessage();
            log_message('error', 'Installer: {msg}', ['msg' => $e->getMessage()]);
        }

        return $this->screen(['ok' => $ok, 'log' => $log], $this->checks());
    }

    /** Server requirement checks shown on the page. */
    private function checks(): array
    {
        $rows = [
            ['PHP 8.2 or newer (running ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.2.0', '>=')],
        ];
        foreach (['intl', 'mbstring', 'curl', 'mysqli', 'json', 'gd'] as $ext) {
            $rows[] = ["PHP extension: {$ext}", extension_loaded($ext)];
        }
        foreach (['cache', 'logs', 'session', 'uploads'] as $dir) {
            $rows[] = ["writable/{$dir} is writable", is_writable(WRITEPATH . $dir)];
        }
        $rows[] = ['uploads/products is writable', is_writable(FCPATH . 'uploads/products')];
        $rows[] = ['encryption.key is set in .env', (string) env('encryption.key', '') !== ''];
        $rows[] = ['CI_ENVIRONMENT is production', ENVIRONMENT === 'production'];

        return $rows;
    }

    private function screen(?array $result, array $checks): string
    {
        $h   = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $out = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex, nofollow"><title>Store installer</title><style>'
            . 'body{font-family:system-ui,sans-serif;background:#f4f6f5;color:#1d2b24;margin:0;padding:32px 16px}'
            . '.card{max-width:640px;margin:0 auto;background:#fff;border:1px solid #dfe5e2;border-radius:12px;padding:28px}'
            . 'h1{font-size:22px;margin:0 0 4px}p{color:#5b6b63}ul{list-style:none;padding:0}li{padding:6px 0;border-bottom:1px solid #eef1ef}'
            . '.y{color:#0B4EA2;font-weight:700}.n{color:#b42318;font-weight:700}input{width:100%;padding:10px;border:1px solid #ccd5d0;border-radius:8px;box-sizing:border-box}'
            . 'button{margin-top:12px;background:#0B4EA2;color:#fff;border:0;border-radius:8px;padding:11px 18px;font-weight:600;cursor:pointer}'
            . '.box{padding:14px;border-radius:8px;margin:16px 0}.ok{background:#EAF2FD}.bad{background:#fdecea}</style></head><body><div class="card">'
            . '<h1>Store installer / updater</h1><p>Runs database migrations and, on an empty database, creates the starter store.</p>';

        if ($result) {
            $out .= '<div class="box ' . ($result['ok'] ? 'ok' : 'bad') . '"><strong>' . ($result['ok'] ? 'Done.' : 'Not completed.') . '</strong><ul>';
            foreach ($result['log'] as $line) {
                $out .= '<li>' . $h($line) . '</li>';
            }
            $out .= '</ul>' . ($result['ok'] ? '<p><strong>Now blank <code>installer.key</code> in .env</strong>, then <a href="' . $h(site_url('admin')) . '">open the admin</a>.</p>' : '') . '</div>';
        }

        $out .= '<h3>Server checks</h3><ul>';
        foreach ($checks as [$label, $pass]) {
            $out .= '<li><span class="' . ($pass ? 'y">✓' : 'n">✗') . '</span> ' . $h($label) . '</li>';
        }
        $out .= '</ul><form method="post" action="">' . csrf_field()
            . '<label for="k"><strong>Installer key</strong> (the installer.key value from .env)</label><input id="k" type="password" name="key" required autocomplete="off">'
            . '<button type="submit">Run install / update</button></form></div></body></html>';

        return $out;
    }
}
