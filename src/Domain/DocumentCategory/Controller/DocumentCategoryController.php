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

namespace App\Domain\DocumentCategory\Controller;

use App\Application\Constant\VoterSupportConstant;
use App\Infrastructure\Service\AuthorizationCheckerService;
use App\Domain\DocumentCategory\Http\{
    DocumentCategoryEditHandle,
    DocumentCategoryListHandle,
    DocumentCategoryCreateHandle,
    DocumentCategoryDeleteHandle
};
use App\Domain\MediaCategory\Entity\MediaCategory;
use Symfony\Component\HttpFoundation\{
    RedirectResponse,
    Request,
    Response
};
use Symfony\Component\DependencyInjection\Attribute\Lazy;

readonly class DocumentCategoryController
{
    public function __construct(
        private AuthorizationCheckerService $authorizationCheckerService,
        #[Lazy]
        private DocumentCategoryCreateHandle $documentCategoryCreateHandle,
        #[Lazy]
        private DocumentCategoryListHandle $documentCategoryListHandle,
        #[Lazy]
        private DocumentCategoryEditHandle $documentCategoryEditHandle,
        #[Lazy]
        private DocumentCategoryDeleteHandle $documentCategoryDeleteHandle,
    ) {}

    public function create(Request $request): Response
    {
        return $this->documentCategoryCreateHandle->__invoke($request);
    }

    public function list(Request $request): Response
    {
        return $this->documentCategoryListHandle->__invoke($request);
    }

    public function edit(Request $request, MediaCategory $mediaCategory): Response
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::EDIT->value, $mediaCategory);

        return $this->documentCategoryEditHandle->__invoke($request, $mediaCategory);
    }

    public function delete(MediaCategory $mediaCategory): RedirectResponse
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::DELETE->value, $mediaCategory);

        return $this->documentCategoryDeleteHandle->__invoke($mediaCategory);
    }
}
