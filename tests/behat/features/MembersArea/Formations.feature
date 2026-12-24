Feature: Espace membre > Personne morale > Formations

  @reloadDbWithTestData
  Scenario: Le gestionnaire d'une entreprise configure ses formations
    Given I am logged-in with the user "dayesa" and the password "dayesa"
    And I follow "Espace membre"
    Then I should see "Voir les entreprises qui proposent des formations"
    When I follow "Modifier les formations proposées"
    Then I should see "Formations : Helios Aerospace"
    And the "formations_entreprise[url]" field should contain "https://formations.helios-aerospace.example/"
    And the "Frameworks PHP" checkbox should be checked
    And the "Qualité & tests" checkbox should be checked
    And the "Sécurité" checkbox should not be checked
    # L'URL doit être en https.
    When I fill in "formations_entreprise[url]" with "http://formations.helios-aerospace.example/"
    And I press "Enregistrer"
    Then I should see "Cette URL n'est pas valide, elle doit commencer par https://."
    # 5 domaines au maximum.
    When I fill in "formations_entreprise[url]" with "https://helios-aerospace.example/catalogue"
    And I check "Langage PHP"
    And I check "Sécurité"
    And I check "DevOps & infrastructure"
    And I check "Données & recherche"
    And I press "Enregistrer"
    Then I should see "Choisissez au plus 5 domaines de formation."
    # L'URL va avec au moins un domaine.
    When I uncheck "Frameworks PHP"
    And I uncheck "Qualité & tests"
    And I uncheck "Langage PHP"
    And I uncheck "Sécurité"
    And I uncheck "DevOps & infrastructure"
    And I uncheck "Données & recherche"
    And I press "Enregistrer"
    Then I should see "Choisissez au moins un domaine de formation."
    When I check "Sécurité"
    And I check "Langage PHP"
    And I press "Enregistrer"
    Then I should see "Modifications enregistrées"
    And the "formations_entreprise[url]" field should contain "https://helios-aerospace.example/catalogue"
    And the "Sécurité" checkbox should be checked
    And the "Frameworks PHP" checkbox should not be checked
    When I am on "/profile/company/2-helios-aerospace"
    Then I should see "Langage PHP"
    And I should see "Sécurité"
    And I should not see "Frameworks PHP"

  @reloadDbWithTestData
  Scenario: Des domaines sans URL sont refusés
    Given I am logged-in with the user "edmonddupont" and the password "edmonddupont"
    And I am on "/member/company/formations"
    Then I should see "Formations : MyCorp"
    And I should see "Votre entreprise n'apparaît pas encore dans l'annuaire"
    When I check "Sécurité"
    And I press "Enregistrer"
    Then I should see "Indiquez l'URL de votre page formations."

  @reloadDbWithTestData
  Scenario: Les formations sont réservées aux gestionnaires de l'entreprise
    Given I am logged-in with the user "raoul" and the password "raoul"
    And I am on "/member/company/formations"
    Then the response status code should be 403

  @reloadDbWithTestData
  Scenario: Un sponsor en cours sans formations est invité à les renseigner
    Given I am logged-in with the user "dayesa" and the password "dayesa"
    And I follow "Espace membre"
    Then I should not see "n'a pas renseigné ses formations"
    When I am on "/member/company/formations"
    And I fill in "formations_entreprise[url]" with ""
    And I uncheck "Frameworks PHP"
    And I uncheck "Qualité & tests"
    And I press "Enregistrer"
    And I follow "Espace membre"
    Then I should see "Votre entreprise est sponsor de l'AFUP mais n'a pas renseigné ses formations."
    # Plus aucune entreprise ne propose de formations : la carte de l'espace membre mènerait à tout l'annuaire.
    And I should not see "Voir les entreprises qui proposent des formations"
    When I follow "Renseigner les formations"
    Then I should see "Formations : Helios Aerospace"
    When I am on "/member/company/sponsoring"
    Then I should see "Votre entreprise propose des formations ? En tant que sponsor, faites-les connaître"

  @reloadDbWithTestData
  Scenario: Un ancien sponsor n'est pas invité à renseigner ses formations
    Given I am logged-in with the user "edmonddupont" and the password "edmonddupont"
    And I follow "Espace membre"
    Then I should not see "n'a pas renseigné ses formations"
