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

namespace App\Application\Middleware\Event\Ajax;

use App\Infrastructure\Constant\{
    DateFormatConstant,
    FlashTypeConstant
};
use App\Infrastructure\Helper\DateHelper;
use App\Infrastructure\Service\TranslatorService;
use Symfony\Component\HttpFoundation\{
    Response,
    JsonResponse
};
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class GetEventMiddleware
{
    public function __construct(private readonly TranslatorService $translator) {}

    public function __invoke(ControllerEvent $event): bool
    {
        $request = $event->getRequest();
        $startDate = $request->request->getString('start');
        $endDate = $request->request->getString('end');

        if (DateHelper::validateDate(DateFormatConstant::DATE_TIME->value, $startDate) === false ||
            DateHelper::validateDate(DateFormatConstant::DATE_TIME->value, $endDate) === false
        ) {
            $this->setResponse($event);

            return true;
        }

        if ($startDate > $endDate) {
            $this->setResponse($event);

            return true;
        }

        return true;
    }

    protected function setResponse(ControllerEvent $event): void
    {
        $event->setController(fn (): JsonResponse => $this->createErrorResponse());
    }

    private function createErrorResponse(): JsonResponse
    {
        $messages = [
            FlashTypeConstant::ERROR->value => $this->translator->trans('app.flash.form.create.error'),
            FlashTypeConstant::WARNING->value => $this->translator->trans('app.flash.form.create.warning')
        ];

        return new JsonResponse(
            data: [
                'valid' => false,
                'notifyMessage' => $messages
            ],
            status: Response::HTTP_BAD_REQUEST
        );
    }
}
