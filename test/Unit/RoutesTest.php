<?php

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (BSD). If you
 * did not receive this file, see http://www.horde.org/licenses/bsdl.php.
 *
 * @category Horde
 * @copyright 2026 The Horde Project
 * @license http://www.horde.org/licenses/bsdl.php BSD
 * @package Trean
 * @subpackage UnitTests
 */

use Horde\Routes\GroupMapper;
use Horde\Trean\Controller\BrowseByTagController;
use Horde\Trean\Controller\DeleteBookmarkController;
use Horde\Trean\Controller\SaveBookmarkController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Loads config/routes.php the way Horde\Core\RuntimeRoutesProvider does:
 * included inside a GroupMapper group with the application's webroot as
 * prefix. GroupMapper rejects the legacy connect() API, so this fails as
 * soon as a route definition falls back to it (horde/trean#10).
 *
 * @coversNothing
 */
class Trean_Unit_RoutesTest extends TestCase
{
    private GroupMapper $mapper;

    protected function setUp(): void
    {
        $routeFile = dirname(__DIR__, 2) . '/config/routes.php';
        $this->mapper = new GroupMapper();
        $this->mapper->group(
            ['prefix' => '/trean', 'defaults' => ['app' => 'trean']],
            function (GroupMapper $m) use ($routeFile): void {
                $mapper = $m;
                include $routeFile;
            }
        );
    }

    public static function routeProvider(): array
    {
        return [
            'save' => ['/trean/b/save', SaveBookmarkController::class],
            'delete' => ['/trean/b/delete', DeleteBookmarkController::class],
            'tag' => ['/trean/tag/php', BrowseByTagController::class],
        ];
    }

    #[DataProvider('routeProvider')]
    public function testRouteMatchesController(string $path, string $controller): void
    {
        $match = $this->mapper->match($path);

        $this->assertNotNull($match);
        $this->assertSame($controller, $match['controller']);
        $this->assertSame('trean', $match['app']);
    }

    public function testTagPlaceholderIsExtracted(): void
    {
        $match = $this->mapper->match('/trean/tag/php');

        $this->assertNotNull($match);
        $this->assertSame('php', $match['tag']);
    }

    public function testRoutesAreNamed(): void
    {
        $names = $this->mapper->getRouteNames();

        $this->assertArrayHasKey('SaveBookmark', $names);
        $this->assertArrayHasKey('DeleteBookmark', $names);
        $this->assertArrayHasKey('BrowseByTag', $names);
    }
}
