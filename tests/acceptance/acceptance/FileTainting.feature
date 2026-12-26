@symfony-common
Feature: File tainting

  Background:
    Given I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
      use Symfony\Component\Filesystem\Filesystem;
      use Symfony\Component\Finder\Finder;
      use Symfony\Component\HttpFoundation\BinaryFileResponse;
      use Symfony\Component\HttpFoundation\File\UploadedFile;
      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\Mime\Email;
      use Symfony\Component\Mime\Part\DataPart;
      use Symfony\Component\Mime\Part\File;
      """

  Scenario Outline: A path from the request is opened
    Given I have the following code
      """
      $path = is_string($_GET['path']) ? $_GET['path'] : '';
      <code>;
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                        |
      | TaintedFile | Detected tainted file handling |
    And I see no other errors
    Examples:
      | code                                                 |
      | (new Finder())->in($path)                            |
      | (new Finder())->in([$path])                          |
      | (new Email())->attachFromPath($path)                 |
      | (new Email())->embedFromPath($path)                  |
      | DataPart::fromPath($path)                            |
      | new File($path)                                      |
      | new BinaryFileResponse($path)                        |
      | (new Filesystem())->copy($path, '/tmp/copy')         |
      | (new Filesystem())->copy('/tmp/origin', $path)       |
      | (new Filesystem())->mkdir($path)                     |
      | (new Filesystem())->touch($path)                     |
      | (new Filesystem())->remove($path)                    |
      | (new Filesystem())->remove([$path])                  |
      | (new Filesystem())->chmod($path, 0600)               |
      | (new Filesystem())->chown($path, 'www-data')         |
      | (new Filesystem())->chgrp($path, 'www-data')         |
      | (new Filesystem())->rename($path, '/tmp/target')     |
      | (new Filesystem())->rename('/tmp/origin', $path)     |
      | (new Filesystem())->symlink($path, '/tmp/link')      |
      | (new Filesystem())->symlink('/tmp/origin', $path)    |
      | (new Filesystem())->hardlink($path, '/tmp/link')     |
      | (new Filesystem())->hardlink('/tmp/origin', $path)   |
      | (new Filesystem())->hardlink('/tmp/origin', [$path]) |
      | (new Filesystem())->mirror($path, '/tmp/target')     |
      | (new Filesystem())->mirror('/tmp/origin', $path)     |
      | (new Filesystem())->tempnam($path, 'export')         |
      | (new Filesystem())->dumpFile($path, 'content')       |
      | (new Filesystem())->appendToFile($path, 'content')   |

  Scenario Outline: The client input is not used as a path
    Given I have the following code
      """
      $path = is_string($_GET['path']) ? $_GET['path'] : '';
      <code>;
      """
    When I run Psalm with taint analysis
    Then I see no errors
    Examples:
      | code                                                               |
      | (new Filesystem())->dumpFile('/tmp/export', $path)                 |
      | (new Filesystem())->appendToFile('/tmp/export', $path)             |
      | (new Filesystem())->isAbsolutePath($path)                          |
      | (new Filesystem())->makePathRelative($path, '/tmp')                |
      | new BinaryFileResponse('/tmp/export', 200, [], true, 'attachment') |

  Scenario: A controller sends the file the client chooses
    Given I have the following code
      """
      final class DownloadController extends AbstractController
      {
        public function __invoke(Request $request): Response
        {
          return $this->file('/var/exports/'.(string) $request->query->get('name'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                        |
      | TaintedFile | Detected tainted file handling |
    And I see no other errors

  Scenario: A controller sends a file under the name the client chooses
    Given I have the following code
      """
      final class DownloadController extends AbstractController
      {
        public function __invoke(Request $request): Response
        {
          return $this->file('/var/exports/report.pdf', (string) $request->query->get('name'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: A controller sends back the file the client uploads, whose path the server chooses
    Given I have the following code
      """
      final class PreviewController extends AbstractController
      {
        public function __invoke(Request $request): Response
        {
          $file = $request->files->get('upload');

          return $file instanceof UploadedFile ? $this->file($file) : new Response();
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The methods of Filesystem keep their types
    Given I have the following code
      """
      function temporaryFile(Filesystem $filesystem, string $directory): string
      {
        $filesystem->mkdir([$directory]);
        $file = $filesystem->tempnam($directory, 'export', '.csv');
        $filesystem->dumpFile($file, 'content');

        return $filesystem->exists($file) ? ($filesystem->readlink($file, true) ?? $file) : '';
      }
      """
    When I run Psalm
    Then I see no errors
