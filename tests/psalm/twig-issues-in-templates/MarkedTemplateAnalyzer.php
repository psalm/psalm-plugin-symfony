<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests\Psalm;

use Psalm\Context;
use Psalm\Internal\Analyzer\FileAnalyzer;
use Psalm\Plugin\EventHandler\Event\AfterFileAnalysisEvent;
use Psalm\SymfonyPsalmPlugin\Twig\TemplateFileAnalyzer;

/**
 * TemplateFileAnalyzer, and tells `psalm --test` that the template was analyzed. Psalm then checks the expected errors in
 * it, which are comments in PHP and in Twig: {# <?php // error: TaintedHtml ?> #}.
 */
final class MarkedTemplateAnalyzer extends FileAnalyzer
{
    #[\Override]
    public function analyze(?Context $file_context = null, ?Context $global_context = null): void
    {
        (new TemplateFileAnalyzer($this->project_analyzer, $this->file_path, $this->file_name))->analyze($file_context, $global_context);

        $codebase = $this->project_analyzer->getCodebase();
        $codebase->config->eventDispatcher->dispatchAfterFileAnalysis(new AfterFileAnalysisEvent(
            $this,
            $file_context ?? new Context(),
            $codebase->file_storage_provider->get($this->file_path),
            $codebase,
            [],
        ));
    }
}
