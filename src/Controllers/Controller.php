<?php

namespace App\Controllers;

use App\Helpers\CSRF;
use App\Helpers\DB;
use Slim\Routing\RouteContext;
use Slim\Psr7\Response;
use Smarty\Smarty;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use function _\get;

class Controller extends DB
{
    protected string $cache_path = ROOT_DIR . '/cached';

    protected int|string $cache_time;

    protected ?Smarty $smarty = null;

    protected $isProduction = false;

    public function __construct()
    {
        parent::__construct();

        $this->cache_time = $_ENV['CACHE_TIME'] ?? 86400;

          $env = get($_ENV, 'APP_ENV', 'production');

        $this->isProduction = $env === 'production' ? 1 : 0;
    }

    public function cache_key(string $prefix, array $params = []): string
    {
        ksort($params);

        return $prefix . '-' . md5(json_encode($params));
    }

    /**
     * Cache any file.
     *
     * For .json files, $data is encoded as JSON.
     * For other files, $data is written as-is.
     */
    public function set_cached_file(string $file, mixed $data): bool
    {
      
        if(!$this->isProduction) return false;
        $cacheDir = $this->cache_path;

        if (
            !is_dir($cacheDir) &&
            !mkdir($cacheDir, 0755, true) &&
            !is_dir($cacheDir)
        ) {
            return false;
        }

        $file = ltrim(trim($file), '/\\');
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $file;

        // Create nested directories if required.
        $directory = dirname($cacheFile);

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            return false;
        }

