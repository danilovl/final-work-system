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

namespace App\Domain\Work\Controller;

use App\Application\Constant\VoterSupportConstant;
use App\Infrastructure\Service\AuthorizationCheckerService;
use App\Domain\Work\Http\{
    WorkListHandle,
    WorkEditHandle,
    WorkDeleteHandle,
    WorkCreateHandle,
    WorkDetailHandle,
    WorkEditAuthorHandle
};
use App\Domain\Work\Entity\Work;
use Symfony\Component\HttpFoundation\{
    Request,
    Response,
    RedirectResponse
};
use Symfony\Component\DependencyInjection\Attribute\Lazy;

readonly class WorkController
{
    public function __construct(
        private AuthorizationCheckerService $authorizationCheckerService,
        #[Lazy]
        private WorkCreateHandle $workCreateHandle,
        #[Lazy]
        private WorkDetailHandle $workDetailHandle,
        #[Lazy]
        private WorkListHandle $workListHandle,
        #[Lazy]
        private WorkEditHandle $workEditHandle,
        #[Lazy]
        private WorkEditAuthorHandle $workEditAuthorHandle,
        #[Lazy]
        private WorkDeleteHandle $workDeleteHandle
    ) {}

    public function create(Request $request): Response
    {
        return $this->workCreateHandle->__invoke($request);
    }

    public function detail(Request $request, Work $work): Response
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $work);

        return $this->workDetailHandle->__invoke($request, $work);
    }

    public function list(Request $request, string $type): Response
    {
        return $this->workListHandle->__invoke($request, $type);
    }

    public function edit(Request $request, Work $work): Response
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::EDIT->value, $work);

        return $this->workEditHandle->__invoke($request, $work);
    }

    public function editAuthor(Request $request, Work $work): Response
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::EDIT->value, $work);

        return $this->workEditAuthorHandle->__invoke($request, $work);
    }

    public function delete(Request $request, Work $work): RedirectResponse
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::DELETE->value, $work);

        return $this->workDeleteHandle->__invoke($request, $work);
    }
}
