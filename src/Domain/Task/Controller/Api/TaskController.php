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

namespace App\Domain\Task\Controller\Api;

use App\Infrastructure\Attribute\EntityRelationValidatorAttribute;
use App\Application\Constant\VoterSupportConstant;
use App\Domain\Task\DTO\Api\Input\TaskInput;
use App\Domain\Task\DTO\Api\TaskDTO;
use App\Infrastructure\Service\AuthorizationCheckerService;
use Symfony\Component\HttpFoundation\{
    Request,
    JsonResponse
};
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Domain\Task\DTO\Api\Output\{
    TaskDetailOutput,
    TaskListWorkOutput,
    TaskListOwnerOutput,
    TaskListSolverOutput
};
use App\Domain\Task\Entity\Task;
use Danilovl\HashidsBundle\Attribute\HashidsRequestConverterAttribute;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use App\Domain\Task\Http\Api\{
    TaskCreateHandle,
    TaskDetailApiPlatformHandle,
    TaskDetailHandle,
    TaskListWorkHandle,
    TaskListOwnerHandle,
    TaskListSolverHandle,
    TaskChangeStatusHandle,
    TaskNotifyCompleteHandle,
    TaskDeleteHandle
};
use App\Domain\Work\Entity\Work;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use App\Infrastructure\Interfaces\Bus\QueryBusInterface;
use App\Domain\Work\Bus\Query\Work\{
    GetWorkQuery,
    GetWorkQueryResult
};
use App\Infrastructure\Exception\EntityNotFoundException;
use Symfony\Component\DependencyInjection\Attribute\Lazy;

