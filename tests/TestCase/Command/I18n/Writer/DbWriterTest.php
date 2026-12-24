<?php
declare(strict_types=1);

namespace ADmad\I18n\Test\TestCase\Command\I18n\Writer;

use ADmad\I18n\Command\I18n\Writer\DbWriter;
use Cake\Command\I18n\MessageCatalog;
use Cake\Core\Exception\CakeException;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;

/**
 * DbWriter Test Case.
 */
class DbWriterTest extends TestCase
{
    protected array $fixtures = ['plugin.ADmad/I18n.I18nMessages'];

    protected Table $model;

    public function setUp(): void
    {
        parent::setUp();

        $this->model = $this->getTableLocator()->get('I18nMessages');
        $this->model->deleteAll(['1 = 1']);
    }

    public function testWrite(): void
    {
        $file = PLUGIN_TESTS . 'test_app/templates/Pages/extract.php';
        $catalog = new MessageCatalog();
        $catalog->add('default', 'Hello', null, null, $file, 10);
        $catalog->add('domain', 'You have %d new message.', 'You have %d new messages.', null, $file, 11);
        $catalog->add('default', 'letter', null, 'mail', $file, 12);

        $writer = new DbWriter();
        $writer->write($catalog, [
            'merge' => false,
            'location' => true,
            'model' => 'I18nMessages',
            'languages' => ['en_US', 'fr_FR'],
            'domains' => [],
            'paths' => [PLUGIN_TESTS . 'test_app/templates'],
        ]);

        $this->assertSame(6, $this->model->find()->count());

        $result = $this->model->find()
            ->where(['domain' => 'domain', 'locale' => 'en_US'])
            ->enableHydration(false)
            ->firstOrFail();
        $this->assertSame('You have %d new message.', $result['singular']);
        $this->assertSame('You have %d new messages.', $result['plural']);
        $this->assertSame('Pages/extract.php:11', $result['refs']);

        $result = $this->model->find()
            ->where(['singular' => 'letter', 'locale' => 'fr_FR'])
            ->enableHydration(false)
            ->firstOrFail();
        $this->assertSame('mail', $result['context']);
        $this->assertSame('Pages/extract.php:12', $result['refs']);
    }

    public function testWriteMergeAndDomains(): void
    {
        $catalog = new MessageCatalog();
        $catalog->add('default', 'Hello');
        $catalog->add('domain', 'Bye');

        $writer = new DbWriter();
        $writer->write($catalog, [
            'merge' => true,
            'location' => false,
            'model' => 'I18nMessages',
            'languages' => ['en_US'],
            'domains' => ['domain'],
        ]);

        $this->assertSame(1, $this->model->find()->count());
        $result = $this->model->find()->enableHydration(false)->firstOrFail();
        $this->assertSame('default', $result['domain']);
        $this->assertSame('Bye', $result['singular']);
        $this->assertNull($result['refs']);
    }

    public function testWriteSkipsExistingMessages(): void
    {
        $catalog = new MessageCatalog();
        $catalog->add('default', 'test');

        $writer = new DbWriter();
        $writer->write($catalog, [
            'merge' => false,
            'location' => true,
            'model' => 'I18nMessages',
            'languages' => ['en'],
        ]);

        $this->assertSame(1, $this->model->find()
            ->where(['domain' => 'default', 'locale' => 'en', 'singular' => 'test'])
            ->count());
    }

    public function testWriteRequiresLanguages(): void
    {
        $catalog = new MessageCatalog();
        $catalog->add('default', 'Hello');

        $writer = new DbWriter();

        $this->expectException(CakeException::class);
        $writer->write($catalog, [
            'model' => 'I18nMessages',
        ]);
    }
}
