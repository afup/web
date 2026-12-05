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

  @reloadDbWithTestData
  Scenario: La fiche d'une entreprise sans logo n'est pas accessible
    Given I am on "/profile/company/1-mycorp"
    Then the response status code should be 404

  @reloadDbWithTestData
  Scenario: Les sponsors en cours sont en tête de l'annuaire, par niveau
    Given I am on "/profile/company"
    # MyCorp, sans logo, n'est pas dans l'annuaire : Helios Aerospace est la seule entreprise, en rubrique Or.
    Then I should see "Sponsors Or Helios Aerospace Sponsor Or"
    And I should not see "Nos entreprises adhérentes"
    When I follow "Helios Aerospace"
    Then I should see "Helios Aerospace Sponsor Or"
