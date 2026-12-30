@symfony-common
Feature: Calls generating the URL of a route

  Background:
    Given I have Symfony plugin enabled
    # @see \Symfony\Component\Routing\Generator\Dumper\CompiledUrlGeneratorDumper::getCompiledRoutes()
    And I have the following file "var/cache/dev/url_generating_routes.php"
      """
      <?php
      return [
        'post_list' => [['page'], ['page' => 1], [], [], [], [], []],
        'post_draft' => [['page'], ['page' => null], [], [], [], [], []],
        'post_show' => [['slug'], [], [], [], [], [], []],
        'post_comment' => [['slug', 'id'], [], [], [], [], [], []],
        'locale_home' => [['_locale'], [], [], [], [], [], []],
        'tenant_home' => [['tenant'], [], [], [], [['variable', '', '[^\\.]++', 'tenant', true]], [], []],
        'about.en' => [[], ['_locale' => 'en', '_canonical_route' => 'about'], ['_locale' => 'en'], [], [], [], []],
        'about.fr' => [[], ['_locale' => 'fr', '_canonical_route' => 'about'], ['_locale' => 'fr'], [], [], [], []],
        'news.en' => [['slug'], ['_locale' => 'en', '_canonical_route' => 'news'], [], [], [], [], []],
        'news.fr' => [['slug', 'id'], ['_locale' => 'fr', '_canonical_route' => 'news'], [], [], [], [], []],
        'post_alias' => [['slug'], [], [], [], [], [], []],
      ];
      """

  Scenario: Unknown route names are reported
    Given I have the following code
      """
      <?php
      use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
      use Symfony\Component\Routing\RouterInterface;

      final class PostController extends AbstractController
      {
        private const ROUTE = 'const_shwo';

        public function index(UrlGeneratorInterface $urlGenerator, RouterInterface $router): Response
        {
          $urlGenerator->generate('generator_shwo');
          $router->generate('router_shwo');
          $this->generateUrl('controller_shwo', ['slug' => 'a']);
          $this->generateUrl(self::ROUTE);
          $this->generateUrl(parameters: [], route: 'named_shwo');
          $this->generateUrl('about.de');

          return $this->redirectToRoute('redirect_shwo');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type          | Message                                                                              |
      | RouteNotFound | Route "generator_shwo" not found in var/cache/dev/url_generating_routes.php  |
      | RouteNotFound | Route "router_shwo" not found in var/cache/dev/url_generating_routes.php     |
      | RouteNotFound | Route "controller_shwo" not found in var/cache/dev/url_generating_routes.php |
      | RouteNotFound | Route "const_shwo" not found in var/cache/dev/url_generating_routes.php      |
      | RouteNotFound | Route "named_shwo" not found in var/cache/dev/url_generating_routes.php      |
      | RouteNotFound | Route "about.de" not found in var/cache/dev/url_generating_routes.php        |
      | RouteNotFound | Route "redirect_shwo" not found in var/cache/dev/url_generating_routes.php   |
    And I see no other errors

  Scenario: Missing mandatory parameters are reported
    Given I have the following code
      """
      <?php
      use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

      final class PostController extends AbstractController
      {
        public function index(UrlGeneratorInterface $urlGenerator): Response
        {
          $urlGenerator->generate('post_comment', ['page' => 1]);
          $this->generateUrl('post_comment', ['slug' => 'a']);
          $this->generateUrl('tenant_home', []);
          $this->generateUrl('news');
          $this->generateUrl('news.fr', ['slug' => 'a']);
          $this->generateUrl('post_alias');

          return $this->redirectToRoute('post_show');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                  | Message                                                                                                        |
      | MissingRouteParameter | Missing mandatory parameters "slug", "id" of route "post_comment" in var/cache/dev/url_generating_routes.php |
      | MissingRouteParameter | Missing mandatory parameters "id" of route "post_comment" in var/cache/dev/url_generating_routes.php         |
      | MissingRouteParameter | Missing mandatory parameters "tenant" of route "tenant_home" in var/cache/dev/url_generating_routes.php      |
      | MissingRouteParameter | Missing mandatory parameters "slug" of route "news" in var/cache/dev/url_generating_routes.php               |
      | MissingRouteParameter | Missing mandatory parameters "id" of route "news.fr" in var/cache/dev/url_generating_routes.php              |
      | MissingRouteParameter | Missing mandatory parameters "slug" of route "post_alias" in var/cache/dev/url_generating_routes.php         |
      | MissingRouteParameter | Missing mandatory parameters "slug" of route "post_show" in var/cache/dev/url_generating_routes.php          |
    And I see no other errors

  Scenario: Calls that can generate a URL are not reported
    Given I have the following code
      """
      <?php
      use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
      use Symfony\Component\HttpFoundation\Response;
      use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

      final class PostController extends AbstractController
      {
        /**
         * @param array<string, string> $parameters
         * @param array{slug?: string} $optional
         */
        public function index(UrlGeneratorInterface $urlGenerator, string $route, array $parameters, array $optional, ?string $slug): Response
        {
          // optional parameters
          $this->generateUrl('post_list');
          $this->generateUrl('post_draft');
          // the locale of the request context
          $this->generateUrl('locale_home');
          // localized routes
          $this->generateUrl('about');
          $this->generateUrl('about.fr');
          $this->generateUrl('about', ['_locale' => 'en']);
          $this->generateUrl('news', ['slug' => 'a']);
          // names and arrays that are not known
          $urlGenerator->generate($route);
          $urlGenerator->generate(null === $slug ? 'unknown_a' : 'unknown_b');
          $urlGenerator->generate('post_show', $parameters);
          $urlGenerator->generate('post_show', $optional);
          $urlGenerator->generate('post_show', ['page' => 1] + $parameters);
          $urlGenerator->generate('post_show', ['page' => 1, ...$parameters]);
          $urlGenerator->generate(...['name' => 'post_show', 'parameters' => ['slug' => 'a']]);
          $generate = $this->generateUrl(...);
          $generate('post_show', ['slug' => 'a']);

          return $this->redirectToRoute('post_show', ['slug' => $slug, 'extra' => 1]);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Methods overriding those of Symfony are not checked
    Given I have the following code
      """
      <?php
      use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
      use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

      final class PostController extends AbstractController
      {
        public function index(): string
        {
          return $this->generateUrl('show');
        }

        #[\Override]
        protected function generateUrl(string $route, array $parameters = [], int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): string
        {
          return parent::generateUrl('post_'.$route, $parameters + ['slug' => 'a'], $referenceType);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Parameters that the project sets in the request context are optional
    Given I have the following code
      """
      <?php
      use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
      use Symfony\Component\Routing\RouterInterface;

      final class TenantListener
      {
        public function __construct(private RouterInterface $router) {}

        public function __invoke(string $tenant): void
        {
          $this->router->getContext()->setParameter('tenant', $tenant);
        }
      }

      function links(UrlGeneratorInterface $urlGenerator): void
      {
        $urlGenerator->generate('tenant_home');
        $urlGenerator->generate('post_show');
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                  | Message                                                                                               |
      | MissingRouteParameter | Missing mandatory parameters "slug" of route "post_show" in var/cache/dev/url_generating_routes.php |
    And I see no other errors

  Scenario: Missing parameters are not reported when the project sets unknown ones in the request context
    Given I have the following code
      """
      <?php
      use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
      use Symfony\Component\Routing\RequestContext;

      final class ContextListener
      {
        public function __construct(private RequestContext $requestContext) {}

        /** @param array<string, string> $parameters */
        public function __invoke(array $parameters): void
        {
          $this->requestContext->setParameters($parameters);
        }
      }

      function links(UrlGeneratorInterface $urlGenerator): void
      {
        $urlGenerator->generate('post_show');
        $urlGenerator->generate('post_shwo');
      }
      """
    When I run Psalm
    Then I see these errors
      | Type          | Message                                                                        |
      | RouteNotFound | Route "post_shwo" not found in var/cache/dev/url_generating_routes.php |
    And I see no other errors
