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

namespace App\Domain\EventCalendar\Controller;

use App\Domain\EventCalendar\Http\{
    EventCalendarManageHandle,
    EventCalendarReservationHandle
};
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\Attribute\Lazy;

readonly class EventCalendarController
{
    public function __construct(
        #[Lazy]
        private EventCalendarReservationHandle $eventCalendarReservationHandle,
        #[Lazy]
        private EventCalendarManageHandle $eventCalendarManageHandle
    ) {}

    public function reservation(): Response
    {
        return $this->eventCalendarReservationHandle->__invoke();
    }

    public function manage(): Response
    {
        return $this->eventCalendarManageHandle->__invoke();
    }
}
