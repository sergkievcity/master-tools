<?php

namespace WebmasterTools;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

require_once WMT_PLUGIN_DIR . 'includes/plugin-settings-templates.php';
require_once WMT_PLUGIN_DIR . 'includes/redirects/redirects.php';
require_once WMT_PLUGIN_DIR . 'includes/security/security.php';
require_once WMT_PLUGIN_DIR . 'includes/inserts/inserts.php';
require_once WMT_PLUGIN_DIR . 'includes/class-storage-manager.php';

/**
 * Plugin bootstrap class.
 *
 * Instantiates all feature modules and, when in the admin context,
 * starts a session and loads the admin layer.
 *
 * @package WebmasterTools
 * @since   1.0.0
 */
class WebMasterTools
{
    /**
     * Container object holding all instantiated module instances.
     *
     * @since 1.0.0
     * @var object
     */
    private $modules;

    /**
     * Constructor.
     *
     * Initialises all modules and conditionally boots the admin layer.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->modules = (object) [];
        $this->init_modules();

        if (is_admin()) {
            if (!session_id()) {
                session_start();
            }
            $this->init_admin();
        }
    }

    /**
     * Instantiates all feature modules and stores them on the modules container.
     *
     * @since 1.0.0
     * @return void
     */
    private function init_modules()
    {
        $this->modules->RedirectsHandler = new Modules\RedirectsHandler();
        $this->modules->WebToolsInserts  = new Modules\WebToolsInserts();
        $this->modules->StorageManager   = new Modules\StorageManager();
        $this->modules->SecurityManager  = new Modules\WebToolsSecurity();
    }

    /**
     * Loads the admin layer and passes the modules container to it.
     *
     * Only called when is_admin() is true. A session is started beforehand
     * so admin tool pages (File Manager, DB Manager) can use $_SESSION for nonces.
     *
     * @since 1.0.0
     * @return void
     */
    private function init_admin()
    {
        require_once WMT_PLUGIN_DIR . 'includes/admin/class-admin.php';
        new Admin\Admin($this->modules);
    }
}
