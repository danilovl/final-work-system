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

namespace App\Domain\UserGroup\Controller\Ajax;

use App\Domain\UserGroup\Entity\Group;
use App\Domain\UserGroup\Http\Ajax\{
    UserGroupEditHandle,
    UserGroupCreateHandle,
    UserGroupDeleteHandle
};
use Symfony\Component\HttpFoundation\{
    Request,
    JsonResponse
};
use Symfony\Component\DependencyInjection\Attribute\Lazy;

readonly class UserGroupController
{
    public function __construct(
        #[Lazy]
        private UserGroupCreateHandle $userGroupCreateHandle,
        #[Lazy]
        private UserGroupEditHandle $userGroupEditHandle,
        #[Lazy]
        private UserGroupDeleteHandle $userGroupDeleteHandle
    ) {}

    public function create(Request $request): JsonResponse
    {
        return $this->userGroupCreateHandle->__invoke($request);
    }

    public function edit(Request $request, Group $group): JsonResponse
    {
        return $this->userGroupEditHandle->__invoke($request, $group);
    }

    public function delete(Group $group): JsonResponse
    {
        return $this->userGroupDeleteHandle->__invoke($group);
    }
}
