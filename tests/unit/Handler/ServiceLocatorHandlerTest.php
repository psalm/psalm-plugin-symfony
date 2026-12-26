<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests\Handler;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psalm\Codebase;
use Psalm\Context;
use Psalm\Plugin\EventHandler\Event\AfterExpressionAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\SymfonyPsalmPlugin\Handler\ServiceLocatorHandler;

class ServiceLocatorHandlerTest extends TestCase
{
    /**
     * The handler runs after every expression: it must not read types unless a service locator was found.
     */
    #[DataProvider('provideExpressions')]
    public function testItDoesNotFetchTypesWithoutServiceLocators(Expr $expr): void
    {
        foreach (['parameters', 'properties', 'subscribers'] as $property) {
            (new \ReflectionProperty(ServiceLocatorHandler::class, $property))->setValue(null, []);
        }

        $source = $this->createMock(StatementsSource::class);
        $source->expects($this->never())->method('getNodeTypeProvider');

        $codebase = (new \ReflectionClass(Codebase::class))->newInstanceWithoutConstructor();

        $this->assertNull(ServiceLocatorHandler::afterExpressionAnalysis(
            new AfterExpressionAnalysisEvent($expr, new Context(), $source, $codebase),
        ));
    }

    public static function provideExpressions(): array
    {
        return [
            'variable' => [new Variable('container')],
            'property' => [new PropertyFetch(new Variable('this'), 'container')],
            'method call' => [new MethodCall(new Variable('a'), 'get')],
            'new' => [new New_(new Name('Foo'))],
            'string' => [new String_('foo')],
        ];
    }
}
