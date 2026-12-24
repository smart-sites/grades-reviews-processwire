<?php

namespace ProcessWire;

use GradesCom\GradesReviewsProcessWire\WidgetCode;

require_once __DIR__ . '/WidgetCode.php';

/**
 * Grades.com Reviews for ProcessWire.
 *
 * Shows a Grades.com review widget from a template ($modules->get('GradesReviews')->render()) or from a
 * [grades-widget] shortcode in page content.
 *
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 *
 * @property string $widgetCode The embed code from Grades.com > Review Widgets.
 * @property int $shortcode Whether [grades-widget] in page output is replaced.
 */
class GradesReviews extends WireData implements Module, ConfigurableModule
{
    public static function getModuleInfo()
    {
        return [
            'title' => 'Grades.com Reviews',
            'summary' => 'Show your Google reviews and reviews from other sites with a Grades.com review widget.',
            'version' => '1.0.0',
            'author' => 'Grades.com',
            'href' => 'https://www.grades.com/integrations',
            'icon' => 'star',
            'singular' => true,
            'autoload' => true,
            'requires' => 'ProcessWire>=3.0.0, PHP>=7.4.0',
        ];
    }

    public function __construct()
    {
        parent::__construct();

        $this->set('widgetCode', '');
        $this->set('shortcode', 1);
    }

    public function init()
    {
        if ($this->shortcode) {
            $this->addHookAfter('Page::render', $this, 'replaceShortcodes');
        }
    }

    /**
     * The widget embed for templates: echo $modules->get('GradesReviews')->render();
     *
     * @param mixed $input Embed code, a settings map such as ['type' => 'carousel', 'key' => '...'], or nothing
     *                     for the default widget from the module settings.
     */
    public function render($input = null): string
    {
        $settings = ($input === null || $input === '' || $input === [])
            ? $this->defaults()
            : WidgetCode::settings($input);

        return WidgetCode::embed($settings);
    }

    /**
     * The default widget settings from the module configuration.
     *
     * @return array<string, string>
     */
    public function defaults(): array
    {
        return WidgetCode::parse((string) $this->widgetCode);
    }

    /**
     * Replaces [grades-widget] and [grades-widget type="carousel" key="..."] in the output of front-end pages.
     */
    public function replaceShortcodes(HookEvent $event): void
    {
        $page = $event->object;
        $html = $event->return;

        if (!\is_string($html) || strpos($html, '[grades-widget') === false) {
            return;
        }

        if ($page instanceof Page && $page->template == 'admin') {
            return;
        }

        $event->return = $this->shortcodes($html);
    }

    /**
     * The text with every [grades-widget] shortcode replaced by its widget element, and the loader added once.
     */
    public function shortcodes(string $html): string
    {
        $defaults = $this->defaults();

        $html = (string) preg_replace_callback(
            '/(<p>\s*)?\[grades-widget((?:\s+[a-z][a-z0-9-]*=(?:"[^"\]]*"|&quot;[^"\]]*?&quot;))*)\s*\](\s*<\/p>)?/i',
            static function (array $match) use ($defaults): string {
                $params = [];
                $attributes = str_replace('&quot;', '"', $match[2]);

                if (preg_match_all('/([a-z][a-z0-9-]*)="([^"]*)"/i', $attributes, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $params[strtolower($pair[1])] = html_entity_decode($pair[2], ENT_QUOTES, 'UTF-8');
                    }
                }

                if (!$params) {
                    return WidgetCode::render($defaults);
                }

                // A shortcode that gives only one of the two takes the other from the default widget.
                $type = $params['type'] ?? $params['layout'] ?? ($defaults['grades-widget'] ?? '');
                $key = $params['key'] ?? ($defaults['key'] ?? '');
                unset($params['type'], $params['layout'], $params['key']);

                return WidgetCode::render(WidgetCode::fromParams(['type' => $type, 'key' => $key] + $params));
            },
            $html
        );

        return WidgetCode::addLoader($html);
    }

    public function getModuleConfigInputfields(InputfieldWrapper $inputfields)
    {
        $modules = $this->wire('modules');

        /** @var InputfieldTextarea $field */
        $field = $modules->get('InputfieldTextarea');
        $field->attr('name', 'widgetCode');
        $field->attr('value', WidgetCode::filter((string) $this->widgetCode));
        $field->attr('rows', 5);
        $field->attr('placeholder', '<div data-grades-widget="carousel" data-key="..."></div>');
        $field->label = $this->_('Default widget code');
        $field->description = $this->_('In Grades.com, open Review Widgets (https://my.grades.com/review-widgets), choose a design and copy its code here.');
        $field->notes = $this->_('Only the widget settings are used, never scripts. Shown by $modules->get(\'GradesReviews\')->render() and by the [grades-widget] shortcode.');
        $inputfields->add($field);

        /** @var InputfieldCheckbox $field */
        $field = $modules->get('InputfieldCheckbox');
        $field->attr('name', 'shortcode');
        $field->attr('value', 1);
        $field->attr('checked', $this->shortcode ? 'checked' : '');
        $field->label = $this->_('Replace the [grades-widget] shortcode in page content');
        $field->notes = $this->_('Turn off if you only print the widget from your templates.');
        $inputfields->add($field);

        return $inputfields;
    }
}
