<?php
declare(strict_types=1);

/**
 * Minimal replacement of the ProcessWire API parts used by JkImagePlaceholder.
 * This allows testing the logic of the module without a ProcessWire installation and database.
 *
 * The test site is installed inside a subdirectory (urls->root = '/sub/'),
 * so the tests also cover ProcessWire installations inside a subdirectory.
 */

namespace ProcessWire;

class WireException extends \Exception
{
}

interface Module
{
}

interface ConfigurableModule
{
}

/**
 * Replacement of HookEvent: object and arguments of the hooked method
 */
class HookEvent
{
    public mixed $object;
    protected array $arguments;

    public function __construct(mixed $object = null, array $arguments = [])
    {
        $this->object = $object;
        $this->arguments = $arguments;
    }

    public function arguments(int $index, mixed $value = null): mixed
    {
        if (func_num_args() > 1) {
            $this->arguments[$index] = $value;
            return $this;
        }
        return $this->arguments[$index] ?? null;
    }
}

/**
 * Replacement of $input: GET and POST values are set by the tests
 */
class WireInput
{
    public array $getData = [];
    public array $postData = [];

    public function get(?string $key = null): mixed
    {
        return $key === null ? $this->getData : ($this->getData[$key] ?? null);
    }

    public function post(?string $key = null): mixed
    {
        return $key === null ? $this->postData : ($this->postData[$key] ?? null);
    }
}

class Language
{
    public function __construct(public int $id, protected bool $default = false)
    {
    }

    public function isDefault(): bool
    {
        return $this->default;
    }

    public function __toString(): string
    {
        return (string)$this->id;
    }
}

/**
 * Replacement of $languages: default language (id 1) and German (id 1010)
 */
class Languages implements \IteratorAggregate
{
    /** @var Language[] */
    public array $items;

    public function __construct()
    {
        $this->items = [new Language(1, true), new Language(1010)];
    }

    public function get(int $id): ?Language
    {
        foreach ($this->items as $language) {
            if ($language->id === $id) {
                return $language;
            }
        }
        return null;
    }

    public function getDefault(): Language
    {
        return $this->items[0];
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }
}

class User
{
    public function __construct(public ?Language $language = null)
    {
    }
}

class WireCSRFException extends WireException
{
}

/**
 * Replacement of $session->CSRF
 */
class SessionCSRF
{
    public bool $valid = true;

    public function validate(): bool
    {
        if (!$this->valid) {
            throw new WireCSRFException('This request was aborted because it appears to be forged.');
        }
        return true;
    }
}

/**
 * Replacement of Pagefile/Pageimage (only the properties used by the module)
 */
class Pagefile
{
    public string $filename;
    public string $basename;

    public function __construct(string $filename)
    {
        $this->filename = $filename;
        $this->basename = basename($filename);
    }
}

/**
 * Replacement of an Inputfield (only the methods used by the module, its hooks and the module config)
 * All other settings (label, description, notes, required, showIf,...) are stored inside $settings.
 */
class Inputfield
{
    const collapsedNo = 0;
    const collapsedYes = 1;
    const collapsedBlank = 2;

    public string $type = 'Inputfield';
    public string $label = '';
    public string $prependedMarkup = '';
    public string $appendedMarkup = '';
    public string $name = '';
    public mixed $value = '';
    public array $errors = [];
    /** @var array options of select, radios and checkboxes: value => [label, attributes] */
    public array $options = [];
    public array $settings = [];
    protected array $attributes = [];

    public function __construct(string $type = 'Inputfield')
    {
        $this->type = $type;
    }

    public function __get(string $key): mixed
    {
        return $this->settings[$key] ?? null;
    }

    public function __set(string $key, mixed $value): void
    {
        $this->settings[$key] = $value;
    }

    public function error(string $text): static
    {
        $this->errors[] = $text;
        return $this;
    }

    public function set(string $key, mixed $value): static
    {
        if ($key === 'value') {
            $this->value = $value;
        } else {
            $this->settings[$key] = $value;
        }
        return $this;
    }

