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

namespace App\Domain\EventCalendar\Facade;

use App\Infrastructure\Constant\DateFormatConstant;
use App\Infrastructure\Exception\ConstantNotFoundException;
use App\Infrastructure\Helper\DateHelper;
use App\Domain\Event\DTO\Repository\EventRepositoryDTO;
use App\Domain\Event\Entity\Event;
use App\Domain\EventCalendar\Constant\EventCalendarActionTypeConstant;
use App\Domain\EventType\Constant\EventTypeConstant;
use App\Domain\EventType\Entity\EventType;
use App\Domain\User\Entity\User;
use App\Domain\Work\Constant\WorkUserTypeConstant;
use App\Domain\Work\Entity\Work;
use App\Domain\WorkStatus\Constant\WorkStatusConstant;
use App\Domain\WorkStatus\Entity\WorkStatus;
use App\Infrastructure\Service\EntityManagerService;
use Danilovl\HashidsBundle\Interfaces\HashidsServiceInterface;
use Danilovl\ParameterBundle\Interfaces\ParameterServiceInterface;
use DateTimeImmutable;
use Symfony\Component\Routing\RouterInterface;
use Webmozart\Assert\Assert;
use App\Infrastructure\Interfaces\Bus\QueryBusInterface;
use App\Domain\Work\Bus\Query\UserWorks\UserWorksQueryTrait;
use App\Domain\Event\Bus\Query\EventsByOwner\{
    GetEventsByOwnerQuery,
    GetEventsByOwnerQueryResult
};

class EventCalendarFacade
{
    use UserWorksQueryTrait;

    private string $calendarEventReservedColor;

    private string $calendarEvenFreeColor;

