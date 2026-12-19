Feature: Site Public - Nos actions

  @reloadDbWithTestData
  Scenario: La page présente les actions de l'association
    Given I go to "/actions"
    Then the response status code should be 200
    And the "h1" element should contain "Nos actions"
    And I should see "Veille"
    And I should see "Mentorat"
    And I should see "Accompagnement des speakers"
    And I should see "Baromètre des salaires"
    And I should see "PUFA"
