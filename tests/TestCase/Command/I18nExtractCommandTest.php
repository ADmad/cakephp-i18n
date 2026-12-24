<?php
declare(strict_types=1);

namespace ADmad\I18n\Test\TestCase\Command;

use ADmad\I18n\Command\I18n\Writer\DbWriter;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Core\Configure;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;
use TestPlugin\Plugin;

/**
 * I18nExtractCommand Test Case.
 */
class I18nExtractCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;

    protected array $fixtures = ['plugin.ADmad/I18n.I18nMessages'];

    protected Table $model;

    public function setUp(): void
    {
        parent::setUp();

        $this->setAppNamespace();
        $this->configApplication(
            'TestApp\Application',
            [PLUGIN_TESTS . 'test_app' . DS . 'config'],
        );

        $this->model = $this->getTableLocator()->get('I18nMessages');
        $this->model->deleteAll(['1 = 1']);

        Configure::write('I18n.languages', ['en_US', 'fr_FR']);
    }

    public function testExecute(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--merge=no '
            . '--paths=' . PLUGIN_TESTS . 'test_app/templates/Pages',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['domain' => 'default'])
            ->count();
        $this->assertTrue($result > 0);

        $result = $this->model->find()
            ->where(['domain' => 'domain'])
            ->count();
        $this->assertTrue($result > 0);

        $result = $this->model->find()
            ->where(['domain' => 'cake'])
            ->count();
        $this->assertTrue($result === 0);

        $result = $this->model->find()
            ->where(['singular' => 'You have %d new message.'])
            ->enableHydration(false)
            ->first();

        $this->assertTrue((bool)$result);

        $result = $this->model->find()
            ->where(['singular' => 'letter'])
            ->enableHydration(false)
            ->first();
        $this->assertEquals('mail', $result['context']);

        $result = $this->model->find()
            ->where([
                'domain' => 'domain',
                'singular' => 'You have %d new message (domain).',
            ])
            ->enableHydration(false)
            ->first();
        $this->assertEquals('You have %d new message (domain).', $result['singular']);
        $this->assertEquals('You have %d new messages (domain).', $result['plural']);
    }

    public function testExecuteError(): void
    {
        Configure::delete('I18n.languages');

        $this->exec('i18n extract');
        $this->assertExitError();
        $this->assertErrorContains('You must specify the languages list using the `I18n.languages` config or the `--languages` option.');
    }

    public function testExtractWithConfiguredWriter(): void
    {
        Configure::write('I18n.extract.writer', DbWriter::class);
        try {
            $this->exec(
                'i18n extract '
                . '--extract-core=no '
                . '--languages=de_DE '
                . '--paths=' . PLUGIN_TESTS . 'test_app/templates/Pages',
            );
            $this->assertExitSuccess();
        } finally {
            Configure::delete('I18n.extract.writer');
        }

        $result = $this->model->find()
            ->where(['locale' => 'de_DE'])
            ->count();
        $this->assertTrue($result > 0);
    }

    public function testExtractWithDomains(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--domains=domain '
            . '--paths=' . PLUGIN_TESTS . 'test_app/templates/Pages',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['domain' => 'default'])
            ->count();
        $this->assertSame(0, $result);

        $result = $this->model->find()
            ->where(['domain' => 'domain'])
            ->count();
        $this->assertTrue($result > 0);
    }

    /**
     * testExecute with merging on method.
     *
     * @return void
     */
    public function testExecuteMerge(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--merge=yes '
            . '--paths=' . PLUGIN_TESTS . 'test_app/templates/Pages',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['domain' => 'default'])
            ->count();
        $this->assertTrue($result > 0);

        $result = $this->model->find()
            ->where(['domain' => 'domain'])
            ->count();
        $this->assertTrue($result === 0);
    }

    /**
     * test exclusions.
     *
     * @return void
     */
    public function testExtractWithExclude(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--exclude=Pages,layout '
            . '--paths=' . PLUGIN_TESTS . 'test_app/templates',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['refs LIKE' => '%extract.php%'])
            ->count();
        $this->assertSame(0, $result);

        $result = $this->model->find()
            ->where(['refs LIKE' => '%cache_form.php%'])
            ->count();
        $this->assertTrue($result > 0);
    }

    /**
     * testExtractWithoutLocations method.
     *
     * @return void
     */
    public function testExtractWithoutLocations(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--exclude=Pages,layout '
            . '--no-location '
            . '--paths=' . PLUGIN_TESTS . 'test_app/templates',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['refs IS NOT' => null])
            ->count();
        $this->assertSame(0, $result);
    }

    /**
     * test extract can read more than one path.
     *
     * @return void
     */
    public function testExtractMultiplePaths(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--paths=' . PLUGIN_TESTS . 'test_app/templates/Pages,' . PLUGIN_TESTS . 'test_app/templates/Posts',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['refs LIKE' => '%extract.php%'])
            ->count();
        $this->assertTrue($result > 0);

        $result = $this->model->find()
            ->where(['refs LIKE' => '%cache_form.php%'])
            ->count();
        $this->assertTrue($result > 0);
    }

    /**
     * Tests that it is possible to exclude plugin paths by enabling the param option for the ExtractTask.
     *
     * @return void
     */
    public function testExtractExcludePlugins(): void
    {
        $this->exec(
            'i18n extract '
            . '--exclude-plugins '
            . '--paths=' . PLUGIN_TESTS . 'test_app/src --extract-core=no',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['refs LIKE' => '%TestPlugin%'])
            ->count();
        $this->assertTrue($result === 0);
    }

    /**
     * Test that is possible to extract messages from a single plugin.
     *
     * @return void
     */
    public function testExtractPlugin(): void
    {
        $plugin = new Plugin();
        $this->loadPlugins([$plugin]);

        $this->exec(
            'i18n extract '
            . '--plugin=TestPlugin --extract-core=no',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['refs LIKE' => '%Pages%'])
            ->count();
        $this->assertTrue($result === 0);

        $result = $this->model->find()
            ->where(['refs LIKE' => '%translate.php%'])
            ->count();
        $this->assertTrue($result > 0);
    }

    /**
     * Test that is possible to extract messages from a vendored plugin.
     *
     * @return void
     */
    public function testExtractVendoredPlugin(): void
    {
        // phpcs:ignore
        $plugin = new \Company\TestPluginThree\Plugin();
        $this->loadPlugins([$plugin]);

        $this->exec(
            'i18n extract '
            . '--extract-core=no '
            . '--plugin=Company/TestPluginThree',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['domain' => 'default'])
            ->count();
        $this->assertTrue($result === 0);

        $result = $this->model->find()
            ->where(['domain' => 'company/test_plugin_three'])
            ->count();
        $this->assertTrue($result > 0);
    }

    /**
     *  Test that the extract shell scans the core libs.
     *
     * @return void
     */
    public function testExtractCore(): void
    {
        $this->exec(
            'i18n extract '
            . '--extract-core=yes '
            . '--paths=' . PLUGIN_TESTS . 'test_app/src',
        );
        $this->assertExitSuccess();

        $result = $this->model->find()
            ->where(['domain' => 'cake'])
            ->count();
        $this->assertTrue($result > 0);
    }
}
