Feature: Espace membre > Personne morale > Avertissement profil public incomplet

  @reloadDbWithTestData
  Scenario: Le manager d'une entreprise sans logo est averti jusqu'à ce qu'il complète le profil
    Given I am on "/profile/company"
    Then I should not see "MyCorp"
    Given I am logged-in with the user "edmonddupont" and the password "edmonddupont"
    And I follow "Espace membre"
    Then I should see "Le profil public de votre entreprise est incomplet."
    And I should see "il manque : le logo."
    When I follow "Compléter le profil public"
    Then I should see "Profil public : MyCorp"
    When I attach the file "badge1.png" to "company_public_profile[logo]"
    And I press "Enregistrer"
    Then I should see "Modifications enregistrées"
    When I follow "Espace membre"
    Then I should not see "Le profil public de votre entreprise est incomplet."
    When I am on "/profile/company"
    Then I should see "MyCorp"

  @reloadDbWithTestData
  Scenario: Les autres informations manquantes sont listées
    Given I am logged-in with the user "dayesa" and the password "dayesa"
    And I follow "Espace membre"
    Then I should see "il manque : la description."

  @reloadDbWithTestData
  Scenario: Un membre rattaché non manager n'est pas averti
    Given I am logged-in with the user "raoul" and the password "raoul"
    And I follow "Espace membre"
    Then I should not see "Le profil public de votre entreprise est incomplet."
