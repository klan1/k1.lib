<?php

/**
 * k1.lib Application Bootstrap
 *
 * Core application class responsible for initializing the application environment,
 * managing database connections, handling web/shell/API modes, and coordinating
 * controller execution.
 *
 * @license Apache-2.0
 * @package k1lib
 */

namespace k1lib;

use k1lib\app\config;
use k1lib\db\PDO_k1;
use k1lib\forms\file_uploads;
use k1lib\notifications\on_DOM;
use k1lib\session\app_session;
use k1lib\session\session_db;
use k1lib\urlrewrite\url;
use PDOException;
use const k1app\K1APP_ASSETS_PATH;
use const k1app\K1APP_ASSETS_URL;
use const k1app\K1APP_BASE_URL;
use const k1app\K1APP_SRC_PATH;
use const k1app\K1APP_CONTROLLERS_PATH;
use const k1app\K1APP_DOMAIN_URL;
use const k1app\K1APP_HOME_URL;
use const k1app\K1APP_ROOT;
use const k1app\K1APP_UPLOADS_PATH;
use const k1app\K1APP_UPLOADS_URL;
use const k1app\K1APP_URL;

/**
 * Main application bootstrap class.
 *
 * Handles application initialization, environment detection (web/shell/API),
 * database connection management, path/url configuration, and controller routing.
 *
 * @property config $config Application configuration object
 * @property bool $is_web Whether the application is running in web mode
 * @property bool $is_shell Whether the application is running in shell mode
 * @property bool $is_api Whether the application is running in API mode
 * @property string $script_path Path to the application entry script
 * @property mixed $tpl Global template object
 * @property static $base_path Application base path
 * @property static $base_url Application base URL
 */
class app {

    /** @var config Application configuration instance */
    protected config $config;

    /** @var bool True if running in web environment */
    public bool $is_web = false;

    /** @var bool True if running in shell environment */
    public bool $is_shell = false;

    /** @var bool True if running in API mode */
    public bool $is_api = false;

    /** @var string Path to the entry script */
    protected string $script_path;

    /** @var string Application base path */
    static string $base_path;

    /** @var string Application base URL */
    static string $base_url;

    /** @var object|null Global template instance */
    protected $tpl;

    /**
     * Database connections indexed by connection index.
     *
     * @var PDO_k1[]
     */
    protected array $db_connections = [];

    /**
     * Constructor for the application bootstrap.
     *
     * @param config $app_config Application configuration instance
     * @param string $script_path Path to the application entry script
     * @param bool $api_mode Whether to run in API mode
     */
    function __construct(config $app_config, string $script_path, $api_mode = false) {
        $this->config = $app_config;
        $this->is_api = $api_mode;
        $this->script_path = $script_path;
        $this->bootstrap();

        $this->db_connections[1] = null;
    }

    /**
     * Bootstrap the application and detect environment mode.
     *
     * Determines whether the application runs in web, shell, or API mode
     * based on server variables and sets appropriate mode constants.
     *
     * @return void
     */
    function bootstrap(): void {
        /**
         * Let's define if is web or shell
         */
        if (array_key_exists('SHELL', $_SERVER)) {
            if ($this->is_api) {
                trigger_error('You can\'t start an API app with shell', E_USER_ERROR);
            }
            $this->is_shell = true;
            define('k1app\K1APP_MODE', 'shell');
        }
        if (array_key_exists('HTTP_HOST', $_SERVER)) {
            if (!$this->is_api) {
                $this->is_web = true;
                define('k1app\K1APP_MODE', 'web');
            } else {
                define('k1app\K1APP_MODE', 'api');
            }
        }

        $this->auto_config();
    }

