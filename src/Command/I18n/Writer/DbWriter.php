<?php
declare(strict_types=1);

namespace ADmad\I18n\Command\I18n\Writer;

use Cake\Command\I18n\Message;
use Cake\Command\I18n\MessageCatalog;
use Cake\Command\I18n\Writer\WriterInterface;
use Cake\Core\Exception\CakeException;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Writes extracted translation messages to a database table.
 */
class DbWriter implements WriterInterface
{
    use LocatorAwareTrait;

    /**
     * Default model for storing translation messages.
     *
     * @var string
     */
    public const string DEFAULT_MODEL = 'I18nMessages';

    /**
     * {@inheritDoc}
     *
     * Additional options used by this writer:
     *
     * - `model`: The model name to write messages to.
     * - `languages`: List of locales to create messages for.
     * - `domains`: Optional list of domains to extract messages for.
     * - `paths`: Optional paths used to make message references relative.
     */
    public function write(MessageCatalog $catalog, array $options): void
    {
        $options += [
            'merge' => false,
            'location' => true,
            'model' => static::DEFAULT_MODEL,
            'languages' => [],
            'domains' => [],
            'paths' => [],
        ];

        $modelName = $options['model'];
        if (!is_string($modelName) || $modelName === '') {
            throw new CakeException('The `model` option must be a non-empty string.');
        }

        $model = $this->getTableLocator()->get($modelName);
        $languages = $options['languages'];
        if (!is_array($languages) || $languages === []) {
            throw new CakeException(
                'You must specify the languages list using the `I18n.languages` config or the `--languages` option.',
            );
        }
        $domains = (array)$options['domains'];
        $paths = (array)$options['paths'];
        $merge = (bool)$options['merge'];
        $location = (bool)$options['location'];

        foreach ($catalog->getMessages() as $message) {
            $domain = $message->getDomain();
            if ($domains !== [] && !in_array($domain, $domains, true)) {
                continue;
            }
            if ($merge) {
                $domain = 'default';
            }

            $singular = $message->getMsgid();
            $plural = $message->getPlural();
            $context = $message->getContext();
            $refs = $location ? $this->formatReferences($message, $paths) : null;

            foreach ($languages as $locale) {
                if ($model->exists(compact('domain', 'locale', 'singular'))) {
                    continue;
                }

                $entity = $model->newEntity(
                    compact('domain', 'locale', 'singular', 'plural', 'context', 'refs'),
                    ['guard' => false],
                );
                $model->save($entity);
            }
        }
    }

    /**
     * Format the references of a message.
     *
     * @param \Cake\Command\I18n\Message $message The message.
     * @param array<string> $paths Paths used to make references relative.
     * @return string|null
     */
    protected function formatReferences(Message $message, array $paths): ?string
    {
        $occurrences = [];
        foreach ($message->getReferences() as $file => $lines) {
            $lines = array_values(array_unique($lines));
            $occurrences[] = $file . ':' . implode(';', $lines);
        }

        if ($occurrences === []) {
            return null;
        }

        $occurrences = implode("\n", $occurrences);
        $relativePaths = [];
        foreach ($paths as $path) {
            $relativePaths[] = rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
        }
        if (defined('APP')) {
            $app = realpath(APP);
            if ($app !== false) {
                $relativePaths[] = rtrim($app, '/\\') . DIRECTORY_SEPARATOR;
            }
        }
        usort($relativePaths, function (string $a, string $b): int {
            return strlen($b) - strlen($a);
        });
        $occurrences = str_replace($relativePaths, '', $occurrences);

        return str_replace(DIRECTORY_SEPARATOR, '/', $occurrences);
    }
}
