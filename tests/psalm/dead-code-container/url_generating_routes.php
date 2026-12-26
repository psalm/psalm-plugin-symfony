<?php
return [
  'by_service' => [[], ['_controller' => 'app.service_controller::show'], [], [], [], [], []],
  'by_class' => [[], ['_controller' => 'Routes\\ClassController::show'], [], [], [], [], []],
  'invokable' => [[], ['_controller' => 'Routes\\InvokableController'], [], [], [], [], []],
  'as_array' => [[], ['_controller' => ['Routes\\ArrayController', 'show']], [], [], [], [], []],
];
