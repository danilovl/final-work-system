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

namespace App\Domain\ArticleCategory\Controller;

use App\Application\Constant\VoterSupportConstant;
use App\Infrastructure\Service\AuthorizationCheckerService;
use App\Domain\ArticleCategory\Entity\ArticleCategory;
use App\Domain\ArticleCategory\Http\{
    ArticleCategoryArticleListHandle,
    ArticleCategoryListHandle
};
use Symfony\Component\HttpFoundation\{
    Request,
    Response
};
use Symfony\Component\DependencyInjection\Attribute\Lazy;

readonly class ArticleCategoryController
{
    public function __construct(
        private AuthorizationCheckerService $authorizationCheckerService,
        #[Lazy]
        private ArticleCategoryListHandle $articleCategoryListHandle,
        #[Lazy]
        private ArticleCategoryArticleListHandle $articleCategoryArticleListHandle
    ) {}

    public function list(Request $request): Response
    {
        return $this->articleCategoryListHandle->__invoke($request);
    }

    public function articleList(Request $request, ArticleCategory $articleCategory): Response
    {
        $this->authorizationCheckerService->denyAccessUnlessGranted(VoterSupportConstant::VIEW->value, $articleCategory);

        return $this->articleCategoryArticleListHandle->__invoke($request, $articleCategory);
    }
}
