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

namespace App\Domain\User\Command;

use App\Application\Helper\HashHelper;
use App\Infrastructure\Service\EntityManagerService;
use App\Domain\User\Command\Validator\UserValidator;
use App\Domain\User\Facade\UserFacade;
use App\Domain\User\Entity\User;
use Symfony\Component\Console\Attribute\{
    Argument,
    AsCommand
};
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(name: 'app:user-add', description: 'Creates users and stores them in the database')]
class UserAddCommand
{
    final public const string COMMAND_NAME = 'app:user-add';

    public function __construct(
        private readonly EntityManagerService $entityManager,
        private readonly UserFacade $userFacade,
        private readonly UserPasswordHasherInterface $userPasswordHasher,
        private readonly UserValidator $validator
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        #[Argument(
            description: 'The username of the new user',
            name: 'username'
        )]
        ?string $username = null,

        #[Argument(
            description: 'The plain password of the new user',
            name: 'password'
        )]
        ?string $password = null,

        #[Argument(
            description: 'The email of the new user',
            name: 'email'
        )]
        ?string $email = null,

        #[Argument(
            description: 'The first name of the new user',
            name: 'first-name'
        )]
        ?string $firstName = null,

        #[Argument(
            description: 'The last name of the new user',
            name: 'last-name'
        )]
        ?string $lastName = null,

        #[Argument(
            description: 'Roles',
            name: 'roles'
        )]
        ?string $roles = null
    ): int {
        $isValidInputArguments = $this->validInteractInputArguments($username, $password, $email, $firstName, $lastName, $roles);
        if (!$isValidInputArguments) {
            $io->title('Add user command');

            if ($username !== null) {
                $usernameText = ' > <info>Username</info>: ' . $username;
                $io->text($usernameText);
            } else {
                /** @var string $username */
                $username = $io->ask('Username', null, function (mixed $value): string {
                    return $this->validator->validateUsername(is_string($value) ? $value : null);
                });
            }

            if ($email !== null) {
                $emailText = ' > <info>Email</info>: ' . $email;
                $io->text($emailText);
            } else {
                /** @var string $email */
                $email = $io->ask('Email', null, function (mixed $value) {
                    return $this->validator->validateEmail(is_string($value) ? $value : null);
                });
            }

            if ($password !== null) {
                $passwordText = ' > <info>Password</info>: ' . str_repeat('*', mb_strlen($password));
                $io->text($passwordText);
            } else {
                /** @var string $password */
                $password = $io->askHidden('Password (your type will be hidden)', function (mixed $value): string {
                    return $this->validator->validatePassword(is_string($value) ? $value : null);
                });
            }

            if ($firstName !== null) {
                $firstNameText = ' > <info>First Name</info>: ' . $firstName;
                $io->text($firstNameText);
            } else {
                /** @var string $firstName */
                $firstName = $io->ask('First Name', null, function (mixed $value): string {
                    return $this->validator->validateFullName(is_string($value) ? $value : null);
                });
            }

            if ($lastName !== null) {
                $lastNameText = ' > <info>Last Name</info>: ' . $lastName;
                $io->text($lastNameText);
            } else {
                /** @var string $lastName */
                $lastName = $io->ask('Last Name', null, function (mixed $value): string {
                    return $this->validator->validateFullName(is_string($value) ? $value : null);
                });
            }

            if ($roles !== null) {
                $rolesText = ' > <info>Roles(ROLE_USER,ROLE_ADMIN)</info>: ' . $roles;
                $io->text($rolesText);
            } else {
                /** @var string $roles */
                $roles = $io->ask('Roles', null, function (mixed $value): string {
                    return $this->validator->validateRoles(is_string($value) ? $value : null);
                });
            }
        }

        $stopwatch = new Stopwatch;
        $stopwatch->start('add-user-command');

        if ($username === null) {
            throw new RuntimeException('Username cannot be null');
        }

        if ($password === null) {
            throw new RuntimeException('Password cannot be null');
        }

        if ($email === null) {
            throw new RuntimeException('Email cannot be null');
        }

        if ($firstName === null) {
            throw new RuntimeException('First name cannot be null');
        }

        if ($lastName === null) {
            throw new RuntimeException('Last name cannot be null');
        }

        if ($roles === null) {
            throw new RuntimeException('Roles cannot be null');
        }

        $this->validateUserData($username, $password, $email, $firstName, $lastName);

        $user = new User;
        $user->setEnabled(true);
        $user->setFirstname($firstName);
        $user->setLastName($lastName);
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setEmailCanonical($email);
        $user->setRoles(explode(',', $roles));
        $user->setSalt(HashHelper::generateUserSalt());

        $encodedPassword = $this->userPasswordHasher->hashPassword($user, $password);
        $user->setPassword($encodedPassword);

        $this->entityManager->persistAndFlush($user);

        $successMessage = sprintf('User was successfully created: %s (%s)', $user->getUsername(), $user->getEmail());
        $io->success($successMessage);

        $event = $stopwatch->stop('add-user-command');

        if ($output->isVerbose()) {
            $comment = sprintf('New user database id: %d / Elapsed time: %.2f ms / Consumed memory: %.2f MB',
                $user->getId(),
                $event->getDuration(),
                $event->getMemory() / (1_024 ** 2)
            );
            $io->comment($comment);
        }

        return Command::SUCCESS;
    }

    private function validateUserData(
        string $username,
        string $plainPassword,
        string $email,
        string $firstName,
        string $lastName
    ): void {
        $user = $this->userFacade->findByUsername($username);

        if ($user !== null) {
            $message = sprintf('There is already a user registered with the "%s" username.', $username);

            throw new RuntimeException($message);
        }

        $this->validator->validateUsername($username);
        $this->validator->validatePassword($plainPassword);
        $this->validator->validateEmail($email);
        $this->validator->validateFullName($firstName);
        $this->validator->validateFullName($lastName);
    }

    private function validInteractInputArguments(
        ?string $username,
        ?string $password,
        ?string $email,
        ?string $firstName,
        ?string $lastName,
        ?string $roles
    ): bool {
        return $username !== null &&
            $password !== null &&
            $email !== null &&
            $firstName !== null &&
            $lastName !== null &&
            $roles !== null;
    }
}