    /**
     * Automatically configure application paths and URLs.
     *
     * Defines constants for all application paths (root, src, classes, functions,
     * assets, uploads, settings) and URLs based on the server environment.
     *
     * @return void
     */
    function auto_config(): void {
        /**
         * Genral config about paths
         */
        // AUTO CONFIGURATED PATHS
        define('k1app\K1APP_ROOT', str_replace('\\', '/', dirname(dirname($this->script_path)) . '/'));
        define('k1app\K1APP_DIR', basename(K1APP_ROOT) . '/');
        define('k1app\K1APP_DOMAIN', $_SERVER['HTTP_HOST']);

        define('k1app\K1APP_SRC_PATH', K1APP_ROOT . 'src/'); // 2.0
        define('k1app\K1APP_LOCALES_PATH', K1APP_SRC_PATH . 'src/locales/'); // 2.0
        define('k1app\K1APP_CONTROLLERS_PATH', K1APP_SRC_PATH . 'classes/k1app/controllers/'); // 2.0
        define('k1app\K1APP_CLASSES_PATH', K1APP_SRC_PATH . 'classes/'); // 2.0
        define('k1app\K1APP_FUNCTIONS_PATH', K1APP_SRC_PATH . 'functions/'); // 2.0
        define('k1app\K1APP_ASSETS_PATH', K1APP_ROOT . 'public/assets/'); // 2.0
        define('k1app\K1APP_ASSETS_TEMPLATES_PATH', K1APP_ASSETS_PATH . 'templates/'); // 2.0
        define('k1app\K1APP_ASSETS_SMARTY_PATH', K1APP_ASSETS_PATH . 'templates/smarty_tmp/'); // 2.0
        // [Klan1-Developer IA] Static asset paths moved to resources/
        define('k1app\K1APP_ASSETS_IMAGES_PATH', K1APP_ROOT . 'resources/img/'); // 2.0
        define('k1app\K1APP_ASSETS_CSS_PATH', K1APP_ROOT . 'resources/css/'); // 2.0
        define('k1app\K1APP_ASSETS_JS_PATH', K1APP_ROOT . 'resources/js/'); // 2.0
        // define('k1app\K1APP_VIEWS_PATH', \k1app\K1APP_ROOT . '/views/');
        // define('k1app\K1APP_VIEWS_CRUD_PATH', \k1app\K1APP_VIEWS_PATH . '/k1lib.crud/');
        define('k1app\K1APP_SETTINGS_PATH', K1APP_ROOT . 'settings/');
        define('k1app\K1APP_UPLOADS_PATH', K1APP_ASSETS_PATH . 'uploads/');
        define('k1app\K1APP_SHELL_SCRIPTS_PATH', K1APP_ASSETS_PATH . 'shell-scripts/');
        // define('k1app\K1APP_TEMPLATES_PATH', \k1app\K1APP_RESOURCES_PATH . '/templates/');
        define('k1app\K1APP_FONTS_PATH', K1APP_ROOT . 'resources/css/fonts/');

        /**
         * COMPOSER
         */
        define('k1app\COMPOSER_PACKAGES_PATH', K1APP_ROOT . 'vendor/');

        // AUTO CONFIGURATED URLS
        if ($this->is_web) {
            /**
             * If this error is trigger you should set by hand the CONST: k1app\K1APP_BASE_URL
             * with your personal configuration.
             */
            $app_base_url = dirname(dirname(substr($_SERVER['SCRIPT_FILENAME'], strlen($_SERVER['DOCUMENT_ROOT'])))) . '/';
            if ($app_base_url == '//' || $app_base_url == '\/') {
                $app_base_url = '/';
            }
            define('k1app\K1APP_BASE_URL', $app_base_url);

            //    define('k1app\K1APP_DOMAIN_URL', (\k1lib\common\get_http_protocol() . '://') . \k1app\K1APP_DOMAIN);
            define('k1app\K1APP_DOMAIN_URL', '//' . $_SERVER['HTTP_HOST']);

            define('k1app\K1APP_URL', K1APP_DOMAIN_URL . K1APP_BASE_URL);
            define('k1app\K1APP_HOME_URL', K1APP_URL);
            define('k1app\K1APP_ASSETS_URL', K1APP_HOME_URL . 'assets/');
//            define('k1app\K1APP_IMAGES_URL', K1APP_ASSETS_URL . 'images/');
            // [Klan1-Developer IA] Static asset URLs moved to resources/app/
            define('k1app\K1APP_ASSETS_IMAGES_URL', K1APP_HOME_URL . 'resources/app/img/'); // 2.0
            define('k1app\K1APP_ASSETS_CSS_URL', K1APP_HOME_URL . 'resources/app/css/'); // 2.0
            define('k1app\K1APP_ASSETS_JS_URL', K1APP_HOME_URL . 'resources/app/js/'); // 2.0

            define('k1app\K1APP_UPLOADS_URL', K1APP_ASSETS_URL . 'uploads/');
            define('k1app\K1APP_ASSETS_TEMPLATES_URL', K1APP_ASSETS_URL . 'templates/');
            //    define('k1app\K1APP_TEMPLATE_IMAGES_URL', \k1app\K1APP_TEMPLATE_URL . 'img/');

            /**
             * COMPOSER
             */
            define('k1app\COMPOSER_PACKAGES_URL', K1APP_URL . 'vendor/');
        }
    }

