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

namespace App\Domain\Media\Service;

use App\Infrastructure\Constant\DateFormatConstant;
use App\Application\Helper\FunctionHelper;
use App\Infrastructure\Service\S3ClientService;
use App\Domain\Media\Entity\Media;
use App\Domain\MediaType\Constant\MediaTypeConstant;
use Symfony\Component\HttpFoundation\{
    BinaryFileResponse,
    ResponseHeaderBag
};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MediaService
{
    public function __construct(private readonly S3ClientService $s3ClientService) {}

    public function download(Media $media): BinaryFileResponse
    {
        /** @var string $temporaryFilePath */
        $temporaryFilePath = tempnam(sys_get_temp_dir(), 'media-download');

        $object = $this->s3ClientService->getObject(
            bucket: $media->getType()->getFolder(),
            key: $media->getMediaName(),
            saveAs: $temporaryFilePath
        );

        if (!$object) {
            unlink($temporaryFilePath);

            throw new NotFoundHttpException("File doesn't exist");
        }

        $name = FunctionHelper::sanitizeFileName($media->getName());
        $date = $media->getCreatedAt()->format(DateFormatConstant::DATE->value);
        $extension = $media->getMimeType()->getExtension();

        $fileName = sprintf('%s.%s', $name, $extension);

        if ($media->getType()->getId() === MediaTypeConstant::WORK_VERSION->value) {
            $type = $media->getWork() ? $media->getWork()->getType()->getShortcut() : '';
            $fileName = sprintf('%s_%s_%s.%s', $date, $type, $name, $extension);
        }

        $response = $this->createBinaryFileResponse($temporaryFilePath, $fileName);
        $response->headers->set('Content-Type', $media->getMimeType()->getName());
        $response->deleteFileAfterSend();

        return $response;
    }

    public function createBinaryFileResponse(
        string $file,
        ?string $fileName = null,
        string $disposition = ResponseHeaderBag::DISPOSITION_ATTACHMENT
    ): BinaryFileResponse {
        $response = new BinaryFileResponse($file);
        $response->setContentDisposition(
            disposition: $disposition,
            filename: $fileName === null ? $response->getFile()->getFilename() : $fileName
        );

        return $response;
    }
}
