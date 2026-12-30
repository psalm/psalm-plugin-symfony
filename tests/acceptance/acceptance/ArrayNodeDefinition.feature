@symfony-7.4 @symfony-8
Feature: Configuration prototypes

  Scenario: Ending a scalar prototype returns to the enclosing array node
    Given I have Symfony plugin enabled
    And I have the following code
      """
      <?php

      use Symfony\Component\Config\Definition\Builder\TreeBuilder;

      /** @return TreeBuilder<'array'> */
      function tree(): TreeBuilder
      {
          $builder = new TreeBuilder('acme');
          $builder->getRootNode()
              ->children()
                  ->arrayNode('tags')
                      ->prototype('scalar')->end()
                  ->end()
                  ->scalarNode('name')->end()
              ->end();

          return $builder;
      }
      """
    When I run Psalm
    Then I see no errors
