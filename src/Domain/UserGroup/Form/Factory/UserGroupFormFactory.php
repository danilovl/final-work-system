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

namespace App\Domain\UserGroup\Form\Factory;

use App\Application\Constant\ControllerMethodConstant;
use App\Infrastructure\Exception\RuntimeException;
use App\Domain\UserGroup\Entity\Group;
use App\Domain\UserGroup\Form\UserGroupForm;
use App\Domain\UserGroup\Model\UserGroupModel;
use Danilovl\HashidsBundle\Interfaces\HashidsServiceInterface;
use Symfony\Component\Form\{
    FormFactoryInterface,
    FormInterface
};
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;

class UserGroupFormFactory
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly HashidsServiceInterface $hashidsService,
        private readonly FormFactoryInterface $formFactory
    ) {}

    public function getUserGroupForm(
        ControllerMethodConstant $type,
        UserGroupModel $userGroupModel,
        ?Group $group = null
    ): FormInterface {
        $parameters = [];

        switch ($type) {
            case ControllerMethodConstant::EDIT:
            case ControllerMethodConstant::CREATE:
                break;
            case ControllerMethodConstant::CREATE_AJAX:
                $parameters = [
                    'action' => $this->router->generate('user_group_create_ajax'),
                    'method' => Request::METHOD_POST
                ];

                break;
            case ControllerMethodConstant::EDIT_AJAX:
                if ($group === null) {
                    throw new RuntimeException('Group is null.');
                }

                $action = $this->router->generate('user_group_edit_ajax', [
                    'id' => $this->hashidsService->encode($group->getId())
                ]);
                $parameters = [
                    'action' => $action,
                    'method' => Request::METHOD_POST
                ];

                break;
            default:
                throw new RuntimeException('Controller method type not found');
        }

        return $this->formFactory->create(type: UserGroupForm::class, data: $userGroupModel, options: $parameters);
    }
}
