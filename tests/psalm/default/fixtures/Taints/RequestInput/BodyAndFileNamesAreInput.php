<?php // The body of a request and the name that the client gives an uploaded file are input

namespace Taints\RequestInput\BodyAndFileNamesAreInput;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

function body(Request $request): Response
{
    return new Response($request->getContent()); // error: TaintedHtml
}

function uploadedFile(Request $request): void
{
    $file = $request->files->get('upload');
    assertType('UploadedFile|array<array-key, mixed>|null', $file);

    if ($file instanceof UploadedFile) {
        unlink('/var/uploads/'.$file->getClientOriginalName()); // error: TaintedFile
    }
}
