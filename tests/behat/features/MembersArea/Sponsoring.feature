Feature: Espace membre > Personne morale > Sponsoring

  @reloadDbWithTestData
  Scenario: Le gestionnaire d'une entreprise sponsor suit son sponsoring et ses avantages
    Given I am logged-in with the user "dayesa" and the password "dayesa"
    And I follow "Espace membre"
    When I follow "Suivre le sponsoring"
    Then I should see "Sponsoring de Helios Aerospace"
    And I should see "Sponsoring en cours"
    And I should see "Sponsor Or"
    And I should see "Adhésion Personnes rattachées à l'adhésion entreprise 2 / 9"
    And I should see "Annonce du sponsoring sur LinkedIn, Bluesky et Mastodon Fait"
    And I should see "« Notre sponsor présente » dans la veille 1 / 4"
    And I should see "Proposition de bêta-test aux membres À venir"
    And I should see "Page dédiée aux sponsors sur afup.org À venir"
    And I should see "Logo dans les slides d'introduction des meetups des antennes Inclus"
    # Le profil public de Helios n'a pas de description : l'annuaire reste à compléter.
    And I should see "Présence dans l'annuaire des entreprises Disponible"
    And I should see "il manque la description"
    # Le sponsoring se termine dans onze mois : pas encore d'invitation à le renouveler.
    And I should not see "Pour le renouveler"
    And I should not see "Sponsorings précédents"
    And I should see "Formations mises en avant"
    And I should see "Helios Aerospace apparaît parmi les entreprises qui proposent des formations"
    And I should see "Frameworks PHP"
    And I should see "Page formations : https://formations.helios-aerospace.example/"
    When I follow "Modifier les formations"
    Then I should see "Formations : Helios Aerospace"

  @reloadDbWithTestData
  Scenario: Le gestionnaire d'un ancien sponsor ne voit que l'historique
    Given I am logged-in with the user "edmonddupont" and the password "edmonddupont"
    And I am on "/member/company/sponsoring"
    Then I should see "Sponsoring de MyCorp"
    And I should not see "Sponsoring en cours"
    And I should see "Sponsorings précédents"
    And I should see "Sponsor Argent du"
    # Les formations mises en avant concernent les sponsors en cours.
    And I should not see "Formations mises en avant"

  @reloadDbWithTestData
  Scenario: Le sponsoring est réservé aux gestionnaires de l'entreprise
    Given I am logged-in with the user "raoul" and the password "raoul"
    And I am on "/member/company/sponsoring"
    Then the response status code should be 403
