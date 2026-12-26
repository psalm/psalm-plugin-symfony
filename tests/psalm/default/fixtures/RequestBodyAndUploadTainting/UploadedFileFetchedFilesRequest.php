<?php // An uploaded file is fetched from the files of the request

namespace RequestBodyAndUploadTainting\UploadedFileFetchedFilesRequest;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        $file = $request->files->get('upload');
        assertType('UploadedFile|array<array-key, mixed>|null', $file);

        return new Response('');
    }
}