    /**
     * Get or set an attribute - "id+name" sets both attributes like in ProcessWire
     */
    public function attr(string $key, mixed $value = null): mixed
    {
        if ($value === null) {
            return match ($key) {
                'name' => $this->name,
                'value' => $this->value,
                default => $this->attributes[$key] ?? null,
            };
        }
        foreach (explode('+', $key) as $k) {
            match ($k) {
                'name' => $this->name = (string)$value,
                'value' => $this->value = $value,
                default => $this->attributes[$k] = $value,
            };
        }
        return $this;
    }

    public function addOption(mixed $value, string $label = '', array $attributes = []): static
    {
        $this->options[(string)$value] = [$label, $attributes];
        return $this;
    }

    public function addOptions(array $options): static
    {
        foreach ($options as $value => $label) {
            $this->addOption($value, (string)$label);
        }
        return $this;
    }

    public function prependMarkup(string $markup): void
    {
        $this->prependedMarkup = $markup;
    }

    public function appendMarkup(string $markup): void
    {
        $this->appendedMarkup = $markup;
    }

    public function render(): string
    {
        return '<input name="' . htmlspecialchars($this->name) . '">';
    }
}

/**
 * Replacement of InputfieldWrapper/InputfieldFieldset: contains other inputfields
 */
class InputfieldWrapper extends Inputfield
{
    /** @var Inputfield[] */
    public array $children = [];

    public function add(Inputfield $inputfield): static
    {
        $this->children[] = $inputfield;
        return $this;
    }

    /**
     * All inputfields inside this wrapper (recursive) with the name as key
     * @return Inputfield[]
     */
    public function getAll(): array
    {
        $all = [];
        foreach ($this->children as $child) {
            if ($child->name !== '') {
                $all[$child->name] = $child;
            }
            if ($child instanceof InputfieldWrapper) {
                $all += $child->getAll();
            }
        }
        return $all;
    }

    public static function getMarkup(): array
    {
        return [
            'item_description' => '<p class="description">{out}</p>',
            'item_notes' => '<p class="notes">{out}</p>',
        ];
    }
}

class Page
{
    public function __construct(public string $template = 'basic-page')
    {
    }
}

class Paths
{
    public string $root;
    public string $assets;

    public function __construct(string $root)
    {
        $this->root = $root;
        $this->assets = $root . 'site/assets/';
    }

    // paths->JkImagePlaceholder = folder of the module
    public function __get(string $name): string
    {
        return $this->root . 'site/modules/' . $name . '/';
    }
}

class Urls
{
    public string $root = '/sub/';
    public string $admin = '/sub/processwire/';

    public function __get(string $name): string
    {
        return $this->root . 'site/modules/' . $name . '/';
    }
}

class FilenameArray
{
    public array $items = [];

    public function add(string $item): void
    {
        $this->items[] = $item;
    }
}

class Config
{
    public Paths $paths;
    public Urls $urls;
    public string $dateFormat = 'Y-m-d H:i:s';
    public FilenameArray $scripts;
    public FilenameArray $styles;

    public function __construct(string $root)
    {
        $this->paths = new Paths($root);
        $this->urls = new Urls();
        $this->scripts = new FilenameArray();
        $this->styles = new FilenameArray();
    }
}

/**
 * Replacement of $modules - stores the module config inside a static array
 */
class Modules
{
    public static array $config = [];
    public array $installed = [];

    public function getConfig(mixed $module): array
    {
        return self::$config;
    }

    public function saveConfig(mixed $module, mixed $data, mixed $value = null): bool
    {
        if (is_string($data)) {
            self::$config[$data] = $value;
        } else {
            self::$config = $data;
        }
        return true;
    }

    public function isInstalled(string $name): bool
    {
        return in_array($name, $this->installed, true);
    }

    /**
     * Get an inputfield module (a new instance for each call like in ProcessWire)
     */
    public function get(string $name): Inputfield
    {
        return in_array($name, ['InputfieldFieldset', 'InputfieldWrapper'], true)
            ? new InputfieldWrapper($name) : new Inputfield($name);
    }
}

