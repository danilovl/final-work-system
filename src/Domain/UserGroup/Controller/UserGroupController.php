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

namespace App\Domain\UserGroup\Controller;

use App\Domain\UserGroup\Http\{
    UserGroupEditHandle,
    UserGroupListHandle,
    UserGroupCreateHandle
};
use App\Domain\UserGroup\Entity\Group;
use Symfony\Component\HttpFoundation\{
    Request,
    Response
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
        private UserGroupListHandle $userGroupListHandle
    ) {}

    public function create(Request $request): Response
    {
        return $this->userGroupCreateHandle->__invoke($request);
    }

    public function edit(Request $request, Group $group): Response
    {
        return $this->userGroupEditHandle->__invoke($request, $group);
    }

    public function list(Request $request): Response
    {
        return $this->userGroupListHandle->__invoke($request);
    }
}
