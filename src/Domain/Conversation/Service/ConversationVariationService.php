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

namespace App\Domain\Conversation\Service;

use App\Domain\User\Entity\User;
use App\Domain\User\Helper\UserRoleHelper;
use App\Domain\Work\Constant\WorkUserTypeConstant;
use App\Domain\Work\Entity\Work;
use App\Domain\Work\Helper\WorkRoleHelper;
use App\Domain\WorkStatus\Entity\WorkStatus;
use Danilovl\ParameterBundle\Interfaces\ParameterServiceInterface;
use Doctrine\Common\Collections\Collection;
use Webmozart\Assert\Assert;
use Symfony\Contracts\Service\ResetInterface;
use App\Infrastructure\Interfaces\Bus\QueryBusInterface;
use App\Domain\Work\Bus\Query\UserWorks\UserWorksQueryTrait;
use App\Domain\Work\Bus\Query\WorkUsers\WorkUsersQueryTrait;

/**
 * @phpstan-type ConversationVariation array{
 *      author: array{
 *          author: bool,
 *          supervisor: bool,
 *          opponent: bool,
 *          consultant: bool
 *      },
 *      opponent: array{
 *          author: bool,
 *          supervisor: bool,
 *          opponent: bool,
 *          consultant: bool
 *      },
 *      supervisor: array{
 *          author: bool,
 *          supervisor: bool,
 *          opponent: bool,
 *          consultant: bool
 *      },
 *      consultant: array{
 *          author: bool,
 *          supervisor: bool,
 *          opponent: bool,
 *          consultant: bool
 *      }
 *  }
 */
class ConversationVariationService implements ResetInterface
{
    use WorkUsersQueryTrait;
    use UserWorksQueryTrait;

    /**
     * @var ConversationVariation|null
     */
    private ?array $newPermission = null;

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly ParameterServiceInterface $parameterService
    ) {}

    /**
     * @param ConversationVariation|null $newPermission
     * @return void
     */
    public function setNewPermission(?array $newPermission): void
    {
        $this->newPermission = $newPermission;
    }

    /**
     * @return Work[]
     */
    public function getWorkConversationsByUser(
        User $user,
        WorkStatus $workStatus
    ): array {
        /** @var Work[] $works */
        $works = [];
        $addWorks = static function (Collection $userWorks) use (&$works): void {
            /** @var Collection<Work> $userWorks */
            foreach ($userWorks as $work) {
                if (!in_array($work, $works, true)) {
                    $works[] = $work;
                }
            }
        };

        $isAuthor = UserRoleHelper::isAuthor($user);
        if ($isAuthor) {
            $userWorks = $this->getUserWorks($user, WorkUserTypeConstant::AUTHOR->value, null, $workStatus);
            $addWorks($userWorks);
        }

        $isOpponent = UserRoleHelper::isOpponent($user);
        if ($isOpponent) {
            $userWorks = $this->getUserWorks($user, WorkUserTypeConstant::OPPONENT->value, null, $workStatus);
            $addWorks($userWorks);
        }

        $isConsultant = UserRoleHelper::isConsultant($user);
        if ($isConsultant) {
            $userWorks = $this->getUserWorks($user, WorkUserTypeConstant::CONSULTANT->value, null, $workStatus);
            $addWorks($userWorks);
        }

        $isSupervisor = UserRoleHelper::isSupervisor($user);
        if ($isSupervisor) {
            $userWorks = $this->getUserWorks($user, WorkUserTypeConstant::SUPERVISOR->value, null, $workStatus);
            $addWorks($userWorks);
        }

        return $works;
    }

    /**
     * @return User[]
     */
    public function getConversationsByWorkUser(
        Work $work,
        User $user
    ): array {
        $conversationUsers = [];
        $addConversationUser = static function (array $workUsers) use (&$conversationUsers): void {
            Assert::allIsInstanceOf($workUsers, User::class);

            foreach ($workUsers as $workUser) {
                if (!in_array($workUser, $conversationUsers, true)) {
                    $conversationUsers[] = $workUser;
                }
            }
        };

        $isWorkAuthor = WorkRoleHelper::isAuthor(
            work: $work,
            user: $user
        );
        if ($isWorkAuthor) {
            [$a, $s, $o, $c] = $this->getVariationType(WorkUserTypeConstant::AUTHOR->value);

            $workUsers = $this->getWorkUsers($work, $a, $s, $o, $c);
            $addConversationUser($workUsers);
        }

        $isWorkOpponent = WorkRoleHelper::isOpponent(
            work: $work,
            user: $user
        );
        if ($isWorkOpponent) {
            [$a, $s, $o, $c] = $this->getVariationType(WorkUserTypeConstant::OPPONENT->value);

            $workUsers = $this->getWorkUsers($work, $a, $s, $o, $c);
            $addConversationUser($workUsers);
        }

        $isWorkSupervisor = WorkRoleHelper::isSupervisor(
            work: $work,
            user: $user
        );
        if ($isWorkSupervisor) {
            [$a, $s, $o, $c] = $this->getVariationType(WorkUserTypeConstant::SUPERVISOR->value);

            $workUsers = $this->getWorkUsers($work, $a, $s, $o, $c);
            $addConversationUser($workUsers);
        }

        $isWorkConsultant = WorkRoleHelper::isConsultant(
            work: $work,
            user: $user
        );
        if ($isWorkConsultant) {
            [$a, $s, $o, $c] = $this->getVariationType(WorkUserTypeConstant::CONSULTANT->value);

            $workUsers = $this->getWorkUsers($work, $a, $s, $o, $c);
            $addConversationUser($workUsers);
        }

        return $conversationUsers;
    }

    public function checker(
        Work $work,
        User $userOne,
        User $userTwo
    ): bool {
        return in_array(
            $userTwo,
            $this->getConversationsByWorkUser($work, $userOne),
            true
        );
    }

    /**
     * @return array{0: bool, 1: bool, 2: bool, 3: bool}
     */
    private function getVariationType(string $type): array
    {
        $variations = $this->getConversationVariationPermissions()[$type];

        return array_values($variations);
    }

    /**
     * @return ConversationVariation
     */
    public function getConversationVariationPermissions(): array
    {
        if (!empty($this->newPermission)) {
            return $this->newPermission;
        }

        /** @var ConversationVariation $variations */
        $variations = $this->parameterService->getArray('conversation.variation');

        return $variations;
    }

    public function reset(): void
    {
        $this->newPermission = null;
    }
}
