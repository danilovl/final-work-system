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

namespace App\Domain\Event\Controller\Api;

use ApiPlatform\Validator\Exception\ValidationException;
use App\Application\Constant\VoterSupportConstant;
use App\Domain\Event\DTO\Api\{
    EventDTO,
    EventDetailDTO
};
use App\Domain\Event\DTO\Api\Input\EventCreateInput;
use App\Domain\Event\DTO\Api\Output\EventListOwnerOutput;
use App\Domain\Event\Entity\Event;
use App\Domain\User\Constant\UserRoleConstant;
use App\Infrastructure\Service\AuthorizationCheckerService;
use App\Domain\Event\Http\Api\{
    EventListHandle,
    EventListOwnerHandle,
    EventCreateHandle,
    EventDeleteHandle,
    EventDetailHandler
};
use App\Domain\Work\Entity\Work;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\{
    Request,
    JsonResponse
};
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\DependencyInjection\Attribute\Lazy;

#[OA\Tag(name: 'Event')]
readonly class EventController
{
    public function __construct(
        private AuthorizationCheckerService $authorizationCheckerService,
        #[Lazy]
        private EventListHandle $eventListHandle,
        #[Lazy]
        private EventListOwnerHandle $eventListOwnerHandle,
        #[Lazy]
        private EventCreateHandle $eventCreateHandle,
        #[Lazy]
        private EventDeleteHandle $eventDeleteHandle,
        #[Lazy]
        private EventDetailHandler $eventDetailApiHandle,
        #[Lazy]
        private ValidatorInterface $validator
    ) {}

    #[OA\Get(
        path: '/api/key/events/{id}',
        description: 'Retrieves detailed information about an event.',
        summary: 'Event detail'
    )]
    #[OA\Parameter(
        name: 'id',
        description: 'Event ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: 'Event detail',
        content: new OA\JsonContent(ref: new Model(type: EventDetailDTO::class))
    )]
    public function detail(Event $event): JsonResponse
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $event);

        return $this->eventDetailApiHandle->__invoke($event);
    }

    #[OA\Get(
        path: '/api/key/events/works/{id}',
        description: 'Retrieves paginated list of events for the specified work.',
        summary: 'List events by work'
    )]
    #[OA\Parameter(
        name: 'id',
        description: 'Work ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', minimum: 1, example: 123)
    )]
    #[OA\Parameter(
        name: 'page',
        description: 'Page number (starts from 1)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
    )]
    #[OA\Parameter(
        name: 'limit',
        description: 'Items per page',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer', minimum: 1, example: 20)
    )]
    #[OA\Response(
        response: 200,
        description: 'Paginated events list for the work',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'count', type: 'integer', example: 10),
                new OA\Property(property: 'totalCount', type: 'integer', example: 42),
                new OA\Property(property: 'success', type: 'boolean', example: true),
                new OA\Property(
                    property: 'result',
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: EventDTO::class))
                )
            ],
            type: 'object'
        )
    )]
    public function list(Request $request, Work $work): JsonResponse
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $work);

        return $this->eventListHandle->__invoke($request, $work);
    }

    public function listOwner(Request $request): EventListOwnerOutput
    {
        return $this->eventListOwnerHandle->__invoke($request);
    }

    public function create(EventCreateInput $input): EventDTO
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(UserRoleConstant::SUPERVISOR->value);

        $violations = $this->validator->validate($input);
        if (count($violations) > 0) {
            throw new ValidationException($violations);
        }

        return $this->eventCreateHandle->__invoke($input);
    }

    #[OA\Delete(
        path: '/api/key/events/{id}',
        description: 'Deletes the specified event.',
        summary: 'Delete event'
    )]
    #[OA\Parameter(
        name: 'id',
        description: 'Event ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: 'Event deleted successfully'
    )]
    #[OA\Response(
        response: 403,
        description: 'Access denied'
    )]
    #[OA\Response(
        response: 404,
        description: 'Event not found'
    )]
    public function delete(Event $event): JsonResponse
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::DELETE->value, $event);

        return $this->eventDeleteHandle->__invoke($event);
    }
}