class Files
{
    public function find(string $path, array $options = []): array
    {
        if (!is_dir($path)) {
            return [];
        }
        $extensions = array_map('strtolower', (array)($options['extensions'] ?? []));
        $iterator = (($options['recursive'] ?? true) === false)
            ? new \IteratorIterator(new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS))
            : new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
        $files = [];
        foreach ($iterator as $file) {
            if ($file->isFile() && (!$extensions || in_array(strtolower($file->getExtension()), $extensions, true))) {
                $files[] = str_replace('\\', '/', $file->getPathname());
            }
        }
        sort($files);
        return $files;
    }

    /** @var string[] directories created by the module */
    public array $createdDirs = [];

    public function mkdir(string $path, bool $recursive = false): bool
    {
        $this->createdDirs[] = $path;
        return is_dir($path) || @mkdir($path, 0777, true);
    }

    public function unlink(string $file): bool
    {
        return is_file($file) && @unlink($file);
    }

    /** @var string[] directories that should be removed (not removed really, because the test site is shared) */
    public array $removedDirs = [];

    public function rmdir(string $path, bool $recursive = false): bool
    {
        $this->removedDirs[] = $path;
        return true;
    }

    public function filePutContents(string $file, string $content): int|false
    {
        $this->mkdir(dirname($file), true);
        return file_put_contents($file, $content);
    }
}

class Sanitizer
{
    public function entities(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    public function text(mixed $value): string
    {
        return trim(strip_tags((string)$value));
    }
}

class Session
{
    public array $messages = [];
    public array $warnings = [];
    public array $data = [];
    public SessionCSRF $CSRF;

    public function __construct()
    {
        $this->CSRF = new SessionCSRF();
    }

    public function message(string $text): void
    {
        $this->messages[] = $text;
    }

    public function warning(string $text): void
    {
        $this->warnings[] = $text;
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }
}

class WireDateTime
{
    public function date(string $format): string
    {
        return date($format);
    }
}

/**
 * Global API variables of the test
 */
final class TestWire
{
    public static array $api = [];
    /** @var array messages and warnings of the module ($this->message(), $this->warning()) */
    public static array $notices = [];
    /** @var array hooks added by the module: [type, method, object, handler] */
    public static array $hooks = [];

    public static function setup(string $root): void
    {
        self::$api = [
            'config' => new Config($root),
            'modules' => new Modules(),
            'files' => new Files(),
            'sanitizer' => new Sanitizer(),
            'session' => new Session(),
            'datetime' => new WireDateTime(),
            'languages' => null,
            'user' => null,
            'input' => new WireInput(),
            'page' => null,
        ];
        self::$notices = [];
        self::$hooks = [];
    }
}

/**
 * Replacement of the ProcessWire instance: wire()->modules etc.
 */
class ApiProxy
{
    public function __get(string $name): mixed
    {
        return wire($name);
    }
}

function wire(?string $name = null): mixed
{
    if ($name === null) {
        return new ApiProxy();
    }
    return TestWire::$api[$name] ?? null;
}

/**
 * Replacement of WireData: undeclared properties are stored inside the data array
 */
class WireData
{
    protected array $data = [];

    public function __construct()
    {
    }

    public function wire(?string $name = null): mixed
    {
        return wire($name);
    }

    public function __get(string $key): mixed
    {
        // like ProcessWire: API variables are available as properties ($this->modules)
        return $this->data[$key] ?? wire($key);
    }

    public function __set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function addHookBefore(string $method, object $object, string $handler): void
    {
        TestWire::$hooks[] = ['before', $method, $object, $handler];
    }

    public function addHookAfter(string $method, object $object, string $handler): void
    {
        TestWire::$hooks[] = ['after', $method, $object, $handler];
    }

    public function set(string $key, mixed $value): static
    {
        $this->data[$key] = $value;
        return $this;
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function _(string $text): string
    {
        return $text;
    }

    public function className(): string
    {
        return (new \ReflectionClass($this))->getShortName();
    }

    public function __toString(): string
    {
        return $this->className();
    }

    public function message(string $text): static
    {
        TestWire::$notices[] = $text;
        return $this;
    }

    public function warning(string $text): static
    {
        TestWire::$notices[] = $text;
        return $this;
    }
}
