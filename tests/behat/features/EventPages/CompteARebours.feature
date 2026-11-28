Feature: Event pages - Compte à rebours de l'appel à conférenciers (JavaScript)

  @reloadDbWithTestData
  @javascript
  Scenario: Le temps restant avant la fin du CFP est affiché en jours et heures
    Given I am on "/event/forum"
    Then I should see "Le CFP est ouvert jusqu'au"
    And I wait until I see "jours"
    And I should see text matching "Il vous reste donc \d+ jours?( et \d+ heures?)?\."
    And the "#end" element should contain "jours</strong>"