    /**
     * Initialize and execute the appropriate controller based on URL routing.
     *
     * Enables file upload handling, URL rewriting, loads the controller from the URL
     * path, and dispatches to the appropriate method based on request type (GET/POST/PUT/DELETE).
     *
     * @return void
     */
    function run_controllers(): void {
        file_uploads::enable(K1APP_UPLOADS_PATH, K1APP_UPLOADS_URL);
        file_uploads::set_overwrite_existent(false);

        url::enable();
        $controller_full = url::get_controller_path_from_url(K1APP_CONTROLLERS_PATH);
        $controller = str_replace('/', '\\', substr($controller_full, strlen(K1APP_CONTROLLERS_PATH), -4));
        $controlle_root_url = K1APP_URL . str_replace('\\', '/', $controller . '/');

        $class = 'k1app\controllers\\' . $controller;
        $class::set_root_url($controlle_root_url);
        $class::link_app($this);

        // TODO: complete this cases
        if ($this->is_web) {
            switch ($_SERVER['REQUEST_METHOD']) {
                case 'GET':
                    $class::launch();
                    break;
                case 'POST':
                    $class::on_post();
                    break;
                case 'PUT':
                    $class::on_post();
                    break;
                case 'DELETE':
                    $class::on_post();
                    break;
                default :
            }
        } else if ($this->is_api) {
            $class::launch();
        } else {
            die('not yet');
        }
    }

    /**
     * Get the application configuration object.
     *
     * @return config The application configuration instance
     */
    public function config(): config {
        return $this->config;
    }

    /**
     * Start the application session with configured options.
     *
     * Enables app sessions, applies configuration settings (session name, IP hashing,
     * user levels), and initializes database-backed session storage if cookies exist.
     *
     * @return void
     */
    function start_app_session(): void {
        app_session::enable();
        app_session::set_session_name($this->config->get_option('app_session_name'));
        app_session::set_use_ip_in_userhash($this->config->get_option('app_session_use_ip_in_userhash'));
        app_session::set_app_user_levels($this->config->get_option('app_session_levels'));
        // TODO: manage non DB session
        app_session::start_session();
        if (isset($_COOKIE[app_session::get_session_name() . '-store'])) {
            session_db::init(self::db());
            session_db::load_data_from_coockie(false);
        }
    }

    /**
     * End the application session and display a goodbye message.
     *
     * Terminates the database session and queues a success notification.
     *
     * @return void
     */
    function end_app_session(): void {
        session_db::end_session(K1APP_BASE_URL);
        on_DOM::queue_mesasage("Bye!", "success");
    }

    /**
     * Get a database connection by index.
     *
     * Creates and returns a PDO connection using configuration settings
     * for database name, user, password, host, port, and type. Connections
     * are cached and reused.
     *
     * @param int $index Connection index identifier (default: 1)
     * @return PDO_k1 The database connection instance
     */
    function db($index = 1): PDO_k1 {
        if ($index === 1) {
            if (empty($this->db_connections[1])) {

                try {
                    /**
                     * @var PDO_k1 
                     */
                    $this->db_connections[1] = new PDO_k1(
                            $this->config->get_option('db_name'),
                            $this->config->get_option('db_user'),
                            $this->config->get_option('db_password'),
                            $this->config->get_option('db_host'),
                            $this->config->get_option('db_port'),
                            $this->config->get_option('db_type')
                    );
                    $this->db_connections[1]->set_verbose_level($this->config->get_option('app_verbose_level'));
                } catch (PDOException $e) {
                    trigger_error($e->getMessage(), E_USER_ERROR);
                }
                $this->db_connections[1]->exec('set names utf8');
            }
        }
        return $this->db_connections[$index];
    }

    /**
     * Set the global template object.
     *
     * @param object $tpl Template instance to use globally
     * @return void
     */
    function set_global_tpl($tpl): void {
        $this->tpl = $tpl;
    }
    /**
     * Get the global template object.
     *
     * @return object|null The global template instance
     */
    function tpl() {
        return $this->tpl;
    }
    
    /**
     * End the application and perform cleanup operations.
     *
     * @return void
     */
    function end_app() {
    }
}