        // Encode only JSON files.
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'json') {
            $data = json_encode(
                $data,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            if ($data === false) {
                return false;
            }
        }

        return file_put_contents($cacheFile, $data, LOCK_EX) !== false;
    }

    /**
     * Retrieve any cached file.
     *
     * For .json files, return decoded data.
     * For other files, return raw contents.
     *
     * $time is the cache lifetime in seconds.
     */
    public function get_cached_file(string $file, int|string|null $time = null): mixed
    {
        $file = ltrim(trim($file), '/\\');
        $cacheFile = $this->cache_path . DIRECTORY_SEPARATOR . $file;

        $cacheTime = ($time !== null && $time !== '')
            ? (int) $time
            : (int) $this->cache_time;

        if (
            !is_file($cacheFile) ||
            (time() - filemtime($cacheFile)) >= $cacheTime
        ) {
            return null;
        }

        $data = file_get_contents($cacheFile);

        if ($data === false) {
            return null;
        }

        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'json') {
            return json_decode($data, true);
        }

        return $data;
    }


    public function redirect(string $url)
    {
        $response    = new \Slim\Psr7\Response();
        $path = $_ENV['APP_URL'] . '/' . $url;
        return $response
            ->withHeader('Location', $path)
            ->withStatus(302);
    }

    public function json(mixed $data = [], int $status = 200): ResponseInterface
    {
        $payload = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $response = new Response();
        $response->getBody()->write($payload ?: '');

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }

    public function xml(
        string $tpl,
        array $data = []
    ): ResponseInterface {
        $smarty = new Smarty();

        $smarty->setTemplateDir(ROOT_DIR . '/src/Views/');

        foreach ($data as $key => $value) {
            $smarty->assign($key, $value);
        }

        $xml = $smarty->fetch($tpl . '.xml');

        $response = new Response();
        $response->getBody()->write($xml);

        return $response->withHeader(
            'Content-Type',
            'application/xml; charset=UTF-8'
        );
    }

    public function html(
        string $tpl,
        ?array $data = null,
        string $pageClass = '',
        array $pageData = [],
        array $meta = [],
        int|bool|null $page_cache = null,

    ): ResponseInterface {
        $smarty = new Smarty();

        $smarty->setTemplateDir(ROOT_DIR . '/src/Views/');
        $smarty->setCompileDir(ROOT_DIR . '/smarty/templates_c/');
        $smarty->setConfigDir(ROOT_DIR . '/smarty/configs/');
        $smarty->setCacheDir(ROOT_DIR . '/smarty/cache/');

        $env = get($_ENV, 'APP_ENV', 'production');

        $smarty->caching = Smarty::CACHING_OFF;
        $smarty->compile_check = true;
        $smarty->force_compile = true;

        if ($env === 'production' && $page_cache !== false) {
            $smarty->caching = Smarty::CACHING_LIFETIME_CURRENT;
            $smarty->compile_check = false;
            $smarty->force_compile = false;
            $smarty->cache_lifetime = (int) $this->cache_time;
        }


        $smarty->assign('pageClass', $pageClass);
        $smarty->assign('pageData', $pageData);
        $smarty->assign('svgData', $this->getSvgData());

        // Meta information.
        if (empty($meta)) {
            $meta = [
                'title'       => get($_ENV, 'APP_TITLE', ''),
                'description' => get($_ENV, 'APP_DESCRIPTION', ''),
                'image'       => get($_ENV, 'APP_META_IMAGE', '')
            ];
        }


        if (!empty($data)) {
            foreach ($data as $key => $value) {
                $smarty->assign($key, $value);
            }

            if (!empty($data['meta'])) {
                $meta = array_merge($meta, $data['meta']);
            }
        }

        $smarty->assign('meta', $meta);

        // CSRF token.
        $csrfContext = $_ENV['AJAX_CSRF_CONTEXT'] ?? '';
        if ($csrfContext) {
            $csrf = new CSRF($csrfContext);

            $csrf->clearHashes($csrfContext);

            $smarty->assign(
                'csrfToken',
                $csrf->string($csrfContext)
            );
        }

        // User session.
        $smarty->assign(
            'isUserLoggedIn',
            !empty($_SESSION['username']) ? 1 : 0
        );

        $smarty->assign(
            'isProduction', $this->isProduction
        );

        $smarty->assign('url', $_ENV['APP_URL']);

        // Smarty plugins and filters.
        $smarty->registerFilter('output', [$this, 'minify_html']);
        $smarty->registerPlugin('function', 'env', [$this, 'env']);
        $smarty->registerPlugin('function', 'js', [$this, 'js']);
        $smarty->registerPlugin('function', 'css', [$this, 'css']);
        $smarty->registerPlugin("function", 'svg', [$this, 'svg']);
        $smarty->registerPlugin('modifier', 'json_encode', 'json_encode');
        $html = $smarty->fetch($tpl . '.html', $page_cache);

        $response = new Response();

        $response->getBody()->write($html);

        return $response;
    }

    public function minify_html(string $tpl_output, mixed $template): string
    {
        $env = get($_ENV, 'APP_ENV', 'production');

        if ($env === 'production') {
            // Remove whitespace between HTML tags only.
            $tpl_output = preg_replace('/>\s+</', '><', $tpl_output);

            // Remove spaces and tabs at line boundaries.
            $tpl_output = preg_replace('/^[\t ]+|[\t ]+$/m', '', $tpl_output);

            // Remove empty lines.
            $tpl_output = preg_replace('/\n{2,}/', "\n", $tpl_output);
        }

        return $tpl_output;
    }

    public function env(array $params = []): mixed
    {
        if (empty($params['var'])) {
            return '';
        }

        return get($_ENV, get($params, 'var', 'DEFAULT'), '');
    }


    public function js(array $params): string
    {
        $file = $params['file'] ?? '';

        if (!$file) {
            return '';
        }

        $module = filter_var(
            $params['module'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        $version = $_ENV['APP_VERSION'] ?? '1.0.0';
        $baseUrl = rtrim($_ENV['APP_URL'] ?? '', '/');

        $src = ($baseUrl ? $baseUrl . '/' : '')
            . ltrim($file, '/')
            . '?v=' . urlencode($version);

        $attributes = $module
            ? 'type="module"'
            : 'defer';

        return sprintf(
            '<script %s src="%s"></script>',
            $attributes,
            htmlspecialchars($src, ENT_QUOTES, 'UTF-8')
        );
    }

    public function css(array $params, mixed $template): string
    {
        $file = $params['file'] ?? '';

        if (!$file) {
            return '';
        }

        $version = $_ENV['APP_VERSION'] ?? '1.0.0';
        $baseUrl = isset($_ENV['APP_URL'])
            ? rtrim($_ENV['APP_URL'], '/')
            : '';

        $src = ($baseUrl ? $baseUrl . '/' : '')
            . $file . '?v=' . $version;

        return '<link href="' .
            htmlspecialchars($src, ENT_QUOTES, 'UTF-8') .
            '" rel="stylesheet" />';
    }

    public function svg(mixed $params)
    {
        if (! empty($params['file'])) {
            $path = PUBLIC_DIR . '/svgs/' . $params['file'] . '.svg';
            return file_exists($path) ? file_get_contents($path) : '';
        }
        return '';
    }

   public function getSvgData(): array
{
    $directory = PUBLIC_DIR . '/svgs';
    $cacheFile = $directory . '/svgs-cache.php';

    if (file_exists($cacheFile) && $this->isProduction) {
        return require $cacheFile;
    }

    $files = glob($directory . '/*.svg');
    $svgs = [];

    foreach ($files as $file) {
        $name = pathinfo($file, PATHINFO_FILENAME);
        $name = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $name))));

        $svgs[$name] = file_get_contents($file);
    }

    $content = "<?php\n\nreturn " . var_export($svgs, true) . ";\n";

    file_put_contents($cacheFile, $content, LOCK_EX);

    return $svgs;
}
}
