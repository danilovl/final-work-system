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

use App\Infrastructure\Service\S3ClientService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use App\Infrastructure\Interfaces\Bus\QueryBusInterface;
use App\Domain\MediaType\Bus\Query\MediaTypeList\{
    GetMediaTypeListQuery,
    GetMediaTypeListQueryResult
};

#[AsCommand(name: 'app:s3-create-buckets', description: 'Create s3 buckets.')]
class S3CreateBucketCommand
{
    final public const string COMMAND_NAME = 'app:s3-create-buckets';

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly S3ClientService $s3ClientService
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $getMediaTypeListQuery = GetMediaTypeListQuery::create();
        /** @var GetMediaTypeListQueryResult $getMediaTypeListQueryResult */
        $getMediaTypeListQueryResult = $this->queryBus->handle($getMediaTypeListQuery);
        $mediaTypes = $getMediaTypeListQueryResult->mediaTypes;

        $io->title('Creating S3 buckets');

        foreach ($mediaTypes as $mediaType) {
            $folder = $mediaType->getFolder();

            $doesBucketExist = $this->s3ClientService->doesBucketExist($folder);
            if ($doesBucketExist) {
                $message = sprintf('Bucket "%s" already exists, skipping', $folder);
                $io->info($message);

                continue;
            }

            $this->s3ClientService->createBucket($folder);
            $message = sprintf('Created bucket "%s"', $folder);
            $io->success($message);
        }

        return Command::SUCCESS;
    }
}
