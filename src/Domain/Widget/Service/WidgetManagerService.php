<?php declare(strict_types=1);

/**
 *
 * This file is part of the FinalWorkSystem project.
 * (c) Vladimir Danilov
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 */

namespace App\Domain\Widget\Service;

use App\Infrastructure\Exception\InvalidArgumentException;
use Webmozart\Assert\Assert;
use App\Domain\Widget\Interfaces\{
    WidgetInterface,
    WidgetManagerInterface
};
use Psr\Container\ContainerInterface;

class WidgetManagerService implements WidgetManagerInterface
{
    private array $widgets = [];

    private array $widgetsGroup = [];

    public function __construct(private readonly ContainerInterface $container) {}

    public function addWidget(string $name, string $serviceName): void
    {
        if (isset($this->widgets[$name])) {
            $message = sprintf('Widget "%s" is already registered', $name);

            throw new InvalidArgumentException($message);
        }

        $this->widgets[$name] = $serviceName;
    }

    public function addWidgetGroup(string $name, array $widgets): void
    {
        Assert::allString($widgets);

        if (isset($this->widgetsGroup[$name])) {
            $message = sprintf('Widget group "%s" is already registered', $name);

            throw new InvalidArgumentException($message);
        }

        foreach ($widgets as $widget) {
            if (!isset($this->widgets[$widget])) {
                $message = sprintf('Widget "%s" not registered', $name);

                throw new InvalidArgumentException($message);
            }
        }

        $this->widgetsGroup[$name] = $widgets;
    }

    public function hasWidget(string $name): bool
    {
        return isset($this->widgets[$name]);
    }

    public function hasWidgetGroup(string $name): bool
    {
        return isset($this->widgetsGroup[$name]);
    }

    public function getWidget(string $name): WidgetInterface
    {
        $widget = $this->widgets[$name] ?? null;
        if ($widget !== null) {
            /** @var WidgetInterface $widgetService */
            $widgetService = $this->container->get($widget);

            return $widgetService;
        }

        $message = sprintf('Widget "%s" not registered', $name);

        throw new InvalidArgumentException($message);
    }

    /**
     * @return WidgetInterface[]
     */
    public function getWidgetGroup(string $name): array
    {
        $widgetsName = $this->widgetsGroup[$name] ?? null;
        if ($widgetsName !== null) {
            $widgets = [];
            foreach ($widgetsName as $widgetName) {
                $widgets[] = $this->getWidget($widgetName);
            }

            return $widgets;
        }

        $message = sprintf('Widget group "%s" not registered', $name);

        throw new InvalidArgumentException($message);
    }

    public function replaceWidgetGroup(string $name, array $widgets): void
    {
        Assert::allString($widgets);

        if (!isset($this->widgetsGroup[$name])) {
            $message = sprintf('Widget group "%s" is not exist', $name);

            throw new InvalidArgumentException($message);
        }

        foreach ($widgets as $widget) {
            if (!isset($this->widgets[$widget])) {
                $message = sprintf('Widget "%s" not registered', $name);

                throw new InvalidArgumentException($message);
            }
        }

        $this->widgetsGroup[$name] = $widgets;
    }
}
