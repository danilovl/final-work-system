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

namespace App\Domain\Security\Authenticator;

use App\Application\Model\Security\ApiKeyCredentialModel;
use App\Infrastructure\Service\EntityManagerService;
use App\Domain\Security\Authenticator\Credential\CustomApiKeyCredentials;
use App\Domain\User\Constant\UserRoleConstant;
use App\Domain\User\Entity\User;
use App\Domain\User\Service\UserService;
use Override;
use Symfony\Component\HttpFoundation\{
    Request,
    Response,
    JsonResponse
};
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\{
    AuthenticationException,
    CustomUserMessageAuthenticationException
};
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use App\Infrastructure\Interfaces\Bus\QueryBusInterface;
use App\Domain\User\Bus\Query\UserByToken\{
    GetUserByTokenQuery,
    GetUserByTokenQueryResult
};
use App\Domain\ApiUser\Bus\Query\ApiUserByKey\{
    GetApiUserByKeyQuery,
    GetApiUserByKeyQueryResult
};

class ApiAuthenticator extends AbstractAuthenticator
{
    public const string AUTH_KEY = 'X-AUTH-API-KEY';

    public const string AUTH_USER_TOKEN_KEY = 'X-AUTH-USER-TOKEN';

    public const string AUTH_USER_USERNAME = 'X-AUTH-USER-USERNAME';

    public function __construct(
        private readonly UserService $userService,
        private readonly QueryBusInterface $queryBus,
        private readonly EntityManagerService $entityManagerService
    ) {}

    #[Override]
    public function supports(Request $request): bool
    {
        $authKey = $request->headers->get(self::AUTH_KEY);
        $authUserToken = $request->headers->get(self::AUTH_USER_TOKEN_KEY);
        $authUserUsername = $request->headers->get(self::AUTH_USER_USERNAME);

        if ($authKey === null || $authUserToken === null || $authUserUsername === null) {
            return false;
        }

        $getApiUserByKeyQuery = GetApiUserByKeyQuery::create($authKey);
        /** @var GetApiUserByKeyQueryResult $getApiUserByKeyQueryResult */
        $getApiUserByKeyQueryResult = $this->queryBus->handle($getApiUserByKeyQuery);
        $apiUser = $getApiUserByKeyQueryResult->apiUser;

        return $apiUser !== null;
    }

    public function getCredentials(Request $request): ApiKeyCredentialModel
    {
        /** @var string $authToken */
        $authToken = $request->headers->get(self::AUTH_KEY);
        /** @var string $authUserToken */
        $authUserToken = $request->headers->get(self::AUTH_USER_TOKEN_KEY);
        /** @var string $authUserUsername */
        $authUserUsername = $request->headers->get(self::AUTH_USER_USERNAME);

        return new ApiKeyCredentialModel(
            authToken: $authToken,
            authUserToken: $authUserToken,
            authUserUsername: $authUserUsername
        );
    }

    #[Override]
    public function authenticate(Request $request): Passport
    {
        $apiKeyCredential = $this->getCredentials($request);

        return $this->authenticateUserToken($apiKeyCredential);
    }

    private function authenticateUserToken(ApiKeyCredentialModel $apiKeyCredentialModel): Passport
    {
        $username = $apiKeyCredentialModel->authUserUsername;

        $userBadge = new UserBadge($username, $this->getUserByToken($apiKeyCredentialModel));
        $passwordCredentials = new CustomApiKeyCredentials;

        return new Passport($userBadge, $passwordCredentials);
    }

    public function getUserByToken(ApiKeyCredentialModel $apiKeyCredentialModel): callable
    {
        return function () use ($apiKeyCredentialModel): User {
            $username = $apiKeyCredentialModel->authUserUsername;
            $userToken = $apiKeyCredentialModel->authUserToken;

            $getUserByTokenQuery = GetUserByTokenQuery::create(
                username: $username,
                token: $userToken
            );
            /** @var GetUserByTokenQueryResult $getUserByTokenQueryResult */
            $getUserByTokenQueryResult = $this->queryBus->handle($getUserByTokenQuery);
            $user = $getUserByTokenQueryResult->user;
            if ($user === null) {
                throw new CustomUserMessageAuthenticationException('Username by token could not be found.');
            }

            $user->addAdditionRole(UserRoleConstant::API->value);

            return $user;
        };
    }

    #[Override]
    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName
    ): ?Response {
        $user = $this->userService->getUserOrNull();
        if ($user === null) {
            return null;
        }

        $user->updateLastLogin();
        $this->entityManagerService->flush();

        return null;
    }

    #[Override]
    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception
    ): JsonResponse {
        $data = [
            'message' => strtr($exception->getMessageKey(), $exception->getMessageData())
        ];

        return new JsonResponse($data, Response::HTTP_FORBIDDEN);
    }
}
