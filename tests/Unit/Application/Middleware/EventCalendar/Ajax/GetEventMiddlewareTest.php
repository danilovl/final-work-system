<?php declare(strict_types=1);

namespace App\Tests\Unit\Application\Middleware\EventCalendar\Ajax;

use App\Infrastructure\Constant\DateFormatConstant;
use App\Application\Middleware\EventCalendar\Ajax\GetEventMiddleware;
use App\Infrastructure\Service\TranslatorService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request
};
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class GetEventMiddlewareTest extends TestCase
{
    private GetEventMiddleware $getEventMiddleware;

    protected function setUp(): void
    {
        $translatorService = $this->createStub(TranslatorService::class);
        $translatorService->method('trans')->willReturn('content');

        $this->getEventMiddleware = new GetEventMiddleware($translatorService);
    }

    public function testAttributeHandleSuccess(): void
    {
        $request = new Request;
        $request->attributes->set('type', 'type');
        $start = (new DateTimeImmutable('now -1 minute'))->format(DateFormatConstant::DATE_TIME->value);
        $end = (new DateTimeImmutable)->format(DateFormatConstant::DATE_TIME->value);
        $request->request->set('start', $start);
        $request->request->set('end', $end);

        $controllerEvent = $this->getMockControllerEvent($request);
        $result = $this->getEventMiddleware->__invoke($controllerEvent);

        $this->assertTrue($result);
    }

    public function testHandleFailsDateForm(): void
    {
        $request = new Request;
        $request->attributes->set('type', 'type');
        $start = (new DateTimeImmutable('now -1 minute'))->format(DateFormatConstant::DATABASE->value);
        $end = (new DateTimeImmutable)->format(DateFormatConstant::DATABASE->value);
        $request->request->set('start', $start);
        $request->request->set('end', $end);

        $controllerEvent = $this->getMockControllerEvent($request);
        $this->getEventMiddleware->__invoke($controllerEvent);

        $this->assertInstanceOf(JsonResponse::class, $controllerEvent->getController()());
    }

    public function testAttributeHandleFailsType(): void
    {
        $request = new Request;
        $request->attributes->set('type', null);
        $start = (new DateTimeImmutable('now -1 minute'))->format(DateFormatConstant::DATABASE->value);
        $end = (new DateTimeImmutable)->format(DateFormatConstant::DATABASE->value);
        $request->request->set('start', $start);
        $request->request->set('end', $end);

        $controllerEvent = $this->getMockControllerEvent($request);
        $this->getEventMiddleware->__invoke($controllerEvent);

        $this->assertInstanceOf(JsonResponse::class, $controllerEvent->getController()());
    }

    public function testAttributeHandleFailsDateStart(): void
    {
        $request = new Request;
        $request->attributes->set('type', 'type');
        $start = (new DateTimeImmutable)->format(DateFormatConstant::DATE_TIME->value);
        $end = (new DateTimeImmutable('now -1 minute'))->format(DateFormatConstant::DATE_TIME->value);
        $request->request->set('start', $start);
        $request->request->set('end', $end);

        $controllerEvent = $this->getMockControllerEvent($request);
        $this->getEventMiddleware->__invoke($controllerEvent);

        $this->assertInstanceOf(JsonResponse::class, $controllerEvent->getController()());
    }

    private function getMockControllerEvent(Request $request): ControllerEvent
    {
        return new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            static fn (): bool => true,
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );
    }
}
