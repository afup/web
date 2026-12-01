Feature: Site Public - Membres

  @reloadDbWithTestData
  @clearEmails
  Scenario: Liste des entreprises
    Given I am on the homepage
    When I follow "Membres"
    Then I should see "Entreprises adhérentes"
    And I should see "Helios Aerospace"
    # Sans logo, l'entreprise n'apparaît pas dans l'annuaire
    And I should not see "MyCorp"
    When I follow "Helios Aerospace"
    Then I should see "Helios Aerospace"
    Then I should see "L'entreprise"
    Then I should see "Helios Aerospace n'a pas renseigné d'antenne à proximité."
