<?php

namespace zeroline\MiniLoom\Tests\Controlling\HTTP;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use zeroline\MiniLoom\Controlling\BaseController;
use zeroline\MiniLoom\Controlling\HTTP\Controller;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ControllerTest extends TestCase
{
    public function testControllerCanBeAutoloaded(): void
    {
        $this->assertFalse(class_exists(Controller::class, false));
        $this->assertTrue(class_exists(Controller::class));
        $this->assertTrue(is_subclass_of(Controller::class, BaseController::class));
    }

    public function testApplicationControllerCanExtendHttpController(): void
    {
        $this->assertFalse(class_exists(Controller::class, false));

        $controller = new class extends Controller {
        };

        $this->assertInstanceOf(Controller::class, $controller);
        $this->assertInstanceOf(BaseController::class, $controller);
    }
}
