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

namespace App\Domain\Media\Command;

use App\Application\Helper\FileHelper;
use App\Infrastructure\Service\{
    S3ClientService,
    EntityManagerService
};
use App\Domain\Media\Facade\MediaFacade;
use App\Domain\MediaType\Entity\MediaType;
use Danilovl\ParameterBundle\Interfaces\ParameterServiceInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Finder\Finder;
use App\Infrastructure\Interfaces\Bus\QueryBusInterface;
use App\Domain\MediaType\Bus\Query\MediaTypeList\{
    GetMediaTypeListQuery,
    GetMediaTypeListQueryResult
};

#[AsCommand(name: 'app:sync-database-media-with-real-file', description: 'Sync database media with real file')]
class SyncDatabaseMediaWithRealFileCommand
{
    final public const string COMMAND_NAME = 'app:sync-database-media-with-real-file';

    private const int LIMIT = 500;

    public function __construct(
        private readonly EntityManagerService $entityManagerService,
        private readonly MediaFacade $mediaFacade,
        private readonly QueryBusInterface $queryBus,
        private readonly ParameterServiceInterface $parameterService,
        private readonly S3ClientService $s3ClientService
    ) {}

    public function __invoke(SymfonyStyle $io, OutputInterface $output): int
    {
        $this->syncMediaTypeFolder($output, $io);
        $this->syncMediaFile($io);
        $this->syncMedia($io);

        return Command::SUCCESS;
    }

    private function syncMedia(SymfonyStyle $io): void
    {
        $lastId = 0;
        $count = 0;
        while (true) {
            $medias = $this->mediaFacade->listAfterId($lastId, self::LIMIT);
            if (count($medias) === 0) {
                break;
            }

            foreach ($medias as $media) {
                $lastId = $media->getId();

                $isExist = $this->s3ClientService->doesObjectExist(
                    bucket: $media->getType()->getFolder(),
                    key: $media->getMediaName(),
                    useCache: false
                );

                if ($isExist) {
                    continue;
                }

                $this->entityManagerService->remove($media);
                $count++;
            }
        }

        $message = sprintf('%d media were deleted', $count);
        $io->success($message);
    }

    private function syncMediaFile(SymfonyStyle $io): void
    {
        $uploadFolder = $this->parameterService->getString('minio_data_directory');
        $getMediaTypeListQuery = GetMediaTypeListQuery::create();
        /** @var GetMediaTypeListQueryResult $getMediaTypeListQueryResult */
        $getMediaTypeListQueryResult = $this->queryBus->handle($getMediaTypeListQuery);
        $mediaTypes = $getMediaTypeListQueryResult->mediaTypes;

        $count = 0;
        foreach ($mediaTypes as $mediaType) {
            $folder = $uploadFolder . $mediaType->getFolder();

            $finder = new Finder;
            $finder->directories()->in($folder)->depth(0);

            foreach ($finder as $folder) {
                $media = $this->mediaFacade->findByMediaName($folder->getBasename());
                if ($media !== null) {
                    continue;
                }

                FileHelper::deleteDirectory($folder->getRealPath());

                $count++;
            }
        }

        $message = sprintf('%d files were deleted', $count);
        $io->success($message);
    }

    private function syncMediaTypeFolder(OutputInterface $output, SymfonyStyle $io): void
    {
        $uploadFolder = $this->parameterService->getString('minio_data_directory');
        $finder = new Finder;
        $finder->directories()->in($uploadFolder)->depth(0);

        $getMediaTypeListQuery = GetMediaTypeListQuery::create();
        /** @var GetMediaTypeListQueryResult $getMediaTypeListQueryResult */
        $getMediaTypeListQueryResult = $this->queryBus->handle($getMediaTypeListQuery);
        $mediaTypes = $getMediaTypeListQueryResult->mediaTypes;
        $mediaTypeFolders = array_map(static fn (MediaType $mediaType): string => $mediaType->getFolder(), $mediaTypes);

        $progressBar = new ProgressBar($output, $finder->count());

        $removeFolders = [];
        foreach ($finder as $folder) {
            if (!in_array($folder->getBasename(), $mediaTypeFolders, true)) {
                $realPath = $folder->getRealPath();
                $removeFolders[] = $realPath;
            }

            $progressBar->advance();
        }

        foreach ($removeFolders as $removeFolder) {
            FileHelper::deleteDirectory($removeFolder);
        }

        $io->success('Sync upload folder with media type folder is done');
    }
}