#[OA\Tag(name: 'Task')]
readonly class TaskController
{
    public function __construct(
        private AuthorizationCheckerService $authorizationCheckerService,
        private QueryBusInterface $queryBus,
        #[Lazy]
        private TaskListOwnerHandle $taskListHandle,
        #[Lazy]
        private TaskListSolverHandle $taskListSolverHandle,
        #[Lazy]
        private TaskDetailApiPlatformHandle $taskDetailApiPlatformHandle,
        #[Lazy]
        private TaskDetailHandle $taskDetailHandle,
        #[Lazy]
        private TaskListWorkHandle $taskListWorkHandle,
        #[Lazy]
        private TaskChangeStatusHandle $taskChangeStatusHandle,
        #[Lazy]
        private TaskNotifyCompleteHandle $taskNotifyCompleteHandle,
        #[Lazy]
        private TaskDeleteHandle $taskDeleteHandle,
        #[Lazy]
        private TaskCreateHandle $taskCreateHandle
    ) {}

    public function listOwner(Request $request): TaskListOwnerOutput
    {
        return $this->taskListHandle->__invoke($request);
    }

    public function listSolver(Request $request): TaskListSolverOutput
    {
        return $this->taskListSolverHandle->__invoke($request);
    }

    #[HashidsRequestConverterAttribute(requestAttributesKeys: ['id_work', 'id_task'])]
    #[EntityRelationValidatorAttribute(sourceEntity: Task::class, targetEntity: Work::class)]
    public function detailApiPlatform(
        #[MapEntity(mapping: ['id_work' => 'id'])] Work $work,
        #[MapEntity(mapping: ['id_task' => 'id'])] Task $task
    ): TaskDetailOutput {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $task);

        return $this->taskDetailApiPlatformHandle->__invoke($task);
    }

    #[OA\Get(
        path: '/api/key/tasks/{id_task}/works/{id_work}',
        description: 'Retrieves detailed information about a task by task and work IDs.',
        summary: 'Task detail'
    )]
    #[OA\Parameter(
        name: 'id_task',
        description: 'Task ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 123)
    )]
    #[OA\Parameter(
        name: 'id_work',
        description: 'Work ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 456)
    )]
    #[OA\Response(
        response: 200,
        description: 'Task detail',
        content: new OA\JsonContent(ref: new Model(type: TaskDetailOutput::class))
    )]
    #[HashidsRequestConverterAttribute(requestAttributesKeys: ['id_work', 'id_task'])]
    #[EntityRelationValidatorAttribute(sourceEntity: Task::class, targetEntity: Work::class)]
    public function detail(
        #[MapEntity(mapping: ['id_work' => 'id'])] Work $work,
        #[MapEntity(mapping: ['id_task' => 'id'])] Task $task
    ): JsonResponse {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $task);

        return $this->taskDetailHandle->__invoke($task);
    }

    public function listWork(Request $request, Work $work): TaskListWorkOutput
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $work);

        return $this->taskListWorkHandle->__invoke($request, $work);
    }

    #[OA\Put(
        path: '/api/key/tasks/{id_task}/works/{id_work}/change/{type}',
        description: 'Changes the status of the specified task. Available types: complete, active, notify',
        summary: 'Change task status'
    )]
    #[OA\Parameter(
        name: 'id_task',
        description: 'Task ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 123)
    )]
    #[OA\Parameter(
        name: 'id_work',
        description: 'Work ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 456)
    )]
    #[OA\Parameter(
        name: 'type',
        description: 'New status for the task',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string', enum: ['complete', 'active', 'notify'], example: 'complete')
    )]
    #[OA\Response(
        response: 204,
        description: 'Status changed successfully (No Content)'
    )]
    #[HashidsRequestConverterAttribute(requestAttributesKeys: ['id_work', 'id_task'])]
    #[EntityRelationValidatorAttribute(sourceEntity: Task::class, targetEntity: Work::class)]
    public function changeStatus(
        string $type,
        #[MapEntity(mapping: ['id_work' => 'id'])] Work $work,
        #[MapEntity(mapping: ['id_task' => 'id'])] Task $task
    ): JsonResponse {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::EDIT->value, $task);

        return $this->taskChangeStatusHandle->__invoke($type, $task);
    }

    #[OA\Put(
        path: '/api/key/tasks/{id_task}/works/{id_work}/notify/complete',
        description: 'Marks the task to notify as complete (sends notifications). Returns 409 if already notified.',
        summary: 'Notify task complete'
    )]
    #[OA\Parameter(
        name: 'id_task',
        description: 'Task ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 123)
    )]
    #[OA\Parameter(
        name: 'id_work',
        description: 'Work ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 456)
    )]
    #[OA\Response(
        response: 204,
        description: 'Notification marked successfully (No Content)'
    )]
    #[OA\Response(
        response: 409,
        description: 'Notification already set (Conflict)'
    )]
    #[HashidsRequestConverterAttribute(requestAttributesKeys: ['id_work', 'id_task'])]
    #[EntityRelationValidatorAttribute(sourceEntity: Task::class, targetEntity: Work::class)]
    public function notifyComplete(
        #[MapEntity(mapping: ['id_work' => 'id'])] Work $work,
        #[MapEntity(mapping: ['id_task' => 'id'])] Task $task
    ): JsonResponse {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::TASK_NOTIFY_COMPLETE->value, $task);

        return $this->taskNotifyCompleteHandle->__invoke($task);
    }

    #[OA\Delete(
        path: '/api/key/tasks/{id_task}/works/{id_work}',
        description: 'Deletes the specified task.',
        summary: 'Delete task'
    )]
    #[OA\Parameter(
        name: 'id_task',
        description: 'Task ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 123)
    )]
    #[OA\Parameter(
        name: 'id_work',
        description: 'Work ID',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer', example: 456)
    )]
    #[OA\Response(
        response: 204,
        description: 'Deleted successfully (No Content)'
    )]
    #[HashidsRequestConverterAttribute(requestAttributesKeys: ['id_work', 'id_task'])]
    #[EntityRelationValidatorAttribute(sourceEntity: Task::class, targetEntity: Work::class)]
    public function delete(
        #[MapEntity(mapping: ['id_work' => 'id'])] Work $work,
        #[MapEntity(mapping: ['id_task' => 'id'])] Task $task
    ): JsonResponse {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::DELETE->value, $task);

        return $this->taskDeleteHandle->__invoke($task);
    }

    #[OA\Post(
        path: '/api/key/tasks/create',
        description: 'Creates a new task.',
        summary: 'Create task'
    )]
    #[OA\RequestBody(
        content: new OA\JsonContent(ref: new Model(type: TaskInput::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Task created',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'success', type: 'boolean', example: true),
                new OA\Property(property: 'result', ref: new Model(type: TaskDTO::class))
            ],
            type: 'object'
        )
    )]
    public function create(#[MapRequestPayload] TaskInput $taskInput): JsonResponse
    {
        $work = $this->getWork($taskInput->workId);
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::EDIT->value, $work);

        return $this->taskCreateHandle->__invoke($taskInput);
    }

    private function getWork(int $id): Work
    {
        $getWorkQuery = GetWorkQuery::create($id);
        /** @var GetWorkQueryResult $getWorkQueryResult */
        $getWorkQueryResult = $this->queryBus->handle($getWorkQuery);
        $work = $getWorkQueryResult->work;

        if ($work === null) {
            throw new EntityNotFoundException("Work with id {$id} not found.");
        }

        return $work;
    }
}
