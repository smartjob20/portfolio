<?php
namespace Kian\Core\Framework;

if (!defined('ABSPATH')) {
    exit;
}

class ModuleManager
{
    /**
     * All available modules with id => [class, file]
     *
     * @var array<string, array{class: string, file: string}>
     */
    protected array $available_modules = [
        'performance' => [
            'class' => '\\Kian\\Core\\Modules\\Performance\\Performance',
            'file'  => KIAN_CORE_DIR . '/modules/performance/class-performance.php',
        ],
        'mega_menu' => [
            'class' => '\\Kian\\Core\\Modules\\Mega_Menu\\Mega_Menu',
            'file'  => KIAN_CORE_DIR . '/modules/mega-menu/class-mega-menu.php',
        ],
        'white_label' => [
            'class' => '\\Kian\\Core\\Modules\\White_Label\\White_Label',
            'file'  => KIAN_CORE_DIR . '/modules/white-label/class-white-label.php',
        ],
    ];

    protected array $active_map = [];

    public function __construct()
    {
        $opts = get_option('kian_modules', []);
        if (is_array($opts)) {
            $this->active_map = array_map(static fn($v) => (bool) $v, $opts);
        }
    }

    public function is_module_active(string $id): bool
    {
        return !empty($this->active_map[$id]);
    }

    public function load_active_modules(): void
    {
        foreach ($this->available_modules as $id => $meta) {
            if (!$this->is_module_active($id)) {
                continue;
            }
            $file = $meta['file'] ?? '';
            $class = $meta['class'] ?? '';
            if ($file && file_exists($file)) {
                require_once $file;
                if ($class && class_exists($class)) {
                    // Instantiate to let module hook itself
                    new $class();
                }
            }
        }
    }
}
