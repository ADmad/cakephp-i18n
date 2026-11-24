<?php
declare(strict_types=1);

namespace ADmad\I18n\Test\Routing\Route;

use ADmad\I18n\Routing\Route\I18nRoute;
use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;

/**
 * Tests for I18nRoute.
 */
class I18nRouteTest extends TestCase
{
    /**
     * setUp method.
     *
     * @return void
     */
    public function setUp(): void
    {
        Configure::write('I18n.languages', ['en', 'fr', 'de']);

        Router::reload();
    }

    /**
     * Test constructor.
     *
     * @return void
     */
    public function testConstructor(): void
    {
        $route = new I18nRoute('/{controller}/{action}');
        $this->assertEquals('/{lang}/{controller}/{action}', $route->template);
        $this->assertEquals([], $route->defaults);
        $this->assertEquals(
            [
                'lang' => 'en|fr|de',
                'inflect' => 'dasherize',
                'persist' => ['lang'],
                '_ext' => [],
            ],
            $route->options,
        );

        $route = new I18nRoute('/');
        $this->assertEquals('/{lang}', $route->template);

        $route = new I18nRoute('/{controller}/{action}', [], ['lang' => 'fr|es']);
        $this->assertEquals('fr|es', $route->options['lang']);

        $route = new I18nRoute('/prefix/{lang}/{controller}');
        $this->assertEquals('/prefix/{lang}/{controller}', $route->template);
    }

    /**
     * @see https://github.com/ADmad/cakephp-i18n/issues/31
     * @return void
     */
    public function testUrlWithNamedRoute(): void
    {
        Router::createRouteBuilder('/')->connect(
            '/blog/{id}-{slug}',
            ['controller' => 'Posts', 'action' => 'show'],
            [
                'id' => '\d+',
                'slug' => '[0-9A-Za-z\-]+',
                'pass' => ['id', 'slug'],
                '_name' => 'blog_show',
                'routeClass' => 'ADmad/I18n.I18nRoute',
            ],
        );
        $request = new ServerRequest();
        $request = $request->withParam('lang', 'en')
            ->withParam('controller', 'Posts')
            ->withParam('action', 'index');
        Router::setRequest($request);

        $result = Router::url(['_name' => 'blog_show', 'id' => '123', 'slug' => 'hello']);
        $this->assertEquals('/en/blog/123-hello', $result);
    }

    public function testRouteMatchingWithoutPersistedLang(): void
    {
        Router::createRouteBuilder('/')->connect(
            '/blog/{id}-{slug}',
            ['controller' => 'Posts', 'action' => 'show'],
            [
                'id' => '\d+',
                'slug' => '[0-9A-Za-z\-]+',
                'pass' => ['id', 'slug'],
                '_name' => 'blog_show',
                'routeClass' => 'ADmad/I18n.I18nRoute',
            ],
        );
        $request = new ServerRequest();
        Router::setRequest($request);

        $result = Router::url(['_name' => 'blog_show', 'id' => '123', 'slug' => 'hello']);
        $this->assertEquals('/en/blog/123-hello', $result);
    }
}
