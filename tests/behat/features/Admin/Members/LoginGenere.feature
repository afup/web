Feature: Administration - Login proposé à l'ajout d'une personne physique (JavaScript)

  @reloadDbWithTestData
  @javascript
  Scenario Outline: Le login est prérempli à partir du prénom et du nom
    Given I am logged in as admin and on the Administration
    When I am on "/admin/members/users/add"
    And I fill in "user_edit[lastname]" with "<nom>"
    And I fill in "user_edit[firstname]" with "<prenom>"
    And I fill in "user_edit[email]" with "personne@example.com"
    Then the "user_edit[username]" field should contain "<login>"

    Examples:
      | nom            | prenom      | login                  |
      | de la Fontaine | jean-pierre | JeanPierreDeLaFontaine |
      | ÉMILE          | zoé         | ZoeEMILE               |
      | Núñez          | José        | JoseNúnez              |
      | O'Brien        | Éloïse      | EloiseO'Brien          |
