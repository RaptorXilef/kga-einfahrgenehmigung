<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Console;

use App\Identity\Domain\AccessPolicy;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Persistence\Repository\RoleRepository;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand(
    name: 'app:identity:bootstrap-superadmin',
    description: 'Legt die Standardrollen idempotent an und erstellt oder aktualisiert den initialen Superadmin.',
)]
final class BootstrapSuperadminCommand extends Command
{
    public function __construct(
        private readonly RoleRepository $roleRepository,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('username', null, InputOption::VALUE_REQUIRED, 'Benutzername des Superadmins', 'admin')
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Optionale E-Mail-Adresse des Superadmins')
            ->addOption(
                'password-env',
                null,
                InputOption::VALUE_REQUIRED,
                'Name einer Umgebungsvariable mit dem Klartext-Passwort (vermeidet Passwoerter in der Shell-Historie)',
            )
            ->addOption(
                'update-password',
                null,
                InputOption::VALUE_NONE,
                'Passwort eines bereits existierenden Superadmins explizit aktualisieren',
            )
            ->addOption(
                'roles-only',
                null,
                InputOption::VALUE_NONE,
                'Nur Standardrollen idempotent anlegen, keinen Superadmin erstellen',
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = $this->clock->now();
        $createdRoles = 0;

        foreach (PermissionCatalog::defaultRoles() as $roleData) {
            $existing = $this->roleRepository->findById($roleData['id']);
            if ($existing !== null) {
                continue;
            }

            $role = new RoleEntity(
                id: $roleData['id'],
                name: $roleData['name'],
                description: $roleData['description'],
                permissions: $roleData['permissions'],
                isSystem: $roleData['isSystem'],
                now: $now,
            );
            $this->roleRepository->save($role);
            ++$createdRoles;
        }

        $output->writeln(sprintf('Standardrollen geprueft (%d neu angelegt).', $createdRoles));

        if ((bool) $input->getOption('roles-only')) {
            return Command::SUCCESS;
        }

        $rawUsername = $input->getOption('username');
        $rawEmail = $input->getOption('email');
        $rawPasswordEnv = $input->getOption('password-env');
        $updatePassword = (bool) $input->getOption('update-password');

        try {
            $username = Username::fromString(is_string($rawUsername) ? $rawUsername : 'admin');
        } catch (IdentityInvariantException $e) {
            $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));

            return Command::FAILURE;
        }

        $email = null;
        if (is_string($rawEmail) && trim($rawEmail) !== '') {
            $normalizedEmail = mb_strtolower(trim($rawEmail), 'UTF-8');
            if (filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
                $output->writeln('<error>Ungueltige E-Mail-Adresse angegeben.</error>');

                return Command::FAILURE;
            }
            $email = $normalizedEmail;
        }

        $adminRole = $this->roleRepository->findById(PermissionCatalog::ROLE_ADMIN_ID);
        if ($adminRole === null) {
            $output->writeln('<error>Systemrolle role_admin wurde nicht gefunden.</error>');

            return Command::FAILURE;
        }

        $existingUser = $this->userRepository->findByLoginIdentifierWithRole($username->value);
        if ($existingUser === null && $email !== null) {
            $existingUser = $this->userRepository->findByLoginIdentifierWithRole($email);
        }

        $plainPassword = $this->resolvePassword(
            $input,
            $output,
            is_string($rawPasswordEnv) ? $rawPasswordEnv : null,
            $existingUser === null || $updatePassword,
        );

        if ($existingUser !== null) {
            $existingUser->updateAccount(
                username: $existingUser->getUsername(),
                usernameNormalized: Username::normalize($existingUser->getUsername()),
                email: $email ?? $existingUser->getEmail(),
                role: $adminRole,
                directPermissions: $existingUser->getDirectPermissions(),
                isSuperadmin: true,
                isActive: true,
                mustChangePassword: $existingUser->mustChangePassword(),
                now: $now,
            );

            if ($updatePassword) {
                if ($plainPassword === null) {
                    $output->writeln('<error>Kein Passwort fuer --update-password angegeben.</error>');

                    return Command::FAILURE;
                }

                try {
                    AccessPolicy::assertValidPassword($plainPassword);
                } catch (IdentityInvariantException $e) {
                    $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));

                    return Command::FAILURE;
                }

                $hashed = $this->passwordHasher->hashPassword(SecurityUser::fromEntity($existingUser), $plainPassword);
                $existingUser->changePasswordHash($hashed, false, $now);
            }

            $this->userRepository->save($existingUser);
            $output->writeln(sprintf('Superadmin "%s" aktualisiert (idempotent).', $existingUser->getUsername()));

            return Command::SUCCESS;
        }

        if ($plainPassword === null) {
            $output->writeln('<error>Passwort erforderlich (--password-env=VAR oder interaktive Eingabe).</error>');

            return Command::FAILURE;
        }

        try {
            AccessPolicy::assertValidPassword($plainPassword);
        } catch (IdentityInvariantException $e) {
            $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));

            return Command::FAILURE;
        }

        $tempUser = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username->value,
            usernameNormalized: $username->normalized,
            email: $email,
            passwordHash: '',
            role: $adminRole,
            directPermissions: [],
            isSuperadmin: true,
            isActive: true,
            mustChangePassword: false,
            now: $now,
        );
        $hashed = $this->passwordHasher->hashPassword(SecurityUser::fromEntity($tempUser), $plainPassword);
        $tempUser->changePasswordHash($hashed, false, $now);

        $this->userRepository->save($tempUser);
        $output->writeln(sprintf('Superadmin "%s" erfolgreich erstellt.', $tempUser->getUsername()));

        return Command::SUCCESS;
    }

    private function resolvePassword(
        InputInterface $input,
        OutputInterface $output,
        ?string $passwordEnvName,
        bool $required,
    ): ?string {
        if ($passwordEnvName !== null && trim($passwordEnvName) !== '') {
            $envValue = getenv($passwordEnvName);
            if (is_string($envValue) && $envValue !== '') {
                return $envValue;
            }
        }

        if (!$required || !$input->isInteractive()) {
            return null;
        }

        /** @var QuestionHelper $helper */
        $helper = $this->getHelper('question');
        $question = new Question('Passwort fuer Superadmin (mindestens 12 Zeichen): ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);

        $answer = $helper->ask($input, $output, $question);

        return is_string($answer) && $answer !== '' ? $answer : null;
    }
}
