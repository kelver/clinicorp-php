<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\File\UploadFileData;

final class FilesResource extends AbstractResource
{
    public function upload(UploadFileData $data): mixed
    {
        return $this->client->request('POST', '/file/upload', json: $data->toPayload());
    }
}
