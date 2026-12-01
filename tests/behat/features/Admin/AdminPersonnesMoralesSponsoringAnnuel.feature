Feature: Administration - Partie Personnes morales - parrainages

  @reloadDbWithTestData
  Scenario: On gère les parrainages d'une personne morale
    Given I am logged in as admin and on the Administration
    And I follow "Personnes morales"
    And I check "alsoDisplayInactive"
    And I press "Filtrer"
    When I follow the button of tooltip "Gérer les parrainages de MyCorp"
    Then I should see "Parrainages de MyCorp"
    # Le parrainage terminé de la seed.
    And I should see "Argent"
    # Ajout
    When I follow "Ajouter"
    Then I should see "Ajouter un parrainage de MyCorp"
    When I select "Or" from "sponsoring_annuel[niveau]"
    And I fill in "sponsoring_annuel[dateDebut]" with "2026-01-01"
    And I fill in "sponsoring_annuel[dateFin]" with "2025-12-31"
    And I press "Ajouter"
    Then I should see "La date de fin doit être postérieure ou égale à la date de début."
    When I fill in "sponsoring_annuel[dateFin]" with "2026-12-31"
    And I press "Ajouter"
    Then I should see "Le parrainage a été ajouté"
    And I should see "Or 01/01/2026 31/12/2026"
    # Modification : le plus récent est en tête de liste.
    When I follow the button of tooltip "Modifier le parrainage"
    Then I should see "Modifier un parrainage de MyCorp"
    When I select "Bronze" from "sponsoring_annuel[niveau]"
    And I press "Modifier"
    Then I should see "Le parrainage a été modifié"
    And I should see "Bronze 01/01/2026 31/12/2026"
    # Suppression
    When I follow the button of tooltip "Supprimer le parrainage"
    Then I should see "Le parrainage a été supprimé"
    And I should not see "Bronze"
    And I should see "Argent"

  @reloadDbWithTestData
  Scenario: On saisit les avantages utilisés d'un parrainage
    Given I am logged in as admin and on the Administration
    And I follow "Personnes morales"
    When I follow the button of tooltip "Gérer les parrainages de Helios Aerospace"
    # Seed : annonce faite, 2 personnes sur 9, 1 « Notre sponsor présente » sur 4 ; 7 avantages inclus d'office sur 21.
    Then I should see "1 sur 14"
    When I follow the button of tooltip "Saisir les avantages utilisés"
    Then I should see "Avantages utilisés par Helios Aerospace"
    And I should see "Activités du sponsor"
    And I should see "Inclus d'office : Présence dans l'annuaire des entreprises"
    And I should not see a "#avantages_utilises_page_sponsors" element
    And the "avantages_utilises[notre_sponsor_presente]" field should contain "1"
    And the "avantages_utilises[annonce_signature]" checkbox should be checked
    When I fill in "avantages_utilises[notre_sponsor_presente]" with "5"
    And I press "Enregistrer"
    Then I should see "Cette valeur doit être comprise entre 0 et 4."
    When I fill in "avantages_utilises[notre_sponsor_presente]" with "4"
    And I check "avantages_utilises[beta_test]"
    And I uncheck "avantages_utilises[annonce_signature]"
    And I press "Enregistrer"
    Then I should see "Les avantages utilisés ont été enregistrés"
    And I should see "2 sur 14"