    private string $calendarEventDetailReservedColor;

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly EntityManagerService $entityManager,
        private readonly RouterInterface $router,
        private readonly HashidsServiceInterface $hashIds,
        ParameterServiceInterface $parameterService
    ) {
        $this->calendarEventReservedColor = $parameterService->getString('event_calendar.reserved_color');
        $this->calendarEvenFreeColor = $parameterService->getString('event_calendar.free_color');
        $this->calendarEventDetailReservedColor = $parameterService->getString('event_calendar.detail_reserved_color');
    }

    /**
     * @return array<array{
     *     id: int|string,
     *     title?: string,
     *     color: string,
     *     start: string,
     *     end: string,
     *     hasParticipant: bool,
     *     detail_url?: string,
     *     delete_url?: string,
     *     reservation_url?: string
     * }>
     */
    public function listEventsByOwner(
        User $user,
        string $type,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        bool $isApi = false
    ): array {
        $events = [];

        switch ($type) {
            case EventCalendarActionTypeConstant::MANAGE->value:
                $mediaData = new EventRepositoryDTO(
                    user: $user,
                    startDate: $startDate,
                    endDate: $endDate
                );

                $getEventsByOwnerQuery = GetEventsByOwnerQuery::create($mediaData);
                /** @var GetEventsByOwnerQueryResult $getEventsByOwnerQueryResult */
                $getEventsByOwnerQueryResult = $this->queryBus->handle($getEventsByOwnerQuery);
                $userEvents = $getEventsByOwnerQueryResult->events;

                foreach ($userEvents as $appointment) {
                    $id = $isApi === false ? $this->hashIds->encode($appointment->getId()) : $appointment->getId();

                    $event = [];
                    $event['id'] = $id;
                    $event['title'] = $appointment->toString();
                    $event['color'] = $appointment->getType()->getColor();
                    $event['start'] = $appointment->getStart()->format(DateFormatConstant::DATABASE->value);
                    $event['end'] = $appointment->getEnd()->format(DateFormatConstant::DATABASE->value);
                    $event['detail_url'] = $this->router->generate('event_detail', [
                        'id' => $this->hashIds->encode($appointment->getId())
                    ]);
                    $event['delete_url'] = $this->router->generate('event_delete_ajax', [
                        'id' => $this->hashIds->encode($appointment->getId())
                    ]);


                    $participant = $appointment->getParticipant();
                    $event['hasParticipant'] = $participant !== null;

                    if ($participant) {
                        $event['color'] = $this->calendarEventReservedColor;
                    }

                    $events[] = $event;
                }

                break;
            case EventCalendarActionTypeConstant::RESERVATION->value:
                /** @var WorkStatus $workStatus */
                $workStatus = $this->entityManager->getReference(WorkStatus::class, WorkStatusConstant::ACTIVE->value);

                /** @var Work[] $userWorks */
                $userWorks = $this->getUserWorks(
                    $user,
                    WorkUserTypeConstant::AUTHOR->value,
                    null,
                    $workStatus
                );

                $supervisors = [];
                foreach ($userWorks as $userWork) {
                    $supervisor = $userWork->getSupervisor();
                    if ($user->getId() !== $supervisor->getId() &&
                        !in_array($supervisor, $supervisors, true)
                    ) {
                        $supervisors[] = $supervisor;
                    }
                }

                /** @var User $supervisor */
                foreach ($supervisors as $supervisor) {
                    $mediaData = new EventRepositoryDTO(
                        user: $supervisor,
                        startDate: $startDate,
                        endDate: $endDate,
                        eventType: $this->entityManager->getReference(EventType::class, EventTypeConstant::CONSULTATION->value)
                    );

                    $getEventsByOwnerQuery = GetEventsByOwnerQuery::create($mediaData);
                    /** @var GetEventsByOwnerQueryResult $getEventsByOwnerQueryResult */
                    $getEventsByOwnerQueryResult = $this->queryBus->handle($getEventsByOwnerQuery);
                    $supervisorAppointments = $getEventsByOwnerQueryResult->events;

                    foreach ($supervisorAppointments as $supervisorAppointment) {
                        $id = $isApi === false ? $this->hashIds->encode($supervisorAppointment->getId()) : $supervisorAppointment->getId();

                        $event = [];
                        $event['id'] = $id;
                        $event['color'] = $this->calendarEvenFreeColor;
                        $event['start'] = $supervisorAppointment->getStart()->format(DateFormatConstant::DATABASE->value);
                        $event['end'] = $supervisorAppointment->getEnd()->format(DateFormatConstant::DATABASE->value);

                        if ($supervisorAppointment->getAddress()) {
                            $event['title'] = $supervisorAppointment->getAddress()->getName() . "\n" . $supervisorAppointment->getOwner();
                        } else {
                            $event['title'] = $supervisorAppointment->getOwner()->getFullNameDegree();
                        }

                        $participant = $supervisorAppointment->getParticipant();
                        $event['hasParticipant'] = $participant !== null;

                        if ($participant) {
                            if ($participant->getUserMust()->getId() === $user->getId()) {
                                $event['color'] = $this->calendarEventReservedColor;
                                $event['title'] = $event['title'] . "\n" . $participant->toString();
                                $event['detail_url'] = $this->router->generate('event_detail', [
                                    'id' => $this->hashIds->encode($supervisorAppointment->getId())
                                ]);
                            } else {
                                continue;
                            }
                        } else {
                            $appointmentStart = $supervisorAppointment->getStart()->format(DateFormatConstant::DATABASE->value);
                            if (DateHelper::actualDay() > $appointmentStart) {
                                continue;
                            }
                            $event['reservation_url'] = $this->router->generate('event_calendar_reservation_ajax', [
                                'id' => $this->hashIds->encode($supervisorAppointment->getId())
                            ]);
                        }

                        $events[] = $event;
                    }
                }

                break;
            default:
                throw new ConstantNotFoundException('Event calendar type constant not found');
        }

        return $events;
    }

    /**
     * @return array<string, int|string>
     */
    public function convertEventCreateToArray(Event $event, bool $isApi = false): array
    {
        $eventCalendar = $this->baseEventArray($event, $isApi);

        $eventCalendar['detail_url'] = $this->router->generate('event_detail', [
            'id' => $this->hashIds->encode($event->getId())
        ]);
        $eventCalendar['delete_url'] = $this->router->generate('event_delete_ajax', [
            'id' => $this->hashIds->encode($event->getId())
        ]);

        if ($event->getParticipant() !== null) {
            $eventCalendar['color'] = $this->calendarEventReservedColor;
            $eventCalendar['detail_url'] = $this->router->generate('event_detail', [
                'id' => $this->hashIds->encode($event->getId())
            ]);
        }

        return $eventCalendar;
    }

    /**
     * @return array<string, int|string>
     */
    public function convertEventReservationToArray(Event $event): array
    {
        $eventCalendar = $this->baseEventArray($event);

        $eventCalendar['detail_url'] = $this->router->generate('event_detail', [
            'id' => $this->hashIds->encode($event->getId())
        ]);
        $eventCalendar['delete_url'] = $this->router->generate('event_delete_ajax', [
            'id' => $this->hashIds->encode($event->getId())
        ]);

        if ($event->getParticipant() !== null) {
            $eventCalendar['color'] = $this->calendarEventReservedColor;
        }

        return $eventCalendar;
    }

    /**
     * @param Event[] $userEvents
     * @return array<int, array<string, mixed>>
     */
    public function convertUserEventsToArray(Event $event, array $userEvents): array
    {
        Assert::allIsInstanceOf($userEvents, Event::class);

        $events = [];

        foreach ($userEvents as $userEvent) {
            $eventCalendar = $this->baseEventArray($userEvent);

            if ($userEvent->getParticipant() !== null) {
                $eventCalendar['color'] = $this->calendarEventReservedColor;
                $eventCalendar['detail_url'] = $this->router->generate('event_detail', [
                    'id' => $this->hashIds->encode($userEvent->getId())
                ]);
            }

            if ($userEvent->getId() === $event->getId()) {
                $eventCalendar['color'] = $this->calendarEventDetailReservedColor;
            }

            $events[] = $eventCalendar;
        }

        return $events;
    }

    /**
     * @return array{
     *     id: int|string,
     *     title: string,
     *     color: string,
     *     start: string,
     *     end: string
     * }
     */
    private function baseEventArray(Event $event, bool $isApi = false): array
    {
        $id = $isApi === false ? $this->hashIds->encode($event->getId()) : $event->getId();

        return [
            'id' => $id,
            'title' => $event->toString(),
            'color' => $event->getType()->getColor(),
            'start' => $event->getStart()->format(DateFormatConstant::DATABASE->value),
            'end' => $event->getEnd()->format(DateFormatConstant::DATABASE->value)
        ];
    }
}
