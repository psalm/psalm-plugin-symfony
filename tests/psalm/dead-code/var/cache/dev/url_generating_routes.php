<?php
return [
  'cached_route' => [
    [],
    ['_controller' => 'Routes\\ControllerActionDefaultRoutesCachePathMarked\\CachedController::fromCache'],
  ],
  'dummy_redirect' => [[], ['path' => 'http://example.com', 'permanent' => true, '_controller' => ['Symfony\\Bundle\\FrameworkBundle\\Controller\\RedirectController', 'dummy_redirect']], [], [['text', '/redirect']], [], [], []],
];
