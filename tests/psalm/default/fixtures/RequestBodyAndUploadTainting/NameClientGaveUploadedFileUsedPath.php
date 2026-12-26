<?php // The name the client gave an uploaded file is used as a path

namespace RequestBodyAndUploadTainting\NameClientGaveUploadedFileUsedPath;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        $file = $request->files->get('upload');
        if ($file instanceof UploadedFile) {
            unlink('/var/uploads/' . $file->getClientOriginalName()); // error: TaintedFile
        }

        return new Response('');
    }
}
