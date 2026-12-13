<?php

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (BSD). If you did not
 * receive this file, see http://www.horde.org/licenses/bsdl.php.
 *
 * @category Horde
 * @license  http://www.horde.org/licenses/bsdl.php BSD
 * @package  Trean
 */

use Horde\Core\Session\SessionAccess;
use Horde\Injector\Injector;
use Horde\Injector\TopLevel;
use Horde\Trean\Controller\BrowseByTagController;
use Horde\Trean\TreanConfig;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

/**
 * BrowseByTagController must read its configuration from the TreanConfig
 * instance it receives through the constructor.
 *
 * handle() used to call get() on an undefined $injector variable, which
 * made every request to /trean/tag/:tag end in a fatal error before any
 * output was produced.
 *
 * @category Horde
 * @license  http://www.horde.org/licenses/bsdl.php BSD
 * @package  Trean
 *
 * @coversNothing
 */
class Trean_Unit_Controller_BrowseByTagControllerTest extends TestCase
{
    private array $savedGlobals = [];

    protected function setUp(): void
    {
        foreach (['injector', 'registry'] as $name) {
            $this->savedGlobals[$name] = $GLOBALS[$name] ?? null;
        }

        $session = $this->createStub(SessionAccess::class);
        $session->method('getScoped')->willReturn([]);
        $injector = new Injector(new TopLevel());
        $injector->setInstance(SessionAccess::class, $session);
        $GLOBALS['injector'] = $injector;

        $registry = $this->createStub(Horde_Registry::class);
        $registry->method('getAuth')->willReturn('alice');
        $GLOBALS['registry'] = $registry;
    }

    protected function tearDown(): void
    {
        foreach ($this->savedGlobals as $name => $value) {
            if ($value === null) {
                unset($GLOBALS[$name]);
            } else {
                $GLOBALS[$name] = $value;
            }
        }
    }

    public function testHandleReadsContentIndexSettingFromInjectedConfig(): void
    {
        $tagger = $this->createStub(Trean_Tagger::class);
        $tagger->method('getTagIds')->willReturn(['php' => 1]);

        // Rendering the page needs a complete Horde environment. The test
        // only has to show that handle() reaches the configuration lookup
        // through the injected TreanConfig, so that lookup ends the run.
        $config = $this->createMock(TreanConfig::class);
        $config->expects($this->once())
            ->method('get')
            ->with('content_index.enabled')
            ->willThrowException(new RuntimeException('configuration was read'));

        $request = $this->createStub(ServerRequestInterface::class);
        $request->method('getAttribute')->willReturn(['tag' => 'php']);

        $controller = new BrowseByTagController(
            $tagger,
            $this->createStub(Horde_Notification_Handler::class),
            $this->createStub(Horde_PageOutput::class),
            $config
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('configuration was read');
        $controller->handle($request);
    }

    public function testInjectorBuildsControllerWithTreanConfig(): void
    {
        $injector = $GLOBALS['injector'];
        $injector->setInstance(Trean_Tagger::class, $this->createStub(Trean_Tagger::class));
        $injector->setInstance(Horde_Notification_Handler::class, $this->createStub(Horde_Notification_Handler::class));
        $injector->setInstance(Horde_PageOutput::class, $this->createStub(Horde_PageOutput::class));
        $injector->setInstance(TreanConfig::class, new TreanConfig([]));

        $this->assertInstanceOf(
            BrowseByTagController::class,
            $injector->getInstance(BrowseByTagController::class)
        );
    }
}
